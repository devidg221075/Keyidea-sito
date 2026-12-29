/* Pannello Keyidea: accesso, prima attivazione, menu e passaggio da una pagina all'altra. Le singole pagine sono in viste.js */
'use strict';
(() => {
  const { h, svg, ico } = PN, app = document.getElementById('app'), voce = document.getElementById('detto');
  let gettone = '', dentro = false, pagina, badge, badgeInc, qui = '', giro = 0, timer, usato = Date.now(), scena;

  /* ---------- Parlare con il server ---------- */
  class Errore extends Error { constructor(m, stato, dati) { super(m); this.stato = stato; Object.assign(this, dati || {}); } }
  const chiedi = async (f, dati, corpo) => {
    let r, j; const o = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (corpo) { o.method = 'POST'; o.headers['X-Gettone'] = gettone; if (corpo instanceof FormData) o.body = corpo; else { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(corpo); } }
    try { r = await fetch('api.php?' + new URLSearchParams({ f, ...dati }), o); } catch { throw new Errore('La connessione non funziona. Controlla la rete e riprova.', 0); }
    try { j = await r.json(); } catch { throw new Errore('Il server ha risposto in modo strano. Riprova tra poco.', r.status); }
    if (!r.ok) throw new Errore(j.errore || 'Qualcosa non ha funzionato.', r.status, j);
    return j;
  };
  const gestito = async p => {
    try { return await p; } catch (e) {
      if (e.ricomincia && dentro) { e.gestito = true; porta(entra, 'È passato un po’ di tempo: rientra.'); }
      if (e.ricarica) { e.gestito = true; location.reload(); }
      throw e;
    }
  };
  PN.chiama = (f, dati) => gestito(chiedi(f, dati)); PN.manda = (f, corpo) => gestito(chiedi(f, {}, corpo));
  let zitto; PN.detto = t => { voce.textContent = t; voce.className = 'su'; clearTimeout(zitto); zitto = setTimeout(() => { voce.className = ''; }, 4200); };

  /* ---------- Moduli ---------- */
  PN.campo = (etichetta, e, nota) => { e.id ||= 'c' + Math.random().toString(36).slice(2, 9); const q = nota && h('small', { id: e.id + '-n' }, nota); if (q) e.setAttribute('aria-describedby', q.id); return h('div.campo', h('label', { for: e.id }, etichetta), e, q); };
  /* Modulo con un solo errore in cima e il pulsante che dice che cosa sta facendo */
  PN.modulo = (figli, bottone, fai, extra) => {
    const err = h('p.errore', { role: 'alert', hidden: true }), b = h('button.b.sole', bottone), f = h('form', { novalidate: true, onsubmit: async e => {
      e.preventDefault(); if (b.disabled) return; err.hidden = true;
      const male = [...f.querySelectorAll('input,textarea,select')].find(x => !x.checkValidity());
      if (male) { err.textContent = male.dataset.serve || 'Controlla questo campo.'; err.hidden = false; male.setAttribute('aria-invalid', 'true'); male.addEventListener('input', () => male.removeAttribute('aria-invalid'), { once: true }); male.focus(); return; }
      b.disabled = true; b.classList.add('gira');
      try { await fai(Object.fromEntries(new FormData(f)), f); } catch (x) { if (!x.gestito) { err.textContent = x.message; err.hidden = false; err.scrollIntoView({ block: 'nearest' }); } } finally { b.disabled = false; b.classList.remove('gira'); }
    } }, figli, err, h('div.fila', b, extra));
    return f;
  };
  PN.finestra = (titolo, dentroNodo, largo) => {
    const d = h('dialog', { class: largo ? 'larga' : '', 'aria-label': titolo, onclose: () => d.remove(), onclick: e => { if (e.target === d) d.close(); } }, h('div.fin', h('header', h('h2', titolo), h('button.tondo', { type: 'button', 'aria-label': 'Chiudi', onclick: () => d.close() }, ico('x'))), dentroNodo));
    document.body.append(d); d.showModal(); return d;
  };
  PN.conferma = (titolo, testo, bottone, fai) => { const d = PN.finestra(titolo, h('div', h('p', testo), PN.modulo([], bottone, async () => { await fai(); d.close(); }, h('button.b.vuoto', { type: 'button', onclick: () => d.close() }, 'Annulla')))); };

  /* ---------- Fuori: la combinazione che si allinea ---------- */
  const anelli = fatti => {
    const s = svg('svg', { viewBox: '0 0 400 400', class: 'anelli', 'aria-hidden': 'true' }), d = svg('defs'), g = svg('linearGradient', { id: 'an', x1: 0, y1: 1, x2: 1, y2: 0 }, svg('stop', { offset: 0, 'stop-color': '#7A00FF' }), svg('stop', { offset: 1, 'stop-color': '#FF2E91' })); d.append(g); s.append(d);
    [[176, 26, -118], [136, 26, 84], [96, 26, 155]].forEach(([r, w, a], i) => {
      const c = 2 * Math.PI * r, k = svg('g', { class: 'an' + (i < fatti ? ' ok' : ''), style: `--a:${a}deg` });
      k.append(svg('circle', { cx: 200, cy: 200, r, fill: 'none', stroke: i < fatti ? 'url(#an)' : 'rgba(255,255,255,.13)', 'stroke-width': w, 'stroke-dasharray': `${c - 46} 46`, 'stroke-dashoffset': -23, transform: 'rotate(-90 200 200)' }), svg('circle', { cx: 200, cy: 200 - r, r: 6, fill: i < fatti ? '#fff' : 'rgba(255,255,255,.55)' })); s.append(k);
    });
    s.append(svg('path', { d: 'M200 156a27 27 0 0 1 13 50.6L222 246h-44l9-39.4A27 27 0 0 1 200 156z', fill: fatti >= 3 ? '#fff' : 'rgba(255,255,255,.72)' }));
    return s;
  };
  /* La stessa cornice per tutto quello che sta prima dell'accesso. $fatti: quanti anelli sono al loro posto */
  const cornice = (fatti, frase, nodo) => {
    app.removeAttribute('aria-busy'); document.title = 'Pannello Keyidea';
    if (!scena) { scena = h('div.fuori', h('section.arte', h('img', { src: '../img/keyidea-logo-negativo-senza-payoff.svg', alt: 'Keyidea', width: 210, height: 72 }), h('div.disco'), h('p')), h('main.carta', { tabindex: -1 })); app.replaceChildren(scena); }
    const disco = scena.querySelector('.disco'); if (disco.dataset.f !== String(fatti)) { const prima = disco.firstChild; disco.dataset.f = fatti; const nuovi = anelli(prima ? Number(disco.dataset.p || 0) : fatti); disco.replaceChildren(nuovi); if (prima) requestAnimationFrame(() => requestAnimationFrame(() => { const veri = anelli(fatti); [...veri.querySelectorAll('.an')].forEach((a, i) => { const v = nuovi.querySelectorAll('.an')[i]; v.classList.toggle('ok', i < fatti); v.firstChild.setAttribute('stroke', a.firstChild.getAttribute('stroke')); v.lastChild.setAttribute('fill', a.lastChild.getAttribute('fill')); }); })); disco.dataset.p = fatti; }
    scena.querySelector('.arte p').textContent = frase; const m = scena.querySelector('main'); m.replaceChildren(nodo); (m.querySelector('input:not([type=hidden])') || m).focus({ preventScroll: true }); scrollTo(0, 0);
  };
  const porta = (quale, ...a) => { dentro = false; clearInterval(timer); document.querySelectorAll('dialog').forEach(d => d.close()); quale(...a); };
  const passw = (nome, nuova) => {
    const i = h('input', { type: 'password', name: nome, required: true, minlength: nuova ? 10 : null, maxlength: 200, autocomplete: nuova ? 'new-password' : 'current-password', 'data-serve': nuova ? 'La password deve avere almeno 10 caratteri.' : 'Scrivi la password.' }), b = h('button.occhio', { type: 'button', 'aria-pressed': 'false', onclick: () => { const v = i.type === 'password'; i.type = v ? 'text' : 'password'; b.textContent = v ? 'Nascondi' : 'Mostra'; b.setAttribute('aria-pressed', v); } }, 'Mostra');
    return [i, b];
  };
  PN.password = (etichetta, nome, nuova, nota) => { const [i, b] = passw(nome, nuova), c = PN.campo(etichetta, i, nota); const w = h('div.conocchio'); i.replaceWith(w); w.append(i, b); return c; };

  const entra = avviso => cornice(3, 'Richieste, appuntamenti e numeri del sito.', h('div', h('h1', 'Entra nel pannello'), avviso && h('p.avviso', { role: 'status' }, avviso), PN.modulo([
    PN.campo('Email', h('input', { type: 'email', name: 'email', required: true, autocomplete: 'username', 'data-serve': 'Scrivi la tua email.' })), PN.password('Password', 'password')], 'Entra', async d => { avvia(await chiedi('entra', {}, d)); },
    h('button.come-link', { type: 'button', onclick: () => dimenticata() }, 'Password dimenticata'))));
  const dimenticata = () => cornice(2, 'Ti mandiamo un link per sceglierne un’altra.', h('div', h('h1', 'Password dimenticata'), h('p', 'Scrivi l’email con cui entri. Se è quella giusta, tra poco arriva un link che vale 30 minuti.'), PN.modulo([
    PN.campo('Email', h('input', { type: 'email', name: 'email', required: true, autocomplete: 'username', 'data-serve': 'Scrivi la tua email.' }))], 'Mandami il link', async d => { await chiedi('dimenticata', {}, d); porta(entra, 'Se l’indirizzo è quello giusto, il link è in arrivo. Guarda anche nella posta indesiderata.'); },
    h('button.come-link', { type: 'button', onclick: () => entra() }, 'Torna all’accesso'))));
  const scegli = chiave => cornice(2, 'Ultimo passo.', h('div', h('h1', 'Scegli la password nuova'), PN.modulo([PN.password('Password nuova', 'password', true, 'Almeno 10 caratteri. Vanno bene anche tre o quattro parole a caso.')], 'Salva ed entra', async d => { const r = await chiedi('password', {}, { chiave, ...d }); history.replaceState(null, '', '#/bacheca'); avvia(r); })));

  /* ---------- Prima attivazione: tre passi ---------- */
  const PASSI = ['Codice', 'Database', 'Accesso'];
  const passi = k => h('ol.passi', PASSI.map((t, i) => h('li', { class: i < k ? 'fatto' : i === k ? 'ora' : '', 'aria-current': i === k ? 'step' : null }, h('i', i < k ? ico('spunta', 15) : String(i + 1)), t)));
  const installa = s => {
    const manca = [!s.mysql && 'l’estensione «pdo_mysql» di PHP', !s.scrive && 'il permesso di scrivere nella cartella «lib» del sito'].filter(Boolean);
    cornice(0, 'Tre passi e il pannello è acceso.', h('div', passi(0), h('h1', 'Accendiamo il pannello'), h('p', `Per essere sicuri che sia tu, mandiamo un codice a ${s.casella}.`), manca.length && h('p.errore', 'Prima serve attivare sul server: ' + manca.join(' e ') + '. Chiedilo a chi gestisce il server, poi ricarica questa pagina.'),
      PN.modulo([], 'Mandami il codice', async () => { const r = await chiedi('installa-codice', {}, {}); conCodice(s, r); }, h('button.come-link', { type: 'button', onclick: () => conCodice(s) }, 'Ho già il codice'))));
  };
  const conCodice = (s, r) => cornice(0, 'Tre passi e il pannello è acceso.', h('div', passi(0), h('h1', 'Scrivi il codice'), h('p', r && !r.email ? 'L’email non è partita, ma il codice c’è lo stesso: è nel file «lib/codice-di-attivazione.php» del sito. Aprilo con il programma che usi per caricare i file.' : `Sono otto cifre, nell’email arrivata a ${s.casella}. Valgono mezz’ora.`),
    PN.modulo([PN.campo('Codice', h('input.cifre', { name: 'codice', required: true, inputmode: 'numeric', autocomplete: 'one-time-code', maxlength: 11, pattern: '[0-9 ]{8,11}', placeholder: '0000 0000', 'data-serve': 'Scrivi le otto cifre del codice.' }))], 'Continua', async d => { await chiedi('installa-controlla', {}, d); s.collegato ? primo(d.codice) : database(s, d.codice); },
      h('button.come-link', { type: 'button', onclick: () => installa(s) }, 'Mandane un altro')), r && r.email && r.file && h('p.piccolo', 'Non arriva? Guarda nella posta indesiderata, oppure apri il file «lib/codice-di-attivazione.php» del sito.')));
  const database = (s, codice) => cornice(1, 'Il codice è giusto.', h('div', passi(1), h('h1', 'Collega il database'), h('p', 'Crea un database MySQL vuoto dal pannello del tuo server e copia qui i suoi dati. Alle tabelle pensiamo noi.'),
    PN.modulo([h('div.due', PN.campo('Nome del database', h('input', { name: 'nome', required: true, autocomplete: 'off', autocapitalize: 'none', spellcheck: 'false', 'data-serve': 'Scrivi il nome del database.' })), PN.campo('Nome utente', h('input', { name: 'utente', required: true, autocomplete: 'off', autocapitalize: 'none', spellcheck: 'false', 'data-serve': 'Scrivi il nome utente del database.' }))),
      h('div.due', PN.password('Password', 'password'), PN.campo('Server', h('input', { name: 'server', value: 'localhost', autocomplete: 'off', autocapitalize: 'none', spellcheck: 'false' }), 'Quasi sempre è «localhost».'))], 'Collega', async d => {
      try { await chiedi('installa', {}, { codice, ...d }); } catch (e) { if (e.testo) { PN.finestra('Crea tu il file', h('div', h('p', e.message), h('pre', { tabindex: 0 }, e.testo), h('button.b.sole', { type: 'button', onclick: () => location.reload() }, 'Fatto, ricarica')), true); } throw e; } primo(codice); })));
  const primo = codice => cornice(2, 'Il database risponde.', h('div', passi(2), h('h1', 'Crea il tuo accesso'), h('p', 'Da qui in poi entri con email e password, e basta.'), PN.modulo([
    PN.campo('Il tuo nome', h('input', { name: 'nome', required: true, autocomplete: 'name', 'data-serve': 'Scrivi il tuo nome.' }), 'Firma le risposte ai clienti.'), PN.campo('Email', h('input', { type: 'email', name: 'email', required: true, autocomplete: 'username', 'data-serve': 'Controlla l’email.' }), 'Qui arrivano promemoria e riepiloghi.'),
    PN.password('Password', 'password', true, 'Almeno 10 caratteri. Vanno bene anche tre o quattro parole a caso.')], 'Apri il pannello', async d => { const r = await chiedi('primo', {}, { codice, ...d }); cornice(3, 'La combinazione è completa.', h('div', h('h1', 'Il pannello è acceso'), h('p', 'Un attimo e sei dentro.'))); setTimeout(() => avvia(r), matchMedia('(prefers-reduced-motion:reduce)').matches ? 300 : 1500); })));

  /* ---------- Dentro ---------- */
  const VOCI = [['bacheca', 'casa', 'Bacheca', 'Oggi'], ['richieste', 'posta', 'Richieste'], ['appuntamenti', 'agenda', 'Appuntamenti', 'Agenda'], ['statistiche', 'grafico', 'Statistiche', 'Numeri'], ['pronte', 'pronte', 'Risposte pronte', 'Risposte'], ['privacy', 'scudo', 'Privacy e dati'], ['impostazioni', 'ingranaggio', 'Impostazioni', 'Opzioni']];
  PN.conta = c => { if (!badge) return; const t = c.nuove + c.ritardo; badge.textContent = t || ''; badge.hidden = !t; badge.className = c.ritardo ? 'rosso' : ''; badge.title = `${t} da rispondere${c.ritardo ? `, ${c.ritardo} in ritardo` : ''}`; badgeInc.textContent = c.incontri || ''; badgeInc.hidden = !c.incontri; badgeInc.title = `${c.incontri} da confermare`; PN.dafare = t + c.incontri; titolo(); };
  let nomePagina = ''; const titolo = () => { document.title = `${PN.dafare ? `(${PN.dafare}) ` : ''}${nomePagina} | Pannello Keyidea`; };
  PN.rinfresca = async () => { try { const d = await PN.chiama('richieste', { vista: 'nuove' }); PN.conta(d.card); return d; } catch { } };
  const prendi = x => { gettone = x.gettone; Object.assign(PN, { io: x.io, moduli: x.moduli, esiti: x.esiti, modi: x.modi, allegati: x.allegati, oggi: x.oggi, copia: x.copia, giorni: x.giorni }); };
  PN.ricarica = async () => { prendi(await PN.chiama('io')); disegna(); await instrada(true); };
  const disegna = () => {
    badge = h('b', { hidden: true }); badgeInc = h('b', { hidden: true }); pagina = h('main.pag', { tabindex: -1 });
    const esce = h('button', { type: 'button', 'aria-label': 'Esci dal pannello', title: 'Esci', onclick: async () => { try { await chiedi('esci', {}, {}); } catch { } history.replaceState(null, '', '#/bacheca'); porta(entra, 'Hai chiuso il pannello.'); } }, ico('esci'));
    app.replaceChildren(h('div.tutto', h('header.lato', h('a.logo', { href: '#/bacheca' }, h('img', { src: '../img/keyidea-logo-negativo-senza-payoff.svg', alt: 'Keyidea, pannello', width: 168, height: 58 })), h('nav', { 'aria-label': 'Pannello' }, h('ul', VOCI.map(([k, i, t, corto]) => h('li', { class: k === 'impostazioni' || k === 'privacy' ? 'pc' : '' }, h('a', { href: '#/' + k, 'data-voce': k }, ico(i, 21), h('span.pc', t), h('span.tel', corto || t), k === 'richieste' ? badge : k === 'appuntamenti' ? badgeInc : ''))))),
      h('div.io', h('a', { href: '../index.html', target: '_blank', rel: 'noopener' }, 'Apri il sito'), h('a.tel.rotella', { href: '#/impostazioni', 'data-voce': 'impostazioni', 'aria-label': 'Impostazioni' }, ico('ingranaggio')), h('div', h('span', PN.io.nome), esce))), pagina));
  };
  const avvia = async r => {
    gettone = r.gettone; try { prendi(await chiedi('io')); } catch (e) { porta(entra, e.message); return; }
    dentro = true; scena = null; disegna(); await instrada(true); if (!/^#\/(richieste(\?|$)|bacheca|$)/.test(location.hash || '#/')) PN.rinfresca();
    /* Ogni due minuti si guarda se è arrivato qualcosa: solo con la pagina davanti e se qualcuno la sta usando */
    clearInterval(timer); timer = setInterval(async () => { if (document.hidden || !dentro || Date.now() - usato > 18e5) return; const prima = PN.dafare, d = await PN.rinfresca(); if (d && PN.dafare > prima) { PN.detto('È arrivata una richiesta nuova'); if (/^#\/(richieste(\?|$)|bacheca)/.test(location.hash || '#/bacheca') && !document.querySelector('dialog[open]') && !pagina.contains(document.activeElement)) instrada(true); } }, 12e4);
  };
  for (const t of ['pointerdown', 'keydown', 'scroll']) addEventListener(t, () => { usato = Date.now(); }, { passive: true });

  /* Gli indirizzi: #/richieste, #/richieste/12, #/statistiche?dal=…&al=… */
  const instrada = async forza => {
    const [via, q = ''] = (location.hash.slice(2) || 'bacheca').split('?'), [nome, id] = via.split('/');
    if (nome === 'password' && /^[0-9a-f]{64}$/.test(id || '')) { porta(scegli, id); return; }
    if (nome === 'dimenticata' && !dentro) { porta(dimenticata); return; }
    if (!dentro) return; const ora = location.hash || '#/bacheca'; if (!forza && ora === qui) return;
    if (PN.sporco && ora !== qui && !confirm('Hai scritto qualcosa che non è salvato. Esci lo stesso?')) { history.replaceState(null, '', qui); return; }
    const vista = nome === 'richieste' && id ? 'richiesta' : VOCI.some(v => v[0] === nome) ? nome : 'bacheca', voceOra = vista === 'richiesta' ? 'richieste' : vista, stessa = qui.split('?')[0] === ora.split('?')[0], io = ++giro; qui = ora; PN.sporco = false;
    document.querySelectorAll('[data-voce]').forEach(a => a.dataset.voce === voceOra ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current'));
    app.classList.add('attende'); let nodo;
    try { nodo = await PN.viste[vista](new URLSearchParams(q), id); } catch (e) { if (e.gestito) return; nodo = h('div', h('h1', e.stato === 404 ? 'Non c’è più' : 'Non si apre'), h('p', e.message), e.stato === 404 ? h('a.b.vuoto', { href: '#/richieste' }, 'Torna alle richieste') : h('button.b.vuoto', { type: 'button', onclick: () => instrada(true) }, 'Riprova')); }
    finally { if (io === giro) app.classList.remove('attende'); }
    if (io !== giro || !dentro) return; const alto = scrollY; pagina.replaceChildren(nodo); nomePagina = pagina.querySelector('h1')?.textContent || 'Pannello'; titolo();
    const f = PN.fuoco && pagina.querySelector(`[data-fuoco="${PN.fuoco}"]`); PN.fuoco = '';
    if (f) { f.focus({ preventScroll: true }); if (f.setSelectionRange) f.setSelectionRange(f.value.length, f.value.length); } else if (!stessa) pagina.focus({ preventScroll: true });
    scrollTo(0, stessa ? alto : 0);
  };
  PN.vai = dove => { if (location.hash === dove) instrada(true); else location.hash = dove; }; PN.rifai = () => instrada(true);
  addEventListener('hashchange', () => instrada()); addEventListener('beforeunload', e => { if (PN.sporco) e.preventDefault(); });

  /* ---------- Partenza ---------- */
  (async () => {
    if (/^#\/password\//.test(location.hash)) { instrada(); if (app.childElementCount) return; }
    try { const s = await chiedi('stato'); if (s.passo === 'dentro') avvia(s); else if (s.passo === 'installa') porta(installa, s); else if (location.hash === '#/dimenticata') porta(dimenticata); else porta(entra); }
    catch (e) { cornice(1, 'Un attimo di pazienza.', h('div', h('h1', 'Il pannello non risponde'), h('p', e.message), h('button.b.sole', { type: 'button', onclick: () => location.reload() }, 'Riprova'))); }
  })();
})();
