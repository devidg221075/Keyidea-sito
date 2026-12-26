// slide della collezione dimostrativa: si scorrono con dito, pulsanti e tastiera, non partono mai da sole
{const u=document.getElementById('sfo');if(u){
 const S=[...u.children],n=document.getElementById('sfo-n'),[pr,su]=['pr','su'].map(k=>document.getElementById('sfo-'+k)),fermo=()=>matchMedia('(prefers-reduced-motion:reduce)').matches||document.documentElement.classList.contains('ac-m');
 let at=-1,meta=0,sta;const x=i=>S[i].offsetLeft-S[0].offsetLeft,
 ora=()=>{const fine=u.scrollLeft>=u.scrollWidth-u.clientWidth-4;let k=0;S.forEach((_,i)=>{if(Math.abs(x(i)-u.scrollLeft)<Math.abs(x(k)-u.scrollLeft))k=i});if(fine)k=S.length-1;if(k===at)return;at=k;n.textContent=`${k+1} di ${S.length}`;pr.setAttribute('aria-disabled',!k);su.setAttribute('aria-disabled',k===S.length-1)},
 vai=i=>{meta=Math.max(0,Math.min(S.length-1,i));u.scrollTo({left:x(meta),behavior:fermo()?'auto':'smooth'})};
 pr.onclick=()=>vai(meta-1);su.onclick=()=>vai(meta+1);
 // a scorrimento finito la meta è la slide che si vede; se cambia la finestra si resta su quella
 u.addEventListener('scroll',()=>{ora();clearTimeout(sta);sta=setTimeout(()=>meta=at,180)},{passive:true});addEventListener('resize',()=>{clearTimeout(sta);u.scrollTo({left:x(meta),behavior:'instant'});ora()});
 u.addEventListener('keydown',e=>{if(e.target!==u)return;const k={ArrowRight:meta+1,ArrowLeft:meta-1,Home:0,End:S.length-1}[e.key];if(k!==undefined){e.preventDefault();vai(k)}});
 document.querySelectorAll('#sfo-c,#sfo-o').forEach(e=>e.hidden=false);ora();
 // lo stesso anello in tre ori: le altre due immagini si caricano solo se servono
 const im=document.getElementById('sfo-i');document.querySelectorAll('[name=oro]').forEach(r=>r.onchange=()=>{im.srcset=`img/es/orafi-${r.value}-m.webp 760w, img/es/orafi-${r.value}.webp 1440w`;im.src=`img/es/orafi-${r.value}.webp`;im.alt=`Anello in oro ${r.value} con una pietra rosa, su una base tonda`})
}}
