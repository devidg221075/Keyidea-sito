// Prodotto smontabile: un riduttore a ingranaggi inventato, da ruotare, aprire e far girare
import {banco,K,T,calmo} from './banco.js';
const $=i=>document.getElementById(i),PI=Math.PI,B=banco($('pz-c'),{fov:26,largo:1.35,ombra:6,amb:'#ddd0f5',env:.95,sole:2});
const m=.1,N1=13,N2=31,XR=-.65,XP=XR+m*(N1+N2)/2,D=XP-XR,PZ=JSON.parse($('pz-d').textContent),col=['#ff5a1f','#7A00FF','#3b3350'];
const st={e:0,te:0,sel:-1,x:0,tx:0,gira:!calmo(),a:0};let usato=false;const conta=()=>{if(!usato){usato=true;window.KeyideaClic?.('p-prodotto')}};
const phys=(c,o={})=>new T.MeshPhysicalMaterial({color:c,roughness:.42,clearcoat:.5,clearcoatRoughness:.2,...o}),acc=(c='#e6e2ee',r=.25)=>phys(c,{metalness:.92,roughness:r,clearcoat:.2});
// profilo della scatola: due cerchi uniti dalle tangenti
const profilo=(s,r1,r2,rov)=>{const f=Math.acos((r1-r2)/D);if(rov){s.absarc(XP,0,r2,f,-f,true);s.absarc(XR,0,r1,-f,f-2*PI,true)}else{s.absarc(XR,0,r1,f,2*PI-f,false);s.absarc(XP,0,r2,-f,f,false)}s.closePath();return s};
const buco=(s,x,r)=>{const p=new T.Path;p.absarc(x,0,r,0,PI*2,true);s.holes.push(p)};
const lastra=(s,h,mt,z,b=.03)=>{const g=new T.ExtrudeGeometry(s,{depth:h-2*b,bevelEnabled:b>0,bevelSize:b,bevelThickness:b,bevelOffset:-b,bevelSegments:4,curveSegments:64});g.translate(0,0,z+b);return K.mesh(g,mt)};
const R1=1.98,R2=1.05,VT=(()=>{const L=[],n=10,f=Math.acos((R1-R2)/D);// viti lungo il bordo
 [[XR,1.79,f+.12],[XR,1.79,PI-.62],[XR,1.79,PI+.62],[XR,1.79,-f-.12],[XP,.86,1.12],[XP,.86,0],[XP,.86,-1.12]].forEach(([x,r,a])=>L.push([x+r*Math.cos(a),r*Math.sin(a)]));return L})();
