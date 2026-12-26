<?php
/*
 * Modulo contatti di Keyidea. Funziona con PHP 8.4 e 8.5, senza librerie esterne.
 * Prima di andare online: il server deve poter spedire posta per keyidea.it (SPF e DKIM attivi).
 */
declare(strict_types=1);

const DESTINATARIO = 'info@keyidea.it';
const MITTENTE     = 'info@keyidea.it';
const INVII_PER_ORA = 5;
const SERVIZI = ['Immagine coordinata', 'Sito internet', 'Catalogo prodotti', 'Strategia', 'Pubblicità', 'App', 'Web marketing', 'Video e 3D', 'Stampa', 'Altro'];

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function rispondi(int $stato, bool $ok, string $errore = ''): never
{
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code($stato);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'errore' => $errore], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($ok) {
        header('Location: grazie.html', true, 303);
        exit;
    }
    http_response_code($stato);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="it"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Messaggio non inviato</title><p>'
        . htmlspecialchars($errore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p><p><a href="contatti.html#preventivo">Torna al modulo</a></p></html>';
    exit;
}

/** Testo di un campo, senza caratteri di controllo e con lunghezza limitata. */
function campo(string $nome, int $massimo, bool $righe = false): string
{
    $v = $_POST[$nome] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace($righe ? '/[^\P{C}\n]/u' : '/\p{C}+/u', $righe ? '' : ' ', $v) ?? '';
    return trim(mb_substr($v, 0, $massimo));
}

/** Al massimo pochi invii all'ora da ogni indirizzo. L'indirizzo resta solo in forma cifrata. */
function troppi_invii(): bool
{
    $cartella = sys_get_temp_dir() . '/keyidea-modulo';
    if (!is_dir($cartella) && !@mkdir($cartella, 0700, true) && !is_dir($cartella)) {
        return false;
    }
    $chiave = $cartella . '/sale';
    if (!is_file($chiave)) {
        @file_put_contents($chiave, bin2hex(random_bytes(32)), LOCK_EX);
        @chmod($chiave, 0600);
    }
    $ora = time();
    foreach (glob($cartella . '/i-*') ?: [] as $vecchio) {
        if ((int) @filemtime($vecchio) < $ora - 3600) {
            @unlink($vecchio);
        }
    }
    $f = @fopen($cartella . '/i-' . hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', (string) @file_get_contents($chiave)), 'c+');
    if ($f === false) {
        return false;
    }
    flock($f, LOCK_EX);
    $invii = array_filter(array_map(intval(...), explode("\n", (string) stream_get_contents($f))), fn (int $t): bool => $t > $ora - 3600);
    $troppi = count($invii) >= INVII_PER_ORA;
    if (!$troppi) {
        $invii[] = $ora;
    }
    ftruncate($f, 0);
    rewind($f);
    fwrite($f, implode("\n", $invii));
    fclose($f);
    return $troppi;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rispondi(405, false, 'Apri il modulo dalla pagina Contatti.');
}

// Richieste partite da altri siti
if (in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['cross-site'], true)) {
    rispondi(403, false, 'Richiesta non valida.');
}

// Messaggi automatici: campo invisibile compilato, oppure modulo spedito in meno di tre secondi.
// Rispondiamo come se fosse andato tutto bene, così il programma non riprova.
$apertura = campo('t0', 20);
if (campo('sito_web', 200) !== '' || (ctype_digit($apertura) && microtime(true) * 1000 - (float) $apertura < 3000 && microtime(true) * 1000 >= (float) $apertura)) {
    rispondi(200, true);
}

$nome      = campo('nome', 100);
$azienda   = campo('azienda', 150);
$email     = campo('email', 254);
$telefono  = campo('telefono', 40);
$messaggio = campo('messaggio', 5000, true);

if ($nome === '' || $messaggio === '') {
    rispondi(422, false, 'Scrivi il tuo nome e due righe sul progetto.');
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    rispondi(422, false, 'Controlla l’indirizzo email.');
}
if (campo('privacy', 5) !== 'si') {
    rispondi(422, false, 'Conferma di aver letto l’informativa sulla privacy.');
}
if (troppi_invii()) {
    rispondi(429, false, 'Hai già inviato diversi messaggi. Riprova tra un’ora, oppure chiamaci.');
}

$scelti = $_POST['servizi'] ?? [];
$scelti = is_array($scelti) ? array_values(array_intersect(SERVIZI, array_filter($scelti, is_string(...)))) : [];

$testo = "Nuova richiesta dal sito\n\n"
    . "Nome: $nome\n"
    . ($azienda !== '' ? "Azienda: $azienda\n" : '')
    . "Email: $email\n"
    . ($telefono !== '' ? "Telefono: $telefono\n" : '')
    . ($scelti ? 'Servizi: ' . implode(', ', $scelti) . "\n" : '')
    . "\n$messaggio\n";

$inviato = mail(
    DESTINATARIO,
    mb_encode_mimeheader("Richiesta dal sito: $nome", 'UTF-8', 'B', "\r\n"),
    chunk_split(base64_encode($testo), 76, "\r\n"),
    [
        'From'                      => 'Sito Keyidea <' . MITTENTE . '>',
        'Reply-To'                  => $email,
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64',
    ],
    '-f' . MITTENTE
);

if (!$inviato) {
    error_log('Modulo contatti: invio non riuscito');
    rispondi(500, false, 'Il messaggio non è partito. Riprova, oppure scrivici a info@keyidea.it.');
}
rispondi(200, true);
