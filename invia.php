<?php
/*
 * Moduli di Keyidea: richiesta di preventivo e prenotazione del primo incontro. PHP 8.4 e 8.5, senza librerie esterne.
 * Ogni richiesta si salva nel pannello e parte per email. Se una delle due strade non funziona basta l'altra: chi scrive vede un errore solo se falliscono tutte e due.
 * Il server deve poter spedire posta per keyidea.it (SPF e DKIM attivi).
 */
declare(strict_types=1);

require __DIR__ . '/lib/persona.php';
foreach (['base', 'email', 'richieste', 'incontri', 'conteggi'] as $f) {
    require __DIR__ . "/lib/pannello/$f.php";
}

const INVII_PER_ORA = 5;
const SERVIZI = ['Immagine coordinata', 'Sito internet', 'Catalogo prodotti', 'Strategia', 'Pubblicità', 'App', 'Web marketing', 'Video e 3D', 'Stampa', 'Altro'];
const ORIGINI = ['Google o altro motore', 'Me ne ha parlato qualcuno', 'Social', 'Un assistente AI', 'Ti conosco già', 'Altro'];

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function pagina(string $titolo, string $corpo): never
{
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    echo '<!DOCTYPE html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc($titolo) . ' | Keyidea</title><style>'
        . 'body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F8F5FF;color:#1E1E2F;font:18px/1.6 Inter,"Segoe UI",Arial,sans-serif}main{box-sizing:border-box;width:min(560px,92vw);margin:24px 0;background:#fff;border-radius:28px;padding:40px clamp(24px,7vw,48px)}h1{font:600 32px/1.15 Manrope,"Segoe UI",Arial,sans-serif;letter-spacing:-.03em;color:#2D0A5E;margin:28px 0 12px}label{display:block;font-weight:600;margin:20px 0 8px}input[type=text]{box-sizing:border-box;width:100%;font:inherit;padding:14px 18px;border:1.5px solid #7d6b99;border-radius:16px}button{font:700 17px Manrope,"Segoe UI",Arial,sans-serif;color:#fff;background:linear-gradient(95deg,#D4008F,#7A00FF);border:0;border-radius:99px;padding:17px 32px;margin:22px 0 6px;cursor:pointer}a{color:#6a0fc0}:focus-visible{outline:3px solid #7A00FF;outline-offset:3px}.t{position:absolute;left:-9999px}'
        . '</style></head><body><main><img src="img/keyidea-logo-senza-payoff.svg" alt="Keyidea" width="180">' . $corpo . '</main></body></html>';
    exit;
}

function rispondi(int $stato, bool $ok, string $errore = '', array $altro = []): never
{
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code($stato);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'errore' => $errore] + $altro, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($ok) {
        header('Location: grazie.html', true, 303);
        exit;
    }
    http_response_code($stato);
    pagina('Richiesta non inviata', '<h1>La richiesta non è partita.</h1><p>' . esc($errore) . '</p><p>Torna indietro con il browser: quello che hai scritto è ancora lì. Oppure chiama il <a href="tel:+393473381286">347 338 1286</a>.</p>');
}

// Senza JavaScript: una domanda semplice al posto del calcolo. Quello che è già stato scritto passa di pagina in pagina.
function domanda(string $errore = ''): never
{
    $g = nuovo_gettone()['gettone'];
    $campi = '';
    foreach ($_POST as $k => $v) {
        if (in_array($k, ['gettone', 'prova', 'risposta'], true) || !preg_match('/^[a-z_]{1,20}$/', (string) $k)) {
            continue;
        }
        foreach (is_array($v) ? array_filter($v, is_string(...)) : [$v] as $x) {
            $campi .= '<input type="hidden" name="' . esc($k . (is_array($v) ? '[]' : '')) . '" value="' . esc(mb_substr((string) $x, 0, 5000)) . '">';
        }
    }
    pagina('Un ultimo passaggio', '<h1>Un ultimo passaggio.</h1><p>Serve a fermare i messaggi automatici.</p><form method="post" action="invia.php">' . $campi . '<input type="hidden" name="gettone" value="' . esc($g) . '">'
        . '<label for="r">Scrivi la parola «' . parola($g) . '»</label><input type="text" id="r" name="risposta" autocomplete="off" autocapitalize="none" required autofocus' . ($errore !== '' ? ' aria-invalid="true" aria-describedby="e"' : '') . '>' . ($errore !== '' ? '<p id="e" role="alert">' . esc($errore) . '</p>' : '') . '<button>Manda la richiesta</button></form>');
}

