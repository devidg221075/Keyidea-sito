/* Slide dei servizi, con la stessa profondità della prima schermata.
   Ogni scena è fatta di livelli 3D separati (js/scene.js): fondale e oggetti, ciascuno con la distanza
   dei suoi punti. Lo shader li sposta come farebbe una telecamera vera: di più ciò che è vicino, di meno ciò che è lontano.
   window.KH (nella pagina) collega le slide alla combinazione della prima schermata. */
window.KH??={scegli(){}}; /* senza WebGL la prima schermata resta ferma e le slide mostrano le immagini */
{const $=i=>document.getElementById(i),calm=matchMedia('(prefers-reduced-motion:reduce)').matches,st=document.querySelector('.stage'),sl=[...document.querySelectorAll('.sl')],tk=$('tk'),ctl=$('ctl'),copy=$('copy'),cv=$('gs');
const NM=['Ogni idea ha la sua combinazione',...sl.map(s=>s.dataset.n)],N=NM.length,DUR=7000;
let agio=0,nata=0,mossa=0;let cur=0,from=0,busy=false,next=null,play=!calm,t=0,over=false,wait=0,small=innerWidth<801||innerHeight>=innerWidth;
tk.innerHTML=NM.map((n,i)=>`<button type="button" aria-label="${n}" aria-current="${!i}"><i></i></button>`).join('');const tb=[...tk.children];
const MASK=`
float serr(vec2 p,float r){vec2 a=p/r;float c=length(a)-1.;vec2 k=vec2(abs(a.x),a.y); /* distanza dal bordo della serratura */
 float l=mix(.5,.953,clamp((k.y-.87)/1.94,0.,1.));float b=max(max((k.x-l)*.972,k.y-2.81),.4-k.y);return min(c,b)*r;}
float foro(vec2 p,float r){return r<=0.?0.:1.-smoothstep(-1.5,1.5,serr(p,r));}`;
const VL=`#version 300 es
in vec3 a;uniform vec4 r;uniform vec2 K,P,V,E;uniform vec3 M;uniform float dz,h,m,ia;out vec2 u;out float k;
void main(){u=a.xy;vec2 p=r.xy+(m<0.?.5+(a.xy-.5)*(1.-m*2.):a.xy+vec2(0.,m/r.w))*r.zw;
 {vec2 c=r.xy+r.zw*.5,q=(p-c)*vec2(ia,1.);float s=sin(M.z),w=cos(M.z);p=c+vec2(q.x*w-q.y*s,q.x*s+q.y*w)/vec2(ia,1.)+M.xy;} /* movimento proprio dell'oggetto */
 p=.5+(p-.5)*1.085;p=p*K-(K-1.)*P;              /* riempie lo schermo senza deformare */
 float d=1.-dz*a.z;k=smoothstep(.1,.32,d);p=E+(p-E)/max(d,.08); /* la telecamera avanza */
 p+=V*(a.z-h);gl_Position=vec4(p.x*2.-1.,1.-p.y*2.,0.,1.);}`;
const FL=`#version 300 es
precision highp float;in vec2 u;in float k;out vec4 o;uniform sampler2D t;uniform vec2 R,C;uniform float mr,er;${MASK}
void main(){vec2 f=vec2(gl_FragCoord.x,R.y-gl_FragCoord.y)-C;o=texture(t,u)*k*(mr<0.?1.:foro(f,mr))*(1.-foro(f,er));
 o.rgb+=(fract(52.9829189*fract(dot(gl_FragCoord.xy,vec2(.06711056,.00583715))))-.5)*.012*o.a;}`; /* grana finissima: niente bande nelle sfumature */
const FG=`#version 300 es
precision highp float;out vec4 o;uniform vec2 R,C;uniform float mr,er,g;${MASK}
float luce(float r,vec2 f,float u){float d=abs(serr(f,r));return exp(-d/(u*.012))*.9+exp(-d/(u*.06))*.45;}
void main(){vec2 f=vec2(gl_FragCoord.x,R.y-gl_FragCoord.y)-C;float u=min(R.x,R.y),r=mr>0.?mr:er,a=mr>0.?g:min(1.,er/(u*.05)),d=abs(serr(f,r)),l=luce(r,f,u)*a;
 o=vec4(mix(vec3(1.,.18,.62),vec3(1.,.86,.95),exp(-d/(u*.005)))*l,min(1.,l*.8));}`;
const gl=cv.getContext('webgl2',{alpha:true,antialias:false,premultipliedAlpha:true,powerPreference:'high-performance'});let U=null,G=null;
if(gl){const mk=(v,f,n)=>{const P=gl.createProgram();for(const[y,s]of[[gl.VERTEX_SHADER,v],[gl.FRAGMENT_SHADER,f]]){const x=gl.createShader(y);gl.shaderSource(x,s);gl.compileShader(x);if(!gl.getShaderParameter(x,gl.COMPILE_STATUS))console.error(gl.getShaderInfoLog(x));gl.attachShader(P,x)}gl.bindAttribLocation(P,0,'a');gl.linkProgram(P);if(!gl.getProgramParameter(P,gl.LINK_STATUS))return null;const u={prog:P};n.forEach(k=>u[k]=gl.getUniformLocation(P,k));return u};
 U=mk(VL,FL,['r','K','V','E','dz','h','m','R','C','mr','er','t','P','M','ia']);
 G=mk('#version 300 es\nvoid main(){vec2 p=vec2((gl_VertexID<<1)&2,gl_VertexID&2);gl_Position=vec4(p*2.-1.,0,1);}',FG,['R','C','mr','er','g'])}
/* griglia di un livello: x, y, distanza */
const mesh=e=>{const[nx,ny]=e.g,v=[],q=[];for(let j=0;j<=ny;j++)for(let i=0;i<=nx;i++)v.push(i/nx,j/ny,e.z[j*(nx+1)+i]);for(let j=0;j<ny;j++)for(let i=0;i<nx;i++){const a=j*(nx+1)+i,b=a+nx+1;q.push(a,a+1,b,b,a+1,b+1)}
 const o=gl.createVertexArray();gl.bindVertexArray(o);gl.bindBuffer(gl.ARRAY_BUFFER,gl.createBuffer());gl.bufferData(gl.ARRAY_BUFFER,new Float32Array(v),gl.STATIC_DRAW);gl.enableVertexAttribArray(0);gl.vertexAttribPointer(0,3,gl.FLOAT,false,0,0);gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER,gl.createBuffer());gl.bufferData(gl.ELEMENT_ARRAY_BUFFER,new Uint16Array(q),gl.STATIC_DRAW);gl.bindVertexArray(null);return{o,n:q.length}};
