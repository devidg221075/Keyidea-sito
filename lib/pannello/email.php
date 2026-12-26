<?php
/*
 * Keyidea: tutte le email del sito. Conferma a chi scrive, avviso allo studio, risposte dal pannello, promemoria.
 * La grafica è quella della Tavola Master. Tre stili di testata, si scelgono da Impostazioni: biglietto, onda, archi.
 * Le immagini viaggiano dentro il messaggio: niente viene caricato da internet, quindi nessuno sa quando l'email viene aperta.
 */

const STILI_EMAIL = ['biglietto' => 'Biglietto da visita', 'onda' => 'Onda', 'archi' => 'Archi'];
const LETTERE = "font-family:Manrope,'Segoe UI',Helvetica,Arial,sans-serif";
const TESTI = "font-family:Inter,'Segoe UI',Helvetica,Arial,sans-serif";

function esc(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function stile_email(): string
{
    $s = '';
    try {
        $s = db() ? (string) impostazione('stile_email', 'biglietto') : '';
    } catch (Throwable $e) {
    }
    return isset(STILI_EMAIL[$s]) ? $s : 'biglietto';
}

/* ---------- Pezzi ---------- */

function p_email(string $html, string $stile = ''): string
{
    return '<p class="tx" style="margin:0 0 16px;' . TESTI . ';font-size:17px;line-height:27px;color:#3d3358;' . $stile . '">' . $html . '</p>';
}

function titolo_email(string $t): string
{
    return '<h1 class="ti" style="margin:0 0 14px;' . LETTERE . ';font-size:33px;line-height:38px;font-weight:600;letter-spacing:-1.2px;color:#2D0A5E">' . esc($t) . '</h1>';
}

function pulsante_email(string $link, string $testo): string
{
    return '<table role="presentation" cellspacing="0" cellpadding="0" style="margin:10px 0 22px"><tr><td bgcolor="#a3089f" style="border-radius:99px;background:#a3089f;background-image:linear-gradient(95deg,#D4008F,#7A00FF)">'
        . '<a href="' . esc($link) . '" style="display:inline-block;padding:17px 32px;' . LETTERE . ';font-size:16px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:99px">' . esc($testo) . '</a></td></tr></table>';
}

// Riquadro con voce e valore: [[voce, testo semplice, link facoltativo]…]
function scheda_email(array $righe, string $titolo = ''): string
{
    $o = '';
    foreach ($righe as $i => $r) {
        $v = nl2br(esc($r[1]), false);
        $o .= '<tr><td style="padding:' . ($i ? 13 : 0) . 'px 0 13px;' . ($i ? 'border-top:1px solid #e3d5f0;' : '') . TESTI . ';font-size:16px;line-height:25px;color:#1E1E2F;overflow-wrap:anywhere;word-break:break-word">'
            . '<span style="font-size:14px;line-height:20px;color:#66597f">' . esc($r[0]) . '</span><br>' . (!empty($r[2]) ? '<a href="' . esc($r[2]) . '" style="color:#7a10c9;font-weight:600">' . $v . '</a>' : $v) . '</td></tr>';
    }
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:8px 0 26px"><tr><td class="sc" bgcolor="#F8F5FF" style="background:#F8F5FF;border-radius:24px;padding:24px 28px 12px">'
        . ($titolo !== '' ? '<h2 style="margin:0 0 16px;' . LETTERE . ';font-size:20px;line-height:26px;font-weight:700;letter-spacing:-.4px;color:#2D0A5E">' . esc($titolo) . '</h2>' : '')
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0">' . $o . '</table></td></tr></table>';
}

// Che cosa succede dopo: passi numerati, in ordine
function passi_email(array $passi): string
{
    $o = '';
    $colori = ['#7A00FF', '#B0069F', '#E0187F'];
    foreach (array_values($passi) as $i => $p) {
        $o .= '<tr><td width="58" valign="top" style="padding:0 0 20px"><table role="presentation" cellspacing="0" cellpadding="0"><tr><td width="42" height="42" align="center" bgcolor="' . $colori[$i % 3] . '" style="width:42px;height:42px;border-radius:13px;background:' . $colori[$i % 3] . ';' . LETTERE . ';font-size:18px;font-weight:700;color:#ffffff">' . ($i + 1) . '</td></tr></table></td>'
            . '<td valign="top" style="padding:0 0 20px;' . TESTI . ';font-size:16px;line-height:25px;color:#3d3358"><strong style="' . LETTERE . ';color:#2D0A5E">' . esc($p[0]) . '</strong><br>' . esc($p[1]) . '</td></tr>';
    }
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:6px 0 8px">' . $o . '</table>';
}

function firma_email(string $nome = 'David Felci'): string
{
    return '<p style="margin:14px 0 6px;' . TESTI . ';font-size:17px;line-height:26px;color:#1E1E2F"><strong style="' . LETTERE . ';color:#2D0A5E">' . esc($nome) . '</strong><br>Keyidea<br><a href="tel:+393473381286" style="color:#7a10c9;font-weight:600">347 338 1286</a></p>';
}

// Il testo scritto nel pannello diventa HTML: paragrafi, elenchi con il trattino, indirizzi web cliccabili
function testo_in_html(string $testo): string
{
    $o = '';
    foreach (preg_split('/\n{2,}/', trim($testo)) ?: [] as $blocco) {
        $righe = explode("\n", trim($blocco));
        $elenco = count(array_filter($righe, fn ($r) => preg_match('/^\s*[-•]\s+\S/u', $r) === 1)) === count($righe);
        $pezzi = array_map(function ($r) use ($elenco) {
            $r = esc($elenco ? preg_replace('/^\s*[-•]\s+/u', '', $r) ?? $r : $r);
            return preg_replace_callback('~(?<![\w@/])(https?://[^\s<]+|www\.[^\s<]+)~u', function ($m) {
                preg_match('/^(.*?)([.,;:!?)]*)$/u', $m[1], $p);
                return '<a href="' . (str_starts_with($p[1], 'http') ? '' : 'https://') . $p[1] . '" style="color:#7a10c9;font-weight:600">' . $p[1] . '</a>' . $p[2];
            }, $r) ?? $r;
        }, $righe);
        $o .= $elenco ? '<ul style="margin:0 0 18px;padding:0 0 0 22px">' . implode('', array_map(fn ($p) => '<li style="margin:0 0 6px;' . TESTI . ';font-size:17px;line-height:27px;color:#1E1E2F">' . $p . '</li>', $pezzi)) . '</ul>' : p_email(implode('<br>', $pezzi), 'color:#1E1E2F;');
    }
    return $o;
}

/* ---------- Il foglio ---------- */

// $dentro: HTML già pronto. $cliente: piede completo con dati e privacy, per chi non lavora in Keyidea.
function foglio_email(string $oggetto, string $anteprima, string $dentro, bool $cliente, string $stile): string
{
    $sito = 'https://www.keyidea.it/';
    $piede = $cliente
        ? '<strong style="' . LETTERE . ';color:#ffffff;font-size:16px">Keyidea di David Felci</strong><br>Via XXV Aprile 12, 52100 Arezzo<br><a href="tel:+390575403643" style="color:#ffffff">0575 403643</a> &nbsp; <a href="mailto:info@keyidea.it" style="color:#ffffff">info@keyidea.it</a> &nbsp; <a href="' . $sito . '" style="color:#ffffff">www.keyidea.it</a>'
            . '<br><br><span style="font-size:13px;line-height:20px">Ricevi questa email perché ci hai scritto. Usiamo i tuoi dati solo per risponderti: leggi l’<a href="' . $sito . 'privacy.html" style="color:#ffffff">informativa sulla privacy</a>. P.IVA 01829970514, REA AR-144373.</span>'
        : 'Email automatica del sito Keyidea.';
    return '<!DOCTYPE html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . esc($oggetto) . '</title>'
        . '<style>@media(max-width:620px){.fo{padding:0!important}.ca{border-radius:0!important}.la{padding-left:24px!important;padding-right:24px!important}.ti{font-size:29px!important;line-height:34px!important}.sc{padding:20px 20px 8px!important}.im{border-radius:0!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:#efe9f8;-webkit-text-size-adjust:100%"><div style="display:none;max-height:0;overflow:hidden;opacity:0">' . esc($anteprima) . str_repeat('&#847;&zwnj;&nbsp;', 30) . '</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#efe9f8" style="background:#efe9f8"><tr><td align="center" class="fo" style="padding:28px 12px"><table role="presentation" class="ca" width="600" cellspacing="0" cellpadding="0" bgcolor="#ffffff" style="width:100%;max-width:600px;background:#ffffff;border-radius:28px;overflow:hidden">'
        . '<tr><td bgcolor="' . ($stile === 'onda' ? '#FFF7FB' : '#2D0A5E') . '" style="background:' . ($stile === 'onda' ? '#FFF7FB' : '#2D0A5E') . ';border-radius:28px 28px 0 0" class="im"><img src="cid:testata" width="600" alt="Keyidea" class="im" style="display:block;width:100%;height:auto;border:0;border-radius:28px 28px 0 0;' . LETTERE . ';font-size:30px;line-height:90px;font-weight:700;text-align:center;color:' . ($stile === 'onda' ? '#2D0A5E' : '#ffffff') . '"></td></tr>'
        . '<tr><td class="la" style="padding:42px 48px 26px">' . $dentro . '</td></tr>'
        . '<tr><td bgcolor="#2D0A5E" class="la im" style="background:#2D0A5E;border-radius:0 0 28px 28px;padding:28px 48px 30px;' . TESTI . ';font-size:15px;line-height:24px;color:#dccdf5">' . $piede . '</td></tr></table></td></tr></table></body></html>';
}

/* ---------- Spedire ---------- */

function base64_righe(string $s): string
{
    return chunk_split(base64_encode($s), 76, "\r\n");
}

function intestazione(string $s): string
{
    return preg_match('/[^\x20-\x7E]/', $s) ? mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n") : $s;
}

/*
 * $m: a, oggetto, html, testo, stile, rispondi (indirizzo a cui torna la risposta), copia (copia nascosta), automatica (niente risposte automatiche),
 *     allegati [[nome, contenuto, tipo]…], da (nome di chi scrive)
 */
function spedisci(array $m): bool
{
    if (!filter_var($m['a'], FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $c = fn (): string => 'keyidea-' . bin2hex(random_bytes(12));
    [$b1, $b2, $b3] = [$c(), $c(), $c()];
    $stile = $m['stile'] ?? stile_email();
    $immagine = (string) @file_get_contents(dirname(__DIR__) . "/email/$stile.jpg");
    $corpo = "--$b1\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . base64_righe($m['testo'])
        . "\r\n--$b1\r\nContent-Type: multipart/related; boundary=\"$b2\"; type=\"text/html\"\r\n\r\n--$b2\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . base64_righe($m['html'])
        . "\r\n--$b2\r\nContent-Type: image/jpeg; name=\"keyidea.jpg\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <testata>\r\nContent-Disposition: inline; filename=\"keyidea.jpg\"\r\n\r\n" . base64_righe($immagine) . "\r\n--$b2--\r\n\r\n--$b1--\r\n";
    $tipo = "multipart/alternative; boundary=\"$b1\"";
    if (!empty($m['allegati'])) {
        $corpo = "--$b3\r\nContent-Type: $tipo\r\n\r\n$corpo";
        foreach ($m['allegati'] as [$nome, $contenuto, $t]) {
            $ascii = trim(preg_replace('/[^A-Za-z0-9._-]+/', '-', $nome) ?? '', '-') ?: 'allegato';
            $corpo .= "\r\n--$b3\r\nContent-Type: $t; name=\"$ascii\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($nome) . "\r\n\r\n" . base64_righe($contenuto);
        }
        $corpo .= "\r\n--$b3--\r\n";
        $tipo = "multipart/mixed; boundary=\"$b3\"";
    }
    $testate = ['From' => intestazione($m['da'] ?? 'Keyidea') . ' <' . MITTENTE . '>', 'MIME-Version' => '1.0', 'Content-Type' => $tipo, 'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@keyidea.it>'];
    if (!empty($m['rispondi']) && filter_var($m['rispondi'], FILTER_VALIDATE_EMAIL)) {
        $testate['Reply-To'] = $m['rispondi'];
    }
    if (!empty($m['copia'])) {
        $testate['Bcc'] = $m['copia'];
    }
    if (!empty($m['automatica'])) {
        $testate += ['Auto-Submitted' => 'auto-generated', 'X-Auto-Response-Suppress' => 'All'];
    }
    $ok = @mail($m['a'], intestazione(pulisci_riga($m['oggetto'], 200)), $corpo, $testate, PARAMETRI_MAIL);
    if (!$ok) {
        error_log('Keyidea: un\'email non è partita.');
    }
    return $ok;
}

/* ---------- I messaggi ---------- */

// Il primo nome, per salutare. Se sembra un indirizzo o una pubblicità, non si usa.
function primo_nome(string $nome): string
{
    $p = preg_split('/\s+/u', trim($nome))[0] ?? '';
    if (!preg_match('/^[\p{L}\'’.-]{2,24}$/u', $p) || preg_match('/www|http|\.\p{L}/iu', $p)) {
        return '';
    }
    return $p === mb_strtoupper($p) || $p === mb_strtolower($p) ? mb_convert_case($p, MB_CASE_TITLE) : $p;
}

const MODI = ['studio' => 'In studio ad Arezzo', 'cliente' => 'Da te, in Toscana', 'video' => 'In videochiamata', 'telefono' => 'Al telefono'];

function detto_incontro(array $i): string
{
    $g = ['', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'][(int) date('N', strtotime($i['giorno']))];
    return ucfirst($g) . ' ' . data_italiana($i['giorno']) . ', ore ' . $i['ora'];
}

// Nel riepilogo che torna a chi ha scritto non si ripetono messaggi con indirizzi web: il modulo non deve servire a spedire link ad altri
function messaggio_sicuro(string $m): string
{
    return preg_match('~https?:|www\.|<a |\[url|\b[\w-]+\.(?:com|net|org|ru|cn|top|xyz|info|biz|shop|online|site|link)\b~iu', $m) ? '' : mb_strimwidth($m, 0, 1500, '…', 'UTF-8');
}

// Conferma automatica a chi ha scritto. $i: l'incontro scelto, se c'è
function email_conferma(array $r, ?array $i = null, ?string $stile = null): array
{
    $n = primo_nome($r['nome']);
    $titolo = $i ? ($n !== '' ? "$n, ho segnato l’orario." : 'Ho segnato l’orario.') : ($n !== '' ? "Grazie $n, è arrivato tutto." : 'Grazie, è arrivato tutto.');
    $frase = $i ? 'La tua proposta per il primo incontro è arrivata. Controllo l’agenda e ti confermo giorno e ora con un’altra email.' : 'Ho ricevuto la tua richiesta. La leggo personalmente e ti ricontatto prima possibile.';
    $righe = [];
    if ($i) {
        $righe = [['Quando', detto_incontro($i)], ['Come', MODI[$i['modo']] ?? '']];
        if ($i['dove'] !== '') {
            $righe[] = ['Dove', messaggio_sicuro($i['dove']) ?: 'Come da tua indicazione'];
        }
    }
    if ($r['servizi'] !== '') {
        $righe[] = ['Di che cosa hai bisogno', $r['servizi']];
    }
    if (($m = messaggio_sicuro($r['messaggio'])) !== '') {
        $righe[] = ['Il tuo messaggio', $m];
    }
    $passi = $i ? [['Confermo l’incontro', 'Ti scrivo con tutti i dettagli per vederci o sentirci.'], ['Ci conosciamo', 'Mi racconti che cosa fai e che cosa vorresti cambiare.'], ['Ricevi il preventivo', 'Scritto, con prezzo e tempi. Gratuito e senza impegno.']]
        : [['Leggo la tua richiesta', 'Personalmente, senza passaggi in mezzo.'], ['Ci sentiamo', 'Bastano pochi minuti per capire che cosa serve davvero.'], ['Ricevi il preventivo', 'Scritto, con prezzo e tempi. Gratuito e senza impegno.']];
    $dentro = titolo_email($titolo) . p_email(esc($frase)) . ($righe ? scheda_email($righe, 'Il riepilogo') : '') . '<h2 style="margin:0 0 18px;' . LETTERE . ';font-size:22px;line-height:28px;font-weight:700;letter-spacing:-.5px;color:#2D0A5E">Che cosa succede adesso</h2>' . passi_email($passi)
        . ($i ? '' : p_email('Vuoi fare prima? Scegli tu quando parlarne.') . pulsante_email('https://www.keyidea.it/primo-incontro.html#prenota', 'Scegli giorno e ora')) . p_email('Se vuoi aggiungere qualcosa, rispondi a questa email.') . firma_email();
    $testo = "$titolo\n\n$frase\n\n" . implode('', array_map(fn ($x) => "$x[0]: $x[1]\n", $righe)) . "\nChe cosa succede adesso\n" . implode('', array_map(fn ($x, $k) => ($k + 1) . ". $x[0]. $x[1]\n", $passi, array_keys($passi)))
        . "\nSe vuoi aggiungere qualcosa, rispondi a questa email.\n\nDavid Felci\nKeyidea\n347 338 1286\nhttps://www.keyidea.it/\n\nInformativa sulla privacy: https://www.keyidea.it/privacy.html\n";
    $oggetto = $i ? 'Primo incontro: ho ricevuto la tua proposta' : 'Ho ricevuto la tua richiesta';
    $stile ??= stile_email();
    return ['a' => $r['email'], 'oggetto' => $oggetto, 'html' => foglio_email($oggetto, $frase, $dentro, true, $stile), 'testo' => $testo, 'stile' => $stile, 'rispondi' => DESTINATARIO, 'automatica' => true];
}

// Avviso allo studio: chi è, che cosa chiede, e un tocco per chiamare o rispondere
function email_studio(array $r, ?array $i = null, int $id = 0, ?string $stile = null): array
{
    $chi = $r['nome'] . ($r['azienda'] !== '' ? ', ' . $r['azienda'] : '');
    $titolo = $i ? 'Una proposta di incontro.' : 'Una richiesta nuova.';
    $righe = [['Nome', $r['nome']]];
    if ($r['azienda'] !== '') {
        $righe[] = ['Azienda', $r['azienda']];
    }
    if ($i) {
        $righe[] = ['Quando', detto_incontro($i)];
        $righe[] = ['Come', (MODI[$i['modo']] ?? '') . ($i['dove'] !== '' ? "\n" . $i['dove'] : '')];
    }
    if ($r['servizi'] !== '') {
        $righe[] = ['Servizi', $r['servizi']];
    }
    if ($r['messaggio'] !== '') {
        $righe[] = ['Messaggio', $r['messaggio']];
    }
    $righe[] = ['Email', $r['email'], 'mailto:' . $r['email']];
    if ($r['telefono'] !== '') {
        $righe[] = ['Telefono', $r['telefono'], 'tel:' . (preg_replace('/(?!^\+)[^0-9]/', '', $r['telefono']) ?? '')];
    }
    if ($r['origine'] !== '') {
        $righe[] = ['Come ti ha trovato', $r['origine']];
    }
    $link = $id ? indirizzo_sito() . 'pannello/#/richieste/' . $id : '';
    $dentro = titolo_email($titolo) . p_email($i ? 'Confermala o proponi un altro orario dal pannello.' : ($id ? 'La trovi anche nel pannello, tra quelle da rispondere.' : 'Rispondi a questa email: arriva direttamente a chi ha scritto.'))
        . scheda_email($righe) . ($link !== '' ? pulsante_email($link, $i ? 'Apri e conferma' : 'Apri nel pannello') : '');
    $testo = "$titolo\n\n" . implode('', array_map(fn ($x) => "$x[0]: $x[1]\n", $righe)) . ($link !== '' ? "\nApri nel pannello: $link\n" : '');
    $oggetto = ($i ? 'Incontro: ' : 'Richiesta: ') . $chi . (!$i && $r['servizi'] !== '' ? ' (' . mb_strimwidth($r['servizi'], 0, 50, '…', 'UTF-8') . ')' : '');
    $stile ??= stile_email();
    return ['a' => DESTINATARIO, 'oggetto' => $oggetto, 'html' => foglio_email($oggetto, $chi, $dentro, false, $stile), 'testo' => $testo, 'stile' => $stile, 'rispondi' => $r['email'], 'da' => 'Sito Keyidea'];
}

// La risposta scritta nel pannello
function email_risposta(array $r, string $oggetto, string $testo, string $firma, array $allegati = [], string $copia = ''): array
{
    $quando = data_italiana($r['arrivata']);
    $sua = trim((string) $r['messaggio']);
    $dentro = testo_in_html($testo) . firma_email($firma) . ($sua !== '' ? '<div style="height:18px;line-height:18px">&nbsp;</div>' . scheda_email([["Il $quando ci hai scritto", mb_strimwidth($sua, 0, 1500, '…', 'UTF-8')]]) : '');
    $semplice = "$testo\n\n$firma\nKeyidea\n347 338 1286\nhttps://www.keyidea.it/\n" . ($sua !== '' ? "\nIl $quando ci hai scritto:\n" . mb_strimwidth($sua, 0, 1500, '…', 'UTF-8') . "\n" : '') . "\nInformativa sulla privacy: https://www.keyidea.it/privacy.html\n";
    $stile = stile_email();
    return ['a' => $r['email'], 'oggetto' => $oggetto, 'html' => foglio_email($oggetto, mb_strimwidth(preg_replace('/\s+/u', ' ', $testo) ?? '', 0, 140, '', 'UTF-8'), $dentro, true, $stile), 'testo' => $semplice, 'stile' => $stile, 'rispondi' => DESTINATARIO, 'allegati' => $allegati, 'copia' => $copia];
}

// Messaggi per chi usa il pannello. $c: titolo, testo, numeri [[voce, valore]…], righe [[link, titolo, sotto]…], pulsante [link, scritta], nota
function email_pannello(string $a, string $oggetto, array $c): bool
{
    $dentro = titolo_email($c['titolo']) . p_email(esc($c['testo']));
    $testo = $c['titolo'] . "\n\n" . $c['testo'] . "\n";
    if (!empty($c['numeri'])) {
        $dentro .= scheda_email($c['numeri']);
        $testo .= "\n" . implode('', array_map(fn ($x) => "$x[0]: $x[1]\n", $c['numeri']));
    }
    foreach ($c['righe'] ?? [] as $r) {
        $dentro .= '<p style="margin:0;padding:14px 0;border-top:1px solid #e3d5f0;' . TESTI . ';font-size:16px;line-height:25px;color:#3d3358"><strong style="color:#2D0A5E">' . esc($r[1]) . '</strong><br>' . ($r[0] !== '' ? '<a href="' . esc($r[0]) . '" style="color:#7a10c9;font-weight:600">' . esc($r[2]) . '</a>' : esc($r[2])) . '</p>';
        $testo .= "\n- $r[1]\n  $r[2]\n" . ($r[0] !== '' ? "  $r[0]\n" : '');
    }
    if (!empty($c['pulsante'])) {
        $dentro .= '<div style="height:14px;line-height:14px">&nbsp;</div>' . pulsante_email($c['pulsante'][0], $c['pulsante'][1]);
        $testo .= "\n{$c['pulsante'][1]}: {$c['pulsante'][0]}\n";
    }
    if (!empty($c['nota'])) {
        $dentro .= p_email(esc($c['nota']), 'font-size:15px;line-height:23px;color:#66597f;');
        $testo .= "\n{$c['nota']}\n";
    }
    $stile = stile_email();
    return spedisci(['a' => $a, 'oggetto' => $oggetto, 'html' => foglio_email($oggetto, $c['testo'], $dentro, false, $stile), 'testo' => $testo, 'stile' => $stile, 'da' => 'Pannello Keyidea', 'automatica' => true]);
}

// Prove da guardare, senza spedire niente: per scegliere lo stile da Impostazioni
function email_di_prova(string $quale, string $stile): string
{
    $r = ['nome' => 'Giulia Rossi', 'azienda' => 'Ceramiche Rossi', 'email' => 'giulia@esempio.it', 'telefono' => '0575 000000', 'servizi' => 'Sito internet, Catalogo prodotti', 'messaggio' => 'Produciamo ceramica fatta a mano e vorremmo un sito nuovo con il catalogo delle collezioni. Abbiamo una fiera a maggio.', 'origine' => 'Me ne ha parlato qualcuno', 'arrivata' => adesso()];
    $i = ['giorno' => date('Y-m-d', strtotime('next tuesday')), 'ora' => '10:00', 'modo' => 'studio', 'dove' => '', 'durata' => 60];
    $m = match ($quale) {
        'studio' => email_studio($r, null, 0, $stile),
        'incontro' => email_conferma($r, $i, $stile),
        default => email_conferma($r, null, $stile),
    };
    return str_replace('cid:testata', 'data:image/jpeg;base64,' . base64_encode((string) @file_get_contents(dirname(__DIR__) . "/email/$stile.jpg")), $m['html']);
}