const ruotaD=(n,h,mt,foro,raggi)=>{const R=m*n/2,a=2*PI/n,s=new T.Shape;for(let i=0;i<n;i++)[[-.29,R-1.15*m],[-.18,R+.05*m],[-.095,R+.93*m],[.095,R+.93*m],[.18,R+.05*m],[.29,R-1.15*m]].forEach(([k,r],j)=>{const q=(i+k)*a,x=r*Math.cos(q),y=r*Math.sin(q);i||j?s.lineTo(x,y):s.moveTo(x,y)});s.closePath();const p=new T.Path;p.absarc(0,0,foro,0,PI*2,true);s.holes.push(p);for(let i=0;i<raggi;i++){const q=i/raggi*2*PI+.3,e=new T.Path;e.absarc(Math.cos(q)*R*.62,Math.sin(q)*R*.62,R*.165,0,PI*2,true);s.holes.push(e)}return lastra(s,h,mt,-h/2,.018)};
const giroZ=(P,mt)=>{const o=K.mesh(new T.LatheGeometry(P.map(a=>new T.Vector2(...a)),72),mt);o.rotation.x=PI/2;return K.g(o)};
const cuscinetto=(re,ri,h)=>{const A=acc('#dcd8e6',.2),g=K.g(giroZ([[re,-h/2],[re,h/2],[re-.06,h/2],[re-.1,0],[re-.06,-h/2],[re,-h/2]],A),giroZ([[ri,-h/2],[ri+.06,-h/2],[ri+.1,0],[ri+.06,h/2],[ri,h/2],[ri,-h/2]],A)),r=(re+ri)/2,n=Math.round(PI*2*r/(h*.98)),bl=phys('#ffc83d',{metalness:.5,roughness:.25});for(let i=0;i<n;i++)g.add(K.sph(h*.36,bl,[Math.cos(i/n*2*PI)*r,Math.sin(i/n*2*PI)*r,0]));return g};
const vern=phys(col[0],{roughness:.38,clearcoat:.8}),P=[];
const pezzo=(z,dz,...f)=>{const g=K.g(...f);g.userData={z,dz,i:P.length};B&&B.S.add(g);P.push(g);return g};
let ruota,pign;
if(B){
 {const s=profilo(new T.Shape,R1,R2),f=profilo(new T.Shape,R1,R2);buco(f,XR,.4);const anello=profilo(new T.Shape,R1,R2);anello.holes.push(profilo(new T.Path,R1-.2,R2-.2,true));
  const boz=(x,re,ri,z,h)=>{const q=new T.Shape;q.absarc(x,0,re,0,PI*2);if(ri)buco(q,x,ri);return lastra(q,h,vern,z,.025)};
  const pie=[-1.75,1.55].map(x=>K.box(.95,.24,1.35,vern,[x,-2.02,-.1],0,.06)),ner=[-1.75,1.55].map((x,i)=>K.box(.6,i?1.2:.7,.3,vern,[x,i?-1.42:-1.62,-.1],0,.05)),dadi=[-1.98,1.78].flatMap(x=>[-.55,.35].map(z=>K.cyl(.1,.1,.08,acc(),[x,-1.88,z],null,6)));
  pezzo(0,-2,lastra(f,.18,vern,-.8),lastra(anello,1.12,vern,-.64),boz(XR,.72,.4,-1.02,.26),boz(XP,.56,0,-.98,.22),...pie,...ner,...dadi)}
 pezzo(-.54,-1.15,(()=>{const g=cuscinetto(.56,.27,.22);g.position.x=XR;return g})(),(()=>{const g=cuscinetto(.42,.18,.2);g.position.x=XP;return g})());
 {const al=giroZ([[0,-1.75],[.24,-1.75],[.27,-1.72],[.27,-.4],[.34,-.4],[.34,.22],[.27,.22],[.27,.62],[0,.62]],acc()),ch=K.box(.09,.09,.7,phys('#ffc83d',{metalness:.6,roughness:.3}),[.25,0,-1.36],0,.03);ruota=K.g(ruotaD(N2,.42,acc('#f0ecf6',.3),.3,6),giroZ([[.3,-.3],[.5,-.3],[.5,.3],[.3,.3]],acc('#cfc9dc',.3)),al,ch);ruota.position.x=XR;pezzo(0,-.05,ruota)}
 {const al=giroZ([[0,-.62],[.18,-.62],[.18,-.36],[.24,-.36],[.24,.36],[.18,.36],[.18,1.7],[.15,1.73],[0,1.73]],acc()),ch=K.box(.07,.07,.6,phys('#ffc83d',{metalness:.6,roughness:.3}),[.17,0,1.36],0,.025);pign=K.g(ruotaD(N1,.5,phys('#D4008F',{metalness:.35,roughness:.3}),.2,0),al,ch);pign.position.x=XP;pezzo(0,.6,pign)}
 pezzo(.48,1.35,(()=>{const g=cuscinetto(.56,.27,.22);g.position.x=XR;return g})(),(()=>{const g=cuscinetto(.42,.18,.2);g.position.x=XP;return g})());
 {const s=profilo(new T.Shape,R1,R2);s.holes.push(profilo(new T.Path,R1-.3,R2-.3,true));VT.forEach(([x,y])=>{const p=new T.Path;p.absarc(x,y,.075,0,PI*2,true);s.holes.push(p)});pezzo(.485,1.95,lastra(s,.05,phys('#2b8f6d',{roughness:.8,clearcoat:0}),0,0))}
 {const s=profilo(new T.Shape,R1,R2);buco(s,XP,.3);VT.forEach(([x,y])=>{const p=new T.Path;p.absarc(x,y,.075,0,PI*2,true);s.holes.push(p)});const q=new T.Shape;q.absarc(XP,0,.56,0,PI*2);buco(q,XP,.3);const c=giroZ([[0,0],[.7,0],[.68,.18],[.6,.24],[0,.24]],vern);c.position.set(XR,0,.18);
  const tar=K.box(1.05,.42,.03,phys('#ffffff',{roughness:.35}),[XR+.15,-1.12,.2],0,.02),scr=new T.Mesh(new T.PlaneGeometry(.98,.36),new T.MeshStandardMaterial({map:K.dis(490,180,(x,w,h)=>{x.fillStyle='#1c1530';x.textAlign='center';x.font='800 92px Manrope,sans-serif';x.fillText('Valdis',w/2,92);x.font='600 40px Manrope,sans-serif';x.fillText('R2  31 : 13',w/2,150)}).map,transparent:true,roughness:.6}));scr.position.set(XR+.15,-1.12,.22);pezzo(.535,2.6,lastra(s,.2,vern,0),lastra(q,.24,vern,.17,.025),c,tar,scr)}
 {const g=giroZ([[.185,-.06],[.31,-.06],[.31,.06],[.25,.06],[.2,.0],[.185,.06],[.185,-.06]],phys('#241a3a',{roughness:.75,clearcoat:0})),r=giroZ([[.285,.065],[.31,.065],[.31,.075],[.285,.075],[.285,.065]],acc('#ff5a1f',.4));const o=K.g(g,r);o.position.x=XP;pezzo(.9,3.3,o)}
 pezzo(.735,4,...VT.map(([x,y])=>{const o=K.g(K.cyl(.13,.13,.1,acc('#cfc9dc',.22),[0,0,.05],[PI/2,0,0],6),K.cyl(.17,.17,.03,acc('#f3f0f8',.3),0,[PI/2,0,0],40),K.cyl(.06,.06,.62,acc('#cfc9dc',.35),[0,0,-.3],[PI/2,0,0],20));o.position.set(x,y,0);return o}));
 // ogni pezzo ha i suoi materiali: così si può accendere o rendere trasparente da solo
 P.forEach(g=>{const M=new Map;g.traverse(o=>{if(!o.isMesh)return;const k=o.material;if(!M.has(k)){const c=k.clone();c.userData={v:k===vern,tr:k.transparent};M.set(k,c)}o.material=M.get(k);o.userData.i=g.userData.i});g.userData.m=[...M.values()]});
 const pav=K.mesh(new T.CircleGeometry(9,64),new T.ShadowMaterial({color:'#4b2a86',opacity:.26}),[0,-2.16,0],[-PI/2,0,0]);pav.castShadow=false;B.S.add(pav);B.sole.shadow.camera.left=-7;B.sole.shadow.camera.right=7;B.sole.shadow.camera.updateProjectionMatrix()}