const tela=m=>{const t=gl.createTexture();gl.activeTexture(gl.TEXTURE0);gl.bindTexture(gl.TEXTURE_2D,t);gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL,true);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,m);gl.generateMipmap(gl.TEXTURE_2D);for(const[p,v]of[[gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE],[gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE],[gl.TEXTURE_MIN_FILTER,gl.LINEAR_MIPMAP_LINEAR],[gl.TEXTURE_MAG_FILTER,gl.LINEAR]])gl.texParameteri(gl.TEXTURE_2D,p,v);return t};
/* immagini: si caricano solo quando servono, nella versione larga o verticale */
const TX={},img=u=>new Promise((ok,no)=>{const i=new Image();i.onload=()=>i.decode().then(()=>ok(i),()=>ok(i));i.onerror=no;i.src=u});
const chi=i=>sl[i-1].dataset.k+(small?'-m':'-w');
const load=i=>{if(!i)return Promise.resolve();const k=chi(i),[n,f]=k.split('-');return TX[k]??=(async()=>{
 if(!U){await img(`img/s-${k}.webp`);sl[i-1].style.background=`url(img/s-${k}.webp) ${small?'50% 0':'72% 50%'}/cover`;return TX[k].v={}}
 const D=window.KS[n][f],a=await Promise.all(D.map(e=>img(e.s))),L=[];
 for(let j=0;j<D.length;j++){if(!busy&&!document.hidden)await new Promise(r=>requestAnimationFrame(r));L.push({...D[j],t:tela(a[j]),...mesh(D[j])})} /* un livello per fotogramma: niente scatti */
 return TX[k].v={L,h:D.find(e=>e.h).h}})().catch(e=>{delete TX[k];throw e})};
