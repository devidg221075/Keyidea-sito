<?php
/*
 * Pannello Keyidea: controlla che il server abbia tutto, poi passa la richiesta a cuore.php.
 * Questo file resta scritto in modo semplice apposta: deve funzionare anche con un PHP molto vecchio, per poter dire che cosa manca.
 */
$manca = array();
if (PHP_VERSION_ID < 70400) {
    $manca[] = 'una versione di PHP più recente (adesso c\'è la ' . PHP_VERSION . ', serve almeno la 7.4, meglio la 8.5)';
}
foreach (array('pdo_mysql', 'mbstring', 'openssl', 'json') as $e) {
    if (!extension_loaded($e)) {
        $manca[] = 'l\'estensione PHP «' . $e . '»';
    }
}
if ($manca) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    http_response_code(503);
    echo '{"errore":"Al server manca ' . str_replace(array('\\', '"'), '', implode(' e ', $manca)) . '. Si cambia dal pannello del server, nelle impostazioni PHP di questo dominio. Poi ricarica la pagina."}';
    exit;
}
define('SPORTELLO', 1);
require __DIR__ . '/cuore.php';
