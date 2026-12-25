{const $=i=>document.getElementById(i),q=(s,e=document)=>[...e.querySelectorAll(s)],calm=matchMedia('(prefers-reduced-motion:reduce)').matches;
/* anelli lucidi: la luce resta ferma, ruota solo la tacca */
const rings=(el,at,list=[[1,6.4,'#4a1a9c',60],[8,5.8,'#7A00FF',48],[14.4,5.6,'#D4008F',36]])=>{el.insertAdjacentHTML('afterbegin',list.map(([o,w,c,k])=>{const R=50-o,i=(R-w)/R*100,m=100-(100-i)*.36;return `<div class="rg" style="--o:${o}%;--i:${i}%;--c:${c};--k:${360/k}deg;--w:${Math.asin(2.1/(R-w/2))*57.3}deg;--t0:${m-(100-i)*.26}%;--t1:${m}%"><i style="--a:${at}deg"></i></div>`}).join(''));return q('.rg i',el)};
const set=(r,a)=>r.forEach((e,k)=>e.style.setProperty('--a',a[k]+'deg'));
/* apertura: gli anelli arrivano in linea con il titolo */
const h=rings($('dh'),270);if(!calm){set(h,[60,480,-20]);requestAnimationFrame(()=>requestAnimationFrame(()=>set(h,[270,270,270])))}
$('dh').insertAdjacentHTML('beforeend','<div class="ray"></div>');
const n=rings($('dn'),270),nx=$('nx');let t=0;const gira=()=>{t++;set(n,[270+t*360,270-t*360,270+t*720])};if(!calm){nx.onpointerenter=gira;nx.onfocus=gira}
/* il servizio scelto resta segnato nel modulo della home */
q('[data-pre]').forEach(a=>a.onclick=()=>{try{sessionStorage.setItem('keyidea-servizio',a.dataset.pre)}catch{}});
const hd=$('top');let ly=0;const head=()=>{const y=40;let d=false;q('[data-dark]').forEach(s=>{const r=s.getBoundingClientRect();if(r.top<y&&r.bottom>y)d=true});hd.classList.toggle('light',!d);const past=scrollY>80;if(Math.abs(scrollY-ly)>4){hd.classList.toggle('away',scrollY>innerHeight*.6&&scrollY>ly);ly=scrollY}hd.classList.toggle('past',past)};
addEventListener('scroll',head,{passive:true});head();
$('bg').onclick=()=>$('menu').showModal();$('menu').addEventListener('click',e=>{if(e.target.closest('.x,a'))$('menu').close()});
const seg=(box,f)=>{const b=q('button',box);b.forEach((x,i)=>x.onclick=()=>{b.forEach(y=>y.setAttribute('aria-pressed',y===x));f(i)})};
const D={
strategia(){const r=rings($('d3'),270,[[0,8.6,'#5a24b8',60],[9.6,8.6,'#7A00FF',48],[19.2,8.6,'#D4008F',36]]),off=[-128,206,-84],on=[0,0,0],b=q('.q button'),go=()=>{set(r,r.map((_,k)=>270+(on[k]?0:off[k])));const s=on.reduce((a,x)=>a+x);$('kf').setAttribute('fill',s===3?'#fff':'#0e0226');$('d3').style.setProperty('--g',s===3?1:0);$('fin').textContent=s===3?'Le risposte sono in linea: da qui parte la strategia.':s?`${s} di 3 anelli in linea.`:'Apri le domande per allineare gli anelli.'};
 b.forEach((x,i)=>x.onclick=()=>{on[i]=on[i]?0:1;x.setAttribute('aria-expanded',!!on[i]);go()});go()},
web(){const w=$('win');seg($('seg'),i=>w.style.maxWidth=['100%','720px','380px'][i]);seg($('sw'),i=>['--s1','--s2','--s3'].forEach((v,k)=>w.style.setProperty(v,[['#e0484f','#c1303f','#d63c48'],['#6d3bd1','#5426ad','#6231c2'],['#1f8f83','#146a61','#1a7d72']][i][k])));let c=0;$('buy').onclick=()=>{$('cart').textContent=`Carrello (${++c})`;$('buy').textContent='Aggiunto al carrello'}},
brand(){const k=$('kit');seg($('seg'),i=>[['#2b0720','#f3c98a','#8a0f52'],['#f7d3b5','#7a1846','#e8a27c'],['#10312d','#ffd9a0','#1f7a6c']][i].forEach((c,j)=>k.style.setProperty('--k'+(j+1),c)))},
catalogo(){const b=$('bk'),f=q('.fo',b);let p=0;const go=v=>{p=Math.max(0,Math.min(3,v));b.dataset.p=p;f.forEach((x,i)=>{x.classList.toggle('g',i<p);x.style.zIndex=i<p?i+1:9-i;x.tabIndex=i===p||i===p-1?0:-1});$('pv').disabled=!p;$('nn').disabled=p===3;$('pg').textContent=['Copertina','Pagine 2 e 3','Pagine 4 e 5','Quarta di copertina'][p]};
 f.forEach((x,i)=>x.onclick=()=>go(i<p?i:i+1));$('pv').onclick=()=>go(p-1);$('nn').onclick=()=>go(p+1);go(0)},
app(){const im=q('.ph img'),b=q('.pa button');const go=i=>{im.forEach((m,k)=>m.style.transform=`translateX(${(k-i)*101}%)`);b.forEach((x,k)=>x.setAttribute('aria-pressed',k===i))};b.forEach((x,i)=>x.onclick=()=>go(i));go(0)},
adv(){const a=$('art'),fit=i=>{const W=a.parentNode.clientWidth,H=a.parentNode.clientHeight,r=[.7,1,9/16,3.6][i],w=Math.min(W,H*r);a.style.setProperty('--w',w+'px');a.style.setProperty('--h',w/r+'px');a.dataset.f=i};let f=0;seg($('seg'),i=>fit(f=i));fit(0);addEventListener('resize',()=>fit(f));$('se').oninput=e=>{const v=+e.target.value;a.style.setProperty('--m',(v-4)*31+'%');$('so').textContent=['Luna piena','Gibbosa calante','Ultima falce','Luna nuova','Prima falce','Gibbosa crescente','Luna piena'][v-1]}}};
D[document.body.dataset.demo]()}
