#!/usr/bin/env python3
"""Ricava le 7 varianti del logo Keyidea dal master keyidea-logo.svg. Solo libreria standard, deterministico.
uso: python3 derive.py <cartella che contiene keyidea-logo.svg>"""
import re, sys, os

D = sys.argv[1] if len(sys.argv) > 1 else '.'
M = open(os.path.join(D, 'keyidea-logo.svg'), encoding='utf-8').read()

defs = re.search(r'<defs>(.*)</defs>', M, re.S).group(1)
icona = re.search(r'<g id="icona">(.*?)</g><g id="wordmark">', M, re.S).group(1)
word = re.search(r'<g id="wordmark">(.*?)</g><g id="payoff">', M, re.S).group(1)
payoff = re.search(r'<g id="payoff">(.*?)</g></svg>', M, re.S).group(1)

defs_ng = re.sub(r'<radialGradient id="kg-glow">.*?</radialGradient>', '', defs, flags=re.S)
icona_ng = re.sub(r'<ellipse id="glow"[^>]*/>', '', icona)

def d_of(pattern, text):
    return re.search(pattern + r'[^>]* d="([^"]+)"', text).group(1)

rays = re.findall(r'<path id="ray-\d" fill="[^"]*" d="([^"]+)"/>', icona)
shapes = rays + [d_of(r'<path id="kg-bulb-shape"', defs), d_of(r'<path id="kg-ribbon-shape"', defs),
                 d_of(r'<g id="bar1"><path', icona), d_of(r'<g id="bar2"><path', icona), d_of(r'<path id="keyhole"', icona)]
key_d, idea_d = d_of(r'<path id="key"', word), d_of(r'<path id="idea"', word)
tag_d = d_of(r'<path id="tagline"', payoff)
seps = re.findall(r'<path class="sep" fill="[^"]*" d="([^"]+)"/>', payoff)
KEY = re.search(r'<path id="key" fill="(#[0-9A-F]{6})"', word).group(1)

VB_NG = ('13.39 5.04 624.01 237.72', 624, 238)     # logo senza alone
VB_NT = ('13.39 5.04 606.19 223.18', 606, 223)     # logo senza payoff
VB_IC = ('-27.77 7.04 219.18 219.18', 219, 219)    # icona quadrata
T_FULL = 'Keyidea — Web | Comunicazione | Creatività'

def svg(vb, title, defs_, body):
    v, w, h = vb
    return (f'<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="{v}" '
            f'width="{w}" height="{h}" role="img" aria-labelledby="t"><title id="t">{title}</title>'
            + (f'<defs>{defs_}</defs>' if defs_ else '') + body + '</svg>\n')

g = lambda i, s: f'<g id="{i}">{s}</g>'

def flat(c, with_payoff=True, icon_only=False):
    body = g('icona', ''.join(f'<path fill="{c}" d="{d}"/>' for d in shapes))
    if icon_only:
        return body
    body += g('wordmark', f'<path id="key" fill="{c}" d="{key_d}"/><path id="idea" fill="{c}" d="{idea_d}"/>')
    if with_payoff:
        body += g('payoff', f'<path id="tagline" fill="{c}" d="{tag_d}"/>' + ''.join(f'<path class="sep" fill="{c}" d="{d}"/>' for d in seps))
    return body

W = '#FFFFFF'
out = {
    'keyidea-logo-senza-alone.svg': svg(VB_NG, T_FULL, defs_ng, g('icona', icona_ng) + g('wordmark', word) + g('payoff', payoff)),
    'keyidea-logo-senza-payoff.svg': svg(VB_NT, 'Keyidea', defs_ng, g('icona', icona_ng) + g('wordmark', word)),
    'keyidea-logo-negativo.svg': svg(VB_NG, 'Keyidea (negativo)', '', flat(W)),
    'keyidea-logo-negativo-senza-payoff.svg': svg(VB_NT, 'Keyidea (negativo)', '', flat(W, with_payoff=False)),
    'keyidea-logo-monocromatico.svg': svg(VB_NG, 'Keyidea (monocromatico)', '', flat(KEY)),
    'keyidea-icona.svg': svg(VB_IC, 'Keyidea', defs_ng, g('icona', icona_ng)),
    'keyidea-icona-negativo.svg': svg(VB_IC, 'Keyidea', '', flat(W, icon_only=True)),
}
for name, s in out.items():
    open(os.path.join(D, name), 'w', encoding='utf-8').write(s)
    print(name, len(s.encode('utf-8')), 'byte')
