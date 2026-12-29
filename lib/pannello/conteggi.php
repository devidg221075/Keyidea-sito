<?php
/*
 * Pannello Keyidea: le visite del sito, senza cookie, senza indirizzi IP e senza riconoscere nessuno.
 *
 * Si salvano solo i totali del giorno (tabella «conteggi»): quante visite, da dove, con che dispositivo, da quale pagina a quale altra.
 * Nessuna riga parla di una persona e non esiste nessun codice che leghi due visite.
 * Una visita comincia quando si arriva da fuori; il passaggio da una pagina all'altra si conta come coppia «da, a».
 * Quello che sta qui è descritto nell'informativa privacy: se cambia, cambia anche lì.
 */

const MOTORI = ['google' => 'Google', 'bing' => 'Bing', 'duckduckgo' => 'DuckDuckGo', 'yahoo' => 'Yahoo', 'ecosia' => 'Ecosia', 'qwant' => 'Qwant', 'yandex' => 'Yandex', 'startpage' => 'Startpage', 'virgilio' => 'Virgilio', 'libero' => 'Libero'];
const SOCIAL = ['facebook' => 'Facebook', 'fb' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'lnkd' => 'LinkedIn', 't' => 'X', 'twitter' => 'X', 'x' => 'X', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'pinterest' => 'Pinterest'];
const ASSISTENTI = ['chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'claude.ai' => 'Claude', 'perplexity.ai' => 'Perplexity', 'gemini.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot', 'chat.mistral.ai' => 'Mistral'];

function automatico(string $ua): bool
{
    return $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|monitor|uptime|curl|wget|python|java\/|axios|node-fetch|scrap|phantom|selenium|facebookexternalhit|whatsapp\//i', $ua) === 1;
}

// [gruppo, nome] di un sito che porta visite
function chi_porta(string $host): array
{
    $host = preg_replace('/^(www|m|l|lm|out)\./', '', strtolower($host)) ?? '';
    if ($host === '' || str_ends_with($host, 'keyidea.it')) {
        return ['', ''];
    }
    if (isset(ASSISTENTI[$host])) {
        return ['assistenti', ASSISTENTI[$host]];
    }
    $parti = explode('.', $host);
    $n = count($parti);
    $nome = $n > 2 && strlen($parti[$n - 2]) <= 3 && strlen($parti[$n - 1]) === 2 ? $parti[$n - 3] : ($parti[$n - 2] ?? $host);
    if (isset(MOTORI[$nome]) && !preg_match('/^(mail|docs|drive|classroom)\./', $host)) {
        return ['motori', MOTORI[$nome]];
    }
    if (isset(SOCIAL[$nome]) && ($nome !== 't' || $host === 't.co') && ($nome !== 'x' || $host === 'x.com')) {
        return ['social', SOCIAL[$nome]];
    }
    return ['siti', mb_substr($host, 0, 100)];
}

function sistema_e_browser(string $ua, bool $tocco): array
{
    $ipad = strpos($ua, 'iPad') !== false || (strpos($ua, 'Macintosh') !== false && $tocco);
    if ($ipad) {
        $sistema = 'iPadOS';
    } elseif (strpos($ua, 'iPhone') !== false) {
        $sistema = 'iOS';
    } elseif (strpos($ua, 'Android') !== false) {
        $sistema = 'Android';
    } elseif (strpos($ua, 'Windows') !== false) {
        $sistema = 'Windows';
    } elseif (strpos($ua, 'Mac OS X') !== false) {
        $sistema = 'macOS';
    } else {
        $sistema = strpos($ua, 'CrOS') !== false ? 'ChromeOS' : (strpos($ua, 'Linux') !== false ? 'Linux' : 'Altro');
    }
    $dispositivo = $ipad || ($sistema === 'Android' && strpos($ua, 'Mobile') === false) ? 'Tablet' : ($sistema === 'iOS' || $sistema === 'Android' ? 'Telefono' : 'Computer');
    $browser = 'Altro';
    foreach (['Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox/' => 'Firefox', 'FxiOS' => 'Firefox', 'FBAN' => 'App di Facebook', 'FBAV' => 'App di Facebook', 'Instagram' => 'App di Instagram', 'LinkedInApp' => 'App di LinkedIn', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'] as $segno => $nome) {
        if (strpos($ua, $segno) !== false) {
            $browser = $nome;
            break;
        }
    }
    return [$sistema, $dispositivo, $browser];
}

// La nazione si ricava dal fuso orario del dispositivo (Europe/Rome → IT): l'indirizzo IP non serve
function nazione(string $fuso): string
{
    if (!preg_match('#^[A-Za-z]+(?:/[A-Za-z0-9_+\-]+){1,2}$#', $fuso)) {
        return '';
    }
    try {
        $l = (new DateTimeZone($fuso))->getLocation();
        $c = is_array($l) ? (string) ($l['country_code'] ?? '') : '';
        return preg_match('/^[A-Z]{2}$/', $c) ? $c : '';
    } catch (Throwable $e) {
        return '';
    }
}

/*
 * Che cosa si conta (colonne n e m):
 *   totale        n visite iniziate, m pagine viste
 *   pagina        n volte vista, m visite cominciate lì
 *   iter          «da<TAB>a»: n passaggi fra due pagine
 *   tempo, fondo  n letture misurate, m somma dei secondi o della percentuale di pagina vista
 *   da            «gruppo<TAB>nome»: provenienza delle visite
 *   dispositivo, sistema, browser, schermo, nazione, ora: n visite
 *   clic          «cosa<TAB>pagina»: n clic su telefono, email, WhatsApp, preventivo…
 *   modulo        «nome<TAB>inizio|errore»; lascia «nome<TAB>ultimo campo»; invio «nome»; origine «come ci hai trovato»
 *   persa         indirizzi che non esistono
 */
const CLIC = ['tel' => 'Telefono', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'preventivo' => 'Richiedi un preventivo', 'incontro' => 'Prenota un incontro', 'mappa' => 'Mappa', 'social' => 'Social', 'calcolo' => 'Calcolo dei prezzi', 'p-logo' => 'Prova: logo in 3D', 'p-app' => 'Prova: app', 'p-sfoglia' => 'Prova: catalogo da sfogliare', 'p-prodotto' => 'Prova: prodotto smontabile', 'p-parto' => 'Prova: da dove parto, fino in fondo'];
const CAMPI_MODULO = ['servizi', 'nome', 'azienda', 'email', 'telefono', 'messaggio', 'origine', 'privacy', 'giorno', 'ora', 'modo', 'dove'];

function somma_conteggi(array $righe): void
{
    if (!$righe) {
        return;
    }
    ksort($righe);   // sempre nello stesso ordine: due visite insieme non si bloccano a vicenda
    $v = [];
    foreach ($righe as $k => $x) {
        [$cosa, $valore] = explode("\n", (string) $k, 2);
        array_push($v, date('Y-m-d'), $cosa, mb_substr($valore, 0, 190), $x[0], $x[1]);
    }
    chiedi('INSERT INTO {conteggi} (giorno, cosa, valore, n, m) VALUES ' . implode(', ', array_fill(0, count($righe), '(?, ?, ?, ?, ?)')) . ' ON DUPLICATE KEY UPDATE n = n + VALUES(n), m = m + VALUES(m)', $v);
}

// Il nome della pagina senza cartelle: «prezzi», «index». Vuoto se non è una pagina del sito
function pagina_del_sito($indirizzo, string $radice): string
{
    $p = is_string($indirizzo) ? (string) parse_url($indirizzo, PHP_URL_PATH) : '';
    if (!preg_match('#/([a-z0-9-]{0,60})(\.html)?$#', $p, $m)) {
        return '';
    }
    $n = $m[1] === '' ? 'index' : $m[1];
    return is_file("$radice/$n.html") && $n !== '404' ? $n : '';
}

// Un tetto ai nomi nuovi di un giorno: chi volesse riempire le statistiche di nomi inventati finisce in «altri»
function posto_per(string $cosa, string $valore, int $tetto = 150): bool
{
    return numero_db('SELECT COUNT(*) FROM {conteggi} WHERE giorno = ? AND cosa = ? AND valore = ?', [date('Y-m-d'), $cosa, mb_substr($valore, 0, 190)]) > 0
        || numero_db('SELECT COUNT(*) FROM {conteggi} WHERE giorno = ? AND cosa = ?', [date('Y-m-d'), $cosa]) < $tetto;
}

function conta(array $d, string $radice): void
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (automatico($ua)) {
        return;
    }
    $e = (string) (is_string($d['e'] ?? null) ? $d['e'] : '');
    $pagina = pagina_del_sito($d['p'] ?? null, $radice);
    if ($e === 'persa') {
        $p = is_string($d['p'] ?? null) ? $d['p'] : '';
        if (preg_match('#^/[\w%.\-/]{0,140}$#', $p) && posto_per('persa', $p, 100)) {
            somma_conteggi(["persa\n$p" => [1, 0]]);
        }
        return;
    }
    if ($pagina === '') {
        return;
    }
    $testo = fn (string $k, int $n = 60): string => pulisci_riga($d[$k] ?? '', $n);
    $righe = [];
    if ($e === 'pagina') {
        conta_pagina($d, $pagina, $ua, $radice);
    } elseif ($e === 'clic' && isset(CLIC[$testo('c')])) {
        $righe["clic\n" . $testo('c') . "\t$pagina"] = [1, 0];
    } elseif ($e === 'fine') {
        $s = (int) ($d['s'] ?? 0);
        $f = (int) ($d['f'] ?? 0);
        if ($s >= 1 && $s <= 86400) {
            $righe["tempo\n$pagina"] = [1, min(600, $s)];   // oltre dieci minuti la pagina è solo rimasta aperta
            $righe["fondo\n$pagina"] = [1, max(0, min(100, $f))];
        }
        if (in_array($testo('m'), ['preventivo', 'incontro'], true) && in_array($testo('l'), CAMPI_MODULO, true)) {
            $righe["lascia\n" . $testo('m') . "\t" . $testo('l')] = [1, 0];
        }
    } elseif ($e === 'modulo' && in_array($testo('m'), ['preventivo', 'incontro'], true) && in_array($testo('c'), ['inizio', 'errore'], true)) {
        $righe["modulo\n" . $testo('m') . "\t" . $testo('c')] = [1, 0];
    }
    somma_conteggi($righe);
}

function conta_pagina(array $d, string $pagina, string $ua, string $radice): void
{
    $righe = [];
    $da = is_string($d['r'] ?? null) ? $d['r'] : '';
    $casa = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '') ?? '');
    $prima = strtolower((string) parse_url($da, PHP_URL_HOST)) === $casa && $da !== '' ? pagina_del_sito($da, $radice) : '';
    // t: come si è arrivati. «avanti» = navigazione normale, «indietro» = tasto indietro (la pagina si conta, la visita no)
    $avanti = ($d['t'] ?? '') === 'avanti';
    $dentro = $da !== '' && strtolower((string) parse_url($da, PHP_URL_HOST)) === $casa;
    $nuova = $avanti && !$dentro;
    $righe["totale\n"] = [$nuova ? 1 : 0, 1];
    $righe["pagina\n$pagina"] = [1, $nuova ? 1 : 0];
    if ($avanti && $prima !== '' && $prima !== $pagina) {
        $righe["iter\n$prima\t$pagina"] = [1, 0];
    }
    if ($nuova) {
        [$gruppo, $sito] = chi_porta((string) parse_url($da, PHP_URL_HOST));
        $campagna = pulisci_riga($d['u'] ?? '', 80);
        $fonte = $campagna !== '' ? "campagna\t$campagna" : ($sito !== '' ? "$gruppo\t$sito" : "diretto\t");
        if (!posto_per('da', $fonte)) {
            $fonte = "siti\taltri";
        }
        [$sistema, $dispositivo, $browser] = sistema_e_browser($ua, !empty($d['o']));
        $righe["da\n$fonte"] = [1, 0];
        $righe["ora\n" . date('H')] = [1, 0];
        $righe["dispositivo\n$dispositivo"] = [1, 0];
        $righe["sistema\n$sistema"] = [1, 0];
        $righe["browser\n$browser"] = [1, 0];
        $righe["nazione\n" . nazione(is_string($d['z'] ?? null) ? $d['z'] : '')] = [1, 0];
        if (is_string($d['s'] ?? null) && preg_match('/^[1-9]\d{2,3}x[1-9]\d{2,3}$/', $d['s']) && posto_per('schermo', "$dispositivo\t{$d['s']}")) {
            $righe["schermo\n$dispositivo\t{$d['s']}"] = [1, 0];
        }
    }
    somma_conteggi($righe);
}

