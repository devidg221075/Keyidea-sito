// lo stesso marchio in quattro condizioni
{const g=document.getElementById('mr-g');if(g)document.querySelectorAll('[name=mr]').forEach(r=>r.onchange=()=>{const n=r.value,u=r.dataset.u?n+'-uno':n;g.querySelectorAll('img').forEach(i=>{i.src=`img/loghi/${i.dataset.t==='c'?n:u}.svg`;i.alt=i.alt.replace(/^\S.*?,/,r.dataset.n+',')})})}
