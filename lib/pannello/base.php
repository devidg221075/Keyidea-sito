<?php
/*
 * Pannello Keyidea: database, impostazioni, giorni lavorativi. Lo usano pannello/api.php, invia.php, conta.php e orari.php.
 *
 * I dati stanno in un database MySQL (o MariaDB). Nome utente e password del database sono in lib/dati.php, che scrive il pannello
 * alla prima apertura: non va su GitHub e non è mai nello zip, quindi caricare il sito nuovo non lo tocca.
 * Senza lib/dati.php il sito funziona lo stesso: i moduli partono per email e non si conta niente.
 */

const VERSIONE_TABELLE = 2;
const GIORNI_RISPOSTA = 5;       // giorni lavorativi: dopo, una richiesta è «in ritardo»

defined('DESTINATARIO') || define('DESTINATARIO', 'info@keyidea.it');
defined('MITTENTE') || define('MITTENTE', 'info@keyidea.it');
defined('PARAMETRI_MAIL') || define('PARAMETRI_MAIL', '-f' . MITTENTE);

date_default_timezone_set('Europe/Rome');

// Errore da mostrare a chi usa il pannello: il testo è già scritto per una persona.
class Avviso extends RuntimeException
{
    public $stato;
    public $dati;
    public function __construct(string $testo, int $stato = 422, array $dati = [])
    {
        parent::__construct($testo);
        $this->stato = $stato;
        $this->dati = $dati;
    }
}

// Ferma tutto con un avviso anche dentro un'espressione (in PHP 7 non si può usare throw dopo ??)
function avvisa(string $testo, int $stato = 422): void
{
    throw new Avviso($testo, $stato);
}

function file_dati(): string
{
    return dirname(__DIR__) . '/dati.php';
}

function configurazione(): array
{
    static $c = null;
    if ($c === null) {
        $c = is_file(file_dati()) ? include file_dati() : [];
        $c = is_array($c) ? $c : [];
    }
    return $c;
}

