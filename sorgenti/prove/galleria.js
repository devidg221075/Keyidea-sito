// filtri della raccolta di esempi
{const g=document.getElementById('gl');if(g){const n=document.getElementById('gl-n');document.querySelectorAll('[name=gf]').forEach(r=>r.onchange=()=>{let k=0;g.querySelectorAll('li').forEach(l=>{l.hidden=r.value!=='tutti'&&l.dataset.g!==r.value;if(!l.hidden)k++});n.textContent=k+' esempi'})}}
