<?php
/* Dà ai moduli il gettone antispam (vedi lib/persona.php) e, con ?orari, i posti liberi per il primo incontro. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
if (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    http_response_code(403);
    exit('{}');
}
require __DIR__ . '/lib/persona.php';
try {
    if (!isset($_GET['orari'])) {
        echo json_encode(nuovo_gettone());
        exit;
    }
    foreach (['base', 'email', 'incontri'] as $f) {
        require __DIR__ . "/lib/pannello/$f.php";
    }
    $attivo = db() && impostazione('tabelle') && orari()['attivo'];
    echo json_encode(['attivo' => (bool) $attivo, 'durata' => $attivo ? orari()['durata'] : 0, 'automatica' => $attivo && orari()['automatica'], 'giorni' => $attivo ? (posti_liberi() ?: new stdClass()) : new stdClass()]);
} catch (Throwable $e) {
    error_log('Keyidea: sfida.php, ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
    if (isset($_GET['orari'])) {
        exit('{"attivo":false,"giorni":{}}');
    }
    http_response_code(500);
    echo '{}';
}