function collega(array $c): PDO
{
    $server = (string) ($c['server'] ?? 'localhost');
    $porta = '';
    if (preg_match('/^(.+):(\d{2,5})$/', $server, $m)) {
        $server = $m[1];
        $porta = ';port=' . $m[2];
    }
    $db = new PDO('mysql:host=' . $server . $porta . ';dbname=' . ($c['nome'] ?? '') . ';charset=utf8mb4', (string) ($c['utente'] ?? ''), (string) ($c['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 4,
    ]);
    $db->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $db;
}

// Il database, oppure null se il pannello non è ancora configurato o il database non risponde: chi chiama va avanti senza.
function db(): ?PDO
{
    static $db = false;
    if ($db === false) {
        $db = null;
        if (configurazione()) {
            try {
                $db = collega(configurazione());
            } catch (Throwable $e) {
                error_log('Keyidea: il database del pannello non risponde.');
            }
        }
    }
    return $db;
}

// {nome} nelle istruzioni diventa il nome della tabella con il suo prefisso: il database può essere condiviso con altri programmi
function sql(string $s): string
{
    $prefisso = preg_replace('/[^a-z0-9_]/i', '', (string) (configurazione()['prefisso'] ?? 'kid_'));
    return preg_replace('/\{(\w+)\}/', $prefisso . '$1', $s) ?? $s;
}

function chiedi(string $s, array $valori = []): PDOStatement
{
    $db = db();
    if (!$db) {
        throw new Avviso('Il database non risponde. Riprova tra poco.', 503);
    }
    $q = $db->prepare(sql($s));
    foreach (array_values($valori) as $i => $v) {
        $q->bindValue($i + 1, $v, is_int($v) || is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }
    $q->execute();
    return $q;
}

function riga_db(string $s, array $valori = []): ?array
{
    $r = chiedi($s, $valori)->fetch();
    return $r === false ? null : $r;
}

function numero_db(string $s, array $valori = []): int
{
    return (int) chiedi($s, $valori)->fetchColumn();
}

function ultimo_id(): int
{
    return (int) db()->lastInsertId();
}

function adesso(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------- Tabelle ---------- */

function crea_tabelle(): void
{
    $coda = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $id = 'id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $tabelle = [
        'impostazioni' => 'chiave VARCHAR(40) NOT NULL PRIMARY KEY, valore MEDIUMTEXT NOT NULL',
        'utenti' => "$id, nome VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL DEFAULT '', creato DATETIME NOT NULL, entrato DATETIME NULL, UNIQUE KEY email (email)",
        'accessi' => "chiave CHAR(64) NOT NULL PRIMARY KEY, utente INT UNSIGNED NOT NULL, tipo VARCHAR(10) NOT NULL, creato DATETIME NOT NULL, visto DATETIME NOT NULL, scade DATETIME NOT NULL, agente VARCHAR(80) NOT NULL DEFAULT '', KEY utente (utente, tipo), KEY scade (scade)",
        'tentativi' => "$id, chi CHAR(64) NOT NULL, quando DATETIME NOT NULL, KEY chi (chi, quando)",
        // stato: nuova (da rispondere), attesa (tocca al cliente), evasa, spam. esito, solo se evasa: accettato, rifiutato, altro
        'richieste' => "$id, gettone CHAR(64) NULL, arrivata DATETIME NOT NULL, scade DATE NOT NULL, modulo VARCHAR(16) NOT NULL, nome VARCHAR(120) NOT NULL, email VARCHAR(254) NOT NULL DEFAULT '', telefono VARCHAR(40) NOT NULL DEFAULT '',"
            . " azienda VARCHAR(160) NOT NULL DEFAULT '', servizi VARCHAR(400) NOT NULL DEFAULT '', origine VARCHAR(60) NOT NULL DEFAULT '', messaggio TEXT NULL, stato VARCHAR(10) NOT NULL DEFAULT 'nuova', esito VARCHAR(10) NOT NULL DEFAULT '',"
            . " risposta DATETIME NULL, evasa DATETIME NULL, mossa DATETIME NOT NULL, ricorda DATE NULL, una_tantum INT UNSIGNED NULL, mensile INT UNSIGNED NULL, avvisata TINYINT NOT NULL DEFAULT 0, confermata TINYINT NOT NULL DEFAULT 0,"
            . ' UNIQUE KEY gettone (gettone), KEY stato (stato, scade), KEY arrivata (arrivata), KEY email (email(100))',
        'diario' => "$id, richiesta INT UNSIGNED NOT NULL, quando DATETIME NOT NULL, tipo VARCHAR(12) NOT NULL, oggetto VARCHAR(250) NOT NULL DEFAULT '', testo MEDIUMTEXT NULL, KEY richiesta (richiesta, quando)",
        // occupa: giorno e ora finché l'incontro è valido. È unico: due persone non possono prendere lo stesso posto
        'incontri' => "$id, richiesta INT UNSIGNED NULL, giorno DATE NOT NULL, ora CHAR(5) NOT NULL, durata SMALLINT UNSIGNED NOT NULL, modo VARCHAR(10) NOT NULL DEFAULT '', dove VARCHAR(250) NOT NULL DEFAULT '', stato VARCHAR(10) NOT NULL, occupa CHAR(16) NULL, UNIQUE KEY occupa (occupa), KEY giorno (giorno), KEY richiesta (richiesta)",
        'pronte' => "$id, titolo VARCHAR(120) NOT NULL, testo TEXT NOT NULL, usata INT UNSIGNED NOT NULL DEFAULT 0",
        'registro' => "$id, quando DATETIME NOT NULL, testo VARCHAR(250) NOT NULL, KEY quando (quando)",
        // Solo totali del giorno: nessuna riga parla di una persona
        'conteggi' => 'giorno DATE NOT NULL, cosa VARCHAR(12) NOT NULL, valore VARCHAR(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL, n INT UNSIGNED NOT NULL DEFAULT 0, m INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (giorno, cosa, valore), KEY cosa (cosa, giorno)',
    ];
    foreach ($tabelle as $nome => $campi) {
        db()->exec(sql('CREATE TABLE IF NOT EXISTS {' . $nome . '} (' . $campi . ')' . $coda));
    }
    if (impostazione('chiusure', null) === null) {
        foreach (risposte_iniziali() as $r) {
            chiedi('INSERT INTO {pronte} (titolo, testo) VALUES (?, ?)', $r);
        }
        // San Donato, patrono di Arezzo: si cambia da Impostazioni
        salva_impostazione('chiusure', [['da' => '08-07', 'a' => '08-07', 'nome' => 'San Donato, patrono di Arezzo']]);
    }
    salva_impostazione('tabelle', VERSIONE_TABELLE);
}

// Qualche testo per partire: niente promesse che il sito non fa già
function risposte_iniziali(): array
{
    return [
        ['Ricevuto, ti chiamo', "Ciao {nome},\n\ngrazie per avermi scritto. Ho letto la tua richiesta e vorrei fare due chiacchiere per capire bene che cosa ti serve.\n\nIn quali orari è più comodo sentirci?"],
        ['Mi servono altri dati', "Ciao {nome},\n\ngrazie per la richiesta. Per prepararti un preventivo preciso mi mancano queste informazioni:\n\n- \n- \n\nPuoi rispondere direttamente a questa email."],
        ['Ecco il preventivo', "Ciao {nome},\n\nin allegato trovi il preventivo di cui abbiamo parlato, con prezzo, tempi e che cosa comprende.\n\nLeggilo con calma. Se qualcosa non è chiaro o vuoi cambiarlo, scrivimi o chiamami."],
        ['Hai avuto modo di guardarlo?', "Ciao {nome},\n\nqualche giorno fa ti ho mandato il preventivo. Volevo solo sapere se ti è arrivato e se hai domande.\n\nSe in questo momento non è il caso, dimmelo pure senza problemi."],
        ['Proposta di incontro', "Ciao {nome},\n\nper partire bene mi piacerebbe conoscerti, di persona o in videochiamata. Il primo incontro è gratuito e non ti impegna.\n\nPuoi scegliere giorno e ora qui: https://www.keyidea.it/primo-incontro.html"],
    ];
}

// Dopo un aggiornamento del sito le tabelle si adeguano da sole, alla prima apertura del pannello
function tabelle_pronte(): void
{
    try {
        $v = (int) impostazione('tabelle', 0);
    } catch (PDOException $e) {
        $v = 0;
    }
    if ($v < VERSIONE_TABELLE) {
        crea_tabelle();
    }
}

/* ---------- Impostazioni ---------- */

function impostazione(string $chiave, $altrimenti = null)
{
    $r = riga_db('SELECT valore FROM {impostazioni} WHERE chiave = ?', [$chiave]);
    return $r ? json_decode($r['valore'], true) : $altrimenti;
}

function salva_impostazione(string $chiave, $valore): void
{
    $v = json_encode($valore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    chiedi('INSERT INTO {impostazioni} (chiave, valore) VALUES (?, ?) ON DUPLICATE KEY UPDATE valore = VALUES(valore)', [$chiave, $v]);
}

/*
 * Per quanto tempo si conserva ogni cosa: [unità, tempi che si possono scegliere, tempo di partenza]. Senza tempo di partenza vale l'ultimo.
 * Quando si cambiano da «Privacy e dati», gli stessi tempi si scrivono nell'informativa del sito (vedi scrivi_informativa in privacy.php).
 */
const TEMPI = ['richieste' => ['months', [6, 12, 18, 24], 12], 'spam' => ['days', [7, 15, 30]], 'percorsi' => ['days', [30, 60, 90]], 'totali' => ['months', [6, 13, 25]], 'registro' => ['months', [6, 12, 24]]];

function tempo(string $cosa): int
{
    [, $ammessi] = TEMPI[$cosa];
    $t = (int) (impostazione('tempi', [])[$cosa] ?? 0);
    return in_array($t, $ammessi, true) ? $t : (TEMPI[$cosa][2] ?? max($ammessi));
}

// Il momento prima del quale una cosa è troppo vecchia
function limite(string $cosa, int $tempo = 0): string
{
    return date('Y-m-d H:i:s', strtotime('-' . ($tempo ?: tempo($cosa)) . ' ' . TEMPI[$cosa][0]));
}

// Cronologia delle modifiche fatte nel pannello: che cosa e quando, mai i dati di una persona
function segna_modifica(string $testo): void
{
    chiedi('INSERT INTO {registro} (quando, testo) VALUES (?, ?)', [adesso(), mb_substr($testo, 0, 250)]);
}

/* ---------- Segreti nel database ----------
   La chiave nasce dalla password del database: chi avesse solo una copia dei dati non leggerebbe né i codici del telefono né la chiave di Google. */

function chiave_pannello(string $uso): string
{
    $sale = impostazione('sale_fisso');
    if (!is_string($sale)) {
        $sale = bin2hex(random_bytes(32));
        salva_impostazione('sale_fisso', $sale);
    }
    return hash_hmac('sha256', $uso . '|' . $sale, 'keyidea|' . (configurazione()['password'] ?? ''), true);
}

function chiudi_segreto(string $testo): string
{
    $iv = random_bytes(12);
    $c = openssl_encrypt($testo, 'aes-256-gcm', chiave_pannello('segreti'), OPENSSL_RAW_DATA, $iv, $firma);
    if ($c === false) {
        throw new RuntimeException('openssl');
    }
    return base64_encode($iv . $firma . $c);
}

function apri_segreto(string $chiuso): string
{
    $b = (string) base64_decode($chiuso, true);
    if (strlen($b) < 29) {
        return '';
    }
    $t = openssl_decrypt(substr($b, 28), 'aes-256-gcm', chiave_pannello('segreti'), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    return $t === false ? '' : $t;
}

/* ---------- Giorni lavorativi ---------- */

function pasqua(int $anno): string
{
    $a = $anno % 19;
    $b = intdiv($anno, 100);
    $c = $anno % 100;
    $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
    $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $n = $h + $l - 7 * $m + 114;
    return sprintf('%04d-%02d-%02d', $anno, intdiv($n, 31), $n % 31 + 1);
}

// Feste nazionali con uffici chiusi. Il 4 ottobre (San Francesco) è tornato festivo dal 2026.
function festa(string $giorno): bool
{
    static $pasquette = [];
    $anno = (int) substr($giorno, 0, 4);
    $md = substr($giorno, 5);
    if (in_array($md, ['01-01', '01-06', '04-25', '05-01', '06-02', '08-15', '11-01', '12-08', '12-25', '12-26'], true) || ($md === '10-04' && $anno >= 2026)) {
        return true;
    }
    if (!isset($pasquette[$anno])) {
        $pasquette[$anno] = date('Y-m-d', strtotime(pasqua($anno) . ' +1 day'));
    }
    return $giorno === $pasquette[$anno];
}

// Chiusure dell'azienda, da Impostazioni: «08-07» vale ogni anno, «2027-08-09» solo quell'anno
function chiusure(bool $rileggi = false): array
{
    static $c = null;
    if ($c === null || $rileggi) {
        try {
            $c = impostazione('chiusure', []);
        } catch (Throwable $e) {
            $c = [];
        }
        $c = is_array($c) ? $c : [];
    }
    return $c;
}

function lavorativo(string $giorno): bool
{
    if ((int) date('N', strtotime($giorno)) > 5 || festa($giorno)) {
        return false;
    }
    foreach (chiusure() as $c) {
        $g = strlen($c['da']) === 5 ? substr($giorno, 5) : $giorno;
        if ($g >= $c['da'] && $g <= $c['a']) {
            return false;
        }
    }
    return true;
}

// L'ultimo giorno utile: il giorno dell'arrivo non conta
function scadenza(string $arrivo, int $giorni = GIORNI_RISPOSTA): string
{
    $g = substr($arrivo, 0, 10);
    for ($i = 0; $i < 400 && $giorni > 0; $i++) {
        $g = date('Y-m-d', strtotime($g . ' +1 day'));
        if (lavorativo($g)) {
            $giorni--;
        }
    }
    return $g;
}

// Giorni lavorativi che restano: 0 = scade oggi, negativo = scaduta da tanti giorni lavorativi
function restano(string $scade, ?string $oggi = null): int
{
    $oggi = $oggi ?? date('Y-m-d');
    if ($oggi === $scade) {
        return 0;
    }
    $avanti = $oggi < $scade;
    list($da, $a) = $avanti ? [$oggi, $scade] : [$scade, $oggi];
    $n = 0;
    for ($g = $da, $i = 0; $g < $a && $i < 800; $i++) {
        $g = date('Y-m-d', strtotime($g . ' +1 day'));
        if (lavorativo($g)) {
            $n++;
        }
    }
    // Il giorno dopo una scadenza è comunque in ritardo, anche se è domenica
    return $avanti ? $n : -max(1, $n);
}

/* ---------- Testi ---------- */

function pulisci_riga($testo, int $massimo): string
{
    $t = is_scalar($testo) ? (string) $testo : '';
    if (!mb_check_encoding($t, 'UTF-8')) {
        return '';
    }
    return mb_substr(trim(preg_replace('/[\p{Z}\p{Cc}\p{Cf}]+/u', ' ', $t) ?? ''), 0, $massimo);
}

function pulisci_testo($testo, int $massimo): string
{
    $t = is_scalar($testo) ? str_replace("\r\n", "\n", (string) $testo) : '';
    if (!mb_check_encoding($t, 'UTF-8')) {
        return '';
    }
    return mb_substr(trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u', '', $t) ?? ''), 0, $massimo);
}

function data_italiana(string $data, bool $ora = false): string
{
    $mesi = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    $t = strtotime($data);
    return date('j', $t) . ' ' . $mesi[(int) date('n', $t)] . (date('Y', $t) !== date('Y') ? ' ' . date('Y', $t) : '') . ($ora ? ' alle ' . date('H:i', $t) : '');
}

// L'indirizzo del sito, per i link nelle email del pannello
function indirizzo_sito(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $casa = (string) ($_SERVER['HTTP_HOST'] ?? '');
    // Un nome falso nella richiesta non deve finire nei link delle email: valgono solo questi
    if (preg_match('/^(?:localhost|127\.0\.0\.1)(?::\d+)?$/', $casa) || preg_match('/^(?:[a-z0-9-]+\.)?keyidea\.it$/i', $casa)) {
        return ($https ? 'https://' : 'http://') . $casa . rtrim(str_replace('\\', '/', dirname(preg_replace('#/pannello/api\.php$#', '/api.php', $_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
    }
    return 'https://www.keyidea.it/';
}
