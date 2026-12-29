<?php
/*
 * Pannello Keyidea: lo sportello unico. Le pagine del pannello chiedono qui, con ?f=nome, e ricevono JSON.
 * Senza accesso rispondono solo le voci di PORTA. Ogni modifica vuole il gettone della sessione (X-Gettone) e arriva solo da questo sito.
 */
declare(strict_types=1);

if (!defined('SPORTELLO')) {   // si passa sempre da api.php
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/lib/persona.php';
foreach (['base', 'accessi', 'email', 'richieste', 'incontri', 'conteggi', 'lavori', 'privacy', 'google'] as $f) {
    require dirname(__DIR__) . "/lib/pannello/$f.php";
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');

function esito(array $dati, int $stato = 200): void
{
    http_response_code($stato);
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}

function megabyte(string $v): int
{
    $n = (int) $v;
    $u = strtoupper(substr(trim($v), -1));
    return $n * ($u === 'G' ? 1073741824 : ($u === 'M' ? 1048576 : ($u === 'K' ? 1024 : 1)));
}

// Corpo della richiesta: JSON, oppure un modulo con allegati
function corpo(): array
{
    $tipo = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($tipo, 'application/json') === 0) {
        $j = json_decode((string) file_get_contents('php://input', false, null, 0, 2000000), true);
        return is_array($j) ? $j : [];
    }
    if (strpos($tipo, 'multipart/form-data') === 0) {
        if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new Avviso('Gli allegati sono troppo grandi per questo server.', 413);
        }
        return $_POST;
    }
    return [];
}

function periodo(array $d): array
{
    $buona = function ($x): bool { return is_string($x) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $x, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]); };
    $a = $buona($d['a'] ?? null) ? $d['a'] : date('Y-m-d');
    $da = $buona($d['dal'] ?? null) ? $d['dal'] : date('Y-m-d', strtotime($a . ' -29 days'));
    if ($da > $a || strtotime($a) - strtotime($da) > 800 * 86400) {
        throw new Avviso('Controlla le date.');
    }
    return [$da, $a];
}

function chi_sono(array $io): array
{
    return ['id' => (int) $io['id'], 'nome' => $io['nome'], 'email' => $io['email']];
}

$testo = fn ($v, int $n = 200): string => pulisci_riga($v ?? '', $n);
$password = fn ($v): string => is_string($v) ? $v : '';

// ---------- Prima di entrare ----------
$PORTA = [
    'stato' => function () {
        if (installazione_aperta()) {
            return ['passo' => 'installa', 'collegato' => (bool) db(), 'casella' => DESTINATARIO, 'php' => PHP_VERSION, 'mysql' => extension_loaded('pdo_mysql'), 'scrive' => is_writable(dirname(__DIR__) . '/lib')];
        }
        if (!db()) {
            throw new Avviso('Il database non risponde. Le richieste dal sito arrivano comunque per email. Riprova tra poco.', 503);
        }
        tabelle_pronte();
        $io = sessione();
        return $io ? ['passo' => 'dentro', 'io' => chi_sono($io), 'gettone' => $io['gettone']] : ['passo' => 'entra'];
    },
    'installa-codice' => function () {
        if (!installazione_aperta()) {
            throw new Avviso('Il pannello è già acceso.', 403);
        }
        return manda_codice_installazione();
    },
    'installa-controlla' => function (array $d) use ($testo) {
        if (!installazione_aperta()) {
            throw new Avviso('Il pannello è già acceso.', 403);
        }
        controlla_codice_installazione($testo($d['codice'] ?? '', 20));
        return ['ok' => true];
    },
    'installa' => function (array $d) use ($testo, $password) {
        if (!installazione_aperta()) {
            throw new Avviso('Il pannello è già acceso.', 403);
        }
        controlla_codice_installazione($testo($d['codice'] ?? '', 20));
        scrivi_configurazione(['server' => $testo($d['server'] ?? '') ?: 'localhost', 'nome' => $testo($d['nome'] ?? ''), 'utente' => $testo($d['utente'] ?? ''), 'password' => $password($d['password'] ?? null), 'prefisso' => 'kid_']);
        return ['ok' => true];
    },
    'primo' => function (array $d) use ($testo, $password) {
        if (!installazione_aperta() || !db()) {
            throw new Avviso('Il pannello è già acceso.', 403);
        }
        controlla_codice_installazione($testo($d['codice'] ?? '', 20));
        crea_tabelle();
        $o = primo_accesso($testo($d['nome'] ?? '', 80), $testo($d['email'] ?? '', 180), $password($d['password'] ?? null));
        @unlink(dirname(__DIR__) . '/lib/codice-di-attivazione.php');
        return $o;
    },
    'entra' => fn (array $d) => entra($testo($d['email'] ?? '', 180), $password($d['password'] ?? null)),
    'dimenticata' => function (array $d) use ($testo) {
        password_dimenticata($testo($d['email'] ?? '', 180));
        return ['ok' => true];
    },
    'password' => fn (array $d) => scegli_password($d['chiave'] ?? '', $password($d['password'] ?? null)),
];

