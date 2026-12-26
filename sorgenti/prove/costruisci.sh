#!/bin/sh
# Rigenera i file delle prove: sh costruisci.sh (serve esbuild)
cd "$(dirname "$0")" || exit 1
for f in logo3d prodotto3d sfoglia app partenza marchi galleria; do
  npx esbuild "$f.js" --bundle --minify --format=iife --target=es2020 --outfile="../../js/$f.js" --log-level=warning
done
