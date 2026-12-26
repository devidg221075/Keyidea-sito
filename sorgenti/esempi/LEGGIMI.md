# Esempi nelle pagine dei servizi

Da questi file nascono le immagini in `img/es/`, una per pagina. I marchi (Casa Lunari, Passi, Orvena, Solamé, Valdis, Notti di luce) sono di fantasia, e ogni didascalia lo dichiara.

- `arte.js` e `testa.html`: la grafica stampata sugli oggetti (siti, etichette, manifesti, cataloghi).
- `scatta.js`: trasforma la grafica in immagini nella cartella `tex/`. Serve Playwright.
- `kit.py`, `oggetti.py`, `scene.py`: gli oggetti e le 46 scene 3D, per Blender 5 (modulo Python `bpy`).
- `testi.txt`: marchio, didascalia e testo alternativo di ogni immagine.

```sh
mkdir -p tex raw
node scatta.js
python scene.py packaging 1440 810 28
```

Il risultato va in `raw/`. Nel sito ogni immagine c'è in due misure: 1440 e 760 pixel di larghezza.
