# Sito Keyidea

Sito di Keyidea, studio grafico e di comunicazione ad Arezzo: 80 pagine in HTML, CSS e JavaScript, più un programma PHP per il modulo contatti. Le pagine sono già pronte: non serve compilare nulla.

- Ogni sezione ha la sua pagina e le sue sottopagine nel menu.
- Ogni pagina ha una testata 3D animata (`js/hero3d.js`). La home ha le slide 3D (`js/slide.js`, `js/scene.js`, immagini in `img/v/`).
- `invia.php` spedisce il modulo contatti a info@keyidea.it. Funziona con PHP 8.4 e 8.5.
- `.htaccess` contiene le regole per il server Apache.
- `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `site.webmanifest` e `img/icone/` sono le icone per schede, preferiti e telefoni.
- `js/cookie.js` gestisce il consenso: nessuna statistica parte prima.

## Aprirlo in locale

```sh
php -S localhost:8000
```

Poi apri <http://localhost:8000>.

## Mettere online

Carica nella cartella del server tutto tranne `brand/`, `sorgenti/` e i file `.md`. Controlla che ci sia anche `.htaccess`, che su molti computer è nascosto.

## Da completare prima di andare online

- [ ] Provare l'invio del modulo dal server vero (SPF e DKIM per keyidea.it).
- [ ] Attivare HTTPS, dal pannello del server o con le due righe indicate in `.htaccess`.
- [ ] Inserire il codice di Google Analytics in `js/cookie.js`.
- [ ] Inserire gli indirizzi di Facebook, Instagram e LinkedIn.
- [ ] Sostituire i progetti, che sono di fantasia e dichiarati come tali nella pagina.
- [ ] Confermare i dati dell'informativa privacy (sede del server, tempi di conservazione) e farla controllare a un legale.
- [ ] Preparare i rinvii dai vecchi indirizzi di keyidea.it.
- [ ] Provare il sito su telefoni veri.

## Pagine

| File | Pagina |
| --- | --- |
| `404.html` | Questa porta non si apre |
| `accessibilita.html` | Accessibilità |
| `analisi-dati.html` | Capire i numeri del sito |
| `analisi.html` | Prima le domande |
| `annunci-motori-ricerca.html` | Annunci sui motori di ricerca |
| `app-digitali.html` | App e soluzioni digitali |
| `app-telefono.html` | App per telefono |
| `artigianato-premium.html` | Per chi lavora con le mani |
| `aziende-manifatturiere.html` | Per le aziende che producono |
| `banner-display.html` | Banner e pubblicità display |
| `brand-fiction-web-tv.html` | Brand fiction e web TV |
| `brochure.html` | Brochure aziendali |
| `campagne-pubblicitarie.html` | Campagne pubblicitarie |
| `canoni-mensili.html` | Farsi trovare, ogni mese |
| `cataloghi-brochure.html` | Cataloghi e brochure |
| `cataloghi.html` | Cataloghi di prodotto |
| `chi-siamo.html` | L’idea chiave, prima di tutto |
| `comunicati-stampa.html` | Comunicati stampa |
| `comunicazione-strategica.html` | Comunicazione strategica |
| `con-chi-lavoro.html` | Una persona, più mestieri |
| `contatti.html` | Hai un’idea? Apriamola insieme |
| `content-marketing.html` | Contenuti che attirano |
| `controllo.html` | Funziona davvero? |
| `cookie.html` | Cookie policy |
| `coordinato-aziendale.html` | Coordinato aziendale |
| `copywriting.html` | Testi pubblicitari |
| `corporate-identity.html` | Corporate identity |
| `depliant-volantini.html` | Depliant e volantini |
| `direct-marketing.html` | Direct marketing |
| `documentario-aziendale.html` | Documentario aziendale |
| `domande-frequenti.html` | Le domande che arrivano spesso |
| `domini-hosting.html` | Domini e hosting |
| `e-commerce.html` | Il tuo negozio online |
| `fotografia-prodotto.html` | Fotografia di prodotto |
| `gadget-abbigliamento.html` | Gadget e abbigliamento |
| `grafica-3d.html` | Grafica e animazione 3D |
| `grande-formato.html` | Stampa in grande formato |
| `grazie.html` | Messaggio ricevuto |
| `headline-claim.html` | Headline, claim e payoff |
| `immagine-coordinata.html` | Immagine coordinata |
| `index.html` | Ogni idea ha la sua combinazione. |
| `le-mie-promesse.html` | Tre cose che prometto |
| `logo-marchio.html` | Loghi e marchi |
| `marketing-mobile.html` | Marketing sul telefono |
| `metodo.html` | Quattro giri di chiave |
| `montaggio-video.html` | Montaggio video |
| `naming.html` | Trovare il nome giusto |
| `newsletter.html` | Newsletter ed email |
| `note-legali.html` | Note legali |
| `packaging.html` | Packaging |
| `perche-keyidea.html` | Un’idea e la sua chiave |
| `piano-web-marketing.html` | Il piano, prima degli strumenti |
| `prezzi-grafica.html` | Quanto costa il progetto grafico |
| `prezzi.html` | Componi la tua combinazione |
| `primo-incontro.html` | Un caffè e qualche domanda |
| `privacy.html` | Informativa sulla privacy |
| `profili-sito.html` | Dal Bronzo all’Iridio |
| `progettazione.html` | L’idea prende una forma |
| `progetti.html` | Progetti da aprire |
| `pubblicita.html` | Creatività e advertising |
| `risultato.html` | Dalla bozza alla cosa vera |
| `seo.html` | Farsi trovare su Google |
| `servizi.html` | Tutti i servizi |
| `siti-aziendali.html` | Siti web aziendali |
| `siti-dinamici.html` | Siti che aggiorni da solo |
| `siti-web.html` | Siti web ed e-commerce |
| `social-media.html` | Social media |
| `spot-video.html` | Spot video e televisivi |
| `stampa-allestimenti.html` | Stampa e allestimenti |
| `stampa-tipografica-digitale.html` | Stampa tipografica e digitale |
| `stand-fiere.html` | Stand e allestimenti per fiere |
| `storytelling.html` | Raccontare la tua azienda |
| `testi-web.html` | Testi per il web |
| `totem-espositori.html` | Totem ed espositori |
| `video-3d.html` | Video e grafica 3D |
| `video-aziendali.html` | Video aziendali |
| `video-eventi.html` | Video per eventi |
| `video-news.html` | Video news |
| `video-prodotto.html` | Video di prodotto |
| `web-marketing.html` | Web marketing |

## Logo

I file del logo in `img/` sono il vettoriale approvato. Il logo non va alterato, deformato né ricomposto con un font.

## Materiali di lavoro

Il sito funziona anche senza queste cartelle: contengono gli originali da cui si parte per nuove lavorazioni.

- `brand/logo/`: pacchetto completo del logo, con le varianti SVG, i PNG, le favicon e gli strumenti per rigenerarli. Dettagli in `brand/logo/LEGGIMI.md`.
- `sorgenti/3d/`: script di Blender e grafiche da cui nascono le immagini 3D del sito. Dettagli in `sorgenti/3d/LEGGIMI.md`.
- `sorgenti/testate-3d/`: codice da cui nasce `js/hero3d.js`. Dettagli in `sorgenti/testate-3d/LEGGIMI.md`.