function conta_invio(string $modulo, string $origine = ''): void
{
    $righe = ["invio\n$modulo" => [1, 0]];
    if ($origine !== '') {
        $righe["origine\n$origine"] = [1, 0];
    }
    somma_conteggi($righe);
}

/* ---------- Lettura ---------- */

function totali_periodo(string $da, string $a): array
{
    $o = ['visite' => 0, 'pagine' => 0, 'richieste' => 0, 'contatti' => 0, 'iniziati' => 0, 'clic' => 0];
    foreach (chiedi("SELECT cosa, SUBSTRING_INDEX(valore, '\t', 1) AS v, SUBSTRING_INDEX(valore, '\t', -1) AS w, SUM(n) AS n, SUM(m) AS m FROM {conteggi} WHERE giorno BETWEEN ? AND ? AND (cosa IN ('totale', 'invio', 'modulo', 'clic') OR cosa = 'pagina' AND valore IN ('contatti', 'primo-incontro')) GROUP BY cosa, v, w", [$da, $a])->fetchAll() as $r) {
        $n = (int) $r['n'];
        if ($r['cosa'] === 'totale') {
            $o['visite'] = $n;
            $o['pagine'] = (int) $r['m'];
        } elseif ($r['cosa'] === 'invio') {
            $o['richieste'] += $r['v'] === 'mano' ? 0 : $n;
        } elseif ($r['cosa'] === 'modulo') {
            $o['iniziati'] += $r['w'] === 'inizio' ? $n : 0;
        } elseif ($r['cosa'] === 'clic') {
            $o['clic'] += in_array($r['v'], ['tel', 'email', 'whatsapp'], true) ? $n : 0;
        } else {
            $o['contatti'] += $n;
        }
    }
    return $o;
}