// ---------- Leggere (GET) ----------
$LEGGI = [
    'io' => fn (array $d, array $io) => ['io' => chi_sono($io), 'gettone' => $io['gettone'], 'moduli' => MODULI, 'esiti' => ESITI, 'modi' => MODI,
        'allegati' => ['peso' => min(PESO_RISPOSTA, megabyte((string) ini_get('upload_max_filesize')), megabyte((string) ini_get('post_max_size')) - 100000), 'tipi' => array_keys(TIPI_ALLEGATO)], 'oggi' => date('Y-m-d'), 'giorni' => GIORNI_RISPOSTA, 'copia' => (bool) impostazione('copia', false)],
    'richieste' => fn (array $d) => ['card' => card_richieste()] + elenco_richieste($d),
    'richiesta' => fn (array $d) => dettaglio_richiesta((int) ($d['id'] ?? 0)) + ['pronte' => chiedi('SELECT id, titolo, testo FROM {pronte} ORDER BY usata DESC, titolo')->fetchAll()],
    'incontri' => fn () => elenco_incontri(),
    'pronte' => fn () => ['righe' => chiedi('SELECT id, titolo, testo, usata FROM {pronte} ORDER BY titolo')->fetchAll()],
    'statistiche' => fn (array $d) => ['richieste' => numeri_richieste(...periodo($d))] + statistiche(...periodo($d)),
    'google' => fn (array $d) => parole_google(...periodo($d)),
    'privacy' => fn () => quadro_privacy(),
    'impostazioni' => function (array $d, array $io) {
        $mie = chiedi("SELECT chiave, visto, agente FROM {accessi} WHERE utente = ? AND tipo = 'sessione' AND scade > ? ORDER BY visto DESC", [$io['id'], adesso()])->fetchAll();
        $chiave = google_chiave();
        return ['dispositivi' => array_map(fn ($s) => ['id' => substr($s['chiave'], 0, 16), 'visto' => $s['visto'], 'agente' => $s['agente'], 'questo' => $s['chiave'] === $io['sessione']], $mie),
            'chiusure' => chiusure(), 'orari' => orari(), 'copia' => (bool) impostazione('copia', false), 'conferma' => (bool) impostazione('conferma', true), 'promemoria' => (bool) impostazione('promemoria', true), 'mensile' => (bool) impostazione('mensile', true),
            'stile' => stile_email(), 'stili' => STILI_EMAIL, 'google' => $chiave ? ['sito' => impostazione('google_sito'), 'conto' => $chiave['client_email']] : null];
    },
];

