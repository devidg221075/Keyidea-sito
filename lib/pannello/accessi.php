<?php
/*
 * Pannello Keyidea: chi può entrare. Un solo accesso, con email e password.
 * Nel database ci sono solo impronte: né la password né la chiave della sessione si possono leggere.
 */

const COOKIE_SESSIONE = 'keyidea_pannello';
const COOKIE_NOTO = 'keyidea_dispositivo';
const SESSIONE_ORE = 12;          // senza usarlo per 12 ore si esce da soli
const NOTO_GIORNI = 180;          // da un dispositivo già usato non parte l'email di avviso
const PASSWORD_MINIMA = 10;

/* ---------- Freno ai tentativi ---------- */

function chi_prova(string $cosa): string
{
    $ip = function_exists('indirizzo_visitatore') ? indirizzo_visitatore() : ($_SERVER['REMOTE_ADDR'] ?? '');
    return hash('sha256', $cosa . '|' . $ip);
}

function frena(string $chi, int $quanti, int $minuti): void
{
    chiedi('DELETE FROM {tentativi} WHERE quando < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    if (numero_db('SELECT COUNT(*) FROM {tentativi} WHERE chi = ? AND quando > ?', [$chi, date('Y-m-d H:i:s', time() - $minuti * 60)]) >= $quanti) {
        throw new Avviso("Troppi tentativi. Riprova tra $minuti minuti.", 429);
    }
}

function segna_tentativo(string $chi): void
{
    chiedi('INSERT INTO {tentativi} (chi, quando) VALUES (?, ?)', [$chi, adesso()]);
}

/* ---------- Chiavi: sessione, dispositivo fidato, invito, password nuova, attesa del codice ---------- */

function nuova_chiave(int $utente, string $tipo, int $secondi): string
{
    $chiave = bin2hex(random_bytes(32));
    $agente = nome_dispositivo($_SERVER['HTTP_USER_AGENT'] ?? '');
    chiedi('DELETE FROM {accessi} WHERE scade < ?', [adesso()]);
    chiedi('INSERT INTO {accessi} (chiave, utente, tipo, creato, visto, scade, agente) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [hash('sha256', $chiave), $utente, $tipo, adesso(), adesso(), date('Y-m-d H:i:s', time() + $secondi), $agente]);
    return $chiave;
}

function leggi_chiave($chiave, string $tipo): ?array
{
    if (!is_string($chiave) || !preg_match('/^[0-9a-f]{64}$/', $chiave)) {
        return null;
    }
    $r = riga_db('SELECT * FROM {accessi} WHERE chiave = ? AND tipo = ? AND scade > ?', [hash('sha256', $chiave), $tipo, adesso()]);
    return $r;
}

function togli_chiave(string $chiave): void
{
    chiedi('DELETE FROM {accessi} WHERE chiave = ?', [hash('sha256', $chiave)]);
}

function nome_dispositivo(string $ua): string
{
    $sistema = preg_match('/iPhone|iPad/', $ua, $m) ? $m[0] : (strpos($ua, 'Android') !== false ? 'Android' : (strpos($ua, 'Windows') !== false ? 'Windows' : (strpos($ua, 'Mac OS X') !== false ? 'Mac' : (strpos($ua, 'Linux') !== false ? 'Linux' : 'Dispositivo'))));
    $browser = strpos($ua, 'Edg/') !== false ? 'Edge' : (strpos($ua, 'OPR/') !== false ? 'Opera' : (strpos($ua, 'Firefox/') !== false || strpos($ua, 'FxiOS') !== false ? 'Firefox' : (strpos($ua, 'Chrome/') !== false || strpos($ua, 'CriOS') !== false ? 'Chrome' : (strpos($ua, 'Safari/') !== false ? 'Safari' : ''))));
    return $sistema . ($browser !== '' ? ', ' . $browser : '');
}

/* ---------- Cookie ---------- */

function metti_cookie(string $nome, string $valore, int $scade): void
{
    $casa = (string) ($_SERVER['HTTP_HOST'] ?? '');
    setcookie($nome, $valore, [
        'expires' => $scade,
        'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pannello/api.php')), '/') . '/',
        'secure' => !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $casa),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

/* ---------- Entrare ---------- */

function utente_da_email(string $email): ?array
{
    return riga_db('SELECT * FROM {utenti} WHERE email = ?', [mb_strtolower(trim($email))]);
}

function controlla_password(string $p): void
{
    if (mb_strlen($p) < PASSWORD_MINIMA) {
        throw new Avviso('La password deve avere almeno ' . PASSWORD_MINIMA . ' caratteri.');
    }
    if (strlen($p) > 200) {
        throw new Avviso('La password è troppo lunga.');
    }
    if (preg_match('/^(.)\1+$/u', $p) || preg_match('/keyidea|password|12345678|qwerty/i', $p)) {
        throw new Avviso('Questa password è facile da indovinare: scegline un\'altra. Vanno bene anche tre o quattro parole a caso.');
    }
}

