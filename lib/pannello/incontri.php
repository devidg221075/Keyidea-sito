<?php
/*
 * Keyidea: prenotazione del primo incontro.
 * Chi visita il sito vede solo i posti liberi e ne propone uno; diventa un appuntamento quando lo confermi dal pannello
 * (oppure subito, se in Impostazioni hai scelto la conferma automatica). Un posto preso o bloccato non si può scegliere due volte.
 */

const ORARI_BASE = ['attivo' => true, 'giorni' => [1 => 'mp', 2 => 'mp', 3 => 'mp', 4 => 'mp', 5 => 'mp'], 'mattina' => ['09:00', '13:00'], 'pomeriggio' => ['15:00', '18:00'], 'durata' => 60, 'preavviso' => 1, 'avanti' => 30, 'automatica' => false];

function orari(): array
{
    $o = impostazione('orari');
    return is_array($o) ? $o + ORARI_BASE : ORARI_BASE;
}

function minuti(string $ora): int
{
    return (int) substr($ora, 0, 2) * 60 + (int) substr($ora, 3, 2);
}

// Tutti i posti di un giorno secondo gli orari dello studio, senza guardare che cosa è occupato
function posti_del_giorno(string $giorno, array $o): array
{
    $quali = (string) ($o['giorni'][(int) date('N', strtotime($giorno))] ?? '');
    if ($quali === '' || !lavorativo($giorno)) {
        return [];
    }
    $posti = [];
    foreach (['m' => 'mattina', 'p' => 'pomeriggio'] as $k => $parte) {
        if (str_contains($quali, $k)) {
            for ($t = minuti($o[$parte][0]); $t + $o['durata'] <= minuti($o[$parte][1]); $t += $o['durata']) {
                $posti[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
            }
        }
    }
    return $posti;
}

// [giorno => [ore libere]], dal primo giorno possibile in avanti. $tutti: anche per il pannello, che vede da oggi
function posti_liberi(): array
{
    $o = orari();
    if (!$o['attivo']) {
        return [];
    }
    $primo = scadenza(adesso(), max(1, (int) $o['preavviso']));
    $ultimo = date('Y-m-d', strtotime('+' . (int) $o['avanti'] . ' days'));
    $presi = [];
    foreach (chiedi('SELECT giorno, ora, durata FROM {incontri} WHERE occupa IS NOT NULL AND giorno BETWEEN ? AND ?', [$primo, $ultimo])->fetchAll() as $r) {
        $presi[$r['giorno']][] = [minuti($r['ora']), minuti($r['ora']) + (int) $r['durata']];
    }
    $liberi = [];
    for ($g = $primo; $g <= $ultimo; $g = date('Y-m-d', strtotime("$g +1 day"))) {
        $l = array_values(array_filter(posti_del_giorno($g, $o), function ($ora) use ($presi, $g, $o) {
            foreach ($presi[$g] ?? [] as [$da, $a]) {
                if (minuti($ora) < $a && minuti($ora) + $o['durata'] > $da) {
                    return false;
                }
            }
            return true;
        }));
        if ($l) {
            $liberi[$g] = $l;
        }
    }
    return $liberi;
}

function riga_incontro(array $i): array
{
    return ['id' => (int) $i['id'], 'richiesta' => $i['richiesta'] === null ? null : (int) $i['richiesta'], 'giorno' => $i['giorno'], 'ora' => $i['ora'], 'durata' => (int) $i['durata'], 'modo' => $i['modo'], 'dove' => $i['dove'], 'stato' => $i['stato']];
}

// Prende il posto. Falso se nel frattempo l'ha preso qualcun altro.
function prendi_posto(int $richiesta, string $giorno, string $ora, string $modo, string $dove): bool
{
    if (!in_array($ora, posti_liberi()[$giorno] ?? [], true)) {
        return false;
    }
    try {
        chiedi("INSERT INTO {incontri} (richiesta, giorno, ora, durata, modo, dove, stato, occupa) VALUES (?, ?, ?, ?, ?, ?, 'chiesto', ?)", [$richiesta, $giorno, $ora, orari()['durata'], $modo, mb_substr($dove, 0, 250), "$giorno $ora"]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return false;
        }
        throw $e;
    }
}

/* ---------- Dal pannello ---------- */

function elenco_incontri(): array
{
    $da = date('Y-m-d', strtotime('monday this week'));
    $righe = chiedi("SELECT i.*, r.nome, r.azienda, r.telefono, r.email FROM {incontri} i LEFT JOIN {richieste} r ON r.id = i.richiesta WHERE i.stato <> 'annullato' AND i.giorno >= ? ORDER BY i.giorno, i.ora LIMIT 300", [$da])->fetchAll();
    $o = orari();
    $giorni = [];
    for ($k = 0, $g = $da; $k < 35; $k++, $g = date('Y-m-d', strtotime("$g +1 day"))) {
        if ((int) date('N', strtotime($g)) < 6 || !empty($o['giorni'][(int) date('N', strtotime($g))])) {
            $giorni[] = ['giorno' => $g, 'posti' => posti_del_giorno($g, $o), 'chiuso' => !lavorativo($g)];
        }
    }
    return ['righe' => array_map(fn ($r) => riga_incontro($r) + ['nome' => $r['nome'], 'azienda' => $r['azienda'], 'telefono' => $r['telefono']], $righe), 'giorni' => $giorni, 'orari' => $o, 'modi' => MODI];
}

function leggi_incontro(int $id): array
{
    return riga_db('SELECT * FROM {incontri} WHERE id = ?', [$id]) ?? avvisa('Questo appuntamento non c\'è più.', 404);
}

function giorno_e_ora(array $d): array
{
    $g = pulisci_riga($d['giorno'] ?? '', 10);
    $o = pulisci_riga($d['ora'] ?? '', 5);
    if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $g, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $o)) {
        throw new Avviso('Controlla giorno e ora.');
    }
    return [$g, $o];
}