const tex=i=>i?TX[chi(i)]?.v:null;
/* disegno */
let q=Math.min(devicePixelRatio||1,1.5),sx=0,sy=0,mx=0,my=0,z=0,tr=1,last=0,slow=0;
const ez=x=>x<.5?4*x*x*x:1-(-2*x+2)**3/2,cl=x=>Math.min(1,Math.max(0,x));
/* ogni oggetto ha un suo movimento: spostamento orizzontale, verticale e rotazione */
const S1=Math.sin,MOV={strategia:(n,s)=>{const c=s*.28%1,h=n==='prima'?Math.max(0,S1(cl(c/.34)*Math.PI)):0;return[0,-h*.085+(n==='prima'?0:S1(s*1.1+n.charCodeAt(4))*.005),h*.05*S1(c*18)]},
 web:(n,s)=>{if(n==='cursore'){const c=s*.2%1,a=c*2*Math.PI;return[S1(a)*.045,(1-Math.cos(a))*-.05,0]}const j=+n[1]||0;return[S1(s*.9-j*.5)*.006,S1(s*1.25-j*.62)*.022,S1(s*.8-j*.5)*.012]},
 brand:(n,s)=>{const j=['flacone','scatola','busta','barattolo','biglietti'].indexOf(n);return[0,S1(s*1.2+j*1.35)*.019,S1(s*.95+j*1.7)*.032]},
 catalogo:(n,s)=>[S1(s*.6)*.008,S1(s*1.05)*.022,S1(s*.75)*.034],
 app:(n,s)=>{const j=['telefono','chiave','riquadri','barra'].indexOf(n);return[j?S1(s*.8+j)*.011:0,S1(s*1.15+j*1.15)*(j?.026:.014),S1(s*.7+j)*(j?.03:.014)]},
 adv:(n,s)=>{if(n!=='megafono')return[0,0,0];const c=s*.42%1,b=Math.exp(-c*5)*S1(c*34);return[b*.007,S1(s*1.1)*.013,S1(s*.8)*.022+b*.03]}};
const muovi=(e,i,s,eta)=>{const n=e.s.match(/([a-z]+)-[wm]-([a-z0-9]+)\./);if(calm||!i||!n)return[0,0,0];const f=MOV[n[1]]?.(n[2],s)||[0,0,0],a=1-Math.pow(1-cl((eta-.35-i*.1)/1),3);return[f[0]*a,f[1]*a+(1-a)*.16,f[2]*a+(1-a)*(i%2?.1:-.1)]};
/* sul telefono gli oggetti stanno sotto il logo: si abbassano di quanto serve, senza finire sul titolo */
const abbassa=S=>{if(!small||S.w===innerWidth+'x'+innerHeight)return S.giu||0;const H=st.clientHeight,l=document.querySelector('header .logo')?.getBoundingClientRect(),b=l&&l.bottom>30?l.bottom:70,O=S.L.slice(1),y=v=>.5+(v-.5)*1.085,su=Math.min(...O.map(e=>y(e.r[1]))),fo=Math.max(...O.map(e=>y(e.r[1]+e.r[3])));
 const ti=O.length&&sl.find(a=>O[0].s.includes('s-'+a.dataset.k)||O[0].s.includes(a.dataset.k+'-m'))?.querySelector('h2');let t=ti?0:H;for(let e=ti;e&&e!==st;e=e.offsetParent)t+=e.offsetTop;
 S.w=innerWidth+'x'+innerHeight;return S.giu=Math.min(.1,Math.max(0,(b+8)/H+.02-su,Math.min((b+28)/H+.02-su,t/H-fo)))};
const scena=(S,o)=>{const ab=abbassa(S);gl.uniform1f(U.ia,small?5/9:16/9);gl.uniform1f(U.h,S.h);gl.uniform1f(U.dz,o.dz);gl.uniform1f(U.mr,o.mr);gl.uniform1f(U.er,o.er);S.L.forEach((e,i)=>{gl.bindTexture(gl.TEXTURE_2D,e.t);gl.uniform4f(U.r,...e.r);{const m=muovi(e,i,o.s,o.eta);gl.uniform3f(U.M,m[0],m[1]+(i?ab:0),m[2])}
 const w=calm?0:Math.sin(o.s*1.1+i*1.7)*.5+.5;gl.uniform1f(U.m,e.m?e.m*w:0);gl.bindVertexArray(e.o);gl.drawElements(gl.TRIANGLES,e.n,gl.UNSIGNED_SHORT,0)})};
