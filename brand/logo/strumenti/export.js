// usage: node export.js outdir   — rasterizes the SVG set to transparent PNGs with Chromium
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const dir = process.argv[2];
const jobs = [
  // [svg, png, targetWidth, background or null]
  ['keyidea-logo.svg', 'png/keyidea-logo-4096.png', 4096, null],
  ['keyidea-logo.svg', 'png/keyidea-logo-1200.png', 1200, null],
  ['keyidea-logo-senza-alone.svg', 'png/keyidea-logo-senza-alone-4096.png', 4096, null],
  ['keyidea-logo-senza-payoff.svg', 'png/keyidea-logo-senza-payoff-4096.png', 4096, null],
  ['keyidea-logo-negativo.svg', 'png/keyidea-logo-negativo-4096.png', 4096, null],
  ['keyidea-logo-negativo-senza-payoff.svg', 'png/keyidea-logo-negativo-senza-payoff-4096.png', 4096, null],
  ['keyidea-logo-monocromatico.svg', 'png/keyidea-logo-monocromatico-4096.png', 4096, null],
  ['keyidea-icona.svg', 'png/keyidea-icona-1024.png', 1024, null],
  ['keyidea-icona-negativo.svg', 'png/keyidea-icona-negativo-1024.png', 1024, null],
  ['keyidea-icona.svg', 'favicon/icon-512.png', 512, null],
  ['keyidea-icona.svg', 'favicon/icon-192.png', 192, null],
  ['keyidea-icona.svg', 'favicon/apple-touch-icon-180.png', 180, '#FFFFFF'],
  ['keyidea-icona.svg', 'favicon/favicon-32.png', 32, null],
  ['keyidea-icona.svg', 'favicon/favicon-16.png', 16, null],
];
(async () => {
  const b = await chromium.launch();
  for (const [svgf, out, tw, bg] of jobs) {
    const svg = fs.readFileSync(path.join(dir, svgf), 'utf8');
    const m = svg.match(/viewBox="([-\d.]+) ([-\d.]+) ([\d.]+) ([\d.]+)"/);
    const vw = +m[3], vh = +m[4];
    const W = tw, H = Math.round(tw * vh / vw);
    const s = svg.replace(/ width="\d+" height="\d+"/, ` width="${W}" height="${H}"`);
    const p = await b.newPage({ viewport: { width: W, height: H }, deviceScaleFactor: 1 });
    await p.setContent(`<html><body style="margin:0;background:${bg || 'transparent'}">${s}</body></html>`);
    fs.mkdirSync(path.dirname(path.join(dir, out)), { recursive: true });
    await p.screenshot({ path: path.join(dir, out), omitBackground: !bg, clip: { x: 0, y: 0, width: W, height: H } });
    await p.close();
    console.log(out, W + 'x' + H);
  }
  await b.close();
})();
