<?php
/*
 * Pannello Keyidea: le richieste arrivate dai moduli, le risposte, i preventivi.
 * Stati: «nuova» (tocca a te rispondere), «attesa» (hai risposto, tocca al cliente), «evasa» (finita). L'esito dice com'è andata.
 */

const MODULI = ['preventivo' => 'Preventivo', 'incontro' => 'Primo incontro', 'mano' => 'Inserita a mano'];
const ESITI = ['accettato' => 'Preventivo accettato', 'rifiutato' => 'Non se n’è fatto niente', 'altro' => 'Risolta senza preventivo'];
const PESO_RISPOSTA = 8000000;   // allegati di una risposta, tutti insieme: oltre, molte caselle rifiutano l'email
const TIPI_ALLEGATO = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'zip' => 'application/zip',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'odt' => 'application/vnd.oasis.opendocument.text', 'txt' => 'text/plain'];

/* ---------- Arrivo ---------- */

// Salva una richiesta e ne dà il numero. Con lo stesso gettone (invio riprovato) ridà quella che c'è già.
function salva_richiesta(array $r, string $gettone = ''): int
{
    $ora = adesso();
    $campi = ['gettone' => $gettone !== '' ? hash('sha256', $gettone) : null, 'arrivata' => $ora, 'mossa' => $ora, 'scade' => scadenza($ora), 'modulo' => $r['modulo'], 'nome' => mb_substr($r['nome'], 0, 120), 'email' => $r['email'], 'telefono' => $r['telefono'],
        'azienda' => $r['azienda'], 'servizi' => mb_substr($r['servizi'], 0, 400), 'origine' => $r['origine'], 'messaggio' => $r['messaggio']];
    chiedi('INSERT INTO {richieste} (' . implode(', ', array_keys($campi)) . ') VALUES (' . implode(', ', array_fill(0, count($campi), '?')) . ') ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', array_values($campi));
    return ultimo_id();
}

function richiesta_a_mano(array $d): int
{
    $r = ['modulo' => 'mano', 'nome' => pulisci_riga($d['nome'] ?? '', 100), 'email' => mb_strtolower(pulisci_riga($d['email'] ?? '', 254)), 'telefono' => pulisci_riga($d['telefono'] ?? '', 40), 'azienda' => pulisci_riga($d['azienda'] ?? '', 150),
        'servizi' => pulisci_riga($d['servizi'] ?? '', 200), 'origine' => pulisci_riga($d['origine'] ?? '', 60), 'messaggio' => pulisci_testo($d['messaggio'] ?? '', 5000)];
    if ($r['nome'] === '') {
        throw new Avviso('Scrivi il nome di chi ha chiesto.');
    }
    if ($r['email'] !== '' && !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Avviso('Controlla l\'indirizzo email.');
    }
    if ($r['email'] === '' && $r['telefono'] === '') {
        throw new Avviso('Scrivi almeno uno tra email e telefono.');
    }
    $id = salva_richiesta($r);
    chiedi('UPDATE {richieste} SET avvisata = 1 WHERE id = ?', [$id]);
    conta_invio('mano', $r['origine']);
    return $id;
}

/* ---------- Elenco e card ---------- */

function riga_elenco(array $r): array
{
    return ['id' => (int) $r['id'], 'arrivata' => $r['arrivata'], 'scade' => $r['scade'], 'restano' => $r['stato'] === 'nuova' ? restano($r['scade']) : null, 'modulo' => $r['modulo'], 'nome' => $r['nome'], 'azienda' => $r['azienda'],
        'servizi' => $r['servizi'], 'sintesi' => mb_strimwidth(preg_replace('/\s+/u', ' ', (string) $r['messaggio']) ?? '', 0, 160, '…', 'UTF-8'), 'stato' => $r['stato'], 'esito' => $r['esito'], 'risposta' => $r['risposta'], 'evasa' => $r['evasa'],
        'ricorda' => $r['ricorda'], 'una' => $r['una_tantum'] === null ? null : (int) $r['una_tantum'], 'mese' => $r['mensile'] === null ? null : (int) $r['mensile'], 'avvisata' => (bool) $r['avvisata']];
}

