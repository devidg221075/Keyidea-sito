// Banco di prova: scena, luci, orbita con il dito, ingrandimento e pausa quando non si vede. Usa la libreria già caricata dalla testata (window.K3).
export const {K,RoundedBoxGeometry}=window.K3,T=K.T;
export const calmo=()=>matchMedia('(prefers-reduced-motion:reduce)').matches;
export function banco(cv,o={}){
 const box=cv.parentNode;let R;try{R=new T.WebGLRenderer({canvas:cv,alpha:true,antialias:true,preserveDrawingBuffer:!!o.foto,powerPreference:'high-performance'})}catch{box.classList.add('senza');return null}
 R.toneMapping=T.NeutralToneMapping;R.toneMappingExposure=o.esp||1;R.shadowMap.enabled=true;R.shadowMap.type=T.PCFSoftShadowMap;
 const S=new T.Scene,cam=new T.PerspectiveCamera(o.fov||28,1,.1,200),st=new T.Scene,l=(c,i,p,s)=>{const m=new T.Mesh(new T.PlaneGeometry(...s),new T.MeshBasicMaterial({color:new T.Color(c).multiplyScalar(i),side:T.DoubleSide}));m.position.set(...p);m.lookAt(0,0,0);st.add(m)};
 st.background=new T.Color(o.amb||'#d9cdf0').multiplyScalar(.7);l('#ffffff',8,[-3,6,5],[5,3]);l('#ffffff',5,[6,3,4],[1.4,6]);l('#ffd3ea',3,[-7,1,-1],[3,7]);l('#cbb0ff',3.5,[6,0,-5],[5,6]);l('#ffffff',1.2,[0,-6,2],[9,9]);
 const pm=new T.PMREMGenerator(R);S.environment=pm.fromScene(st,.035).texture;S.environmentIntensity=o.env||.8;
 const sole=new T.DirectionalLight('#fff',o.sole??2.1);sole.position.set(-4,7,6);sole.castShadow=true;sole.shadow.mapSize.set(2048,2048);sole.shadow.radius=6;sole.shadow.bias=-.0004;sole.shadow.normalBias=.03;const q=o.ombra||5;Object.assign(sole.shadow.camera,{left:-q,right:q,top:q,bottom:-q,near:.5,far:30});S.add(sole);
 const v={y:0,p:.12,d:10,ty:0,tp:.12,td:10,c:new T.Vector3,tc:new T.Vector3,ymin:-Infinity,ymax:Infinity,pmin:-.15,pmax:1.1,dmin:4,dmax:20};
 let vis=true,via=0,W=1,H=1,ult=0,sporca=2,vivo=false,cb=()=>false;const B={T,K,S,R,cam,sole,v,box,cv,get w(){return W},get h(){return H}};
 const su=()=>{sporca=2;if(!via)via=requestAnimationFrame(giro)};B.su=su;B.ogni=f=>{cb=f;su()};
 const mis=()=>{W=box.clientWidth;H=box.clientHeight;if(!W||!H)return;R.setPixelRatio(Math.min(devicePixelRatio||1,W<700?2:1.8));R.setSize(W,H,false);cam.aspect=W/H;cam.updateProjectionMatrix();B.misura&&B.misura(W,H);su()};
 // la distanza cresce negli schermi stretti, così l'oggetto resta intero
 const zoom=()=>Math.max(1,(o.largo||1.25)/(W/H));
 const giro=n=>{via=0;const dt=Math.min(.05,(n-ult)/1000||.016);ult=n;const k=calmo()?1:1-Math.exp(-dt*7);let m=0;for(const a of['y','p','d']){const e=v['t'+a]-v[a];v[a]+=e*k;m+=Math.abs(e)}m+=v.c.distanceTo(v.tc);v.c.lerp(v.tc,k);
  const d=v.d*zoom(),cp=Math.cos(v.p);cam.position.set(v.c.x+d*Math.sin(v.y)*cp,v.c.y+d*Math.sin(v.p),v.c.z+d*Math.cos(v.y)*cp);cam.lookAt(v.c);
  const a=cb(dt,n/1000);R.render(S,cam);if(!vivo){vivo=true;box.classList.add('viva')}if(m>.0008||a)sporca=2;else sporca--;if(sporca>0&&vis&&!document.hidden)via=requestAnimationFrame(giro)};
 B.fotogramma=()=>{giro(ult+16)};
 // un dito in orizzontale gira l'oggetto, in verticale scorre la pagina
 let g=null;cv.style.touchAction='pan-y';cv.addEventListener('pointerdown',e=>{if(B.presa&&B.presa(e))return;g={x:e.clientX,y:e.clientY,ty:v.ty,tp:v.tp,m:0,id:e.pointerId}});
 addEventListener('pointermove',e=>{if(!g||e.pointerId!==g.id)return;const dx=e.clientX-g.x,dy=e.clientY-g.y;g.m=Math.max(g.m,Math.abs(dx)+Math.abs(dy));if(g.m<5)return;if(!cv.hasPointerCapture?.(g.id))try{cv.setPointerCapture(g.id)}catch{}cv.classList.add('presa');v.ty=Math.min(v.ymax,Math.max(v.ymin,g.ty-dx*.0075));if(e.pointerType==='mouse')v.tp=Math.min(v.pmax,Math.max(v.pmin,g.tp+dy*.005));B.gira&&B.gira();su()});
 const giu=e=>{if(!g||e.pointerId!==g.id)return;const c=g.m<6&&e.type==='pointerup';g=null;cv.classList.remove('presa');if(c&&B.tocco){const r=cv.getBoundingClientRect();B.tocco(new T.Vector2((e.clientX-r.left)/r.width*2-1,1-(e.clientY-r.top)/r.height*2))}};addEventListener('pointerup',giu);addEventListener('pointercancel',giu);
 B.vista=(y,p,d,c)=>{v.ty=y;v.tp=p;v.td=d;if(c)v.tc.set(...c);su()};B.avvicina=k=>{v.td=Math.min(v.dmax,Math.max(v.dmin,v.td*k));su()};B.ruota=a=>{v.ty=Math.min(v.ymax,Math.max(v.ymin,v.ty+a));B.gira&&B.gira();su()};
 box.querySelectorAll('[data-vista]').forEach(b=>b.addEventListener('click',()=>({sx:()=>B.ruota(-.5),dx:()=>B.ruota(.5),piu:()=>B.avvicina(.82),meno:()=>B.avvicina(1.22)})[b.dataset.vista]()));
 new ResizeObserver(mis).observe(box);new IntersectionObserver(([e])=>{vis=e.isIntersecting;if(vis)su()},{rootMargin:'80px'}).observe(box);document.addEventListener('visibilitychange',su);
 cv.addEventListener('webglcontextlost',e=>{e.preventDefault();vivo=false;box.classList.remove('viva')});cv.addEventListener('webglcontextrestored',su);
 mis();return B}
// tela disegnata a mano, come trama di un materiale
export function trama(w,h,f){const c=document.createElement('canvas');c.width=w;c.height=h;f(c.getContext('2d'),w,h);const t=new T.CanvasTexture(c);t.colorSpace=T.SRGBColorSpace;t.anisotropy=8;return t}
export const el=(t,a={},...f)=>{const e=document.createElement(t);for(const k in a)k==='class'?e.className=a[k]:k in e&&k!=='list'?e[k]=a[k]:e.setAttribute(k,a[k]);e.append(...f);return e};
export const conta=n=>{try{window.KeyideaConta?.(n)}catch{}};
