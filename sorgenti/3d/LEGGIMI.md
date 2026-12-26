# Immagini 3D del sito

Script di Blender (modulo Python `bpy`, versione usata: 5.3.1) che generano le immagini 3D.

| File | Genera |
|---|---|
| `scene_servizi.py` | le scene dei sei servizi (`img/*-d.webp`, `img/*-l.webp`) e il varco (`img/varco.webp`) |
| `scene_progetti.py` | le scene dei sei progetti dimostrativi (`img/p-*.webp`) |
| `tex/`, `tex2/` | le grafiche applicate agli oggetti; `art.html` è il sorgente da cui sono ricavate |

## Uso

```sh
pip install bpy
python scene_servizi.py  <scena> <d|l> <larghezza> <altezza> <campioni>
python scene_progetti.py <scena> d     <larghezza> <altezza> <campioni>
```

`d` è la versione scura, `l` quella chiara. Scene dei servizi: `strategia`, `web`, `brand`, `catalogo`, `app`, `adv`, `varco`. Scene dei progetti: `web`, `brand`, `pack`, `app`, `catalogo`, `adv`.

Con 32 campioni o più il risultato è quello definitivo (nome con `F` finale). I PNG finiscono in `raw/` e `raw2/`; per il sito sono stati convertiti in WebP a qualità 86.

La serratura e la combinazione della prima schermata non sono qui: sono disegnate dal vivo dallo shader dentro `index.html`.

I clienti raffigurati nei progetti (Casa Lunari, Passi, Orvena, Solamé, Valdis, Notti di luce) sono di fantasia.
