<?php
/*
 * Pannello Keyidea: lavori automatici. Promemoria della mattina, riepilogo del mese, pulizia.
 * Non serve programmare niente sul server: li fa partire la prima visita al sito (o al pannello) della giornata.
 */

// Vero una volta sola al giorno, anche se due visite arrivano insieme
function tocca_a_me(string $lavoro, string $segno): bool
{
    $prima = impostazione($lavoro, '');
    if ($prima === $segno) {
        return false;
    }
    if ($prima === '') {
        return chiedi('INSERT IGNORE INTO {impostazioni} (chiave, valore) VALUES (?, ?)', [$lavoro, json_encode($segno)])->rowCount() === 1;
    }
    return chiedi('UPDATE {impostazioni} SET valore = ? WHERE chiave = ? AND valore = ?', [json_encode($segno), $lavoro, json_encode($prima)])->rowCount() === 1;
}

function lavori_del_giorno(): void
{
    try {
        if (!db() || !impostazione('tabelle')) {
            return;
        }
        tabelle_pronte();
        $oggi = date('Y-m-d');
        if (tocca_a_me('fatto_pulizia', $oggi)) {
            pulizia();
            scrivi_informativa();   // dopo un aggiornamento del sito le pagine tornano ai tempi di partenza: qui si rimettono quelli scelti
        }
        if ((int) date('G') < 8) {
            return;
        }
        if (impostazione('promemoria', true) && lavorativo($oggi) && tocca_a_me('fatto_promemoria', $oggi)) {
            promemoria();
        }
        if (impostazione('mensile', true) && tocca_a_me('fatto_mensile', date('Y-m'))) {
            riepilogo_mensile();
        }
    } catch (Throwable $e) {
        error_log('Keyidea: lavori del giorno del pannello non riusciti (' . basename($e->getFile()) . ':' . $e->getLine() . ').');
    }
}

function destinatario_pannello(): string
{
    return (string) (riga_db("SELECT email FROM {utenti} WHERE password <> '' ORDER BY id LIMIT 1")['email'] ?? '');
}

// Quando mancano 2 giorni, l'ultimo giorno e ogni giorno lavorativo dopo; preventivi da ricordare; incontri di oggi
function promemoria(): void
{
    $oggi = date('Y-m-d');
    $righe = [];
    $conto = ['ritardo' => 0, 'scade' => 0, 'risenti' => 0, 'incontri' => 0, 'dati' => 0];
    $chi = fn (array $r): string => $r['nome'] . ($r['azienda'] !== '' ? ', ' . $r['azienda'] : '');
    $link = fn ($id): string => indirizzo_sito() . 'pannello/#/richieste/' . $id;
    foreach (chiedi("SELECT i.*, r.nome, r.azienda FROM {incontri} i JOIN {richieste} r ON r.id = i.richiesta WHERE i.giorno = ? AND i.stato IN ('chiesto', 'confermato') ORDER BY i.ora", [$oggi])->fetchAll() as $r) {
        $righe[] = [$link($r['richiesta']), 'Oggi alle ' . $r['ora'] . ($r['stato'] === 'chiesto' ? ', ancora da confermare' : ''), $chi($r) . '. ' . (MODI[$r['modo']] ?? '')];
        $conto['incontri']++;
    }
    foreach (chiedi("SELECT * FROM {richieste} WHERE stato = 'nuova' ORDER BY scade, arrivata LIMIT 100")->fetchAll() as $r) {
        $n = restano($r['scade']);
        if ($n < 0 || $n === 0 || $n === 2) {
            $righe[] = [$link($r['id']), $n < 0 ? 'In ritardo di ' . (-$n === 1 ? 'un giorno lavorativo' : -$n . ' giorni lavorativi') : ($n === 0 ? 'Ultimo giorno per rispondere' : 'Restano 2 giorni lavorativi'), $chi($r)];
            $conto[$n < 0 ? 'ritardo' : 'scade']++;
        }
    }
    foreach (chiedi("SELECT * FROM {richieste} WHERE stato = 'attesa' AND ricorda <= ? ORDER BY ricorda LIMIT 50", [$oggi])->fetchAll() as $r) {
        $righe[] = [$link($r['id']), 'Da risentire', $chi($r)];
        $conto['risenti']++;
    }
    // Una volta alla settimana, il primo giorno di lavoro: chi sta per essere cancellato, e le email che il pannello non può togliere da solo
    if (tocca_a_me('fatto_privacy', date('o-W'))) {
        foreach (in_cancellazione(date('Y-m-d', strtotime('+7 days')), 15) as $r) {
            $righe[] = [$link($r['id']), 'Si cancella il ' . date('j/n', strtotime(max($r['quando'], $oggi))), $chi($r) . '. Se ti interessa ancora, risentilo prima. Altrimenti togli anche le sue email dalla posta'];
            $conto['dati']++;
        }
        if (controllo_da_rifare()) {
            $righe[] = [indirizzo_sito() . 'pannello/#/privacy', 'Controllo privacy dell’anno', 'Pochi minuti: l’elenco è nel pannello'];
            $conto['dati']++;
        }
    }
    $a = destinatario_pannello();
    if (!$righe || $a === '') {
        return;
    }
    $parti = array_filter([$conto['incontri'] ? $conto['incontri'] . ($conto['incontri'] === 1 ? ' incontro oggi' : ' incontri oggi') : '', $conto['ritardo'] ? $conto['ritardo'] . ' in ritardo' : '', $conto['scade'] ? $conto['scade'] . ($conto['scade'] === 1 ? ' in scadenza' : ' in scadenza') : '', $conto['risenti'] ? $conto['risenti'] . ' da risentire' : '', $conto['dati'] ? 'privacy' : '']);
    email_pannello($a, 'Oggi: ' . implode(', ', $parti), ['titolo' => 'La tua giornata.', 'testo' => count($righe) === 1 ? 'C’è una cosa da guardare.' : 'Ci sono ' . count($righe) . ' cose da guardare.', 'righe' => array_slice($righe, 0, 20), 'pulsante' => [indirizzo_sito() . 'pannello/', 'Apri il pannello'], 'nota' => 'Questo messaggio arriva solo quando c’è qualcosa da fare. Si spegne da Impostazioni.']);
}

