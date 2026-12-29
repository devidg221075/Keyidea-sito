// Dal disegno alle sagome: segue i contorni del logo e li trasforma in lettere con uno spessore
import {T} from './banco.js';
export function contorni(img,soglia=128){ // img: ImageData. Restituisce anelli di punti in pixel
 const{width:w,height:h,data:d}=img,A=(x,y)=>x<0||y<0||x>=w||y>=h?0:d[(y*w+x)*4+3],seg=new Map,k=(x,y)=>x+','+y,V={};
 const px=(x,y)=>{const a=A(x,y),b=A(x+1,y),t=(soglia-a)/(b-a);return[x+t,y]},py=(x,y)=>{const a=A(x,y),b=A(x,y+1),t=(soglia-a)/(b-a);return[x,y+t]};
 const metti=(a,b,p,q)=>{V[a]=p;V[b]=q;seg.set(a,b)};
 for(let y=-1;y<h;y++)for(let x=-1;x<w;x++){const c=(A(x,y)>=soglia?8:0)|(A(x+1,y)>=soglia?4:0)|(A(x+1,y+1)>=soglia?2:0)|(A(x,y+1)>=soglia?1:0);if(!c||c===15)continue;
  const su=()=>['h'+k(x,y),px(x,y)],gi=()=>['h'+k(x,y+1),px(x,y+1)],sx=()=>['v'+k(x,y),py(x,y)],dx=()=>['v'+k(x+1,y),py(x+1,y)],l=(a,b)=>metti(a[0],b[0],a[1],b[1]);
  switch(c){case 1:l(gi(),sx());break;case 2:l(dx(),gi());break;case 3:l(dx(),sx());break;case 4:l(su(),dx());break;case 5:l(su(),dx());l(gi(),sx());break;case 6:l(su(),gi());break;case 7:l(su(),sx());break;case 8:l(sx(),su());break;case 9:l(gi(),su());break;case 10:l(sx(),su());l(dx(),gi());break;case 11:l(dx(),su());break;case 12:l(sx(),dx());break;case 13:l(gi(),dx());break;case 14:l(sx(),gi());break}}
 const O=[];while(seg.size){const[i]=seg.keys();let c=i;const P=[];while(seg.has(c)){P.push(V[c]);const n=seg.get(c);seg.delete(c);c=n}if(P.length>5)O.push(P)}return O}
const area=P=>{let a=0;for(let i=0,j=P.length-1;i<P.length;j=i++)a+=P[j][0]*P[i][1]-P[i][0]*P[j][1];return a/2};
const semplice=(P,e)=>{const n=P.length,t=new Uint8Array(n),q=[[0,n>>1],[n>>1,n]];t[0]=t[n>>1]=1;const at=i=>P[i%n];while(q.length){const[a,b]=q.pop();let m=0,k=-1;const[x1,y1]=at(a),[x2,y2]=at(b),L=Math.hypot(x2-x1,y2-y1)||1e-9;for(let i=a+1;i<b;i++){const[x,y]=at(i),f=L<1e-6?Math.hypot(x-x1,y-y1):Math.abs((x2-x1)*(y1-y)-(x1-x)*(y2-y1))/L;if(f>m){m=f;k=i}}if(m>e){t[k%n]=1;q.push([a,k],[k,b])}}return P.filter((_,i)=>t[i])};
const dentro=(p,Q)=>{let c=false;for(let i=0,j=Q.length-1;i<Q.length;j=i++){const[a,b]=Q[i],[x,y]=Q[j];if(b>p[1]!==y>p[1]&&p[0]<(x-a)*(p[1]-b)/(y-b)+a)c=!c}return c};
export function sagome(img,lato){ // forme centrate, con il lato lungo uguale a «lato»; null se il disegno è troppo complicato
 const{width:w,height:h}=img,k=lato/Math.max(w,h),min=Math.max(6,w*h*.000012);let O=contorni(img).map(P=>semplice(P,.32)).filter(P=>P.length>2&&Math.abs(area(P))>min).sort((a,b)=>Math.abs(area(b))-Math.abs(area(a)));
 if(!O.length||O.length>420||O.reduce((a,P)=>a+P.length,0)>16000)return null;
 const N=O.map(P=>({P,pad:null,liv:0}));N.forEach((n,i)=>{for(let j=i-1;j>=0;j--)if(dentro(n.P[0],N[j].P)){n.pad=N[j];n.liv=N[j].liv+1;break}});
 const p=([x,y])=>new T.Vector2((x-w/2+.5)*k,(h/2-y-.5)*k),F=[];N.forEach(n=>{if(n.liv%2)return;n.f=new T.Shape(n.P.map(p));F.push(n.f)});N.forEach(n=>{if(n.liv%2&&n.pad.f)n.pad.f.holes.push(new T.Path(n.P.map(p)))});return F}