function parola(string $gettone): string
{
    $p = ['chiave', 'colore', 'matita', 'finestra', 'giardino', 'lampada', 'montagna', 'quaderno'];
    return $p[hexdec(substr(codice('parola|' . $gettone), 0, 4)) % count($p)];
}

function campo(string $nome, int $massimo, bool $righe = false): string
{
    return $righe ? pulisci_testo($_POST[$nome] ?? '', $massimo) : pulisci_riga($_POST[$nome] ?? '', $massimo);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rispondi(405, false, 'Apri il modulo dalla pagina Contatti.');
}
if (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    rispondi(403, false, 'Richiesta non valida.');
}
// Campo invisibile compilato: è un programma. Rispondiamo come se fosse andato tutto bene, così non riprova
if (campo('sito_web', 200) !== '') {
    rispondi(200, true);
}

$incontro = campo('modulo', 12) === 'incontro';
$servizi = $_POST['servizi'] ?? [];
$r = [
    'modulo' => $incontro ? 'incontro' : 'preventivo', 'nome' => campo('nome', 100), 'azienda' => campo('azienda', 150), 'email' => mb_strtolower(campo('email', 254)), 'telefono' => campo('telefono', 40),
    'servizi' => implode(', ', is_array($servizi) ? array_values(array_intersect(SERVIZI, array_filter($servizi, is_string(...)))) : []),
    'origine' => in_array(campo('origine', 60), ORIGINI, true) ? campo('origine', 60) : '', 'messaggio' => campo('messaggio', 5000, true), 'arrivata' => adesso(),
];
if ($r['nome'] === '' || (!$incontro && $r['messaggio'] === '')) {
    rispondi(422, false, $incontro ? 'Scrivi il tuo nome.' : 'Scrivi il tuo nome e due righe sul progetto.');
}
if (filter_var($r['email'], FILTER_VALIDATE_EMAIL) === false) {
    rispondi(422, false, 'Controlla l’indirizzo email.');
}
if (campo('privacy', 5) !== 'si') {
    rispondi(422, false, 'Conferma di aver letto l’informativa sulla privacy.');
}
$i = null;
if ($incontro) {
    $i = ['id' => 0, 'giorno' => campo('giorno', 10), 'ora' => campo('ora', 5), 'modo' => campo('modo', 10), 'dove' => campo('dove', 200), 'durata' => 60];
    if (!preg_match('/^\d{4}-\d\d-\d\d$/', $i['giorno']) || !preg_match('/^\d\d:\d\d$/', $i['ora']) || !isset(MODI[$i['modo']])) {
        rispondi(422, false, 'Scegli giorno, ora e come preferisci incontrarmi.');
    }
    if ($i['modo'] === 'telefono' && preg_match_all('/\d/', $r['telefono']) < 6) {
        rispondi(422, false, 'Per sentirci al telefono serve il tuo numero.');
    }
    if ($i['modo'] === 'cliente' && $i['dove'] === '') {
        rispondi(422, false, 'Scrivi dove ci vediamo: indirizzo e città.');
    }
    if ($i['modo'] !== 'cliente') {
        $i['dove'] = '';
    }
}