function riepilogo_mensile(): void
{
    $a = destinatario_pannello();
    $da = date('Y-m-01', strtotime('first day of last month'));
    $fine = date('Y-m-t', strtotime($da));
    $o = totali_periodo($da, $fine);
    if ($a === '' || $o['visite'] === 0) {
        return;
    }
    $s = statistiche($da, $fine);
    $r = numeri_richieste($da, $fine);
    $prima = totali_periodo(...[date('Y-m-01', strtotime("$da -1 month")), date('Y-m-t', strtotime("$da -1 month"))]);
    $diff = fn (int $x, int $y): string => number_format($x, 0, ',', '.') . ($y ? ' (' . ($x >= $y ? '+' : '−') . abs((int) round(($x - $y) / $y * 100)) . '% sul mese prima)' : '');
    $mese = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'][(int) substr($da, 5, 2) - 1];
    $euro = fn (int $una, int $m): string => trim(($una ? number_format($una, 0, ',', '.') . ' €' : '') . ($una && $m ? ' e ' : '') . ($m ? number_format($m, 0, ',', '.') . ' € al mese' : '')) ?: 'Nessuno';
    $numeri = [['Visite', $diff($o['visite'], $prima['visite'])], ['Pagine viste', $diff($o['pagine'], $prima['pagine'])], ['Richieste dal sito', $diff($o['richieste'], $prima['richieste'])], ['Clic su telefono ed email', $diff($o['clic'], $prima['clic'])],
        ['Preventivi accettati', $r['accettato'] . ($r['accettato'] ? ', ' . $euro($r['una'], $r['mese']) : '')], ['Preventivi in attesa', $euro($r['attesa_una'], $r['attesa_mese'])]];
    $piu = array_map(fn ($x) => ($s['titoli'][$x[0]] ?? $x[0]) . ' (' . number_format($x[1], 0, ',', '.') . ')', array_slice($s['elenchi']['pagina'], 0, 5));
    $numeri[] = ['Pagine più viste', implode("\n", $piu)];
    email_pannello($a, 'Il sito a ' . $mese . ': ' . $o['visite'] . ' visite, ' . $o['richieste'] . ' richieste', ['titolo' => 'Com’è andato ' . $mese . '.', 'testo' => 'I numeri del sito e, sotto, che cosa si può migliorare.', 'numeri' => $numeri, 'righe' => array_map(fn ($c) => ['', $c[1], $c[2]], $s['consigli']),
        'pulsante' => [indirizzo_sito() . "pannello/#/statistiche?dal=$da&al=$fine", 'Apri le statistiche'], 'nota' => 'Arriva una volta al mese. Si spegne da Impostazioni.']);
}

// Cambiano le chiusure dello studio: si rifanno i conti delle richieste aperte
function ricalcola_scadenze(): void
{
    chiusure(true);
    foreach (chiedi("SELECT r.id, r.arrivata, (SELECT MAX(d.quando) FROM {diario} d WHERE d.richiesta = r.id AND d.tipo = 'riapri') AS riaperta FROM {richieste} r WHERE r.stato = 'nuova'")->fetchAll() as $r) {
        chiedi('UPDATE {richieste} SET scade = ? WHERE id = ?', [scadenza($r['riaperta'] ?? $r['arrivata']), $r['id']]);
    }
}