function periodo_prima(string $da, string $a): array
{
    $lunghezza = (int) round((strtotime($a) - strtotime($da)) / 86400) + 1;
    $fine = date('Y-m-d', strtotime("$da -1 day"));
    return [date('Y-m-d', strtotime("$fine -" . ($lunghezza - 1) . ' days')), $fine];
}

function statistiche(string $da, string $a): array
{
    $giorni = [];
    foreach (chiedi("SELECT giorno, cosa, SUM(n) AS n, SUM(m) AS m FROM {conteggi} WHERE giorno BETWEEN ? AND ? AND cosa IN ('totale', 'invio') AND valore <> 'mano' GROUP BY giorno, cosa", [$da, $a])->fetchAll() as $r) {
        $g = $giorni[$r['giorno']] ?? ['visite' => 0, 'pagine' => 0, 'richieste' => 0];
        $giorni[$r['giorno']] = $r['cosa'] === 'totale' ? ['visite' => (int) $r['n'], 'pagine' => (int) $r['m']] + $g : ['richieste' => (int) $r['n']] + $g;
    }
    $elenchi = [];
    foreach (['pagina' => 200, 'iter' => 1500, 'tempo' => 200, 'fondo' => 200, 'da' => 60, 'dispositivo' => 5, 'sistema' => 10, 'browser' => 14, 'schermo' => 40, 'nazione' => 25, 'ora' => 24, 'clic' => 300, 'modulo' => 10, 'lascia' => 30, 'invio' => 5, 'origine' => 15, 'persa' => 20] as $cosa => $quanti) {
        $elenchi[$cosa] = array_map(fn ($r) => [$r['valore'], (int) $r['n'], (int) $r['m']],
            chiedi("SELECT valore, SUM(n) AS n, SUM(m) AS m FROM {conteggi} WHERE giorno BETWEEN ? AND ? AND cosa = ? GROUP BY valore ORDER BY SUM(n) DESC, valore LIMIT $quanti", [$da, $a, $cosa])->fetchAll());
    }
    // I percorsi si conservano meno del resto: se il periodo comincia prima, mostrarne solo una parte darebbe uscite sbagliate
    $percorsi = $da >= substr(limite('percorsi'), 0, 10);
    if (!$percorsi) {
        $elenchi['iter'] = [];
    }
    $primo = chiedi('SELECT MIN(giorno) FROM {conteggi}')->fetchColumn();
    [$da2, $a2] = periodo_prima($da, $a);
    $ora = totali_periodo($da, $a);
    return ['da' => $da, 'a' => $a, 'giorni' => $giorni ?: new stdClass(), 'ora' => $ora, 'prima' => $primo && $primo <= $da2 ? totali_periodo($da2, $a2) : null, 'elenchi' => $elenchi, 'primo' => $primo ?: null, 'titoli' => titoli_pagine(), 'consigli' => consigli($ora, $elenchi, $percorsi), 'percorsi' => $percorsi, 'giorni_percorsi' => tempo('percorsi')];
}

