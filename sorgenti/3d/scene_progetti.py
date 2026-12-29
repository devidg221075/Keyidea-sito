import bpy,sys,os,math,random
from mathutils import Vector
sc_name,mood,W,H,SPP=sys.argv[1],sys.argv[2],int(sys.argv[3]),int(sys.argv[4]),int(sys.argv[5])
R=os.path.dirname(os.path.abspath(__file__))+'/'
os.makedirs(R+'raw2',exist_ok=True)
bpy.ops.wm.read_factory_settings(use_empty=True)
S=bpy.context.scene;S.render.engine='CYCLES';S.cycles.samples=SPP;S.cycles.use_denoising=True;S.cycles.max_bounces=7
S.render.resolution_x=W;S.render.resolution_y=H;S.render.threads_mode='FIXED';S.render.threads=2
S.view_settings.view_transform='Khronos PBR Neutral'
def lin(h,k=1):
    h=h.lstrip('#');h=h if len(h)==6 else ''.join(x*2 for x in h);c=[int(h[i:i+2],16)/255 for i in(0,2,4)];return[(x/12.92 if x<=.04045 else((x+.055)/1.055)**2.4)*k for x in c]+[1]
w=bpy.data.worlds.new('w');S.world=w;w.use_nodes=True;bg=w.node_tree.nodes.get('Background') or w.node_tree.nodes.new('ShaderNodeBackground')
D=mood=='d'
bg.inputs[0].default_value=lin('#3a1290' if D else '#ffffff');bg.inputs[1].default_value=.35 if D else .75
def mat(col,rough=.45,metal=0,coat=0,emit=0,img=None,trans=0):
    m=bpy.data.materials.new('m');m.use_nodes=True;n=m.node_tree;b=n.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value=lin(col);b.inputs['Roughness'].default_value=rough;b.inputs['Metallic'].default_value=metal;b.inputs['Coat Weight'].default_value=coat;b.inputs['Coat Roughness'].default_value=.08
    if trans:b.inputs['Transmission Weight'].default_value=trans
    if img:
        t=n.nodes.new('ShaderNodeTexImage');t.image=bpy.data.images.load(R+'tex2/'+img+'.png');t.extension='EXTEND'
        n.links.new(t.outputs[0],b.inputs['Emission Color' if emit else 'Base Color'])
        if emit:b.inputs['Base Color'].default_value=(0,0,0,1);b.inputs['Emission Strength'].default_value=emit
    elif emit:b.inputs['Emission Color'].default_value=lin(col);b.inputs['Emission Strength'].default_value=emit
    return m
def rbox(x,y,z,m,bev=.02,seg=5,loc=(0,0,0),rot=(0,0,0),par=None):
    bpy.ops.mesh.primitive_cube_add(size=1);o=bpy.context.object;o.scale=(x,y,z);bpy.ops.object.transform_apply(scale=True)
    b=o.modifiers.new('b','BEVEL');b.width=bev;b.segments=seg;b.limit_method='NONE';o.data.materials.append(m)
    for p in o.data.polygons:p.use_smooth=True
    o.location=loc;o.rotation_euler=rot;o.parent=par;return o
def slab(w,h,t,r,m,face=None,loc=(0,0,0),rot=(0,0,0),par=None,back=None,edge=0):
    """lastra con angoli raggiati nel piano XY, spessore t, faccia superiore con texture"""
    v=[]
    for cx,cy,a0 in((w/2-r,h/2-r,0),(-w/2+r,h/2-r,90),(-w/2+r,-h/2+r,180),(w/2-r,-h/2+r,270)):
        for i in range(9 if r>.001 else 1):
            a=math.radians(a0+i*90/8);v.append((cx+r*math.cos(a),cy+r*math.sin(a)))
    n=len(v);me=bpy.data.meshes.new('s');me.from_pydata([(x,y,t/2)for x,y in v]+[(x,y,-t/2)for x,y in v],[],[list(range(n)),list(range(2*n-1,n-1,-1))]+[[i,i+n,(i+1)%n+n,(i+1)%n]for i in range(n)])
    uv=me.uv_layers.new()
    for l in me.loops:
        c=me.vertices[l.vertex_index].co;uv.data[l.index].uv=((c.x/w+.5),(c.y/h+.5))
    me.materials.append(m);me.materials.append(face or m);me.materials.append(back or m);me.polygons[0].material_index=1;me.polygons[1].material_index=2
    o=bpy.data.objects.new('s',me);S.collection.objects.link(o);o.location=loc;o.rotation_euler=rot;o.parent=par
    if edge:
        b=o.modifiers.new('b','BEVEL');b.width=edge;b.segments=3;b.limit_method='ANGLE';b.angle_limit=math.radians(60)
    return o
