(()=>{const f=document.getElementById('cmp');if(!f)return;const $=s=>f.querySelector(s),$$=s=>[...f.querySelectorAll(s)],tot=document.getElementById('tot'),bar=document.getElementById('bar');
const eu=n=>n.toString().replace(/\B(?=(\d{3})+$)/g,'.')+' €',V=k=>$(`input[name="v"][value="${k}"]`),Q=k=>$(`[data-q="${k}"]`),box=x=>x.closest('.kp-rg').querySelector('.kp-qt');
const MOD={sito:'Sito internet',social:'Web marketing',seo:'Web marketing',annunci:'Web marketing',newsletter:'Web marketing',lingua:'Sito internet',nuova:'Immagine coordinata',restyling:'Immagine coordinata',catalogo:'Catalogo prodotti',depliant:'Pubblicità',volantino:'Pubblicità',etichetta:'Immagine coordinata',scatola:'Immagine coordinata',Video:'Video e 3D','Grafica 3D':'Video e 3D',Stampa:'Stampa','Stand e grande formato':'Stampa','Gadget e abbigliamento':'Stampa','Fotografia di prodotto':'Altro'};
let ora={r:[],s:[]};
function conta(){const R=[],S=new Set;let su=false;const s=$('input[name="sito"]:checked');
 if(s.value){R.push({n:s.dataset.n,u:+s.dataset.u,m:+s.dataset.m,d:+s.dataset.d,su:!!s.dataset.su});su=!!s.dataset.su;S.add(MOD.sito)}
 $$('input[name="v"]').forEach(x=>{const b=box(x);if(b)b.hidden=!x.checked;if(!x.checked)return;let n=x.dataset.n,q=1,u=+x.dataset.u,m=+x.dataset.m;
  if(x.value==='social'){const a=$$('[data-so]:checked').map(y=>y.value);q=a.length;n+=': '+a.join(', ');m*=q}
  if(x.value==='lingua'){q=+Q('lingua').value;u*=q;m*=q;if(q>1)n=q+' lingue in più sul sito'}
  if(x.value==='catalogo'){q=+Q('catalogo').value;u+=25*q;n+=', '+q+' pagine'}
  R.push({n,u,m,d:m});S.add(MOD[x.value])});
 const P=$$('input[name="p"]:checked').map(x=>x.value);P.forEach(x=>S.add(MOD[x]));
 const T=R.reduce((a,x)=>({u:a.u+x.u,m:a.m+x.m,d:a.d+x.d}),{u:0,m:0,d:0});T.a=T.u+T.m*12;
 const ul=tot.querySelector('ul');ul.replaceChildren(...R.map(x=>{const l=document.createElement('li'),a=document.createElement('span'),b=document.createElement('span');a.textContent=x.n;b.textContent=[x.u?eu(x.u):'',x.m?eu(x.m)+'/mese':'',x.su?'progetto':''].filter(Boolean).join(' + ');l.append(a,b);return l}),...P.map(x=>{const l=document.createElement('li'),a=document.createElement('span'),b=document.createElement('span');a.textContent=x;b.textContent='su preventivo';l.append(a,b);return l}));
 const niente=!R.length&&!P.length;tot.querySelector('.kp-vuoto').hidden=!niente;tot.querySelector('dl').hidden=!R.length;document.getElementById('zero').hidden=niente;bar.hidden=!R.length;
 document.querySelectorAll('[data-t]').forEach(e=>{e.textContent=eu(T[e.dataset.t]);if(su&&e.closest('#tot')){const y=document.createElement('small');y.textContent='+ progetto su misura';e.append(y)}});
 const riga=x=>'- '+x.n+': '+[x.u?eu(x.u)+' una volta':'',x.m?eu(x.m)+' al mese':'',x.su?'progetto su misura':''].filter(Boolean).join(' + ');
 ora={r:R,s:[...S],t:niente?'':['La mia combinazione:',...R.map(riga),...P.map(x=>'- '+x+': su preventivo'),...(R.length?['','Una volta sola: '+eu(T.u),'Ogni mese, primo anno: '+eu(T.m),'Ogni mese, dal secondo anno: '+eu(T.d),'(IVA esclusa'+(su?', più il progetto su misura':'')+')']:[]),'','Il mio progetto: '].join('\n')}}
function libero(){document.querySelectorAll('[data-pr]').forEach(b=>{b.classList.remove('kp-si');b.setAttribute('aria-pressed','false')})}
function zero(){$$('input[type=checkbox]').forEach(x=>x.checked=false);$('input[name="sito"][value=""]').checked=true;Q('lingua').value=1;Q('catalogo').value=8;libero()}
f.addEventListener('change',e=>{const x=e.target;libero();if(x.value==='nuova'&&x.checked)V('restyling').checked=false;if(x.value==='restyling'&&x.checked)V('nuova').checked=false;
 if(x.value==='social'&&x.checked&&!$('[data-so]:checked'))$('[data-so][value="Instagram"]').checked=true;
 if(x.matches('[data-so]')&&!$('[data-so]:checked'))V('social').checked=false;conta()});
f.addEventListener('click',e=>{const b=e.target.closest('[data-d]');if(!b||b.tagName!=='BUTTON')return;const o=b.parentNode.querySelector('output');o.value=Math.min(+o.dataset.max,Math.max(+o.dataset.min,+o.value+ +b.dataset.d));libero();conta()});
f.addEventListener('submit',e=>e.preventDefault());
document.querySelectorAll('[data-pr]').forEach(b=>{b.setAttribute('aria-pressed','false');b.onclick=()=>{zero();b.dataset.pr.split(' ').forEach(p=>{const[k,q]=p.split(':'),r=$(`input[name="sito"][value="${k}"]`);if(r)r.checked=true;else{V(k).checked=true;if(k==='social')$(`[data-so][value="${q}"]`).checked=true;else if(q)Q(k).value=q}});b.classList.add('kp-si');b.setAttribute('aria-pressed','true');conta()}});
try{const c=sessionStorage.getItem('keyidea-parto');sessionStorage.removeItem('keyidea-parto');if(c){zero();c.split('|').forEach(p=>{const[k,q]=p.split(':'),r=$(`input[name="sito"][value="${k}"]`),z=V(k)||$(`input[name="p"][value="${k}"]`);if(r)r.checked=true;else if(z){z.checked=true;if(k==='social')q.split('+').forEach(x=>{const y=$(`[data-so][value="${x}"]`);if(y)y.checked=true});else if(q)Q(k).value=q}});setTimeout(()=>f.scrollIntoView(),60)}}catch{}
document.getElementById('zero').onclick=()=>{zero();conta()};
document.getElementById('chiedi').addEventListener('click',()=>{try{if(ora.t)sessionStorage.setItem('keyidea-combinazione',JSON.stringify({s:ora.s,t:ora.t}))}catch{}});
new IntersectionObserver(a=>{bar.style.visibility=a[0].isIntersecting?'hidden':''}).observe(tot);
const fine=f.nextElementSibling;new IntersectionObserver(a=>{bar.style.opacity=a[0].isIntersecting||a[0].boundingClientRect.top<0?0:1;bar.style.pointerEvents=bar.style.opacity==='0'?'none':''}).observe(fine);
conta()})();