function card_richieste(): array
{
    $oggi = date('Y-m-d');
    $c = riga_db("SELECT SUM(stato = 'nuova' AND scade >= ?) AS nuove, SUM(stato = 'nuova' AND scade < ?) AS ritardo, SUM(stato = 'attesa') AS attesa, SUM(stato = 'attesa' AND ricorda <= ?) AS ricorda, COALESCE(SUM(IF(stato = 'attesa', una_tantum, 0)), 0) AS una, COALESCE(SUM(IF(stato = 'attesa', mensile, 0)), 0) AS mese FROM {richieste}", [$oggi, $oggi, $oggi]);
    $da = date('Y-m-d H:i:s', strtotime('-30 days'));
    return array_map('intval', $c ?? []) + ['ricevute' => numero_db('SELECT COUNT(*) FROM {richieste} WHERE stato <> \'spam\' AND arrivata > ?', [$da]), 'spam' => numero_db("SELECT COUNT(*) FROM {richieste} WHERE stato = 'spam'"), 'evase' => numero_db("SELECT COUNT(*) FROM {richieste} WHERE stato = 'evasa' AND evasa > ?", [$da]),
        'incontri' => numero_db("SELECT COUNT(*) FROM {incontri} WHERE stato = 'chiesto' AND giorno >= ?", [$oggi])];
}

function elenco_richieste(array $f): array
{
    $oggi = date('Y-m-d');
    $viste = [
        'ritardo' => [["stato = 'nuova'", 'scade < ?'], [$oggi], 'scade, arrivata'],
        'attesa' => [["stato = 'attesa'"], [], 'ricorda IS NULL, ricorda, mossa DESC'],
        'evase' => [["stato = 'evasa'"], [], 'evasa DESC'],
        'tutte' => [["stato <> 'spam'"], [], 'arrivata DESC'],
        'spam' => [["stato = 'spam'"], [], 'mossa DESC'],
        'nuove' => [["stato = 'nuova'"], [], 'scade, arrivata'],
    ];
    $vista = $f['vista'] ?? 'nuove';
    [$dove, $v, $ordine] = $viste[is_string($vista) ? $vista : 'nuove'] ?? $viste['nuove'];
    if (isset(MODULI[$f['modulo'] ?? ''])) {
        $dove[] = 'modulo = ?';
        $v[] = $f['modulo'];
    }
    foreach (array_slice(array_filter(explode(' ', pulisci_riga($f['cerca'] ?? '', 80))), 0, 5) as $parola) {
        $dove[] = "CONCAT_WS(' ', nome, azienda, email, telefono, servizi, messaggio) LIKE ?";
        $v[] = '%' . addcslashes($parola, '%_\\') . '%';
    }
    $dove = implode(' AND ', $dove);
    $da = max(0, (int) ($f['da'] ?? 0));
    $righe = chiedi("SELECT * FROM {richieste} WHERE $dove ORDER BY $ordine, id DESC LIMIT 51 OFFSET $da", $v)->fetchAll();
    return ['righe' => array_map('riga_elenco', array_slice($righe, 0, 50)), 'altre' => count($righe) > 50, 'quante' => numero_db("SELECT COUNT(*) FROM {richieste} WHERE $dove", $v)];
}

/* ---------- Una richiesta ---------- */

function leggi_richiesta(int $id): array
{
    return riga_db('SELECT * FROM {richieste} WHERE id = ?', [$id]) ?? avvisa('Questa richiesta non c\'è più.', 404);
}

function dettaglio_richiesta(int $id): array
{
    $r = leggi_richiesta($id);
    $stesse = $r['email'] !== '' ? chiedi('SELECT id, arrivata, modulo, servizi, stato, esito FROM {richieste} WHERE email = ? AND id <> ? ORDER BY arrivata DESC LIMIT 5', [$r['email'], $id])->fetchAll() : [];
    $i = riga_db("SELECT * FROM {incontri} WHERE richiesta = ? AND stato <> 'annullato' ORDER BY id DESC LIMIT 1", [$id]);
    return ['email' => $r['email'], 'telefono' => $r['telefono'], 'origine' => $r['origine'], 'messaggio' => (string) $r['messaggio'], 'diario' => chiedi('SELECT id, quando, tipo, oggetto, testo FROM {diario} WHERE richiesta = ? ORDER BY quando, id', [$id])->fetchAll(),
        'stesse' => $stesse, 'incontro' => $i ? riga_incontro($i) : null, 'cancellazione' => si_cancella($r)] + riga_elenco($r);
}

function scrivi_diario(int $id, string $tipo, string $testo = '', string $oggetto = ''): void
{
    chiedi('INSERT INTO {diario} (richiesta, quando, tipo, oggetto, testo) VALUES (?, ?, ?, ?, ?)', [$id, adesso(), $tipo, mb_substr($oggetto, 0, 250), $testo]);
    if ($tipo !== 'nota') {   // una nota è un appunto, non un contatto: non allunga la conservazione
        chiedi('UPDATE {richieste} SET mossa = ? WHERE id = ?', [adesso(), $id]);
    }
}

