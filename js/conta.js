/* Conta visite, passaggi tra pagine e clic: senza cookie, senza indirizzi IP e senza riconoscere nessuno. Chi chiede al browser di non essere seguito non viene contato. */
(()=>{const N=navigator;if(N.globalPrivacyControl||N.doNotTrack==='1'||N.webdriver||!/^http/.test(location.protocol)||!N.sendBeacon)return;
try{if(localStorage.getItem('keyidea-non-contare')==='1')return}catch{}
const radice=document.currentScript.src.replace(/js\/conta\.js.*$/,''),manda=d=>{try{N.sendBeacon(radice+'conta.php',JSON.stringify(d))}catch{}},p=location.pathname;
if(document.querySelector('[data-persa]')){manda({e:'persa',p});return}
const via=(performance.getEntriesByType('navigation')[0]||{}).type||'navigate',q=new URLSearchParams(location.search),u=[q.get('utm_source'),q.get('utm_campaign')].filter(Boolean).join(', ');
let z='';try{z=Intl.DateTimeFormat().resolvedOptions().timeZone}catch{}
const apri=t=>manda({e:'pagina',p,t,r:document.referrer,u,z,s:screen.width+'x'+screen.height,o:N.maxTouchPoints>1?1:0});
if(via!=='reload')apri(via==='back_forward'?'indietro':'avanti');
/* tempo di lettura e quanta pagina si è vista */
let da=document.hidden?0:performance.now(),tot=0,fondo=0,detto=false;const guarda=()=>{const a=document.documentElement.scrollHeight;fondo=Math.max(fondo,Math.min(100,Math.round((scrollY+innerHeight)/a*100)))};
addEventListener('scroll',guarda,{passive:true});addEventListener('load',guarda);
document.addEventListener('visibilitychange',()=>{if(document.hidden){if(da)tot+=performance.now()-da;da=0;if(!detto&&tot>=1000){detto=true;guarda();manda({e:'fine',p,s:Math.round(tot/1000),f:fondo})}}else da=performance.now()});
addEventListener('pagehide',()=>{const m=window.KeyideaModulo;if(m&&m.ultimo&&!m.mandato){manda({e:'fine',p,m:m.nome,l:m.ultimo});m.ultimo=''}});
addEventListener('pageshow',e=>{if(e.persisted)apri('indietro')});
/* clic che contano */
const CHE=[[/^tel:/,'tel'],[/^mailto:/,'email'],[/wa\.me\//,'whatsapp'],[/primo-incontro\.html#prenota/,'incontro'],[/contatti\.html#preventivo/,'preventivo'],[/google\.[a-z.]+\/maps/,'mappa'],[/(facebook|instagram|linkedin)\.com/,'social']];
document.addEventListener('click',e=>{const a=e.target.closest&&e.target.closest('a[href],[data-conta]');if(!a)return;const c=a.dataset.conta||(CHE.find(x=>x[0].test(a.href||''))||[])[1];if(c)manda({e:'clic',p,c})},true);
window.KeyideaClic=c=>manda({e:'clic',p,c});
window.KeyideaConta=(m,c)=>manda({e:'modulo',p,m,c});
})();