def empty(loc=(0,0,0),rot=(0,0,0)):
    o=bpy.data.objects.new('e',None);S.collection.objects.link(o);o.location=loc;o.rotation_euler=rot;return o
def area(loc,to,size,pw,col='#ffffff',sy=None):
    l=bpy.data.lights.new('l','AREA');l.size=size;l.energy=pw;l.color=lin(col)[:3]
    if sy:l.shape='RECTANGLE';l.size_y=sy
    o=bpy.data.objects.new('l',l);S.collection.objects.link(o);o.location=loc;o.rotation_euler=(Vector(to)-Vector(loc)).to_track_quat('-Z','Y').to_euler();return o
def cam(loc,to,lens=60,f=None,foc=None,roll=0):
    c=bpy.data.cameras.new('c');c.lens=lens;o=bpy.data.objects.new('c',c);S.collection.objects.link(o);o.location=loc;q=(Vector(to)-Vector(loc)).to_track_quat('-Z','Y');o.rotation_euler=q.to_euler();S.camera=o
    if f:c.dof.use_dof=True;c.dof.aperture_fstop=f;c.dof.focus_distance=(Vector(foc or to)-Vector(loc)).length
def cyc(col,rough=.5):
    """fondale continuo"""
    p=[(-14,0)]+[(6-3+3*math.sin(a),3-3*math.cos(a))for a in[math.radians(i*9)for i in range(11)]]+[(6,16)]
    v=[];f=[]
    for y,z in p:v+=[(-16,y,z),(16,y,z)]
    for i in range(len(p)-1):f.append([2*i,2*i+1,2*i+3,2*i+2])
    me=bpy.data.meshes.new('cy');me.from_pydata(v,[],f);me.materials.append(mat(col,rough));o=bpy.data.objects.new('cy',me);S.collection.objects.link(o)
    for q in me.polygons:q.use_smooth=True
    return o
def keyshape(m,depth=.3,s=1,loc=(0,0,0),rot=(0,0,0),bev=.03,hole=None):
    c=bpy.data.curves.new('k','CURVE');c.dimensions='2D';c.fill_mode='BOTH';c.extrude=depth/2;c.bevel_depth=bev;c.bevel_resolution=4
    def poly(pts):
        sp=c.splines.new('POLY');sp.points.add(len(pts)-1);sp.use_cyclic_u=True
        for i,(x,y)in enumerate(pts):sp.points[i].co=(x*s,y*s,0,1)
    a0=math.asin(.21/.43);pts=[(.43*math.sin(a),.35+-.43*math.cos(a))for a in[a0+(2*math.pi-2*a0)*i/64 for i in range(65)]]+[(-.41,-.86),(.41,-.86)]
    if hole:poly(hole)
    poly(pts);c.materials.append(m);o=bpy.data.objects.new('k',c);S.collection.objects.link(o);o.location=loc;o.rotation_euler=rot;return o
rad=math.radians
def studio():
    if D:
        area((-5,-3,7),(0,0,.6),4,620,'#ffd9ec');area((6,-1,3.4),(0,0,.6),2.2,520,'#FF2E91');area((-6,3,2.5),(0,0,.8),2.5,420,'#7A00FF');area((1,4,6),(0,0,.5),3,260,'#c8a8ff')
    else:
        area((-5,-3,7),(0,0,.5),4,560,'#fff6fb');area((6,0,4),(0,0,.5),3,230,'#ffc9e2');area((-3,5,5),(0,0,.5),4,260,'#d9c6ff')