function gestisci_incontro(array $d, array $io): void
{
    $azione = (string) ($d['azione'] ?? '');
    if ($azione === 'blocca' || $azione === 'libera') {
        [$g, $o] = giorno_e_ora($d);
        if ($azione === 'libera') {
            chiedi("DELETE FROM {incontri} WHERE occupa = ? AND stato = 'blocco'", ["$g $o"]);
        } else {
            chiedi("INSERT IGNORE INTO {incontri} (giorno, ora, durata, stato, occupa) VALUES (?, ?, ?, 'blocco', ?)", [$g, $o, orari()['durata'], "$g $o"]);
        }
        return;
    }
    $i = leggi_incontro((int) ($d['id'] ?? 0));
    $r = leggi_richiesta((int) $i['richiesta']);
    $nota = pulisci_testo($d['nota'] ?? '', 2000);
    if ($azione === 'conferma') {
        [$g, $o] = giorno_e_ora($d);
        $dove = pulisci_riga($d['dove'] ?? '', 250);
        $spostato = $g !== $i['giorno'] || $o !== $i['ora'];
        if ($spostato && numero_db('SELECT COUNT(*) FROM {incontri} WHERE occupa = ? AND id <> ?', ["$g $o", $i['id']])) {
            throw new Avviso('A quell\'ora hai già qualcosa.');
        }
        $nuovo = ['giorno' => $g, 'ora' => $o, 'dove' => $dove] + $i;
        if ($r['email'] !== '' && !spedisci(email_incontro($r, $nuovo, 'confermato', $nota, $spostato, $io['nome']))) {
            throw new Avviso('L\'email di conferma non è partita: riprova tra poco.', 500);
        }
        chiedi("UPDATE {incontri} SET giorno = ?, ora = ?, dove = ?, stato = 'confermato', occupa = ? WHERE id = ?", [$g, $o, $dove, "$g $o", $i['id']]);
        chiedi("UPDATE {richieste} SET stato = IF(stato = 'nuova', 'attesa', stato), risposta = COALESCE(risposta, ?) WHERE id = ?", [adesso(), $r['id']]);
        scrivi_diario((int) $r['id'], 'incontro', detto_incontro($nuovo) . ($dove !== '' ? "\n$dove" : '') . ($nota !== '' ? "\n\n$nota" : ''), $spostato ? 'spostato e confermato' : 'confermato');
    } elseif ($azione === 'annulla') {
        if ($r['email'] !== '' && !empty($d['avvisa']) && !spedisci(email_incontro($r, $i, 'annullato', $nota, false, $io['nome']))) {
            throw new Avviso('L\'email non è partita: riprova tra poco.', 500);
        }
        chiedi("UPDATE {incontri} SET stato = 'annullato', occupa = NULL WHERE id = ?", [$i['id']]);
        scrivi_diario((int) $r['id'], 'incontro', detto_incontro($i) . ($nota !== '' ? "\n\n$nota" : ''), 'annullato');
    } else {
        throw new Avviso('Azione non riconosciuta.', 400);
    }
}

