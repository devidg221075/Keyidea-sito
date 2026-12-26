{const $=i=>document.getElementById(i),calm=matchMedia('(prefers-reduced-motion:reduce)');
/* modulo */
$('ch').innerHTML=['Immagine coordinata','Sito internet','Catalogo prodotti','Strategia','Pubblicità','App','Web marketing','Video e 3D','Stampa','Altro'].map((x,i)=>`<label><input type="checkbox" id="sv-${i}" name="servizi" value="${x}"><span>${x}</span></label>`).join('');
try{const v=sessionStorage.getItem('keyidea-servizio');sessionStorage.removeItem('keyidea-servizio');[...$('ch').querySelectorAll('input')].forEach(x=>{if(x.value===v)x.checked=true})}catch{}
try{const c=JSON.parse(sessionStorage.getItem('keyidea-combinazione')||'null');sessionStorage.removeItem('keyidea-combinazione');if(c){$('ms').value=c.t;$('ms').rows=Math.min(16,c.t.split('\n').length+1);[...$('ch').querySelectorAll('input')].forEach(x=>{if(c.s.includes(x.value))x.checked=true})}}catch{}
const ctl=[['n','Scrivi il tuo nome.'],['em','Scrivi un indirizzo email valido, per esempio nome@azienda.it.'],['ms','Descrivi il progetto in due righe.'],['pr','Conferma di aver letto l’informativa.']],chk=([id,t])=>{const x=$(id),bad=!x.checkValidity()||x.type!=='checkbox'&&!x.value.trim();x.setAttribute('aria-invalid',bad);$(id+'-e').textContent=bad?t:'';return !bad};
ctl.forEach(c=>$(c[0]).addEventListener($(c[0]).type==='checkbox'?'change':'input',()=>{if($(c[0]).getAttribute('aria-invalid')==='true')chk(c)}));
$('f').onsubmit=e=>{e.preventDefault();const bad=ctl.filter(c=>!chk(c));if(bad.length){$(bad[0][0]).focus();return}
 const btn=$('f').querySelector('[type=submit]'),err=$('f-e'),fatto=h=>{const d=document.createElement('div');d.className='done';d.tabIndex=-1;d.innerHTML=h;$('f').replaceWith(d);d.focus()};err.textContent='';
 if(location.protocol==='file:'){fatto('<h3>Il modulo funziona, ma questa è un’anteprima.</h3><p>La richiesta non è stata inviata a nessuno. Quando il sito sarà online arriverà a info@keyidea.it.</p><a class="btn" href="tel:+393473381286">Chiama 347 338 1286</a>');return}
 btn.disabled=true;fetch('invia.php',{method:'POST',body:new FormData($('f')),headers:{Accept:'application/json'}}).then(r=>r.json()).then(r=>{if(!r.ok)throw r;fatto('<h3>Messaggio ricevuto.</h3><p>Grazie. Ti rispondiamo prima possibile. Se è urgente chiamaci.</p><a class="btn" href="tel:+393473381286">Chiama 347 338 1286</a>')}).catch(r=>{btn.disabled=false;err.textContent=r&&r.errore||'Il messaggio non è partito. Riprova, oppure scrivici a info@keyidea.it.'})};
$('t0').value=Date.now();

}