FL={'web':'#5a14d6','brand':'#b80a78','pack':'#ffb1cf','app':'#7fead4','catalogo':'#3a0f86','adv':'#4a16b4'}[sc_name]
if sc_name=='web':
    cyc(FL,.35);studio();al=mat('#d9d3ea' if not D else '#8f86b0',.28,.9)
    e=empty((0,0,0),(0,0,rad(-24)))
    slab(3.3,2.2,.085,.13,al,mat('#cfc6e4' if not D else '#786fa0',.35,.8),(0,0,.05),par=e,edge=.012)
    kb=mat('#1b1030',.5)
    for r in range(5):
        for c in range(13):slab(.185,.15,.02,.03,kb,loc=(-1.32+c*.22,.78-r*.19,.1),par=e)
    slab(1.1,.62,.004,.05,mat('#bfb4da' if not D else '#6b6196',.3,.7),loc=(0,-.62,.095),par=e)
    h=empty((0,1.07,.09),(rad(108),0,0));h.parent=e
    slab(3.3,2.15,.05,.13,al,mat('#08040f',.15),(0,1.07,0),par=h,edge=.01)
    slab(3.14,1.96,.006,.06,kb,mat('#fff',emit=1.15,img='site'),(0,1.08,.029),par=h)
    for z,rr,c in((.14,.62,'#ffb59d'),(.42,.44,'#e0484f'),(.70,.27,'#ffd9a0')):
        bpy.ops.mesh.primitive_cylinder_add(radius=rr,depth=.28,vertices=96,location=(-2.45,.75,z));o=bpy.context.object;o.data.materials.append(mat(c,.3,coat=1));m=o.modifiers.new('b','BEVEL');m.width=.05;m.segments=5;m.limit_method='ANGLE';bpy.ops.object.shade_smooth()
    bpy.ops.mesh.primitive_uv_sphere_add(radius=.3,segments=64,ring_count=32,location=(2.15,-.75,.3));o=bpy.context.object;o.data.materials.append(mat('#ffb59d',.18,coat=1));bpy.ops.object.shade_smooth()
    cam((.5,-7.4,3.5),(-.05,.35,.9),62,2.8,(0,.3,.9))
elif sc_name=='brand':
    cyc(FL,.4);studio();ed=mat('#ffffff',.6);f1,f2,f3=[mat('#fff',.42,img=i)for i in('card1','card2','card3')]
    mp=mat('#f7c98f',.5)
    random.seed(4)
    for i in range(16):slab(1.7,1.1,.028,.03,mp if i%2 else ed,f1 if i==15 else None,(-.55+random.uniform(-.012,.012),.35+random.uniform(-.012,.012),.016+i*.0285),(0,0,rad(16+random.uniform(-.7,.7))))
    for i in range(9):slab(1.7,1.1,.028,.03,ed if i%2 else mat('#2b0720',.6),f2 if i==8 else None,(1.02+i*.004,-.75,.016+i*.0285),(0,0,rad(-9+i*.5)))
    slab(1.7,1.1,.028,.03,ed,f3,(.98,.95,.30),(rad(0),rad(-17),rad(38)))
    slab(1.7,1.1,.028,.03,ed,f1,(-1.25,-1.15,.016),(0,0,rad(-28)))
    cam((-.3,-4.2,5.0),(.12,-.05,.12),60,3.5,(-.4,.2,.45))