function cambia_stato(int $id, string $azione, string $testo, string $esito): void
{
    $r = leggi_richiesta($id);
    if ($azione === 'nota') {
        if ($testo === '') {
            throw new Avviso('Scrivi la nota.');
        }
    } elseif ($azione === 'telefono' || $azione === 'attesa') {
        chiedi("UPDATE {richieste} SET stato = 'attesa', esito = '', evasa = NULL, risposta = COALESCE(risposta, ?) WHERE id = ?", [adesso(), $id]);
    } elseif ($azione === 'evadi') {
        if (!isset(ESITI[$esito])) {
            throw new Avviso('Scegli com\'è andata.');
        }
        chiedi("UPDATE {richieste} SET stato = 'evasa', esito = ?, evasa = ?, risposta = COALESCE(risposta, ?), ricorda = NULL WHERE id = ?", [$esito, adesso(), adesso(), $id]);
        $testo = trim(ESITI[$esito] . '. ' . $testo);
    } elseif ($azione === 'spam') {
        // Esce dagli elenchi e dai numeri, libera l'orario che aveva chiesto e si cancella da sola dopo pochi giorni. Nessuna email parte
        chiedi("UPDATE {richieste} SET stato = 'spam', esito = '', evasa = NULL, ricorda = NULL, una_tantum = NULL, mensile = NULL WHERE id = ?", [$id]);
        chiedi("UPDATE {incontri} SET stato = 'annullato', occupa = NULL WHERE richiesta = ?", [$id]);
    } elseif ($azione === 'riapri') {
        // Riaperta: i giorni ripartono da oggi
        chiedi("UPDATE {richieste} SET stato = 'nuova', esito = '', evasa = NULL, scade = ? WHERE id = ?", [scadenza(adesso()), $id]);
    } else {
        throw new Avviso('Azione non riconosciuta.', 400);
    }
    scrivi_diario((int) $r['id'], $azione, $testo);
}

