// Hero 3D di Keyidea: un oggetto diverso per ogni argomento, davanti alla stessa serratura.
import * as T from 'three';
import {RoundedBoxGeometry} from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import {scene as SC} from './scene.js';
const PI=Math.PI,C={fu:'#FF2E91',mg:'#D4008F',vi:'#7A00FF',nt:'#2D0A5E',li:'#c4a5ff',ro:'#ffc2e0',bi:'#fff4fb',gi:'#FFC83D',te:'#5fe3c6',sc:'#1b0838',gr:'#8d7aa8'};
const cl=(v,a=0,b=1)=>Math.min(b,Math.max(a,v)),sm=(a,b,v)=>{v=cl((v-a)/(b-a));return v*v*(3-2*v)};
const mc={};
const mat=(c,o={})=>{const k=c+JSON.stringify(o);return mc[k]??=new T.MeshPhysicalMaterial({color:C[c]||c,roughness:.32,metalness:0,clearcoat:.75,clearcoatRoughness:.18,envMapIntensity:1,...o})};
const met=c=>mat(c,{metalness:.85,roughness:.22,clearcoat:.4});
const luce=(c,i=1)=>mat(c,{emissive:C[c]||c,emissiveIntensity:i,roughness:.5,clearcoat:0});
const vetro=()=>mat('#ffffff',{transparent:true,opacity:.2,roughness:.04,clearcoat:1,depthWrite:false});
const mesh=(g,m,p,r)=>{const o=new T.Mesh(g,typeof m==='string'?mat(m):m);o.castShadow=o.receiveShadow=true;if(p)o.position.set(...p);if(r)o.rotation.set(...r);return o};
const K={T,PI,C,cl,sm,mat,met,luce,vetro,mesh,
 g:(...a)=>{const o=new T.Group;if(a.length)o.add(...a);return o},
 at:(o,p,r,s)=>{if(p)o.position.set(...p);if(r)o.rotation.set(...r);if(s)o.scale.setScalar(s);return o},
 box:(w,h,d,m,p,r,q=.06)=>mesh(new RoundedBoxGeometry(w,h,d,4,Math.min(q,w/2.01,h/2.01,d/2.01)),m,p,r),
 cyl:(a,b,h,m,p,r,n=64)=>{const e=Math.min(.035,h/4),q=[];q.push(new T.Vector2(0,-h/2));for(let i=0;i<=4;i++){const t=i/4*PI/2;q.push(new T.Vector2(Math.max(0,b-e+Math.sin(t)*e),-h/2+e-Math.cos(t)*e))}for(let i=0;i<=4;i++){const t=i/4*PI/2;q.push(new T.Vector2(Math.max(0,a-e+Math.cos(t)*e),h/2-e+Math.sin(t)*e))}q.push(new T.Vector2(0,h/2));return mesh(new T.LatheGeometry(q,n),m,p,r)},
 sph:(r,m,p,n=48)=>mesh(new T.SphereGeometry(r,n,Math.round(n/1.5)),m,p),
 tor:(R,r,m,p,q,a=PI*2,n=96)=>mesh(new T.TorusGeometry(R,r,n<96?10:20,n,a),m,p,q),
 tubo:(P,r,m,n=90,cl=false)=>mesh(new T.TubeGeometry(new T.CatmullRomCurve3(P.map(p=>new T.Vector3(...p)),cl),n,r,14,cl),m),
 giro:(P,m,p,r)=>mesh(new T.LatheGeometry(P.map(a=>new T.Vector2(...a)),72),m,p,r),
 forma:(f,d,m,p,r,b=.04)=>{const s=new T.Shape;f(s);const g=new T.ExtrudeGeometry(s,{depth:d,bevelEnabled:true,bevelSize:b,bevelThickness:b,bevelSegments:4,curveSegments:32});g.translate(0,0,-d/2);return mesh(g,m,p,r)},
 // un oggetto che si muove tutto insieme diventa una maglia per materiale: molte meno chiamate alla scheda grafica
 fondi:o=>{o.updateMatrixWorld(true);const inv=o.matrixWorld.clone().invert(),M=new Map;o.traverse(e=>{if(!e.isMesh)return;const c=e.geometry.index?e.geometry.toNonIndexed():e.geometry.clone();c.applyMatrix4(inv.clone().multiply(e.matrixWorld));const k=e.material;M.has(k)||M.set(k,{e,L:[]});M.get(k).L.push(c)});
  const r=new T.Group;for(const[mat,{e,L}]of M){const G=new T.BufferGeometry;for(const[n,d]of[['position',3],['normal',3],['uv',2]]){const A=new Float32Array(L.reduce((a,c)=>a+c.attributes.position.count,0)*d);let p=0;for(const c of L){const b=c.attributes[n];if(b)A.set(b.array,p);p+=c.attributes.position.count*d}G.setAttribute(n,new T.BufferAttribute(A,d))}
   const q=new T.Mesh(G,mat);q.castShadow=e.castShadow;q.receiveShadow=e.receiveShadow;r.add(q)}return r},
 serr:(s,k=1,y=0)=>{const a=.42;s.moveTo(-.36*k,(-.95)*k+y);s.lineTo(.36*k,-.95*k+y);s.lineTo(.17*k,.05*k+y);s.absarc(0,.4*k+y,.4*k,-PI/2+a,PI*1.5-a,false);s.lineTo(-.36*k,-.95*k+y)},
 dis:(w,h,f,o={})=>{const c=document.createElement('canvas');c.width=w;c.height=h;const t=new T.CanvasTexture(c);t.colorSpace=T.SRGBColorSpace;t.anisotropy=8;const x=c.getContext('2d'),go=()=>{x.clearRect(0,0,w,h);f(x,w,h);t.needsUpdate=true};go();document.fonts?.load('700 40px Manrope').then(go).catch(()=>{});const m=new T.MeshPhysicalMaterial({map:t,roughness:.45,clearcoat:.4,...o});m.ridis=g=>{f=g||f;go()};return m},
 piano:(w,h,m,p,r)=>mesh(new T.PlaneGeometry(w,h),m,p,r)};
