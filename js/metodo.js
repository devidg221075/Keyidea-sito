{const $=i=>document.getElementById(i),calm=matchMedia('(prefers-reduced-motion:reduce)');
/* anelli lucidi in CSS: la luce resta ferma, ruota solo la tacca */
const rings=(el,at,list)=>{el.insertAdjacentHTML('afterbegin',list.map(([o,w,c,k])=>{const R=50-o,i=(R-w)/R*100,m=100-(100-i)*.36;return `<div class="rg" style="--o:${o}%;--i:${i}%;--c:${c};--k:${360/k}deg;--w:${Math.asin(2.1/(R-w/2))*57.3}deg;--t0:${m-(100-i)*.26}%;--t1:${m}%"><i style="--a:${at}deg"></i></div>`}).join(''));return [...el.querySelectorAll('.rg i')]};
$('steps').innerHTML=[['Analisi','Come si colloca il tuo prodotto nel mercato e quali opportunità ci sono.'],['Progettazione','I dati raccolti diventano una strategia operativa.'],['Risultato','Mettiamo in campo idee e competenze per risolvere il problema.'],['Controllo','Verifichiamo che cosa ha funzionato e programmiamo i prossimi passi.']].map(s=>`<li><h3>${s[0]}</h3><p>${s[1]}</p></li>`).join('');
const r2=rings($('d2'),270,[[0,8.6,'#4a1a9c',60],[9.6,8.6,'#7A00FF',48],[19.2,8.6,'#D4008F',36]]),li=[...$('steps').children],es=x=>x*x*(3-2*x),off=[-130,205,-290];
/* scorrendo: un anello per fase, poi entra la chiave */
const method=()=>{const r=$('metodo').getBoundingClientRect(),p=calm.matches?1:Math.min(1,Math.max(0,-r.top/(r.height-innerHeight)))*1.08;if(!calm.matches&&(r.top>innerHeight||r.bottom<0))return;
 r2.forEach((e,k)=>e.style.setProperty('--a',270+off[k]*(1-es(Math.min(1,Math.max(0,(p-k*.22)/.2))))+'deg'));
 const k=es(Math.min(1,Math.max(0,(p-.68)/.26)));$('d2').style.setProperty('--k',k);const g=Math.min(1,Math.max(0,(p-.9)/.08));$('d2').style.setProperty('--g',g);$('kf').setAttribute('fill',`color-mix(in oklab,#0e0226,#fff ${g*100}%)`);
 li.forEach((l,i)=>l.classList.toggle('on',p>=[-1,.22,.44,.86][i]))};
addEventListener('scroll',method,{passive:true});method()}