// Email al cliente quando l'incontro è confermato (con il file per il calendario) o annullato
function email_incontro(array $r, array $i, string $stato, string $nota, bool $spostato, string $firma): array
{
    $n = primo_nome($r['nome']);
    $quando = detto_incontro($i);
    if ($stato === 'annullato') {
        $titolo = 'Dobbiamo cambiare giorno.';
        $frase = "L’incontro di " . lcfirst($quando) . ' non si può fare.';
        $dentro = titolo_email($titolo) . p_email(esc($frase)) . ($nota !== '' ? testo_in_html($nota) : '') . p_email('Scegli un altro momento, oppure chiamami: troviamo insieme l’orario giusto.') . pulsante_email('https://www.keyidea.it/primo-incontro.html#prenota', 'Scegli un altro orario') . firma_email($firma);
        $oggetto = 'Primo incontro: cambiamo giorno';
        $righe = [];
    } else {
        $titolo = $spostato ? ($n !== '' ? "$n, ti propongo un altro orario." : 'Ti propongo un altro orario.') : ($n !== '' ? "$n, ci vediamo presto." : 'Ci vediamo presto.');
        $titolo = $i['modo'] === 'telefono' && !$spostato ? ($n !== '' ? "$n, ci sentiamo presto." : 'Ci sentiamo presto.') : $titolo;
        $frase = $spostato ? 'All’ora che avevi scelto non posso. Ti ho segnato questo appuntamento: se non ti va bene rispondi a questa email.' : 'Il primo incontro è confermato.';
        $dove = $i['dove'] !== '' ? $i['dove'] : ($i['modo'] === 'studio' ? 'Via XXV Aprile 12, 52100 Arezzo' : ($i['modo'] === 'telefono' ? ($r['telefono'] !== '' ? 'Ti chiamo al ' . $r['telefono'] : 'Chiamami al 347 338 1286') : ''));
        $righe = [['Quando', $quando], ['Come', MODI[$i['modo']] ?? '']];
        if ($dove !== '') {
            $righe[] = [$i['modo'] === 'video' ? 'Link' : 'Dove', ($i['modo'] === 'studio' && $i['dove'] === '' ? 'Sede operativa: ' : '') . $dove, preg_match('~^https://\S+$~', $dove) ? $dove : ($i['modo'] === 'studio' ? 'https://www.google.com/maps/search/?api=1&query=Via+XXV+Aprile+12+52100+Arezzo' : '')];
        }
        $dentro = titolo_email($titolo) . p_email(esc($frase)) . scheda_email($righe) . ($nota !== '' ? testo_in_html($nota) : '')
            . p_email('Se li hai, porta logo, un catalogo o un volantino, l’indirizzo del sito e qualche esempio che ti piace. Non serve preparare altro.') . p_email('In allegato c’è il file per aggiungerlo al calendario. Se cambia qualcosa, rispondi a questa email o chiamami.') . firma_email($firma);
        $oggetto = ($spostato ? 'Primo incontro, nuovo orario: ' : 'Primo incontro confermato: ') . lcfirst($quando);
    }
    $testo = "$titolo\n\n$frase\n\n" . implode('', array_map(fn ($x) => "$x[0]: $x[1]\n", $righe)) . ($nota !== '' ? "\n$nota\n" : '') . "\n$firma\nKeyidea\n347 338 1286\nhttps://www.keyidea.it/\n\nInformativa sulla privacy: https://www.keyidea.it/privacy.html\n";
    $stile = stile_email();
    return ['a' => $r['email'], 'oggetto' => $oggetto, 'html' => foglio_email($oggetto, $frase, $dentro, true, $stile), 'testo' => $testo, 'stile' => $stile, 'rispondi' => DESTINATARIO,
        'allegati' => $stato === 'confermato' ? [['primo-incontro-keyidea.ics', calendario($i, 'Primo incontro con Keyidea', $righe[2][1] ?? ''), 'text/calendar; charset=UTF-8']] : []];
}