function entra(string $email, string $password): array
{
    $chi = chi_prova('entra');
    $conto = hash('sha256', 'conto|' . mb_strtolower(trim($email)));
    frena($chi, 10, 15);
    $u = utente_da_email($email);
    $noto = leggi_chiave($_COOKIE[COOKIE_NOTO] ?? '', 'noto');
    $conosciuto = $noto && $u && (int) $noto['utente'] === (int) $u['id'];
    if (!$conosciuto) {
        frena($conto, 10, 15);   // chi sbaglia apposta da fuori non chiude la porta a chi entra dal suo solito dispositivo
    }
    $esiste = $u && $u['password'] !== '';
    if (!$esiste) {
        password_hash($password, PASSWORD_DEFAULT);   // stesso tempo di un controllo vero: la risposta non dice se l'indirizzo esiste
    }
    if (!$esiste || !password_verify($password, $u['password'])) {
        segna_tentativo($chi);
        segna_tentativo($conto);
        throw new Avviso('Email o password non corrispondono.', 401);
    }
    if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
        chiedi('UPDATE {utenti} SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    if (!$conosciuto) {
        avviso_dispositivo_nuovo($u);
    }
    return apri_sessione($u);
}

// Al posto di un secondo codice: chi entra da un dispositivo mai visto fa partire un'email
function avviso_dispositivo_nuovo(array $u): void
{
    $dove = nome_dispositivo($_SERVER['HTTP_USER_AGENT'] ?? '');
    email_pannello($u['email'], 'Accesso al pannello da un dispositivo nuovo', [
        'titolo' => 'Qualcuno è entrato nel pannello.',
        'testo' => 'È successo ' . data_italiana(adesso(), true) . ($dove !== '' ? ", da $dove" : '') . '. Se eri tu, non devi fare niente.',
        'pulsante' => [indirizzo_sito() . 'pannello/#/dimenticata', 'Non ero io: cambio la password'],
        'nota' => 'Cambiando la password esci da tutti i dispositivi, compreso quello.',
    ]);
}

function apri_sessione(array $u): array
{
    $chiave = nuova_chiave((int) $u['id'], 'sessione', SESSIONE_ORE * 3600);
    metti_cookie(COOKIE_SESSIONE, $chiave, 0);
    if (!leggi_chiave($_COOKIE[COOKIE_NOTO] ?? '', 'noto')) {
        metti_cookie(COOKIE_NOTO, nuova_chiave((int) $u['id'], 'noto', NOTO_GIORNI * 86400), time() + NOTO_GIORNI * 86400);
    }
    chiedi('UPDATE {utenti} SET entrato = ? WHERE id = ?', [adesso(), $u['id']]);
    return ['passo' => 'dentro', 'gettone' => gettone_pannello($chiave)];
}

// Va rimandato a ogni modifica: un altro sito non lo può conoscere
function gettone_pannello(string $chiave): string
{
    return hash_hmac('sha256', 'gettone', $chiave);
}

// Chi sta usando il pannello, o null
function sessione(): ?array
{
    $chiave = $_COOKIE[COOKIE_SESSIONE] ?? '';
    $s = leggi_chiave($chiave, 'sessione');
    if (!$s) {
        return null;
    }
    $u = riga_db('SELECT * FROM {utenti} WHERE id = ?', [$s['utente']]);
    if (!$u) {
        return null;
    }
    if (strtotime($s['visto']) < time() - 120) {
        chiedi('UPDATE {accessi} SET visto = ?, scade = ? WHERE chiave = ?', [adesso(), date('Y-m-d H:i:s', time() + SESSIONE_ORE * 3600), $s['chiave']]);
    }
    $u['sessione'] = $s['chiave'];
    $u['gettone'] = gettone_pannello($chiave);
    return $u;
}

function esci(): void
{
    $chiave = $_COOKIE[COOKIE_SESSIONE] ?? '';
    if (is_string($chiave) && $chiave !== '') {
        togli_chiave($chiave);
    }
    metti_cookie(COOKIE_SESSIONE, '', 1);
}

/* ---------- Password dimenticata ---------- */

function password_dimenticata(string $email): void
{
    $chi = chi_prova('dimenticata');
    frena($chi, 5, 60);
    segna_tentativo($chi);
    $u = utente_da_email($email);
    if (!$u) {
        return;
    }
    $conto = hash('sha256', 'dimenticata|' . $u['id']);
    frena($conto, 3, 60);
    segna_tentativo($conto);
    // La chiave sta dopo #: non finisce nei registri del server
    email_pannello($u['email'], 'Password nuova per il pannello', [
        'titolo' => 'Scegli la password nuova.',
        'testo' => 'Hai chiesto di cambiare la password del pannello. Se non eri tu, ignora questa email: non cambia niente.',
        'pulsante' => [indirizzo_sito() . 'pannello/#/password/' . nuova_chiave((int) $u['id'], 'nuova', 1800), 'Scegli la password'],
        'nota' => 'Il link vale 30 minuti e una volta sola.',
    ]);
}

