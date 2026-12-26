from kit import *
from kit import S,D,bg,W,H,sc_name,R
import kit
O=mat;BIA=lambda:mat('#ffffff',.6)
def fo(img,w,h,x,y,z=0,r=0,t=.014,ang=.02,lucido=.42,rx=0,ry=0,par=None,edge=None):
    return slab(w,h,t,ang,edge or BIA(),mat('#fff',lucido,img=img),(x,y,z+t/2),(rad(rx),rad(ry),rad(r)),par)
def pila(img,w,h,x,y,n,r=0,t=.028,e2='#f7c98f',j=.012,ang=.03):
    random.seed(n);a,b=BIA(),mat(e2,.5)
    for i in range(n):slab(w,h,t,ang,b if i%2 else a,mat('#fff',.42,img=img) if i==n-1 else None,(x+random.uniform(-j,j),y+random.uniform(-j,j),t*.55+i*t*1.02),(0,0,rad(r+random.uniform(-.7,.7))))
    return n*t*1.02
def gr(x,y,z=0,r=0,s=1,par=None):
    e=empty((x,y,z),(0,0,rad(r)));e.scale=(s,s,s);e.parent=par;return e
def portatile(img,x,y,r=0,s=1,apre=108,z=0):
    e=gr(x,y,z,r,s);al=mat('#8f86b0',.28,.9);kb=mat('#1b1030',.5)
    slab(3.3,2.2,.085,.13,al,mat('#786fa0',.35,.8),(0,0,.05),par=e,edge=.012)
    for q in range(5):
        for c in range(13):slab(.185,.15,.02,.03,kb,loc=(-1.32+c*.22,.78-q*.19,.1),par=e)
    slab(1.1,.62,.004,.05,mat('#6b6196',.3,.7),loc=(0,-.62,.095),par=e)
    h=empty((0,1.07,.09),(rad(apre),0,0));h.parent=e
    slab(3.3,2.15,.05,.13,al,mat('#08040f',.15),(0,1.07,0),par=h,edge=.01);slab(3.14,1.96,.006,.06,kb,mat('#fff',emit=1.1,img=img),(0,1.08,.029),par=h);return e
def telefono(img,x,y,z,rx=78,rz=0,s=1,col='#3b1d78',ry=0):
    e=empty((x,y,z),(rad(rx),rad(ry),rad(rz)));e.scale=(s,s,s)
    slab(1.5,3.15,.16,.24,mat(col,.22,.85),loc=(0,0,0),par=e,edge=.035);slab(1.46,3.11,.01,.225,mat('#05020a',.1),loc=(0,0,.081),par=e)
    slab(1.38,3.02,.006,.19,mat('#000',.2),mat('#fff',emit=1.0,img=img),(0,0,.088),par=e);slab(.42,.115,.004,.056,mat('#000',.3),loc=(0,1.38,.094),par=e);return e
def tavoletta(img,w,h,x,y,z,rx=70,rz=0):
    e=empty((x,y,z),(rad(rx),0,rad(rz)));slab(w+.2,h+.2,.12,.16,mat('#3b1d78',.22,.85),mat('#05020a',.1),par=e,edge=.03);slab(w,h,.006,.08,mat('#000'),mat('#fff',emit=1,img=img),(0,0,.066),par=e);return e
def schermo(img,w,h,x,y,z,rz=0,piede=True,em=1.1,b=.07):
    e=empty((x,y,z),(rad(90),0,rad(rz)));n=mat('#160a2c',.25,.6);slab(w+2*b,h+2*b,.09,.09,n,par=e,edge=.02);slab(w,h,.006,.04,n,mat('#fff',emit=em,img=img),(0,0,.05),par=e)
    if piede:
        rbox(.16,.1,z-h/2,n,.03,loc=(x,y+.03,(z-h/2)/2));rbox(w*.36,.7,.05,n,.02,loc=(x,y,.03),rot=(0,0,rad(rz)))
    return e
def pan(img,w,h,x,y,rz=0,t=.09,col='#fff',z=0,par=None,emit=0):
    e=empty((x,y,z+h/2),(rad(90),0,rad(rz)));e.parent=par;slab(w,h,t,.004,mat(col,.45),mat('#fff',.4,img=img,emit=emit),par=e,edge=.008);return e
