<?php
/*
 * Pannello Keyidea: dati personali. Tempi di conservazione, pulizia automatica, copia o cancellazione dei dati di una persona.
 * I tempi scelti qui si scrivono anche nell'informativa del sito: pannello e pagina dicono sempre la stessa cosa.
 */

const ANNI_CLIENTI = 10;              // corrispondenza e documenti dei clienti: art. 2220 del Codice civile, non si accorcia
const NON_CLIENTE = "esito <> 'accettato' AND stato <> 'spam'";
// Ultimo contatto: l'ultima cosa scritta o detta oppure, se viene dopo, il giorno dell'incontro. Finché l'incontro non è passato la richiesta resta
const CONTATTO = "GREATEST(mossa, COALESCE((SELECT CAST(MAX(i.giorno) AS DATETIME) FROM {incontri} i WHERE i.richiesta = {richieste}.id AND i.stato IN ('chiesto', 'confermato')), mossa))";

// Si ragiona a giorni interi: quello che scade oggi si cancella oggi, a qualunque ora sia arrivato
function scadute(string $cosa, int $tempo = 0): string
{
    return date('Y-m-d 00:00:00', strtotime(limite($cosa, $tempo) . ' +1 day'));
}

// Il giorno in cui una richiesta si cancella da sola, o null se è di un cliente
function si_cancella(array $r): ?string
{
    if ($r['esito'] === 'accettato') {
        return null;
    }
    $k = $r['stato'] === 'spam' ? 'spam' : 'richieste';
    $da = $k === 'spam' ? $r['mossa'] : (string) chiedi('SELECT ' . CONTATTO . ' FROM {richieste} WHERE id = ?', [$r['id']])->fetchColumn();
    return date('Y-m-d', strtotime($da . ' +' . tempo($k) . ' ' . TEMPI[$k][0]));
}

