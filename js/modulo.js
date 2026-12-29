/* Moduli: controlli, invio e protezione dai messaggi automatici. Niente captcha e niente servizi di altri: il browser fa da solo un piccolo calcolo (vedi lib/persona.php). */
(()=>{
/* SHA-256 compatto: si usa solo per il calcolo antispam, funziona anche dove il browser non lo offre */
const K=[],H0=[];{const f=x=>(x-Math.floor(x))*4294967296|0;let i=2,n=0;while(n<64){let p=1;for(let j=2;j*j<=i;j++)if(i%j===0){p=0;break}if(p){if(n<8)H0[n]=f(Math.pow(i,.5));K[n++]=f(Math.cbrt(i))}i++}}
const W=new Int32Array(64),primo=s=>{const l=s.length;W.fill(0,0,16);for(let i=0;i<l;i++)W[i>>2]|=s.charCodeAt(i)<<(24-i%4*8);W[l>>2]|=128<<(24-l%4*8);W[15]=l*8;
 for(let i=16;i<64;i++){const x=W[i-15],y=W[i-2];W[i]=W[i-16]+W[i-7]+((x>>>7|x<<25)^(x>>>18|x<<14)^x>>>3)+((y>>>17|y<<15)^(y>>>19|y<<13)^y>>>10)}
 let[a,b,c,d,e,f,g,h]=H0;for(let i=0;i<64;i++){const t=h+((e>>>6|e<<26)^(e>>>11|e<<21)^(e>>>25|e<<7))+(e&f^~e&g)+K[i]+W[i]|0,v=((a>>>2|a<<30)^(a>>>13|a<<19)^(a>>>22|a<<10))+(a&b^a&c^b&c)|0;h=g;g=f;f=e;e=d+t|0;d=c;c=b;b=a;a=t+v|0}return a+H0[0]>>>0};
const calcola=(n,bit)=>new Promise(ok=>{let i=0;const giro=()=>{const fine=performance.now()+12;while(performance.now()<fine)for(let k=0;k<200;k++,i++)if(primo(n+':'+i)>>>(32-bit)===0){ok(String(i));return}setTimeout(giro)};giro()});
const aspetta=t=>new Promise(r=>setTimeout(r,t));
window.KeyideaProva=!/(^|\.)keyidea\.it$/.test(location.hostname);
/* f: il modulo; campi: [[id, messaggio]…]; fatto(r): che cosa mostrare alla fine */
window.KeyideaModulo={nome:'',ultimo:'',mandato:false,avvia(f,{nome,campi,controlla,fatto,rifiuto}){
 const M=this,$=i=>document.getElementById(i),err=f.querySelector('[role=alert]'),btn=f.querySelector('[type=submit]');let pronto=null,nato=0,toccato=false;M.nome=nome;
 const gettone=()=>{nato=Date.now();return pronto=fetch('sfida.php',{headers:{Accept:'application/json'},cache:'no-store'}).then(r=>r.json()).then(async g=>({g:g.gettone,p:await calcola(g.n,g.bit),t:Date.now()})).catch(()=>null)};
 const comincia=e=>{if(e.target.name&&e.target.name!=='sito_web')M.ultimo=e.target.name.replace('[]','');if(toccato)return;toccato=true;if(window.KeyideaConta)KeyideaConta(nome,'inizio');if(!KeyideaProva)gettone()};f.addEventListener('focusin',comincia);f.addEventListener('change',comincia);
 const ok=([id,t])=>{const x=$(id),male=!x.checkValidity()||x.type!=='checkbox'&&x.required&&!x.value.trim();x.setAttribute('aria-invalid',male);$(id+'-e').textContent=male?t:'';return!male};
 campi.forEach(c=>{const x=$(c[0]);x.addEventListener(x.type==='checkbox'?'change':'input',()=>{if(x.getAttribute('aria-invalid')==='true')ok(c)})});
 const chiudi=h=>{M.mandato=true;const d=document.createElement('div');d.className='done';d.tabIndex=-1;d.innerHTML=h;f.replaceWith(d);d.focus({preventScroll:true});d.scrollIntoView({block:'center',behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'})};
 f.addEventListener('submit',async e=>{e.preventDefault();if(btn.disabled)return;err.textContent='';const male=campi.filter(c=>!ok(c)),altro=controlla?controlla():null;
  if(male.length||altro){if(window.KeyideaConta)KeyideaConta(nome,'errore');(altro||$(male[0][0])).focus();return}
  if(KeyideaProva){chiudi('<h3>Il modulo funziona, ma questa è un’anteprima.</h3><p>La richiesta non è stata inviata a nessuno. Quando il sito sarà online arriverà a info@keyidea.it.</p><a class="btn" href="tel:+393473381286">Chiama 347 338 1286</a>');return}
  btn.disabled=true;btn.setAttribute('aria-busy','true');const d=new FormData(f);let r;
  try{for(let i=0;i<3;i++){if(!pronto||Date.now()-nato>66e5)gettone();const g=await pronto;if(!g){pronto=null;await aspetta(600);continue}await aspetta(Math.max(0,3600-(Date.now()-nato)));d.set('gettone',g.g);d.set('prova',g.p);
    r=await fetch('invia.php',{method:'POST',body:d,headers:{Accept:'application/json'}}).then(x=>x.json());if(!r.rinnova||r.errore)break;pronto=null}}catch{r=null}
  btn.disabled=false;btn.removeAttribute('aria-busy');
  if(r&&r.ok){chiudi(fatto(r));return}pronto=null;if(r&&rifiuto)rifiuto(r);err.textContent=r&&r.errore||'La richiesta non è partita. Controlla la connessione e riprova, oppure scrivi a info@keyidea.it.';err.scrollIntoView({block:'nearest'})});
}};
})();