// ---------- Cambiare (POST) ----------
$CAMBIA = [
    'esci' => function () {
        esci();
        return ['ok' => true];
    },
    'rispondi' => function (array $d, array $io) {
        rispondi_richiesta((int) ($d['id'] ?? 0), $io, $d);
        return dettaglio_richiesta((int) $d['id']);
    },
    'azione' => function (array $d) {
        cambia_stato((int) ($d['id'] ?? 0), (string) ($d['azione'] ?? ''), pulisci_testo($d['testo'] ?? '', 5000), (string) ($d['esito'] ?? ''));
        return dettaglio_richiesta((int) $d['id']);
    },
    'preventivo' => function (array $d) {
        salva_preventivo((int) ($d['id'] ?? 0), $d);
        return dettaglio_richiesta((int) $d['id']);
    },
    'aggiungi' => fn (array $d) => ['id' => richiesta_a_mano($d)],
    'elimina' => function (array $d) {
        elimina_richiesta((int) ($d['id'] ?? 0));
        return ['ok' => true];
    },
    'incontro' => function (array $d, array $io) {
        gestisci_incontro($d, $io);
        return elenco_incontri();
    },
    'orari' => function (array $d) {
        salva_orari($d);
        return elenco_incontri();
    },
    'pronta' => function (array $d) use ($testo) {
        $id = (int) ($d['id'] ?? 0);
        if (!empty($d['togli'])) {
            chiedi('DELETE FROM {pronte} WHERE id = ?', [$id]);
            return ['ok' => true];
        }
        $titolo = $testo($d['titolo'] ?? '', 120);
        $t = pulisci_testo($d['testo'] ?? '', 10000);
        if ($titolo === '' || $t === '') {
            throw new Avviso('Scrivi il titolo e il testo.');
        }
        if ($id) {
            chiedi('UPDATE {pronte} SET titolo = ?, testo = ? WHERE id = ?', [$titolo, $t, $id]);
        } else {
            chiedi('INSERT INTO {pronte} (titolo, testo) VALUES (?, ?)', [$titolo, $t]);
            $id = ultimo_id();
        }
        return ['id' => $id];
    },
    'profilo' => function (array $d, array $io) use ($testo, $password) {
        if (isset($d['nome'])) {
            $nome = $testo($d['nome'], 80);
            $email = mb_strtolower($testo($d['email'] ?? '', 180));
            if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Avviso('Controlla nome ed email.');
            }
            if ($email !== $io['email'] && !password_verify($password($d['vecchia'] ?? null), $io['password'])) {
                throw new Avviso('Per cambiare email serve la password di adesso.');
            }
            chiedi('UPDATE {utenti} SET nome = ?, email = ? WHERE id = ?', [$nome, $email, $io['id']]);
        }
        if (isset($d['nuova'])) {
            $conto = hash('sha256', 'conto|' . $io['email']);
            frena($conto, 10, 15);
            if (!password_verify($password($d['vecchia'] ?? null), $io['password'])) {
                segna_tentativo($conto);
                throw new Avviso('La password di adesso non è giusta.');
            }
            controlla_password($password($d['nuova']));
            chiedi('UPDATE {utenti} SET password = ? WHERE id = ?', [password_hash($password($d['nuova']), PASSWORD_DEFAULT), $io['id']]);
            chiedi('DELETE FROM {accessi} WHERE utente = ? AND chiave <> ?', [$io['id'], $io['sessione']]);
        }
        return ['ok' => true];
    },
    'privacy' => fn (array $d) => salva_privacy($d),
    // Email e telefono viaggiano nel corpo, mai nell'indirizzo: così non finiscono nei registri del server
    'persona' => fn (array $d) => dati_persona($testo($d['chi'] ?? '', 254)),
    'persona-elimina' => fn (array $d) => elimina_persona($testo($d['chi'] ?? '', 254)),
    'dispositivo' => function (array $d, array $io) {
        if (preg_match('/^[0-9a-f]{16}$/', (string) ($d['id'] ?? ''))) {
            chiedi('DELETE FROM {accessi} WHERE utente = ? AND chiave LIKE ? AND chiave <> ?', [$io['id'], $d['id'] . '%', $io['sessione']]);
        }
        return ['ok' => true];
    },
    'impostazioni' => function (array $d) {
        foreach (['copia', 'conferma', 'promemoria', 'mensile'] as $k) {
            if (isset($d[$k])) {
                salva_impostazione($k, (bool) $d[$k]);
            }
        }
        if (isset(STILI_EMAIL[$d['stile'] ?? ''])) {
            salva_impostazione('stile_email', $d['stile']);
        }
        if (isset($d['chiusure']) && is_array($d['chiusure'])) {
            $o = [];
            foreach (array_slice($d['chiusure'], 0, 60) as $c) {
                $da = (string) ($c['da'] ?? '');
                $a = (string) ($c['a'] ?? $da);
                foreach ([$da, $a] as $g) {
                    if (!preg_match('/^(?:(\d{4})-)?(\d{2})-(\d{2})$/', $g, $m) || !checkdate((int) $m[2], (int) $m[3], $m[1] !== '' ? (int) $m[1] : 2028)) {
                        throw new Avviso('Controlla le date di chiusura.');
                    }
                }
                if (strlen($da) !== strlen($a) || $da > $a) {
                    throw new Avviso('Una chiusura finisce prima di cominciare: controlla le date.');
                }
                $o[] = ['da' => $da, 'a' => $a, 'nome' => pulisci_riga($c['nome'] ?? '', 80)];
            }
            usort($o, function ($x, $y) { return strcmp($x['da'], $y['da']); });
            salva_impostazione('chiusure', $o);
            ricalcola_scadenze();
        }
        return ['ok' => true, 'chiusure' => chiusure(true)];
    },
    'google' => function (array $d) {
        if (!empty($d['scollega'])) {
            chiedi('DELETE FROM {impostazioni} WHERE chiave LIKE ?', ['google\_%']);
            return ['ok' => true];
        }
        return google_collega(is_string($d['chiave'] ?? null) ? $d['chiave'] : '');
    },
];