function pulizia(): int
{
    cartella_codici();
    $tolte = 0;
    foreach (chiedi("SELECT id FROM {richieste} WHERE (stato = 'spam' AND mossa < ?) OR (esito = 'accettato' AND mossa < ?) OR (" . NON_CLIENTE . ' AND ' . CONTATTO . ' < ?) LIMIT 500', [scadute('spam'), date('Y-m-d H:i:s', strtotime('-' . ANNI_CLIENTI . ' years')), scadute('richieste')])->fetchAll() as $r) {
        elimina_richiesta((int) $r['id']);
        $tolte++;
    }
    chiedi('DELETE FROM {incontri} WHERE giorno < ? AND richiesta IS NULL', [date('Y-m-d', strtotime('-1 month'))]);
    chiedi('DELETE FROM {accessi} WHERE scade < ?', [adesso()]);
    chiedi('DELETE FROM {tentativi} WHERE quando < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    chiedi("DELETE FROM {conteggi} WHERE giorno < ? OR (cosa = 'iter' AND giorno < ?)", [substr(limite('totali'), 0, 10), substr(limite('percorsi'), 0, 10)]);
    chiedi('DELETE FROM {registro} WHERE quando < ?', [limite('registro')]);
    salva_impostazione('ultima_pulizia', ['quando' => adesso(), 'richieste' => $tolte]);
    if ($tolte) {
        segna_modifica($tolte === 1 ? 'Pulizia: cancellata una richiesta scaduta' : "Pulizia: cancellate $tolte richieste scadute");
    }
    return $tolte;
}

// Richieste che si cancellano entro il giorno dato, dalla più vicina
function in_cancellazione(string $entro, int $quante = 50): array
{
    $quando = 'DATE(DATE_ADD(' . CONTATTO . ', INTERVAL ' . tempo('richieste') . ' ' . (TEMPI['richieste'][0] === 'days' ? 'DAY' : 'MONTH') . '))';
    return array_map(fn ($r) => ['id' => (int) $r['id'], 'nome' => $r['nome'], 'azienda' => $r['azienda'], 'email' => $r['email'], 'quando' => $r['quando']],
        chiedi("SELECT id, nome, azienda, email, $quando AS quando FROM {richieste} WHERE " . NON_CLIENTE . " AND $quando <= ? ORDER BY quando, id LIMIT $quante", [$entro])->fetchAll());
}

function quadro_privacy(): array
{
    // subito: quante cose sparirebbero scegliendo ogni tempo più corto di quello di adesso
    $conta = fn (string $k, string $l): int => match ($k) {
        'richieste' => numero_db('SELECT COUNT(*) FROM {richieste} WHERE ' . NON_CLIENTE . ' AND ' . CONTATTO . ' < ?', [$l]),
        'spam' => numero_db("SELECT COUNT(*) FROM {richieste} WHERE stato = 'spam' AND mossa < ?", [$l]),
        'percorsi' => numero_db("SELECT COUNT(DISTINCT giorno) FROM {conteggi} WHERE cosa = 'iter' AND giorno < ?", [substr($l, 0, 10)]),
        'totali' => numero_db('SELECT COUNT(DISTINCT giorno) FROM {conteggi} WHERE giorno < ?', [substr($l, 0, 10)]),
        'registro' => numero_db('SELECT COUNT(*) FROM {registro} WHERE quando < ?', [$l]),
    };
    $tempi = [];
    foreach (TEMPI as $k => [$unita, $ammessi]) {
        $ora = tempo($k);
        $subito = [];
        foreach ($ammessi as $t) {
            $subito[$t] = $t < $ora ? $conta($k, $k === 'richieste' || $k === 'spam' ? scadute($k, $t) : limite($k, $t)) : 0;
        }
        $tempi[$k] = ['unita' => $unita === 'days' ? 'giorni' : 'mesi', 'ammessi' => $ammessi, 'ora' => $ora, 'subito' => $subito];
    }
    return ['tempi' => $tempi, 'clienti' => ANNI_CLIENTI, 'pulizia' => impostazione('ultima_pulizia'), 'prossime' => in_cancellazione(date('Y-m-d', strtotime('+7 days'))), 'controllo' => impostazione('controllo_privacy'),
        'registro' => chiedi('SELECT quando, testo FROM {registro} ORDER BY quando DESC, id DESC LIMIT 200')->fetchAll()];
}

/*
 * Scrive i tempi nelle pagine del sito, dentro gli elementi <span data-t="…">. Cambia solo quei numeri e la data dell'informativa.
 * Prima prepara tutte le pagine, poi le sostituisce: se una non si può scrivere non ne tocca nessuna e risponde false.
 */
function scrivi_informativa(array $tempi = []): bool
{
    $pronte = [];
    foreach (['privacy.html', 'contatti.html', 'primo-incontro.html'] as $f) {
        $dove = dirname(__DIR__, 2) . '/' . $f;
        $prima = @file_get_contents($dove);
        if ($prima === false || !str_contains($prima, 'data-t="richieste"')) {
            return false;
        }
        $metti = fn (string $t, string $k, string $v): string => preg_replace('/(<span data-t="' . $k . '">)[^<]*(<\/span>)/', '${1}' . $v . '${2}', $t) ?? $t;
        $dopo = $prima;
        foreach (TEMPI as $k => [$unita]) {
            $dopo = $metti($dopo, $k, ($tempi[$k] ?? tempo($k)) . ($unita === 'days' ? ' giorni' : ' mesi'));
        }
        if ($dopo !== $prima) {
            $pronte[$dove] = $metti($dopo, 'data', (int) date('j') . ' ' . MESI_ANNO[(int) date('n') - 1] . ' ' . date('Y'));
        }
    }
    $nuovi = [];
    foreach ($pronte as $dove => $testo) {
        $n = $dove . '.nuovo';
        if (@file_put_contents($n, $testo) !== strlen($testo)) {
            @unlink($n);
            array_map('unlink', $nuovi);
            return false;
        }
        @chmod($n, (int) fileperms($dove) & 0777);
        $nuovi[$dove] = $n;
    }
    foreach ($nuovi as $dove => $n) {
        if (!@rename($n, $dove)) {
            array_map(fn ($x) => @unlink($x), $nuovi);
            return false;
        }
    }
    return true;
}

const MESI_ANNO = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const NOMI_TEMPI = ['richieste' => 'richieste', 'spam' => 'spam', 'percorsi' => 'percorsi delle visite', 'totali' => 'totali anonimi', 'registro' => 'cronologia'];

function salva_privacy(array $d): array
{
    if (isset($d['tempi']) && is_array($d['tempi'])) {
        $nuovi = [];
        $cambi = [];
        foreach (TEMPI as $k => [$unita, $ammessi]) {
            $prima = tempo($k);
            $nuovi[$k] = (int) ($d['tempi'][$k] ?? $prima);
            if (!in_array($nuovi[$k], $ammessi, true)) {
                throw new Avviso('Scegli uno dei tempi proposti.');
            }
            if ($nuovi[$k] !== $prima) {
                $cambi[] = NOMI_TEMPI[$k] . " da $prima a {$nuovi[$k]} " . ($unita === 'days' ? 'giorni' : 'mesi');
            }
        }
        // Prima la pagina, poi il pannello: se il sito non si può scrivere non cambia niente
        if (!scrivi_informativa($nuovi)) {
            throw new Avviso('Non riesco a scrivere i tempi nell\'informativa, quindi non ho cambiato niente. Controlla che nel sito ci siano le pagine aggiornate e che il server possa modificarle.', 500);
        }
        if ($cambi) {
            salva_impostazione('tempi', $nuovi);
            segna_modifica('Tempi cambiati: ' . implode(', ', $cambi));
        }
    }
    if (!empty($d['controllo'])) {
        salva_impostazione('controllo_privacy', date('Y-m-d'));
        segna_modifica('Fatto il controllo dell’anno');
    }
    $tolte = !empty($d['pulisci']) ? pulizia() : null;
    return ['tolte' => $tolte] + quadro_privacy();
}

function controllo_da_rifare(): bool
{
    $c = impostazione('controllo_privacy');
    return !is_string($c) || $c < date('Y-m-d', strtotime('-1 year'));
}

/* ---------- Una persona chiede i suoi dati ---------- */

function solo_cifre(string $t): string
{
    $c = preg_replace('/\D/', '', $t) ?? '';
    return preg_replace('/^(?:00)?39(?=\d{8,})/', '', $c) ?? $c;
}

function richieste_di(string $chi): array
{
    if (str_contains($chi, '@')) {
        if (!filter_var($chi, FILTER_VALIDATE_EMAIL)) {
            throw new Avviso('Controlla l\'indirizzo email.');
        }
        return chiedi('SELECT * FROM {richieste} WHERE email = ? ORDER BY arrivata', [mb_strtolower($chi)])->fetchAll();
    }
    $n = solo_cifre($chi);
    if (strlen($n) < 6) {
        throw new Avviso('Scrivi l\'email intera o il numero di telefono intero.');
    }
    $id = [];
    foreach (chiedi("SELECT id, telefono FROM {richieste} WHERE telefono <> ''")->fetchAll() as $r) {
        if (solo_cifre($r['telefono']) === $n) {
            $id[] = (int) $r['id'];
        }
    }
    return $id ? chiedi('SELECT * FROM {richieste} WHERE id IN (' . implode(', ', $id) . ') ORDER BY arrivata')->fetchAll() : [];
}

function dati_persona(string $chi): array
{
    $o = [];
    foreach (richieste_di($chi) as $r) {
        $id = (int) $r['id'];
        $o[] = ['id' => $id, 'cliente' => $r['esito'] === 'accettato', 'dati' => array_filter(['Arrivata' => $r['arrivata'], 'Da dove' => MODULI[$r['modulo']] ?? $r['modulo'], 'Nome' => $r['nome'], 'Email' => $r['email'], 'Telefono' => $r['telefono'], 'Azienda' => $r['azienda'],
            'Servizi' => $r['servizi'], 'Come ci ha trovato' => $r['origine'], 'Messaggio' => (string) $r['messaggio'], 'Esito' => ESITI[$r['esito']] ?? '', 'Preventivo una tantum, euro' => (string) $r['una_tantum'], 'Preventivo al mese, euro' => (string) $r['mensile']], fn ($v) => $v !== ''),
            'incontri' => chiedi('SELECT giorno, ora, modo, dove, stato FROM {incontri} WHERE richiesta = ? ORDER BY giorno, ora', [$id])->fetchAll(),
            'diario' => chiedi('SELECT quando, tipo, oggetto, testo FROM {diario} WHERE richiesta = ? ORDER BY quando, id', [$id])->fetchAll()];
    }
    return ['righe' => $o];
}

// Cancella tutto quello che si può: i preventivi accettati restano, perché la legge chiede di conservarli
function elimina_persona(string $chi): array
{
    $o = ['tolte' => 0, 'restano' => 0];
    foreach (richieste_di($chi) as $r) {
        if ($r['esito'] === 'accettato') {
            $o['restano']++;
        } else {
            elimina_richiesta((int) $r['id']);
            $o['tolte']++;
        }
    }
    if ($o['tolte']) {
        segna_modifica('Cancellati i dati di una persona, su sua richiesta');
    }
    return $o;
}
