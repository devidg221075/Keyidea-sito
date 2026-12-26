<?php
/*
 * Controllo antispam dei moduli, al posto di un captcha: niente servizi di altri, niente cookie e niente da fare per chi scrive.
 *
 * 1. Quando qualcuno comincia a compilare, la pagina chiede un gettone firmato dal server (vale due ore e una volta sola).
 * 2. Il browser fa un piccolo calcolo, meno di un secondo, che un programma automatico di solito non sa fare.
 * 3. Il server controlla firma, scadenza, tempo passato e calcolo, e mette un tetto agli invii.
 * Senza JavaScript il modulo funziona lo stesso: invia.php fa una domanda semplice.
 *
 * Sul server restano solo codici che non si possono leggere (niente indirizzi in chiaro), per un giorno al massimo.
 */

// Tre funzioni che PHP ha solo dalla versione 8: così il sito gira anche con la 7.4
if (!function_exists('str_contains')) {
    function str_contains(string $testo, string $pezzo): bool
    {
        return $pezzo === '' || strpos($testo, $pezzo) !== false;
    }
    function str_starts_with(string $testo, string $pezzo): bool
    {
        return strncmp($testo, $pezzo, strlen($pezzo)) === 0;
    }
    function str_ends_with(string $testo, string $pezzo): bool
    {
        return $pezzo === '' || substr($testo, -strlen($pezzo)) === $pezzo;
    }
}

const GETTONE_DURATA = 7200;   // secondi: dopo due ore la pagina ne chiede uno nuovo da sola
const GETTONE_MINIMO = 3;      // secondi: nessuno compila un modulo più in fretta di così
const GETTONE_CALCOLO = 16;    // difficoltà del calcolo (numero di zeri iniziali in binario)

// Chiave per firmare: nasce da sola al primo uso, in lib/segreto.php (o nella cartella temporanea, se lib non si può scrivere)
function segreto(): string
{
    static $chiave = '';
    if ($chiave !== '') {
        return $chiave;
    }
    foreach ([__DIR__ . '/segreto.php', sys_get_temp_dir() . '/keyidea-segreto-' . md5(__DIR__) . '.php'] as $file) {
        if (!is_file($file)) {
            $provvisorio = $file . '.' . bin2hex(random_bytes(4));
            if (@file_put_contents($provvisorio, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n") !== false) {
                @chmod($provvisorio, 0600);
                @link($provvisorio, $file) || is_file($file) || @copy($provvisorio, $file);   // se arrivano in due, vale il primo
                @unlink($provvisorio);
            }
        }
        $k = is_file($file) ? (include $file) : '';
        if (is_string($k) && strlen($k) >= 32) {
            return $chiave = $k;
        }
    }
    throw new RuntimeException('non riesco a creare lib/segreto.php');
}

function codice(string $testo): string
{
    return hash_hmac('sha256', $testo, segreto());
}

// Cartella per i codici di un giorno; '' se il server non lascia scrivere.
function cartella_codici(): string
{
    $c = sys_get_temp_dir() . '/keyidea-moduli-' . substr(codice('cartella'), 0, 16);
    if (!is_dir($c) && !@mkdir($c, 0700)) {
        return '';
    }
    // I codici più vecchi di un giorno si cancellano ogni volta che qualcuno usa un modulo: lo promette la pagina privacy
    static $pulita = false;
    if (!$pulita) {
        $pulita = true;
        foreach (glob($c . '/*') ?: [] as $f) {
            if (@filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }
    return is_writable($c) ? $c : '';
}

function nuovo_gettone(): array
{
    cartella_codici();
    $n = bin2hex(random_bytes(16));
    $t = time();
    return ['gettone' => "$t.$n." . codice("gettone|$t|$n"), 'n' => $n, 'bit' => GETTONE_CALCOLO];
}

// '' se va bene, altrimenti 'scaduto' (la pagina ne chiede un altro e riprova) o 'sbagliato'.
function controlla_gettone(string $gettone, string $prova): string
{
    if (!preg_match('/^(\d{10})\.([0-9a-f]{32})\.([0-9a-f]{64})$/', $gettone, $m) || !preg_match('/^\d{1,12}$/', $prova)) {
        return 'sbagliato';
    }
    if (!hash_equals(codice("gettone|$m[1]|$m[2]"), $m[3])) {
        return 'scaduto'; // anche quando la chiave è cambiata
    }
    $eta = time() - (int) $m[1];
    if ($eta > GETTONE_DURATA) {
        return 'scaduto';
    }
    if ($eta < GETTONE_MINIMO) {
        return 'sbagliato';
    }
    $h = hash('sha256', $m[2] . ':' . $prova, true);
    for ($i = 0; $i < GETTONE_CALCOLO; $i++) {
        if ((ord($h[$i >> 3]) >> (7 - ($i & 7))) & 1) {
            return 'sbagliato';
        }
    }
    return '';
}

// Un gettone vale una volta sola: la seconda risponde false.
function usa_gettone(string $gettone): bool
{
    $c = cartella_codici();
    if ($c === '') {
        return true;
    }
    $f = @fopen($c . '/g-' . codice($gettone), 'x');
    if (!$f) {
        return false;
    }
    fclose($f);
    return true;
}

function libera_gettone(string $gettone): void
{
    $c = cartella_codici();
    if ($c !== '') {
        @unlink($c . '/g-' . codice($gettone));
    }
}

// Tetto agli invii: vero se per $chi ci sono ancora posti ($quanti ogni $secondi), e ne occupa uno.
function sotto_il_tetto(string $tipo, string $chi, int $quanti, int $secondi): bool
{
    $c = cartella_codici();
    if ($c === '' || $chi === '') {
        return true;
    }
    $f = @fopen($c . '/t-' . codice("$tipo|$chi"), 'c+');
    if (!$f) {
        return true;
    }
    flock($f, LOCK_EX);
    $ora = time();
    $volte = array_filter(explode(' ', (string) stream_get_contents($f)), function ($t) use ($ora, $secondi) {
        return (int) $t > $ora - $secondi;
    });
    $ok = count($volte) < $quanti;
    if ($ok) {
        $volte[] = $ora;
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, implode(' ', $volte));
    }
    fclose($f);
    return $ok;
}

// Indirizzo di chi scrive, solo per il tetto. Vuoto se il server vede solo il proprio filtro (niente tetto per indirizzo).
function indirizzo_visitatore(): string
{
    $pubblico = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!filter_var($ip, FILTER_VALIDATE_IP, $pubblico) || $ip === ($_SERVER['SERVER_ADDR'] ?? '')) {
        $lista = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        $ip = trim(end($lista));
        if (!filter_var($ip, FILTER_VALIDATE_IP, $pubblico)) {
            return '';
        }
    }
    // In IPv6 una linea sola ha moltissimi indirizzi: conta la rete
    return strpos($ip, ':') !== false ? bin2hex(substr((string) inet_pton($ip), 0, 8)) : $ip;
}
