# Keyidea — logo vettoriale

Ricostruzione vettoriale del logo, ricavata dalla Tavola Master originale (`TAVOLA_MASTER_ORIGINALE_INALTERATA.webp`).
Nessun elemento è inventato: forme, proporzioni, colori e sfumature sono misurati sui pixel dell'originale.

## File

| File | Uso |
|---|---|
| `keyidea-logo.svg` | Logo completo, con alone sotto la lampadina (come in Tavola Master) |
| `keyidea-logo-senza-alone.svg` | Logo completo senza alone, per fondi chiari e piccoli formati |
| `keyidea-logo-senza-payoff.svg` | Lampadina + scritta, senza "WEB \| COMUNICAZIONE \| CREATIVITÀ" |
| `keyidea-logo-negativo.svg` / `-senza-payoff.svg` | Bianco su fondo scuro (come il ritaglio negativo della Tavola Master) |
| `keyidea-logo-monocromatico.svg` | Una sola tinta (#240555), per timbri, incisioni e stampa a 1 colore |
| `keyidea-icona.svg` / `-negativo.svg` | Solo la lampadina, quadrata: avatar social, app, favicon |
| `png/` | PNG a 4096 px con sfondo trasparente (icona a 1024 px) |
| `favicon/` | 512, 192, 180 (apple-touch, fondo bianco), 32, 16 px |
| `confronto.html` | Confronto interattivo originale/vettoriale con cursore e zoom fino a 10× |
| `confronto.png` | Lo stesso confronto, statico |
| `strumenti/derive.py` | Rigenera le 7 varianti dal master `keyidea-logo.svg` (Python, solo libreria standard) |
| `strumenti/export.js` | Rigenera PNG e favicon dagli SVG (Node + Playwright): `node strumenti/export.js .` |

## Colori

| Elemento | Colore |
|---|---|
| "key" | `#240555` |
| "idea" | `#CE056E` |
| Payoff | `#1A0D47` |
| Separatori del payoff | `#B13B72` |
| Fondo del negativo (Tavola Master) | `#260358` |
| Lampadina, raggi, basi, serratura | sfumature viola → magenta, misurate sull'originale (nel file SVG) |

## Come è costruito

- **Scritta "keyidea"**: un tratto a spessore costante con terminazioni tonde, come un vero disegno tipografico. Le lettere sono costruite con aste dritte e archi; la "y" con l'onda è un tratto unico che parte dalla "e". Spessore ≈ 13 unità; le traverse delle "e" sono più sottili (≈ 10), come nell'originale.
- **Lampadina**: raggi e basi sono linee con estremità tonde. La serratura è un cerchio più un trapezio. Anello e nastro sono tracciati dal contorno.
  Le pieghe e i riflessi del nastro sono sfumature lineari in trasparenza, a un solo colore ciascuna, sovrapposte alla forma. Si vedono uguali in browser, Illustrator, Inkscape e Figma.
- **Payoff**: Inter (licenza SIL OFL), optical size 24, peso 625, spaziatura ≈ 0,21 em. È già **convertito in tracciati**: non serve installare il font.
- **Struttura del file**: i gruppi `icona`, `wordmark` e `payoff` sono separati e nominati, così si possono modificare singolarmente.

## Fedeltà

La versione vettoriale, renderizzata alla stessa risoluzione dell'originale, si discosta in media del 3–3,5% per pixel (PSNR ≈ 29–30 dB). Quasi tutto lo scarto è rumore di compressione dell'originale: sbavature e bordi morbidi del file WebP.

## Nota sulle linee guida

Le linee guida della Tavola Master dicono di non rigenerare né alterare il logo. Questa ricostruzione nasce per avere un master vettoriale fedele all'originale, da approvare prima di usarlo al posto dell'asset raster.