elif sc_name=='catalogo':
    cyc(FL,.42);studio();pg=mat('#fbf8ff',.7)
    def book(img,loc,rot,t=.16,w=2.,h=2.8):
        e=empty(loc,rot);slab(w-.03,h-.05,t,.004,pg,loc=(.0,0,0),par=e)
        slab(w,h,.014,.008,mat('#fff',.3,img=img,coat=.4),mat('#fff',.3,img=img,coat=.4),(0,0,t/2+.007),par=e);slab(w,h,.014,.008,mat('#1c1530',.4),loc=(0,0,-t/2-.007),par=e)
        slab(.016,h,t+.028,.004,mat('#1c1530' if img!='cover1' else '#ff5a1f',.4),loc=(-w/2,0,0),par=e)
    book('cover2',(-.95,.35,.1),(0,0,rad(24)));book('cover3',(-.72,.2,.29),(0,0,rad(13)));book('cover1',(-.5,.05,.48),(0,0,rad(3)))
    # catalogo aperto
    e=empty((1.95,-.35,.03),(0,0,rad(-15)))
    for sgn,img in((-1,'page1'),(1,'page2')):
        n=26;v=[];f=[]
        for i in range(n):
            u=i/(n-1);x=sgn*u*1.85*(.985);z=.05+.24*math.sin(min(1,u*1.25)*math.pi)*(1-u)**.7*1.1
            v+=[(x,-1.32,z),(x,1.32,z)]
        for i in range(n-1):q=[2*i,2*i+2,2*i+3,2*i+1];f.append(q if sgn>0 else q[::-1])
        me=bpy.data.meshes.new('p');me.from_pydata(v,[],f);uv=me.uv_layers.new()
        for l in me.loops:
            k=l.vertex_index;u=(k//2)/(n-1);uv.data[l.index].uv=(u if sgn>0 else 1-u,k%2)
        me.materials.append(mat('#fff',.45,img=img));o=bpy.data.objects.new('p',me);S.collection.objects.link(o);o.parent=e
        for q in me.polygons:q.use_smooth=True
        s=o.modifiers.new('s','SOLIDIFY');s.thickness=.045;s.offset=-1
    cam((.5,-6.8,6.5),(.72,-.1,.1),54,4,(0,0,.4))
elif sc_name=='app':
    cyc(FL,.4);studio()
    def phone(img,loc,rot):
        e=empty(loc,rot);slab(1.5,3.15,.16,.24,mat('#3b1d78' if D else '#e8def8',.22,.85),loc=(0,0,0),par=e,edge=.035);slab(1.46,3.11,.01,.225,mat('#05020a',.1),loc=(0,0,.081),par=e)
        slab(1.38,3.02,.006,.19,mat('#000',.2),mat('#fff',emit=1.0,img=img),(0,0,.088),par=e);slab(.42,.115,.004,.056,mat('#000',.3),loc=(0,1.38,.094),par=e)
    phone('app1',(-.62,-.15,1.62),(rad(78),rad(0),rad(17)));phone('app2',(1.12,.55,1.72),(rad(80),0,rad(-19)))
    for x,h,rr,c in((-2.2,1.5,.62,'#0c4643'),(-1.72,.95,.46,'#2f9d8f')):
        bpy.ops.mesh.primitive_cone_add(radius1=rr,radius2=.02,depth=h,vertices=4 if 0 else 96,location=(x,1.1-(x+2.2)*1.1,h/2+.05));o=bpy.context.object;o.data.materials.append(mat(c,.35,coat=.6));bpy.ops.object.shade_smooth()
    rbox(5.2,2.6,.1,mat('#c9fff2',.35),.05,loc=(.1,.35,.0))
    bpy.ops.mesh.primitive_uv_sphere_add(radius=.42,segments=64,ring_count=32,location=(2.3,-.3,.47));bpy.context.object.data.materials.append(mat('#ff5a7a',.2,coat=1));bpy.ops.object.shade_smooth()
    cam((.2,-8.6,2.5),(.15,.2,1.5),62,3.2,(-.4,-.2,1.6))
elif sc_name=='adv':
    wall=rbox(16,.4,9,mat(FL,.75),.01,loc=(0,.4,3.5));rbox(16,8,.2,mat('#240650' if D else '#ded0fa',.25),.01,loc=(0,-3.6,-1.05))
    fr=mat('#12032e' if D else '#ffffff',.3)
    for i,(x,im)in enumerate(((-2.75,'poster1'),(0,'poster2'),(2.75,'poster3'))):
        rbox(2.3,.12,3.16,fr,.02,loc=(x,.13,1.2));p=slab(2.16,3.02,.01,.002,fr,mat('#fff',.35,img=im,coat=.3),(x,.062,1.2),(rad(90),0,0))
        area((x,-1.1,3.9),(x,.1,1.4),1.6,190,'#fffaf0',.25)
    area((-7,-5,5),(0,0,1),3,260 if D else 420,'#FF2E91' if D else '#fff');area((7,-5,4),(0,0,1),3,220 if D else 300,'#7A00FF' if D else '#ffe3f1')
    cam((-2.5,-8.2,.8),(.1,0,1.13),38)
elif sc_name=='strategia':
    # labirinto con percorso illuminato
    rbox(60,60,.1,mat('#240650' if D else '#e6d9ff',.5),.01,loc=(0,0,-.3))
    random.seed(11);N=11;cell=.62
    vis=set();wh={};st=[(0,0)];vis.add((0,0));par={}
    while st:
        x,y=st[-1];nb=[(x+a,y+b)for a,b in((1,0),(-1,0),(0,1),(0,-1))if 0<=x+a<N and 0<=y+b<N and(x+a,y+b)not in vis]
        if nb:n=random.choice(nb);vis.add(n);par[n]=(x,y);wh[frozenset(((x,y),n))]=1;st.append(n)
        else:st.pop()
    P=lambda x,y:((x-(N-1)/2)*cell,(y-(N-1)/2)*cell)
    wm=mat('#5512c4' if D else '#c9b2ff',.38,coat=.3);t=.13;hh=.5
    def wl(x0,y0,x1,y1):rbox(abs(x1-x0)-t if x1!=x0 else t*.8,abs(y1-y0)-t if y1!=y0 else t*.8,hh-.03,wm,.02,3,((x0+x1)/2,(y0+y1)/2,hh/2))
    half=cell/2
    for i in range(N-1):
        for j in range(N-1):
            cx,cy=P(i,j);rbox(t*1.12,t*1.12,hh,wm,.028,3,(cx+half,cy+half,hh/2))
    for x in range(N):
        for y in range(N):
            cx,cy=P(x,y)
            if x<N-1 and frozenset(((x,y),(x+1,y)))not in wh:wl(cx+half,cy-half,cx+half,cy+half)
            if y<N-1 and frozenset(((x,y),(x,y+1)))not in wh:wl(cx-half,cy+half,cx+half,cy+half)
    q=(N-1,N-1);path=[q]
    while q in par:q=par[q];path.append(q)
    c=bpy.data.curves.new('p','CURVE');c.dimensions='3D';c.bevel_depth=.055;c.bevel_resolution=6;sp=c.splines.new('POLY');sp.points.add(len(path)-1)
    for i,(x,y)in enumerate(path):a,b=P(x,y);sp.points[i].co=(a,b,.09,1)
    c.materials.append(mat('#FF2E91',emit=5) if D else mat('#FF1580',.3));o=bpy.data.objects.new('p',c);S.collection.objects.link(o)
    rbox(N*cell+.5,N*cell+.5,.2,mat('#2D0A5E' if D else '#e9dcff',.3),.05,loc=(0,0,-.1))
    k=path[len(path)//2];a,b=P(*k);bpy.ops.mesh.primitive_uv_sphere_add(radius=.21,segments=64,ring_count=32,location=(a,b,.25));bpy.context.object.data.materials.append(mat('#ffffff',.08,coat=1));bpy.ops.object.shade_smooth()
    area((-5,4,6),(0,0,0),2,520,'#d9b8ff' if D else '#fff');area((5,-4,4),(0,0,0),2,300,'#FF2E91' if D else '#ffd6ea')
    cam((a+2.6,b-4.6,4.3),(a-.1,b+.25,.1),52,2.2,(a,b,.25))
elif sc_name=='pack':
    cyc(FL,.42);studio()
    def lathe(p,m,loc,n=128,uvh=None,a0=0,a1=360,rot=0):
        v=[];f=[];k=n+1
        for i in range(k):
            a=rad(a0+(a1-a0)*i/n)
            for r,z in p:v.append((r*math.sin(a),-r*math.cos(a),z))
        L=len(p)
        for i in range(n):
            for j in range(L-1):f.append([i*L+j,(i+1)*L+j,(i+1)*L+j+1,i*L+j+1])
        me=bpy.data.meshes.new('l');me.from_pydata(v,[],f);uv=me.uv_layers.new()
        for l in me.loops:uv.data[l.index].uv=((l.vertex_index//L)/n,(l.vertex_index%L)/(L-1))
        for q in me.polygons:q.use_smooth=True
        me.materials.append(m);o=bpy.data.objects.new('l',me);S.collection.objects.link(o);o.location=loc;o.rotation_euler=(0,0,rad(rot));return o
    def bottle(x,y,R,H,neck,glass,cap,img,rot,sh=.5):
        p=[(0,.02),(R*.8,.02),(R*.96,.05),(R,.12)]+[(R,.12+(H-.12)*i/6) for i in range(1,7)]
        for i in range(1,17):
            t=i/16;q=t*t*(3-2*t);p.append((R+(neck-R)*q,H+sh*t))
        p+=[(neck,H+sh+.75),(neck*1.16,H+sh+.76),(neck*1.16,H+sh+.86),(neck,H+sh+.87)]
        lathe(p,glass,(x,y,0));lathe([(neck*1.03,H+sh+.28),(neck*1.05,H+sh+.86),(neck*.98,H+sh+.93),(0,H+sh+.94)],cap,(x,y,0))
        w=62;lh=2*math.pi*(R+.006)*(2*w/360)*1100/900
        lathe([(R+.006,.32),(R+.006,.32+lh)],mat('#fff',.5,img=img),(x,y,0),64,a0=-w,a1=w,rot=rot)
    bottle(-.62,.35,.46,2.05,.15,mat('#2a0616',.06,coat=1),mat('#5b1a8c',.35,.3),'label2',10)
    bottle(.52,.75,.46,2.05,.15,mat('#ff7f93',.06,coat=1),mat('#2f0b52',.35,.3),'label3',-8)
    bottle(.18,-.75,.5,1.55,.14,mat('#3d5a12',.06,coat=1),mat('#ff6a3d',.35,.3),'label1',-4,.36)
    for x,y,r,c in((-.78,-.9,.2,'#ffb52e'),(-.45,-1.35,.13,'#8a1240'),(.95,-1.25,.16,'#5d7a1c')):
        bpy.ops.mesh.primitive_uv_sphere_add(radius=r,segments=64,ring_count=32,location=(x,y,r));bpy.context.object.data.materials.append(mat(c,.2,coat=1));bpy.ops.object.shade_smooth()
    cam((.25,-9.4,3.1),(-.02,0,1.52),62,4,(.18,-1.2,1))
elif sc_name=='varco':
    # sala con varco a forma di serratura, nebbia e luce
    fl=rbox(40,30,.2,mat('#1c0640',.16),.01,loc=(0,-8,-.1))
    Lx=26
    cols=['#7a22e6','#5a14bd','#4a10a3','#3f0c8c','#360a7a','#2D0A5E']
    for i in range(6):
        k=1+i*.34;s=2.15*k;dp=.42;h=[(-Lx/s,-.862),(Lx/s,-.862),(Lx/s,14/s),(-Lx/s,14/s)]
        keyshape(mat(cols[i],.62),dp,s,(0,3-i*dp*1.02,.86*s),(rad(90),0,0),.012,hole=h)
    bpy.ops.mesh.primitive_plane_add(size=18,location=(0,6.6,5),rotation=(rad(90),0,0));bpy.context.object.data.materials.append(mat('#ff9ecb',emit=2.6))
    area((0,5.4,4.6),(0,-3,0),2.6,3600,'#ff5fae');area((-9,-9,7),(0,2,2),4,900,'#7A00FF');area((9,-9,7),(0,2,2),4,700,'#D4008F')
    bg.inputs[1].default_value=1.1;area((0,-2,.3),(0,4,6),2.5,420,'#FF2E91');cam((0,-11.5,1.7),(0,3,2.75),36);S.camera.data.shift_x=-.19
ar=W/H
if sc_name=='web':S.camera.data.lens=64
if sc_name=='app':S.camera.data.lens=62
if sc_name=='brand':S.camera.data.lens=54
if sc_name=='catalogo':S.camera.data.lens=55
if sc_name=='pack':S.camera.data.lens=74
S.render.filepath=R+f'raw2/{sc_name}{"F" if W*H>500000 else ""}.png';bpy.ops.render.render(write_still=True)