const liscio=(a,b,v)=>K.sm(a,b,v),et=$('pz-e'),tmp=new T.Vector3;
function posa(){P.forEach((g,i)=>{const u=g.userData,k=Math.abs(u.dz)/4,e=liscio(.28*(1-k),.62+.38*(1-k)*.6,st.e);g.position.z=u.z+u.dz*e;if(i===8)g.children.forEach(o=>o.rotation.z=e*PI*3);
  const tr=st.sel>=0&&st.sel!==i?.16:(i===0||i===6||i===5)?1-.84*st.x:1;u.m.forEach(q=>{q.userData.t=tr})});
 ruota.rotation.z=-st.a*N1/N2;pign.rotation.z=st.a;[1,4].forEach(i=>{P[i].children[0].rotation.z=-st.a*N1/N2*.45;P[i].children[1].rotation.z=st.a*.45})}
function sfuma(k){let q=0;P.forEach((g,i)=>{const pieno=g.userData.m[0].opacity>.6;if(g.userData.p!==pieno){g.userData.p=pieno;g.traverse(o=>{if(o.isMesh)o.castShadow=pieno})}g.userData.m.forEach(c=>{const d=c.userData.t-c.opacity;if(Math.abs(d)>.004){c.opacity+=d*k;q=1}else c.opacity=c.userData.t;const t=c.userData.tr||c.opacity<.995;if(c.transparent!==t){c.transparent=t;c.depthWrite=c.opacity>=.995;c.needsUpdate=true}if(c.emissive){const s=st.sel===i?.16:0;c.emissive.set('#FF2E91');c.emissiveIntensity=s}})});return q}
function etichetta(){if(st.sel<0){et.hidden=true;return}const g=P[st.sel],b=new T.Box3().setFromObject(g);b.getCenter(tmp);tmp.y=b.max.y;tmp.project(B.cam);et.hidden=false;et.textContent=PZ[st.sel].n;const w=et.offsetWidth/2+8;et.style.left=Math.min(B.w-w,Math.max(w,(tmp.x+1)/2*B.w))+'px';et.style.top=Math.max(46,(1-tmp.y)/2*B.h-14)+'px'}
const V=()=>{const e=st.te;return{y:-.78+.12*e,p:.2+.06*e,d:11.5+6.2*e,c:[.35*(1-e*.6),-.05,.1+1.0*e]}};
if(B){Object.assign(B.v,{dmin:5,dmax:24,pmin:-.35});const v=V();Object.assign(B.v,{y:v.y-.5,p:v.p,d:v.d+2});B.vista(v.y,v.p,v.d,v.c);posa();
 let libera=false;B.gira=()=>{libera=true};
 B.ogni(dt=>{if(st.fermo)return false;let q=false;for(const[a,b]of[['e','te'],['x','tx']]){const d=st[b]-st[a];if(Math.abs(d)>.0008){st[a]+=d*(calmo()?1:1-Math.exp(-dt*4.2));q=true}else st[a]=st[b]}if(st.gira){st.a+=dt*1.5;q=true}posa();if(sfuma(calmo()?1:1-Math.exp(-dt*8)))q=true;etichetta();return q});
 const smonta=(e,v2=true)=>{st.te=e;$('pz-r').value=Math.round(e*100);$('pz-r').setAttribute('aria-valuetext',e<.02?'montato':e>.98?'smontato':Math.round(e*100)+' per cento');$('pz-b').textContent=e>.5?'Rimonta':'Smonta';if(v2){const v=V();B.vista(libera?B.v.ty:v.y,v.p,v.d,v.c)}B.su()};
 const scegli=i=>{st.sel=i;document.querySelectorAll('[name=pz]').forEach(r=>r.checked=+r.value===i);const p=PZ[i];$('pz-i').hidden=i<0;if(i>=0){$('pz-n').textContent=p.n;$('pz-t').textContent=p.t;$('pz-k').textContent=p.c;$('pz-q').textContent=p.q;$('pz-w').textContent=p.m;if(st.te<.45)smonta(1)}$('pz-x').hidden=i<0;B.su()};
 $('pz-r').oninput=e=>{conta();smonta(+e.target.value/100)};$('pz-b').onclick=()=>{conta();if(st.te>.5)scegli(-1);smonta(st.te>.5?0:1)};
 $('pz-g').checked=st.gira;$('pz-g').onchange=e=>{conta();st.gira=e.target.checked;B.su()};$('pz-t2').onchange=e=>{conta();st.tx=e.target.checked?1:0;B.su()};
 document.querySelectorAll('[name=pz]').forEach(r=>r.onchange=()=>{conta();scegli(+r.value)});$('pz-x').onclick=()=>{scegli(-1);document.querySelector('[name=pz]').focus()};
 document.querySelectorAll('[name=pzc]').forEach(r=>r.onchange=()=>{conta();P.forEach(g=>g.userData.m.forEach(q=>q.userData.v&&q.color.set(col[+r.value])));B.su()});
 const ray=new T.Raycaster;B.tocco=p=>{conta();ray.setFromCamera(p,B.cam);const h=ray.intersectObjects(P,true).find(x=>x.object.material.opacity>.5||st.sel>=0);scegli(h?(h.object.userData.i===st.sel?-1:h.object.userData.i):-1)}}
window.KeyideaProdotto={st,B,P,posa,sfuma,scena(o){st.fermo=true;st.gira=false;Object.assign(st,o);const v=B.v;for(const a of['y','p','d'])if(o['v'+a]!==undefined)v[a]=v['t'+a]=o['v'+a];if(o.vc){v.c.set(...o.vc);v.tc.copy(v.c)}posa();sfuma(1);B.fotogramma()}};
