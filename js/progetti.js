{const $=i=>document.getElementById(i),calm=matchMedia('(prefers-reduced-motion:reduce)');
/* progetti dimostrativi */
const W=[['web','Casa Lunari','E-commerce','w2 h2','','#5a14d6','Un negozio di arredamento che vende anche online: pochi prodotti per pagina, prezzi chiari e un percorso d’acquisto breve.',['Progetto UX/UI','Sviluppo e-commerce','Testi']],
['app','Passi','App','','0 100% 0 0','#FF2E91','Un’app per camminare in montagna: scegli il percorso, scarichi la mappa e la segui anche senza rete.',['Interfaccia','Prototipo','Icone e mappe']],
0,
['brand','Orvena','Immagine coordinata','w2','','#b80a78','L’identità di un laboratorio orafo: un simbolo di anelli intrecciati che vive su biglietti, astucci e vetrina.',['Logo','Biglietti e astucci','Linee guida']],
['pack','Solamé','Etichette','h2','','#ffb1cf','Olio e vino della stessa tenuta: un sole, tre colori e una famiglia di etichette che si riconosce sullo scaffale.',['Naming','Etichette','Packaging']],
1,
['catalogo','Valdis','Catalogo','w2','','#3a0f86','Un catalogo tecnico che si legge volentieri: disegni grandi, tabelle ordinate e un colore per ogni famiglia di prodotto.',['Impaginazione','Disegni tecnici','Stampa']],
2,
['adv','Notti di luce','Campagna','w2','','#2D0A5E','Manifesti per un festival estivo: le fasi della luna diventano un sistema grafico che cambia a ogni serata.',['Art direction','Manifesti','Contenuti social']]];
const deco=['<svg viewBox="0 0 100 100" aria-hidden="true"><rect width="100" height="100" fill="#7A00FF"/><path fill="#1a0540" d="M50 14a23 23 0 0 1 11.2 43.1L72 100H28l10.800-42.900A23 23 0 0 1 50 14Z"/></svg>','<svg viewBox="0 0 100 100" fill="none" stroke-width="10" aria-hidden="true"><rect width="100" height="100" fill="#4B0082"/><circle cx="0" cy="100" r="92" stroke="#7A00FF"/><circle cx="0" cy="100" r="73" stroke="#D4008F"/><circle cx="0" cy="100" r="54" stroke="#1a0540"/><circle cx="0" cy="100" r="35" stroke="#FF2E91"/><circle cx="0" cy="100" r="16" stroke="#fff"/></svg>','<svg viewBox="0 0 100 100" aria-hidden="true"><rect width="100" height="100" fill="#FF2E91"/><path fill="#D4008F" d="M0 38C26 16 40 60 64 44S90 26 100 34V100H0Z"/><path fill="#7A00FF" d="M0 60C24 36 42 80 66 64S90 48 100 54V100H0Z"/><path fill="#1a0540" d="M0 82C26 60 44 98 68 84S92 70 100 76V100H0Z"/></svg>'];
const L=W.filter(w=>w.length);
$('m').innerHTML=W.map(w=>w.length?`<button type="button" class="pj ${w[3]}" data-i="${L.indexOf(w)}" style="--c:${w[5]};--rr:${w[4]||0}"><img src="img/p-${w[0]}.webp" alt="" loading="lazy"><span><b>${w[1]}</b><i>${w[2]}</i><span class="sr">, apri la scheda</span></span></button>`:`<div class="d">${deco[w]}</div>`).join('');
let at=0;const sch=$('scheda'),mostra=i=>{at=(i+L.length)%L.length;const w=L[at];$('sf').src=`img/p-${w[0]}.webp`;$('sf').alt=`${w[2]} per ${w[1]}`;$('sh').textContent=w[1];$('ss').textContent=w[2];$('sp').textContent=w[6];$('sl').innerHTML=w[7].map(x=>`<li>${x}</li>`).join('')};
$('m').onclick=e=>{const b=e.target.closest('.pj');if(b){mostra(+b.dataset.i);sch.showModal();sch.scrollTop=0}};
$('ppv').onclick=()=>mostra(at-1);$('pnx').onclick=()=>mostra(at+1);
sch.onkeydown=e=>{if(e.key==='ArrowRight')mostra(at+1);if(e.key==='ArrowLeft')mostra(at-1)};
sch.addEventListener('click',e=>{if(e.target===sch||e.target.closest('.x'))sch.close()})}