const paint=now=>{const w=Math.round(st.clientWidth*q),h=Math.round(st.clientHeight*q);if(cv.width!==w||cv.height!==h){cv.width=w;cv.height=h}
 const show=cur||busy,A=busy?tex(from):null,B=tex(cur);cv.style.visibility=show&&z<.4?'visible':'hidden';if(!show||z>=.4||!U)return;
 gl.viewport(0,0,w,h);gl.clearColor(0,0,0,0);gl.clear(gl.COLOR_BUFFER_BIT);gl.enable(gl.BLEND);gl.blendFunc(gl.ONE,gl.ONE_MINUS_SRC_ALPHA);
 const F=Math.hypot(w,h),u=Math.min(w,h),e=cl(z/.34),s=(now||0)/1000,x0=small?.5:.735,y0=small?.27:.42;
 /* prima compare la serratura, poi si spalanca */
 const apre=!busy?-1:tr<.4?u*.115*(1-(1-tr/.4)**3):u*.115+(F-u*.115)*((tr-.4)/.6)**3,er=cur&&!busy&&e>.12?F*.9*((e-.12)/.88)**2.6:0;
 const cx=x0+(.5-x0)*e,cy=y0+(.42-y0)*e,ia=small?5/9:16/9,ra=w/h,K=ra>ia?[1,ra/ia]:[ia/ra,1];
 gl.useProgram(U.prog);gl.uniform1i(U.t,0);gl.activeTexture(gl.TEXTURE0);gl.uniform2f(U.R,w,h);gl.uniform2f(U.K,...K);gl.uniform2f(U.P,small?.5:.8,small?0:.5);gl.uniform2f(U.E,cx,cy);gl.uniform2f(U.C,cx*w,cy*h);
 const v=calm?0:1;gl.uniform2f(U.V,-(sx*.8+Math.sin(s*.55)*.7*v)*(small?.13:.105),(sy*.8+Math.sin(s*.41+1)*.55*v)*.075);
 if(A)scena(A,{dz:1.5*ez(tr)**1.3,mr:-1,er:cur?0:apre,s,eta:9});            /* la scena che si lascia: le si va incontro */
 if(B)scena(B,{dz:busy?.62*(1-cl((tr-.25)/.75))**2.2:e*1.7,mr:apre,er,s,eta:s-nata/1000}); /* la scena nuova, vista attraverso la serratura */
 if((busy||er)&&G){gl.useProgram(G.prog);gl.uniform2f(G.R,w,h);gl.uniform2f(G.C,cx*w,cy*h);gl.uniform1f(G.mr,busy?apre:0);gl.uniform1f(G.er,er);gl.uniform1f(G.g,busy?cl(tr*8)*cl((1-tr)*5):0);gl.bindVertexArray(null);gl.drawArrays(gl.TRIANGLES,0,3)}};
/* con una scena a tema la prima schermata resta un po' di più: il tempo di veder passare chi vola */
const dur=()=>window.KN&&!cur?11500:DUR;
const theme=()=>{const ch=cur>0&&sl[cur-1].hasAttribute('data-chiara');ctl.classList.toggle('ch',ch);st.classList.toggle('chiara',ch);st.classList.toggle('cop',cur>0);window.KH.chiara=ch;dispatchEvent(new Event('scroll'))};
const state=()=>{tb.forEach((b,i)=>b.setAttribute('aria-current',i===cur));sl.forEach((s,i)=>s.inert=i+1!==cur);copy.inert=cur>0;t=-agio;$('voce').textContent=agio||!play?NM[cur]:'';agio=0};
let done=null,mostra=null;
const go=async i=>{i=(i+N)%N;if(i===cur)return;if(busy){next=i;return}busy=true;tr=0;const old=cur;clearTimeout(wait);
 try{await load(i)}catch{busy=false;tr=1;return}
 load(i%(N-1)+1).catch(()=>{});from=old;cur=i;state();window.KH.coperta=false;nata=performance.now();
 if(!i)window.KH.scegli(0,1);
 sl[from-1]?.classList.remove('on');if(!from)st.classList.add('cop');
 if(calm||!U){busy=false;tr=1;theme();sl[i-1]?.classList.add('on');paint(performance.now())}
 else{mostra=()=>{theme();sl[i-1]?.classList.add('on')};tr=0;await new Promise(ok=>done=ok)}
 busy=false;tr=1;window.KH.coperta=cur>0;if(next!==null){const n=next;next=null;go(n)}};
