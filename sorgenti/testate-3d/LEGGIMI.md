# Testate 3D animate

Da questi file nasce `js/hero3d.js`, che disegna la testata 3D di ogni pagina.

- `scene.js`: una scena per pagina. Il nome della scena è quello scritto in `data-scena` nella pagina.
- `motore.js`: luci, materiali, serratura di sfondo e movimento.

Per rigenerare il file dopo una modifica:

```sh
npm install
npm run build
```

Le immagini ferme in `img/h/` compaiono prima del 3D e a chi ha scelto di ridurre le animazioni.