try {
    $f = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
    $posta = $_SERVER['REQUEST_METHOD'] === 'POST';
    // Le richieste che partono da un altro sito non entrano
    $da = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    $origine = (string) parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
    $casa = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '') ?? '');
    if (($da !== '' && $da !== 'same-origin') || ($posta && $origine !== '' && strtolower($origine) !== $casa)) {
        throw new Avviso('Il pannello si usa solo dalle sue pagine.', 403);
    }
    if (isset($PORTA[$f])) {
        if ($f !== 'stato' && !$posta) {
            throw new Avviso('Richiesta non valida.', 405);
        }
        esito($PORTA[$f]($posta ? corpo() : []));
        exit;
    }
    $io = db() ? sessione() : null;
    if (!db()) {
        throw new Avviso('Il database non risponde. Riprova tra poco.', 503);
    }
    if (!$io) {
        throw new Avviso('Rifai l\'accesso.', 401, ['ricomincia' => true]);
    }
    if ($posta) {
        if (!isset($CAMBIA[$f])) {
            throw new Avviso('Richiesta non valida.', 404);
        }
        if (!hash_equals($io['gettone'], (string) ($_SERVER['HTTP_X_GETTONE'] ?? ''))) {
            throw new Avviso('La pagina è rimasta aperta a lungo: ricaricala.', 403, ['ricarica' => true]);
        }
        $d = corpo();
        $e = $CAMBIA[$f]($d, $io);
        // Che cosa è cambiato, senza dati di clienti. Il resto della cronologia lo scrivono le funzioni di lib/pannello/privacy.php
        $fatto = match (true) {
            $f === 'elimina' => 'Eliminata una richiesta',
            $f === 'azione' && ($d['azione'] ?? '') === 'spam' => 'Una richiesta segnata come spam',
            $f === 'persona' && $e['righe'] => 'Cercati i dati di una persona',
            $f === 'orari' => 'Cambiati gli orari degli incontri',
            $f === 'pronta' => empty($d['togli']) ? 'Salvata una risposta pronta' : 'Eliminata una risposta pronta',
            $f === 'profilo' => isset($d['nuova']) ? 'Cambiata la password' : 'Cambiati nome o email di accesso',
            $f === 'dispositivo' => 'Scollegato un dispositivo',
            $f === 'google' => empty($d['scollega']) ? 'Collegato Google Search Console' : 'Scollegato Google Search Console',
            $f === 'impostazioni' => isset($d['chiusure']) ? 'Cambiati i giorni di chiusura' : (isset($d['stile']) ? 'Cambiato lo stile delle email' : 'Cambiate le email automatiche'),
            default => '',
        };
        if ($fatto !== '') {
            segna_modifica($fatto);
        }
        esito($e);
    } elseif ($f === 'prova-email') {
        // Anteprima dell'email scelta, dentro Impostazioni. Nessuno script può partire da lì
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; frame-ancestors 'self'; sandbox allow-popups");
        header('X-Frame-Options: SAMEORIGIN');
        $stile = (string) ($_GET['stile'] ?? '');
        echo email_di_prova((string) ($_GET['quale'] ?? ''), isset(STILI_EMAIL[$stile]) ? $stile : stile_email());
    } elseif (isset($LEGGI[$f])) {
        esito($LEGGI[$f]($_GET, $io));
        if ($f === 'richieste') {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            lavori_del_giorno();
        }
    } else {
        throw new Avviso('Richiesta non valida.', 404);
    }
} catch (Avviso $e) {
    esito(['errore' => $e->getMessage()] + $e->dati, $e->stato);
} catch (Throwable $e) {
    error_log('Pannello Keyidea: ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . ' – ' . $e->getMessage());
    esito(['errore' => 'Qualcosa non ha funzionato. Riprova; se succede ancora, dillo a chi segue il sito.'], 500);
}