function scegli_password($chiave, string $password): array
{
    $a = leggi_chiave($chiave, 'nuova');
    $u = $a ? riga_db('SELECT * FROM {utenti} WHERE id = ?', [$a['utente']]) : null;
    if (!$u) {
        throw new Avviso('Questo link è scaduto o è già stato usato. Chiedine un altro con «Password dimenticata».', 410);
    }
    controlla_password($password);
    chiedi('UPDATE {utenti} SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    // Password nuova: si esce da tutti i dispositivi
    chiedi('DELETE FROM {accessi} WHERE utente = ?', [$u['id']]);
    return apri_sessione($u);
}

/* ---------- Prima installazione ----------
   Il pannello si apre la prima volta con un codice mandato a info@keyidea.it: così lo può accendere solo chi legge quella casella. */

function installazione_aperta(): bool
{
    if (!configurazione()) {
        return true;
    }
    if (!db()) {
        return false;   // già configurato: è il database che non risponde
    }
    try {
        return numero_db('SELECT COUNT(*) FROM {utenti} WHERE password <> ?', ['']) === 0;
    } catch (PDOException $e) {
        return true;
    }
}

function codice_installazione(int $finestra): string
{
    return str_pad((string) (hexdec(substr(codice('installa|' . $finestra), 0, 12)) % 100000000), 8, '0', STR_PAD_LEFT);
}

function manda_codice_installazione(): array
{
    if (cartella_codici() === '' || !sotto_il_tetto('installa', 'codice', 4, 3600)) {
        throw new Avviso('Hai già chiesto il codice più volte. Riprova tra un\'ora.', 429);
    }
    $c = codice_installazione(intdiv(time(), 1800));
    // Se la posta del server non funziona, il codice si legge anche con il programma con cui carichi il sito
    $file = dirname(__DIR__) . '/codice-di-attivazione.php';
    $scritto = @file_put_contents($file, "<?php exit; /*\n\n  Codice per accendere il pannello: " . substr($c, 0, 4) . ' ' . substr($c, 4) . "\n  Vale mezz'ora. Questo file si cancella da solo alla fine.\n\n*/\n") !== false;
    $ok = email_pannello(DESTINATARIO, 'Codice per accendere il pannello', [
        'titolo' => substr($c, 0, 4) . ' ' . substr($c, 4),
        'testo' => 'È il codice per accendere il pannello del sito. Scrivilo nella pagina che hai aperto.',
        'nota' => 'Vale mezz\'ora. Se non l\'hai chiesto tu, ignora questa email: senza il codice nessuno può entrare.',
    ]);
    if (!$ok && !$scritto) {
        throw new Avviso('L\'email con il codice non è partita: controlla la posta del server.', 500);
    }
    return ['email' => $ok, 'file' => $scritto];
}

function controlla_codice_installazione(string $c): void
{
    if (cartella_codici() === '' || !sotto_il_tetto('installa', 'prova', 20, 3600)) {
        throw new Avviso('Troppi tentativi. Riprova tra un\'ora.', 429);
    }
    $c = preg_replace('/\D/', '', $c) ?? '';
    $f = intdiv(time(), 1800);
    if (!hash_equals(codice_installazione($f), $c) && !hash_equals(codice_installazione($f - 1), $c)) {
        throw new Avviso('Il codice non è giusto: guarda l\'ultima email arrivata a ' . DESTINATARIO . '.');
    }
}

function scrivi_configurazione(array $c): void
{
    try {
        collega($c);
    } catch (Throwable $e) {
        $m = $e->getMessage();
        $perche = strpos($m, '1045') !== false ? 'nome utente o password non sono giusti' : (strpos($m, '1049') !== false || strpos($m, '1044') !== false ? 'non trovo un database con quel nome, oppure l\'utente non ci può entrare' : 'il server del database non risponde a quell\'indirizzo');
        throw new Avviso("Non riesco a collegarmi: $perche.");
    }
    $testo = "<?php\n// Collegamento al database del pannello, scritto alla prima apertura.\n// Non va su GitHub e non è nello zip del sito: se lo cancelli, il pannello ti chiede di nuovo questi dati.\nreturn " . var_export($c, true) . ";\n";
    $f = file_dati();
    if (@file_put_contents($f, $testo, LOCK_EX) === false) {
        throw new Avviso('Non posso scrivere nella cartella «lib» del sito. Crea lì un file che si chiama dati.php con questo testo, poi ricarica la pagina.', 500, ['testo' => $testo]);
    }
    @chmod($f, 0600);
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($f, true);
    }
}

function primo_accesso(string $nome, string $email, string $password): array
{
    $nome = pulisci_riga($nome, 80);
    $email = mb_strtolower(pulisci_riga($email, 180));
    if ($nome === '') {
        throw new Avviso('Scrivi il tuo nome.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Avviso('Controlla l\'indirizzo email.');
    }
    controlla_password($password);
    chiedi('INSERT INTO {utenti} (nome, email, password, creato) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nome = VALUES(nome), password = VALUES(password)',
        [$nome, $email, password_hash($password, PASSWORD_DEFAULT), adesso()]);
    return apri_sessione(utente_da_email($email));
}
