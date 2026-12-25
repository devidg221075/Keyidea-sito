# Sito Keyidea

Sito statico di Keyidea, studio grafico e di comunicazione ad Arezzo: undici pagine, tra home, servizi e presentazione dello studio. È fatto di HTML, CSS e JavaScript, senza passaggi di compilazione.

## Pagine

| File | Pagina |
| --- | --- |
| `index.html` | Home |
| `comunicazione-strategica.html` | Comunicazione strategica |
| `immagine-coordinata.html` | Immagine coordinata |
| `siti-web.html` | Siti web ed e-commerce |
| `cataloghi-brochure.html` | Cataloghi e brochure |
| `pubblicita.html` | Creatività e advertising |
| `app-digitali.html` | App e soluzioni digitali |
| `studio.html` | Lo studio |
| `web-marketing.html` | Web marketing |
| `video-3d.html` | Video e grafica 3D |
| `stampa-allestimenti.html` | Stampa e allestimenti |

La home si apre con una slide principale, seguita da sei slide 3D, una per servizio, con parallasse a livelli. Le slide sono gestite da `js/slide.js` e `js/scene.js`; i livelli delle immagini sono in `img/v/`.

Gli stili sono in `css/`, gli script in `js/`, immagini e logo in `img/`.

## Aprirlo in locale

Dalla cartella del progetto:

```sh
python3 -m http.server
```

Poi apri <http://localhost:8000>.

## Da completare prima di andare online

- [ ] Invio reale del modulo di preventivo: oggi controlla i campi e mostra un avviso, ma non spedisce nulla.
- [ ] Sostituire i progetti del portfolio, che sono di fantasia e dichiarati come tali nella pagina.
- [ ] Inserire l'indirizzo della pagina Facebook.
- [ ] Pubblicare il sito su keyidea.it.

## Logo

I file del logo in `img/` sono il vettoriale approvato. Il logo non va alterato, deformato né ricomposto con un font.

## Materiali di lavoro

Il sito funziona anche senza queste due cartelle: contengono gli originali da cui si parte per nuove lavorazioni.

- `brand/logo/`: pacchetto completo del logo, con le varianti SVG, i PNG, le favicon e gli strumenti per rigenerarli. Dettagli in `brand/logo/LEGGIMI.md`.
- `sorgenti/3d/`: script di Blender e grafiche da cui nascono le immagini 3D del sito. Dettagli in `sorgenti/3d/LEGGIMI.md`.