def libro(img,x,y,z,r=0,t=.16,w=2.,h=2.8,dorso='#ff5a1f',s=1):
    e=gr(x,y,z,r,s);pg=mat('#fbf8ff',.7);slab(w-.03,h-.05,t,.004,pg,par=e)
    slab(w,h,.014,.008,mat('#fff',.3,img=img,coat=.4),mat('#fff',.3,img=img,coat=.4),(0,0,t/2+.007),par=e);slab(w,h,.014,.008,mat('#1c1530',.4),loc=(0,0,-t/2-.007),par=e);slab(.016,h,t+.028,.004,mat(dorso,.4),loc=(-w/2,0,0),par=e);return e
def aperto(a,b,x,y,r=0,s=1,z=.03,ap=1.):
    e=gr(x,y,z,r,s)
    for sg,img in((-1,a),(1,b)):
        n=30;v=[];f=[]
        for i in range(n):
            u=i/(n-1);zz=.05+.24*ap*math.sin(min(1,u*1.25)*math.pi)*(1-u)**.7*1.1;v+=[(sg*u*1.82,-1.32,zz),(sg*u*1.82,1.32,zz)]
        for i in range(n-1):q=[2*i,2*i+2,2*i+3,2*i+1];f.append(q if sg>0 else q[::-1])
        me=bpy.data.meshes.new('p');me.from_pydata(v,[],f);uv=me.uv_layers.new()
        for l in me.loops:
            k=l.vertex_index;u=(k//2)/(n-1);uv.data[l.index].uv=(u if sg>0 else 1-u,k%2)
        me.materials.append(mat('#fff',.45,img=img));o=bpy.data.objects.new('p',me);S.collection.objects.link(o);o.parent=e
        for q in me.polygons:q.use_smooth=True
        m=o.modifiers.new('s','SOLIDIFY');m.thickness=.045;m.offset=-1
    return e
def scatola(w,d,h,fr,la,x,y,r=0,top='#fff4e2',z=0,s=1):
    e=gr(x,y,z,r,s);m=mat(top,.45);rbox(w,d,h,m,.012,3,(0,0,h/2),par=e)
    slab(w-.02,h-.02,.004,.002,m,mat('#fff',.45,img=fr),(0,-d/2-.002,h/2),(rad(90),0,0),e)
    for sg in(-1,1):slab(d-.02,h-.02,.004,.002,m,mat('#fff',.45,img=la),(sg*(w/2+.002),0,h/2),(rad(90),0,rad(90*sg)),e)
    return e
def giro(p,m,loc=(0,0,0),n=128,a0=0,a1=360,rot=0,par=None,flip=False):
    v=[];f=[]
    for i in range(n+1):
        a=rad(a0+(a1-a0)*i/n)
        for r,z in p:v.append((r*math.sin(a),-r*math.cos(a),z))
    L=len(p)
    for i in range(n):
        for j in range(L-1):f.append([i*L+j,(i+1)*L+j,(i+1)*L+j+1,i*L+j+1])
    me=bpy.data.meshes.new('l');me.from_pydata(v,[],f);uv=me.uv_layers.new()
    for l in me.loops:uv.data[l.index].uv=((l.vertex_index//L)/n,(l.vertex_index%L)/(L-1))
    for q in me.polygons:q.use_smooth=True
    me.materials.append(m);o=bpy.data.objects.new('l',me);S.collection.objects.link(o);o.location=loc;o.rotation_euler=(0,0,rad(rot));o.parent=par;return o
def bottiglia(x,y,R_,H_,neck,glass,cap,img,rot=0,sh=.5,s=1,z=0):
    e=gr(x,y,z,0,s);p=[(0,.02),(R_*.8,.02),(R_*.96,.05),(R_,.12)]+[(R_,.12+(H_-.12)*i/6) for i in range(1,7)]
    for i in range(1,17):t=i/16;q=t*t*(3-2*t);p.append((R_+(neck-R_)*q,H_+sh*t))
    p+=[(neck,H_+sh+.75),(neck*1.16,H_+sh+.76),(neck*1.16,H_+sh+.86),(neck,H_+sh+.87)]
    giro(p,mat(glass,.06,coat=1),par=e);giro([(neck*1.03,H_+sh+.28),(neck*1.05,H_+sh+.86),(neck*.98,H_+sh+.93),(0,H_+sh+.94)],mat(cap,.35,.3),par=e)
    w=62;lh=2*math.pi*(R_+.006)*(2*w/360)*1100/900;giro([(R_+.006,.32),(R_+.006,.32+lh)],mat('#fff',.5,img=img),n=64,a0=-w,a1=w,rot=rot,par=e);return e
def olio(x,y,s=1,rot=0,z=0):return bottiglia(x,y,.5,1.55,.14,'#3d5a12','#ff6a3d','label1',rot,.36,s,z)
def rosso(x,y,s=1,rot=0,z=0):return bottiglia(x,y,.46,2.05,.15,'#2a0616','#5b1a8c','label2',rot,.5,s,z)
def rosato(x,y,s=1,rot=0,z=0):return bottiglia(x,y,.46,2.05,.15,'#ff7f93','#2f0b52','label3',rot,.5,s,z)
def ruota(r,n,t,m,loc=(0,0,0),rot=(0,0,0),foro=.42,par=None,raggi=0):
    N=n*4;v=[];f=[]
    for z in(t/2,-t/2):
        for i in range(N):
            a=(i+.5)/N*2*math.pi;q=r if i%4<2 else r*.86;v.append((q*math.cos(a),q*math.sin(a),z))
        for i in range(N):a=(i+.5)/N*2*math.pi;v.append((r*foro*math.cos(a),r*foro*math.sin(a),z))
    for i in range(N):
        j=(i+1)%N;f+=[[i,j,N+j,N+i],[2*N+j,2*N+i,3*N+i,3*N+j],[j,i,2*N+i,2*N+j],[N+i,N+j,3*N+j,3*N+i]]
    me=bpy.data.meshes.new('g');me.from_pydata(v,[],f);me.materials.append(m);o=bpy.data.objects.new('g',me);S.collection.objects.link(o);o.location=loc;o.rotation_euler=rot;o.parent=par
    b=o.modifiers.new('b','BEVEL');b.width=min(.03,t*.12);b.segments=3;b.limit_method='ANGLE';b.angle_limit=rad(40);return o
def toro(R_,r,m,loc=(0,0,0),rot=(0,0,0),sc=(1,1,1),par=None):
    bpy.ops.mesh.primitive_torus_add(major_radius=R_,minor_radius=r,major_segments=160,minor_segments=24);o=bpy.context.object;o.data.materials.append(m);bpy.ops.object.shade_smooth();o.scale=sc;o.location=loc;o.rotation_euler=rot;o.parent=par;return o
def ORO():return mat('#f2b765',.16,1)
def fregio(R_,r,loc,rot=(0,0,0),par=None,m=None):
    e=empty(loc,rot);e.parent=par;m=m or ORO()
    for i in range(9):
        pts=[]
        c=bpy.data.curves.new('c','CURVE');c.dimensions='3D';c.bevel_depth=r;c.bevel_resolution=6;sp=c.splines.new('POLY');sp.points.add(159);sp.use_cyclic_u=True
        for k in range(160):
            a=k/160*2*math.pi;x,y=R_*math.cos(a),R_*.36*math.sin(a);b=rad(i*20);sp.points[k].co=(x*math.cos(b)-y*math.sin(b),x*math.sin(b)+y*math.cos(b),r*.25*math.sin(a*9+i)+i*r*.12,1)
        c.materials.append(m);o=bpy.data.objects.new('c',c);S.collection.objects.link(o);o.parent=e
    return e
def palla(r,c,x,y,z=None,ro=.2,metal=0):
    bpy.ops.mesh.primitive_uv_sphere_add(radius=r,segments=64,ring_count=32,location=(x,y,r if z is None else z));o=bpy.context.object;o.data.materials.append(c if not isinstance(c,str) else mat(c,ro,metal,coat=1));bpy.ops.object.shade_smooth();return o
def cil(r,h,c,x,y,z=0,ro=.35,rot=(0,0,0),metal=0,b=.03,par=None):
    bpy.ops.mesh.primitive_cylinder_add(radius=r,depth=h,vertices=128,location=(x,y,z+h/2),rotation=rot);o=bpy.context.object;o.data.materials.append(c if not isinstance(c,str) else mat(c,ro,metal,coat=.4));m=o.modifiers.new('b','BEVEL');m.width=min(b,h*.3);m.segments=4;m.limit_method='ANGLE';bpy.ops.object.shade_smooth_by_angle(angle=rad(40));o.parent=par;return o
def tubo(P,r,m,ciclo=False,par=None):
    c=bpy.data.curves.new('c','CURVE');c.dimensions='3D';c.bevel_depth=r;c.bevel_resolution=6;sp=c.splines.new('NURBS');sp.points.add(len(P)-1);sp.use_cyclic_u=ciclo;sp.use_endpoint_u=True;sp.order_u=4;c.resolution_u=24
    for i,p in enumerate(P):sp.points[i].co=(*p,1)
    c.materials.append(m);o=bpy.data.objects.new('c',c);S.collection.objects.link(o);o.parent=par;return o
def stoffa(P,col,img,iw,ih,iy,loc,rot,s=1,sp=.09,seme=0,par=None):
    """capo in tessuto: sagoma gonfia con pieghe e stampa davanti"""
    e=empty(loc,rot);e.scale=(s,s,s);e.parent=par;n=len(P);me=bpy.data.meshes.new('st');me.from_pydata([(x,y,sp/2)for x,y in P]+[(x,y,-sp/2)for x,y in P],[],[list(range(n)),list(range(2*n-1,n-1,-1))]+[[i,i+n,(i+1)%n+n,(i+1)%n]for i in range(n)])
    o=bpy.data.objects.new('st',me);S.collection.objects.link(o);o.parent=e
    m=mat(col,.85);t=m.node_tree;N=t.nodes;b=N['Principled BSDF'];co=N.new('ShaderNodeTexCoord');mp=N.new('ShaderNodeMapping');mp.vector_type='POINT'
    mp.inputs['Scale'].default_value=(1/iw,1/ih,1);mp.inputs['Location'].default_value=(.5,.5-iy/ih,0);tx=N.new('ShaderNodeTexImage');tx.image=bpy.data.images.load(R+'tex/'+img+'.png');tx.extension='CLIP'
    mx=N.new('ShaderNodeMix');mx.data_type='RGBA';mx.inputs[6].default_value=lin(col);t.links.new(co.outputs['Object'],mp.inputs[0]);t.links.new(mp.outputs[0],tx.inputs[0]);t.links.new(tx.outputs[0],mx.inputs[7])
    g=N.new('ShaderNodeSeparateXYZ');t.links.new(co.outputs['Normal'],g.inputs[0]);k=N.new('ShaderNodeMath');k.operation='MULTIPLY';q=N.new('ShaderNodeMath');q.operation='GREATER_THAN';q.inputs[1].default_value=.2;t.links.new(g.outputs[2],q.inputs[0]);t.links.new(q.outputs[0],k.inputs[0]);t.links.new(tx.outputs[1],k.inputs[1]);t.links.new(k.outputs[0],mx.inputs[0]);t.links.new(mx.outputs[2],b.inputs['Base Color'])
    b.inputs['Sheen Weight'].default_value=.3;me.materials.append(m)
    r=o.modifiers.new('r','REMESH');r.mode='VOXEL';r.voxel_size=.022;r.use_smooth_shade=True;q=o.modifiers.new('s','SMOOTH');q.iterations=14;q.factor=.6
    for sc,st in((.8,.13),(.3,.035)):
        x=bpy.data.textures.new('n','CLOUDS');x.noise_scale=sc;x.noise_depth=1;d=o.modifiers.new('d','DISPLACE');d.texture=x;d.strength=st;d.texture_coords='OBJECT';y=empty((seme*3.7,sc,0));d.texture_coords_object=y;d.direction='Z'
    return e
MAG=[(-.42,1.2),(-.2,1.1),(0,1.07),(.2,1.1),(.42,1.2),(.8,1.08),(1.36,.42),(.98,.14),(.76,.42),(.78,-1.25),(-.78,-1.25),(-.76,.42),(-.98,.14),(-1.36,.42),(-.8,1.08)]
def piatto(col,dir_=(0,-4.4,6),to=(0,-.05,0),lens=50,f=4.5,foc=None,ro=.42):
    cyc(col,ro);studio();cam(dir_,to,lens,f,foc)
def sala(col,pav,ro=.7):
    rbox(24,.4,12,mat(col,ro),.01,loc=(0,2.6,5));rbox(24,14,.2,mat(pav,.22),.01,loc=(0,-4,-.1))
def faro(x,y,z,to,pw=200,col='#fffaf0',s=1.2):area((x,y,z),to,s,pw,col)