// Un file che si apre con Google Calendar, Apple, Outlook
function calendario(array $i, string $titolo, string $dove): string
{
    $t = fn (string $s): string => str_replace(["\\", ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $s);
    $da = strtotime("{$i['giorno']} {$i['ora']}");
    $r = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Keyidea//Primo incontro//IT', 'METHOD:PUBLISH', 'BEGIN:VEVENT', 'UID:incontro-' . $i['id'] . '@keyidea.it', 'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'DTSTART:' . gmdate('Ymd\THis\Z', $da), 'DTEND:' . gmdate('Ymd\THis\Z', $da + (int) $i['durata'] * 60),
        'SUMMARY:' . $t($titolo), 'LOCATION:' . $t($dove), 'DESCRIPTION:' . $t('Keyidea, 347 338 1286'), 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $t($titolo), 'TRIGGER:-PT2H', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'];
    return implode("\r\n", array_map(fn ($x) => implode("\r\n ", mb_str_split($x, 60)), $r)) . "\r\n";
}

function salva_orari(array $d): void
{
    $o = orari();
    $ora = function (string $k, int $i) use ($d, $o): string {
        $x = pulisci_riga($d[$k][$i] ?? $o[$k][$i], 5);
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $x) ? $x : avvisa('Controlla gli orari.');
    };
    $n = ['attivo' => !empty($d['attivo']), 'automatica' => !empty($d['automatica']), 'giorni' => [], 'mattina' => [$ora('mattina', 0), $ora('mattina', 1)], 'pomeriggio' => [$ora('pomeriggio', 0), $ora('pomeriggio', 1)],
        'durata' => in_array((int) ($d['durata'] ?? 60), [30, 45, 60, 90], true) ? (int) $d['durata'] : 60, 'preavviso' => min(10, max(1, (int) ($d['preavviso'] ?? 1))), 'avanti' => min(90, max(7, (int) ($d['avanti'] ?? 30)))];
    foreach ((array) ($d['giorni'] ?? []) as $k => $v) {
        if ((int) $k >= 1 && (int) $k <= 7 && in_array($v, ['m', 'p', 'mp'], true)) {
            $n['giorni'][(int) $k] = $v;
        }
    }
    if (minuti($n['mattina'][0]) >= minuti($n['mattina'][1]) || minuti($n['pomeriggio'][0]) >= minuti($n['pomeriggio'][1]) || minuti($n['mattina'][1]) > minuti($n['pomeriggio'][0])) {
        throw new Avviso('Gli orari si sovrappongono o finiscono prima di cominciare.');
    }
    salva_impostazione('orari', $n);
}
