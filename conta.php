<?php
/*
 * Conta le visite per il pannello: senza cookie, senza indirizzi IP, solo totali del giorno (vedi lib/pannello/conteggi.php e l'informativa privacy).
 * Lo chiama js/conta.js. Risponde sempre subito e sempre vuoto: se qualcosa non va, chi visita non se ne accorge.
 */
declare(strict_types=1);
http_response_code(204);
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin' || !is_file(__DIR__ . '/lib/dati.php')
    || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1' || ($_SERVER['HTTP_DNT'] ?? '') === '1') {
    exit;
}
$d = json_decode((string) file_get_contents('php://input', false, null, 0, 2000), true);
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if (!is_array($d)) {
    exit;
}
try {
    require __DIR__ . '/lib/persona.php';
    foreach (['base', 'conteggi', 'email', 'richieste', 'incontri', 'lavori', 'privacy'] as $f) {
        require __DIR__ . "/lib/pannello/$f.php";
    }
    cartella_codici();   // i codici antispam più vecchi di un giorno si cancellano anche se nessuno usa i moduli
    if (db() && impostazione('tabelle')) {
        conta($d, __DIR__);
        lavori_del_giorno();
    }
} catch (Throwable $e) {
    error_log('Keyidea: visita non contata (' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . ').');
}