// Il nome di ogni pagina come si legge nel menu del sito: lo scrive chi costruisce il sito in lib/pagine.json
function titoli_pagine(): array
{
    return json_decode((string) @file_get_contents(dirname(__DIR__) . '/pagine.json'), true) ?: [];
}

/*
 * Che cosa migliorare: poche regole semplici, solo quando i numeri bastano per dire qualcosa.
 * Ogni voce: [tipo, titolo, spiegazione]. Tipi: bene, guarda.
 */
function consigli(array $o, array $e, bool $percorsi = true): array
{
    if ($o['visite'] < 50) {
        return [['guarda', 'È presto per i consigli', 'Servono almeno 50 visite nel periodo. Adesso sono ' . $o['visite'] . '. Prova con un periodo più lungo.']];
    }
    $t = titoli_pagine();
    $nome = fn (string $p): string => '«' . ($t[$p] ?? $p) . '»';
    $perc = fn (float $x): string => str_replace('.', ',', (string) round($x * 100, $x < .1 ? 1 : 0)) . '%';
    $mappa = fn (string $k): array => array_combine(array_map('strval', array_column($e[$k], 0)), $e[$k]) ?: [];
    $c = [];
    $resa = $o['richieste'] / $o['visite'];
    $c[] = $resa >= .02 ? ['bene', 'Il sito porta richieste', $perc($resa) . ' delle visite diventa una richiesta. Come riferimento indicativo, dal 2% in su va bene.']
        : ['guarda', $o['richieste'] ? 'Poche richieste rispetto alle visite' : 'Ancora nessuna richiesta', $o['richieste'] ? $perc($resa) . ' delle visite diventa una richiesta: sotto il 2% conviene guardare i punti qui sotto.' : 'In ' . $o['visite'] . ' visite nessuno ha scritto dal sito. Guarda i punti qui sotto.'];
    if ($o['contatti'] / $o['visite'] < .08) {
        $c[] = ['guarda', 'In pochi arrivano ai contatti', 'Le pagine Contatti e Primo incontro sono state aperte ' . $o['contatti'] . ' volte in ' . $o['visite'] . ' visite. Un invito più evidente nelle pagine più viste può aiutare.'];
    }
    if ($o['iniziati'] >= 10 && $o['richieste'] / $o['iniziati'] < .45) {
        $l = $e['lascia'][0] ?? null;
        $c[] = ['guarda', 'Molti cominciano il modulo e non lo mandano', $o['iniziati'] . ' iniziati, ' . $o['richieste'] . ' mandati.' . ($l && $l[1] >= 3 ? ' Il punto dove si fermano di più è il campo «' . (explode("\t", $l[0])[1] ?? '') . '».' : '')];
    }
    // Pagine da cui si esce: viste meno passaggi verso altre pagine
    $via = [];
    foreach ($e['iter'] as $r) {
        $p = explode("\t", $r[0])[0];
        $via[$p] = ($via[$p] ?? 0) + $r[1];
    }
    $fondo = $mappa('fondo');
    $peggio = null;
    foreach ($percorsi ? $e['pagina'] : [] as [$p, $n, $entrate]) {
        if ($n >= 30 && $entrate >= 15 && !in_array($p, ['contatti', 'primo-incontro', 'grazie', 'privacy', 'cookie'], true)) {
            $esce = 1 - min(1, ($via[$p] ?? 0) / $n);
            if ($esce > .75 && (!$peggio || $esce * $n > $peggio[1] * $peggio[2])) {
                $peggio = [$p, $esce, $n];
            }
        }
    }
    if ($peggio) {
        $c[] = ['guarda', $nome($peggio[0]) . ' è un punto di uscita', $perc($peggio[1]) . ' delle volte la visita finisce lì. Vale la pena rendere più chiaro il passo successivo.'];
    }
    foreach ($e['pagina'] as [$p, $n]) {
        if ($n >= 40 && isset($fondo[$p]) && $fondo[$p][1] >= 20 && $fondo[$p][2] / $fondo[$p][1] < 40) {
            $c[] = ['guarda', $nome($p) . ' si legge poco', 'In media se ne vede il ' . (int) round($fondo[$p][2] / $fondo[$p][1]) . '%. Le cose importanti vanno più in alto.'];
            break;
        }
    }
    $tel = 0;
    foreach ($e['dispositivo'] as $r) {
        $tel += $r[0] === 'Telefono' ? $r[1] : 0;
    }
    if ($tel / $o['visite'] > .6) {
        $c[] = ['guarda', 'Ti guardano soprattutto dal telefono', $perc($tel / $o['visite']) . ' delle visite. Quando cambi una pagina, provala prima lì.'];
    }
    $persa = $e['persa'][0] ?? null;
    if ($persa && $persa[1] >= 5) {
        $c[] = ['guarda', 'C’è un indirizzo sbagliato in giro', $persa[0] . ' è stato cercato ' . $persa[1] . ' volte e non esiste. Conviene rimandarlo alla pagina giusta.'];
    }
    if ($o['clic'] > $o['richieste'] * 2 && $o['clic'] >= 10) {
        $c[] = ['bene', 'Preferiscono sentirti a voce', $o['clic'] . ' clic su telefono, email e WhatsApp, contro ' . $o['richieste'] . ' moduli. Segna nel pannello anche le richieste che arrivano così.'];
    }
    return array_slice($c, 0, 6);
}