/* ---------- È una persona? ---------- */
$gettone = campo('gettone', 200);
if ($gettone === '') {
    str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') ? rispondi(409, false, '', ['rinnova' => true]) : domanda();
}
if (campo('risposta', 40) !== '') {
    // La parola vale come il calcolo: del gettone si controllano firma e scadenza
    if (!preg_match('/^(\d{10})\.([0-9a-f]{32})\.([0-9a-f]{64})$/', $gettone, $m) || !hash_equals(codice("gettone|$m[1]|$m[2]"), $m[3]) || time() - (int) $m[1] > GETTONE_DURATA) {
        domanda('Il tempo è scaduto: scrivi la parola nuova.');
    }
    if (mb_strtolower(trim(campo('risposta', 40), " «».\"'")) !== parola($gettone)) {
        domanda('La parola non è quella giusta.');
    }
} else {
    $esito = controlla_gettone($gettone, campo('prova', 15));
    if ($esito !== '') {
        str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') ? rispondi(409, false, '', ['rinnova' => true]) : domanda();
    }
}
$database = false;
try {
    $database = db() !== null && (bool) impostazione('tabelle');
    if ($database) {
        tabelle_pronte();
    }
} catch (Throwable $e) {
    $database = false;
}
if (!usa_gettone($gettone)) {
    // Stesso invio, seconda volta: se la richiesta c'è già, la risposta di prima si era solo persa per strada
    if ($database && numero_db('SELECT COUNT(*) FROM {richieste} WHERE gettone = ?', [hash('sha256', $gettone)])) {
        rispondi(200, true);
    }
    rispondi(409, false, 'Questa richiesta è già partita. Se vuoi mandarne un’altra, ricarica la pagina.', ['rinnova' => true]);
}
if (!sotto_il_tetto('invio', indirizzo_visitatore(), INVII_PER_ORA, 3600) || !sotto_il_tetto('invio', 'tutti', 60, 3600)) {
    libera_gettone($gettone);
    rispondi(429, false, 'Sono arrivate troppe richieste in poco tempo. Riprova tra un’ora, oppure chiama il 347 338 1286.');
}

/* ---------- Salvare ---------- */
$id = 0;
$automatica = false;
if ($incontro && !$database) {
    libera_gettone($gettone);
    rispondi(503, false, 'In questo momento non riesco a prenotare. Chiama il 347 338 1286, oppure scrivi dalla pagina Contatti.');
}
if ($database) {
    try {
        db()->beginTransaction();
        $id = salva_richiesta($r, $gettone);
        if ($incontro) {
            if (!prendi_posto($id, $i['giorno'], $i['ora'], $i['modo'], $i['dove'])) {
                db()->rollBack();
                libera_gettone($gettone);
                rispondi(409, false, 'Quell’orario non è più libero. Scegline un altro.', ['orari' => true]);
            }
            $i = ['id' => ultimo_id(), 'durata' => orari()['durata']] + $i;
            $automatica = (bool) orari()['automatica'];
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('Keyidea: richiesta non salvata, ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . ' (' . $e->getCode() . ')');
        $id = 0;
        if ($incontro) {
            libera_gettone($gettone);
            rispondi(503, false, 'In questo momento non riesco a prenotare. Chiama il 347 338 1286, oppure scrivi dalla pagina Contatti.');
        }
    }
}

/* ---------- Spedire ---------- */
$avvisata = spedisci(email_studio($r, $i, $id));
if (!$avvisata && !$id) {
    libera_gettone($gettone);
    rispondi(500, false, 'La richiesta non è partita. Riprova tra poco, oppure scrivi a info@keyidea.it.');
}
$confermata = false;
try {
    // Non più di tre conferme al giorno allo stesso indirizzo: il modulo non deve servire a disturbare qualcuno
    if ((!$database || impostazione('conferma', true)) && sotto_il_tetto('conferma', $r['email'], 3, 86400)) {
        $confermata = spedisci($automatica ? email_incontro($r, $i, 'confermato', '', false, 'David Felci') : email_conferma($r, $i));
    }
    if ($id) {
        chiedi('UPDATE {richieste} SET avvisata = ?, confermata = ? WHERE id = ?', [(int) $avvisata, (int) $confermata, $id]);
        if ($automatica) {
            chiedi("UPDATE {incontri} SET stato = 'confermato' WHERE id = ?", [$i['id']]);
            scrivi_diario($id, 'incontro', detto_incontro($i), 'confermato in automatico');
        }
        conta_invio($r['modulo'], $r['origine']);
    }
} catch (Throwable $e) {
    error_log('Keyidea: dopo l\'invio, ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
}
rispondi(200, true, '', ['confermata' => $confermata, 'fissato' => $automatica]);