const PI='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>',PL='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l11 7-11 7z"/></svg>';
const setPlay=v=>{play=v;$('pp').innerHTML=v?PI:PL;$('pp').setAttribute('aria-label',v?'Ferma le slide':'Fai scorrere le slide');tk.style.setProperty('--p',v?0:1)};setPlay(play);
/* chi sceglie una slide ha più tempo per guardarla, poi lo scorrimento riprende da solo; per fermarlo c'è il pulsante di pausa */
const man=i=>{agio=t=0;agio=5000;t=-5000;go(i)},ora=()=>next??cur;
tb.forEach((b,i)=>b.onclick=()=>man(i));$('sprec').onclick=()=>man(ora()-1);$('sn').onclick=()=>man(ora()+1);$('pp').onclick=()=>setPlay(!play);
/* scegliere un servizio nella prima schermata allinea gli anelli e poi apre la sua slide */
window.KH.apri=(i,gira=true)=>{t=-9000;load(i+1).catch(()=>{});clearTimeout(wait);wait=setTimeout(()=>{if(scrollY<innerHeight*.05){agio=5000;go(i+1)}},calm?0:gira?1900:200)};
ctl.addEventListener('keydown',e=>{const d={ArrowRight:1,ArrowLeft:-1}[e.key];if(d){e.preventDefault();const n=(ora()+d+N)%N;if(tk.contains(document.activeElement))tb[n].focus();man(n)}});
let sw=null;st.addEventListener('touchstart',e=>{const p=e.touches[0];sw=e.touches.length===1?[p.clientX,p.clientY]:null},{passive:true});
st.addEventListener('touchend',e=>{if(!sw)return;const p=e.changedTouches[0],x=p.clientX-sw[0],y=p.clientY-sw[1];sw=null;if(Math.abs(x)>55&&Math.abs(x)>Math.abs(y)*1.6)man(ora()+(x<0?1:-1))},{passive:true});
addEventListener('pointermove',e=>{if(e.pointerType!=='mouse')return;mx=e.clientX/innerWidth*2-1;my=1-e.clientY/innerHeight*2;over=!!e.target.closest?.('.stage a,.stage button');mossa=performance.now()},{passive:true});
/* scorrendo si entra nella scena e la serratura si apre sulla prima schermata */
const fade=()=>{const c=calm?0:cl(z*5);$('slides').style.opacity=1-c;$('slides').style.transform=`translate3d(${-c*60}px,0,0)`;$('slides').style.visibility=c>=1?'hidden':'';ctl.style.opacity=1-c;ctl.style.visibility=c>=1?'hidden':'';window.KH.sfuma=z>.03};
const tick=n=>{requestAnimationFrame(tick);const d=Math.min(100,n-last);last=n;const y=scrollY/(innerHeight*2.05);z+=(cl(y)-z)*.12;if(Math.abs(cl(y)-z)<.0004)z=cl(y);if(y>1.6||document.hidden)return;
 if((cur||busy)&&d>34&&d<100){if(++slow>14&&q>.6){q*=.82;slow=0}}else slow=Math.max(0,slow-.5);
 {const k=1-Math.exp(-d*.0032);sx+=(mx-sx)*k;sy+=(my-sy)*k}fade();
 if(busy&&done){tr=Math.min(1,tr+d/1500);paint(n);if(tr>.74&&mostra){mostra();mostra=null}if(tr>=1){const f=done;done=null;f()}}else if(!busy)paint(n);else paint(n);
 if(play&&!busy&&!(over&&n-mossa<5000)&&z<.02&&!(document.activeElement?.matches(':focus-visible')&&st.contains(document.activeElement))){t+=d;tk.style.setProperty('--p',cl(t/dur()));if(t>=dur()){t=0;go(cur+1)}}};
state();fade();if(calm)paint(0);else requestAnimationFrame(tick);
addEventListener('resize',()=>{const s=innerWidth<801||innerHeight>=innerWidth;if(s!==small){small=s;load(cur).then(()=>paint(performance.now())).catch(()=>{})}else if(calm)paint(0)});
/* le immagini delle altre slide arrivano una alla volta, così ogni passaggio parte subito */
addEventListener('load',()=>setTimeout(async()=>{await load(1).catch(()=>{});if(navigator.connection?.saveData)return;for(let i=2;i<N;i++){const[n,f]=chi(i).split('-');for(const e of U?window.KS[n][f]:[])await img(e.s).catch(()=>{})}},900));
/* se la scheda grafica si libera della scena, restano le immagini */
cv.addEventListener('webglcontextlost',()=>{U=null;for(const k in TX)delete TX[k];for(let i=1;i<N;i++)if(i===cur)load(i).catch(()=>{})});
document.querySelectorAll('[data-pre]').forEach(a=>a.addEventListener('click',()=>{try{sessionStorage.setItem('keyidea-servizio',a.dataset.pre)}catch{}}))}