export function avvia(el){
 const cv=el.querySelector('canvas'),fermo=matchMedia('(prefers-reduced-motion:reduce)').matches,D=el.dataset,foto=new URLSearchParams(location.search).get('foto')!==null;
 // scorrendo si entra nella serratura e il testo della pagina è già lì, dentro la luce (vale anche senza 3D)
 const segue=el.nextElementSibling,velo=el.querySelector('.velo'),tx=el.querySelector('.tx'),buio='dark'in D;let scr=0,ult=-1,chiaro=false;
 const leggi=()=>{const r=el.getBoundingClientRect();scr=cl(-r.top/Math.max(1,r.height-innerHeight));if(fermo||foto||scr===ult)return;ult=scr;const p=scr,l=sm(.42,.8,p);
  if(tx){tx.style.opacity=cl(1-p*3.2);tx.style.transform=`translateY(${-p*70}px)`;tx.style.visibility=p>.4?'hidden':''}
  if(velo)velo.style.opacity=l;if(segue){segue.style.opacity=sm(.5,.86,p);segue.style.pointerEvents=p<.5?'none':''}
  if(buio&&chiaro!==l>.6){chiaro=!chiaro;el.toggleAttribute('data-dark',!chiaro);dispatchEvent(new Event('scroll'))}};
 if(!fermo&&!foto&&segue){el.classList.add('entra');leggi();addEventListener('scroll',leggi,{passive:true});addEventListener('resize',()=>{ult=-1;leggi()})}
 let R;try{R=new T.WebGLRenderer({canvas:cv,alpha:true,antialias:true,powerPreference:'high-performance'})}catch{return}
 R.toneMapping=T.NeutralToneMapping;R.toneMappingExposure=1.08;R.shadowMap.enabled=true;R.shadowMap.type=T.PCFSoftShadowMap;
 const S=new T.Scene,cam=new T.PerspectiveCamera(30,1,.1,80);
 // stanza di luci del marchio, per i riflessi
 const st=new T.Scene,l=(c,i,p,s)=>{const m=new T.Mesh(new T.PlaneGeometry(...s),new T.MeshBasicMaterial({color:new T.Color(c).multiplyScalar(i),side:T.DoubleSide}));m.position.set(...p);m.lookAt(0,0,0);st.add(m)};
 st.background=new T.Color(D.amb||'#4a2390').multiplyScalar(.75);l('#ffffff',9,[-3,6,5],[5,3]);l('#ffffff',5,[6,3,4],[1.3,6]);l('#ff6db4',5,[-7,1,-1],[3,7]);l('#9a5cff',6,[6,0,-5],[5,6]);l('#ffd0ea',1.6,[0,-6,2],[9,9]);
 const pm=new T.PMREMGenerator(R);S.environment=pm.fromScene(st,.035).texture;S.environmentIntensity=.9;
 const sole=new T.DirectionalLight('#fff',2.3);sole.position.set(-3.2,6,5.5);sole.castShadow=true;sole.shadow.mapSize.set(1024,1024);sole.shadow.radius=7;sole.shadow.bias=-.0006;sole.shadow.normalBias=.03;Object.assign(sole.shadow.camera,{left:-4,right:4,top:4,bottom:-4,near:1,far:18});S.add(sole);
 const retro=new T.PointLight('#ff5aae',26,12,1.8);retro.position.set(0,.5,-1.2);S.add(retro);
 const mondo=new T.Group;S.add(mondo);
 // la porta: lastra ad arco con la serratura e bordo acceso
 const arco=new T.Shape;arco.moveTo(-2.1,-1.66);arco.lineTo(2.1,-1.66);arco.lineTo(2.1,.75);arco.absarc(0,.75,2.1,0,PI,false);arco.lineTo(-2.1,-1.66);
 const buco=(k,y)=>{const p=new T.Path;K.serr(p,k,y);return p};arco.holes.push(buco(1.72,.32));
 const porta=mesh(new T.ExtrudeGeometry(arco,{depth:.34,bevelEnabled:true,bevelSize:.05,bevelThickness:.05,bevelSegments:4,curveSegments:48}),mat(D.porta||'vi',{roughness:.38}),[0,0,-2.5]);porta.castShadow=false;mondo.add(porta);
 const an=(R2,r,c,z)=>{const o=K.tor(R2,r,c,[0,.75,z],null,PI);o.castShadow=false;mondo.add(o);[-1,1].forEach(e=>{const q=K.cyl(r,r,2.42,c,[e*R2,-.46,z]);q.castShadow=false;mondo.add(q)})};an(2.42,.07,mat('li'),-2.3);an(2.72,.045,mat('fu'),-2.4);
 const lu=new T.Shape;K.serr(lu,1.8,.32);const raggio=new T.Mesh(new T.ShapeGeometry(lu,40),new T.MeshBasicMaterial({color:'#fff1f9',toneMapped:false}));raggio.position.set(0,0,-2.62);mondo.add(raggio);
 const bordo=new T.Mesh(new T.TubeGeometry(new T.CatmullRomCurve3(buco(1.72,.32).getSpacedPoints(160).slice(0,-1).map(p=>new T.Vector3(p.x,p.y,0)),true),260,.028,10,true),new T.MeshBasicMaterial({color:'#ff9ed1',toneMapped:false}));bordo.position.z=-2.1;mondo.add(bordo);
 const pod=K.cyl(2.75,2.85,.2,mat(D.base||'nt',{roughness:.2}),[0,-1.74,-.75],null,96),filo=K.tor(2.8,.03,luce('fu',.9),[0,-1.74,-.75],[PI/2,0,0]);pod.castShadow=false;filo.castShadow=false;mondo.add(pod,filo);
 const ogg=new T.Group,int=new T.Group;ogg.add(int);mondo.add(ogg);
 const f=SC[D.scena](int,K)||(()=>{});
 f(+D.t||2.6,{x:0,y:0,e:1});const bb=new T.Box3().setFromObject(int),sz=bb.getSize(new T.Vector3),ce=bb.getCenter(new T.Vector3),k0=Math.min(3.3/Math.max(sz.x,.1),2.95/Math.max(sz.y,.1));int.position.sub(ce.multiplyScalar(1));const tz=new T.Group;tz.add(int);ogg.add(tz);tz.scale.setScalar(k0);
 const poggia=D.poggia!=='0',yb=poggia?-1.62+sz.y*k0/2:-.05;
 // la scena sta tutta tra il menu e il titolo: qui si misura lo spazio libero e si scelgono distanza e altezza
 const lx=sz.x*k0,cima=yb+sz.y*k0/2+.08,tt=Math.tan(PI/12),vv=new T.Vector3;let W,H,pic,A=116,lon=11.3,giu=0,mx=0,my=0,x=0,y=0,vis=true,t0=0,via=0;
 const mis=()=>{const st=cv.parentNode;W=st.clientWidth;H=st.clientHeight;pic=W<=800&&!(H<=500&&W>=560);R.setPixelRatio(Math.min(devicePixelRatio,foto?2:pic?1.75:1.8));R.setSize(W,H,false);cam.aspect=W/H;cam.clearViewOffset();cam.updateProjectionMatrix();if(!foto)spazio();leggi()};
 const spazio=()=>{giu=0;lon=Math.max(11.3,11.3*1.62/cam.aspect);
  const q=(document.querySelector('nav[aria-label=Percorso]')||document.querySelector('header'))?.getBoundingClientRect().bottom||0;if(q>50&&q<200)A=q+(pic?14:6);
  const B=pic?Math.max(A+190,Math.min(H*.86,tx?tx.offsetTop-20:H*.6)):H-16,px=(y,z)=>(1-vv.set(0,y,z).project(cam).y)/2*H;
  const prova=d=>{cam.position.set(0,.35+(pic?-.1:.5),d);cam.lookAt(0,pic?-.1:.5,-2.35);cam.updateMatrixWorld();return[pic?Math.min(px(cima,.3),px(1.74,-2.35)+6):px(3.5,-2.4),px(-1.86,2)]};
  if(pic)lon=Math.max(9.4,Math.max(lx,2.35)*1.07/(2*tt*cam.aspect)+.3);let r=prova(lon);for(let i=0;i<60&&r[1]-r[0]>B-A;i++)r=prova(lon*=1.02);
  const libero=B-A-(r[1]-r[0]);giu=A+libero*(pic?.6:.5)-r[0]};
 const quadro=now=>{const t=foto||fermo?(+D.t||2.6):(now-t0)/1000+.8,e=foto||fermo?1:cl(t/2),en=1-Math.pow(1-e,4);x+=(mx-x)*.06;y+=(my-y)*.06;const p=fermo?0:scr,z=sm(0,1,p);
  // inquadratura: oggetto a destra (sopra, sul telefono); scorrendo si entra nella serratura
  const dist=foto?10.2:lon,ox=foto?0:pic?0:-dist*Math.tan(PI/12)*cam.aspect*.44,oy=foto?.24:pic?-.1:.5;if(giu)cam.setViewOffset(W,H,0,-giu*(1-sm(0,1,p)),W,H);
  const zf=-2.35,a=z;cam.position.set(ox*(1-a)+x*.55*(1-a),(.35+oy)*(1-a)+.55*a-y*.35*(1-a),dist*(1-a)+(zf+.25)*a);cam.lookAt(ox*(1-a),oy*(1-a)+.55*a,zf-3*a);
  ogg.position.set(x*-.12+z*-.4,yb+(1-en)*.55-z*2.6,0);ogg.scale.setScalar(.82+.18*en);ogg.rotation.set(y*.1+z*.6,(1-en)*-1.5+x*.3,0);if(!poggia)ogg.position.y+=Math.sin(t*1.1)*.06;
  f(t,{x,y,e:en});raggio.material.color.set('#fff1f9').lerp(new T.Color('#FFF7FB'),z);R.render(S,cam)};
 let nf=0;const giro=n=>{via=0;if(!t0)t0=n;quadro(n);if(++nf===2)el.classList.add('viva');else if(nf<2)su();if(vis&&!fermo&&!foto&&!document.hidden)via=requestAnimationFrame(giro)},su=()=>{if(!via)via=requestAnimationFrame(giro)};
 addEventListener('scroll',()=>{if(vis)su()},{passive:true});document.addEventListener('visibilitychange',su);addEventListener('pageshow',e=>{if(e.persisted)su()});
 if(matchMedia('(hover:hover)').matches&&!fermo)addEventListener('pointermove',e=>{mx=e.clientX/innerWidth*2-1;my=e.clientY/innerHeight*2-1},{passive:true});
 new ResizeObserver(()=>{mis();su()}).observe(cv.parentNode);new IntersectionObserver(([e])=>{vis=e.isIntersecting;if(vis)su()}).observe(el);
 // l'immagine ferma resta visibile finché il 3D non ha davvero disegnato i primi fotogrammi
 mis();Promise.race([document.fonts?.ready,new Promise(r=>setTimeout(r,foto?9e3:700))]).then(()=>R.compileAsync(S,cam).catch(()=>{})).then(()=>{su();if(foto)setTimeout(()=>{quadro(0);document.title='ok'},400)});
 cv.addEventListener('webglcontextlost',e=>{e.preventDefault();el.classList.remove('viva')});cv.addEventListener('webglcontextrestored',()=>{nf=0;su()});
}
// le prove interattive (logo, prodotto, catalogo) usano la stessa libreria, senza scaricarla due volte
window.K3={K,RoundedBoxGeometry};
const h=document.getElementById('h3');if(h)avvia(h);