// Importo del preventivo (una tantum e al mese, IVA esclusa) e giorno in cui farsi ricordare di risentire il cliente
function salva_preventivo(int $id, array $d): void
{
    $r = leggi_richiesta($id);
    $euro = function ($x): ?int {
        $x = str_replace(['.', ' ', '€'], '', pulisci_riga($x ?? '', 20));
        if ($x === '') {
            return null;
        }
        if (!preg_match('/^\d{1,8}(?:,\d{1,2})?$/', $x)) {
            throw new Avviso('Scrivi gli importi in euro, per esempio 1.200.');
        }
        return (int) round((float) str_replace(',', '.', $x));
    };
    $g = pulisci_riga($d['ricorda'] ?? '', 10);
    if ($g !== '' && (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $g, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
        throw new Avviso('Controlla la data del promemoria.');
    }
    $fine = si_cancella($r);
    if ($g !== '' && $fine !== null && $g > $fine) {
        throw new Avviso('Questa richiesta si cancella il ' . date('j/n/Y', strtotime($fine)) . ': scegli un giorno prima. Se vi risentite, i giorni ripartono.');
    }
    chiedi('UPDATE {richieste} SET una_tantum = ?, mensile = ?, ricorda = ? WHERE id = ?', [$euro($d['una'] ?? ''), $euro($d['mese'] ?? ''), $g === '' ? null : $g, $id]);
}

function file_risposta(): array
{
    $f = $_FILES['file'] ?? null;
    $o = [];
    $peso = 0;
    foreach ($f ? (array) $f['name'] : [] as $i => $nome) {
        $errore = ((array) $f['error'])[$i];
        if ($errore === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $nome = pulisci_riga(basename(str_replace('\\', '/', (string) $nome)), 120);
        $dove = ((array) $f['tmp_name'])[$i];
        if ($errore !== UPLOAD_ERR_OK || !is_uploaded_file($dove)) {
            throw new Avviso("Il file «{$nome}» non è arrivato: forse è troppo grande.");
        }
        $tipo = TIPI_ALLEGATO[strtolower(pathinfo($nome, PATHINFO_EXTENSION))] ?? avvisa("Il file «{$nome}» non si può allegare. Vanno bene PDF, immagini, documenti, fogli di calcolo e zip.");
        $c = (string) file_get_contents($dove);
        $peso += strlen($c);
        if ($peso > PESO_RISPOSTA) {
            throw new Avviso('Gli allegati pesano più di 8 MB in tutto: molte caselle rifiuterebbero l\'email.');
        }
        if ($c === '' || ($tipo === 'application/pdf' && !str_contains(substr($c, 0, 1024), '%PDF-')) || (str_starts_with($tipo, 'image/') && (@getimagesizefromstring($c)['mime'] ?? '') !== $tipo)) {
            throw new Avviso("Il file «{$nome}» sembra rovinato: aprilo e salvalo di nuovo.");
        }
        $o[] = [$nome, $c, $tipo];
    }
    return $o;
}

function rispondi_richiesta(int $id, array $utente, array $d): void
{
    $r = leggi_richiesta($id);
    $oggetto = pulisci_riga($d['oggetto'] ?? '', 200);
    $testo = pulisci_testo($d['testo'] ?? '', 20000);
    if ($r['email'] === '') {
        throw new Avviso('Non ha lasciato un indirizzo email: va chiamato.');
    }
    if ($oggetto === '' || $testo === '') {
        throw new Avviso('Scrivi l\'oggetto e la risposta.');
    }
    if (preg_match('/\{(nome|azienda)\}/', $testo . $oggetto)) {
        throw new Avviso('Nel testo c\'è ancora {nome} o {azienda}: sostituiscilo prima di mandare.');
    }
    if (preg_match('/^\s*(?:[-•]|\d+\.)\s*$/mu', $testo)) {
        throw new Avviso('C\'è un punto dell\'elenco rimasto vuoto: riempilo o toglilo.');
    }
    $file = file_risposta();
    if (!spedisci(email_risposta($r, $oggetto, $testo, $utente['nome'], $file, !empty($d['copia']) ? DESTINATARIO : ''))) {
        throw new Avviso('L\'email non è partita. Il testo è ancora qui: riprova tra poco.', 500);
    }
    // Da qui in poi l'email è partita: un problema del database non deve far credere il contrario
    try {
        if ($r['stato'] === 'nuova') {
            chiedi("UPDATE {richieste} SET stato = 'attesa', risposta = COALESCE(risposta, ?) WHERE id = ?", [adesso(), $id]);
        }
        $nomi = implode(', ', array_column($file, 0));
        scrivi_diario($id, 'risposta', $testo . ($nomi !== '' ? "\n\nAllegati: $nomi" : ''), $oggetto);
        if ((int) ($d['pronta'] ?? 0)) {
            chiedi('UPDATE {pronte} SET usata = usata + 1 WHERE id = ?', [(int) $d['pronta']]);
        }
    } catch (Throwable $e) {
        error_log('Pannello Keyidea: risposta partita ma non segnata (richiesta ' . $id . ').');
    }
}

function elimina_richiesta(int $id): void
{
    leggi_richiesta($id);
    chiedi('DELETE FROM {diario} WHERE richiesta = ?', [$id]);
    chiedi('DELETE FROM {incontri} WHERE richiesta = ?', [$id]);
    chiedi('DELETE FROM {richieste} WHERE id = ?', [$id]);
}

/* ---------- Numeri del periodo ---------- */

function numeri_richieste(string $da, string $a): array
{
    $righe = chiedi('SELECT modulo, stato, esito, arrivata, risposta, scade, una_tantum, mensile FROM {richieste} WHERE stato <> \'spam\' AND arrivata BETWEEN ? AND ?', ["$da 00:00:00", "$a 23:59:59"])->fetchAll();
    $o = ['ricevute' => count($righe), 'nuove' => 0, 'ritardo' => 0, 'attesa' => 0, 'accettato' => 0, 'rifiutato' => 0, 'altro' => 0, 'puntuali' => 0, 'risposte' => 0, 'giorni' => null, 'una' => 0, 'mese' => 0, 'attesa_una' => 0, 'attesa_mese' => 0];
    $oggi = date('Y-m-d');
    $tempi = [];
    foreach ($righe as $r) {
        $o[$r['stato'] === 'nuova' ? ($r['scade'] < $oggi ? 'ritardo' : 'nuove') : ($r['stato'] === 'attesa' ? 'attesa' : $r['esito'])]++;
        if ($r['risposta'] !== null && $r['modulo'] !== 'mano') {
            $o['risposte']++;
            $o['puntuali'] += substr($r['risposta'], 0, 10) <= $r['scade'] ? 1 : 0;
            $tempi[] = max(0, restano(substr($r['risposta'], 0, 10), substr($r['arrivata'], 0, 10)));
        }
        $k = $r['esito'] === 'accettato' ? '' : ($r['stato'] === 'attesa' ? 'attesa_' : null);
        if ($k !== null) {
            $o[$k . 'una'] += (int) $r['una_tantum'];
            $o[$k . 'mese'] += (int) $r['mensile'];
        }
    }
    $o['giorni'] = $tempi ? round(array_sum($tempi) / count($tempi), 1) : null;
    return $o;
}
