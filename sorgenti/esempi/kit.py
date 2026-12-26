import bpy,sys,os,math,random
from mathutils import Vector
sc_name,mood,W,H,SPP=sys.argv[1],'d',int(sys.argv[2]),int(sys.argv[3]),int(sys.argv[4])
R=os.path.dirname(os.path.abspath(__file__))+'/'
os.makedirs(R+'raw',exist_ok=True)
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
        t=n.nodes.new('ShaderNodeTexImage');t.image=bpy.data.images.load(R+'tex/'+img+'.png');t.extension='EXTEND'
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
        area((-5,-3,7),(0,0,.6),4,680,'#fff6fa');area((6,-1,3.4),(0,0,.6),2.2,520,'#FF2E91');area((-6,3,2.5),(0,0,.8),2.5,420,'#7A00FF');area((1,4,6),(0,0,.5),3,260,'#c8a8ff')
    else:
        area((-5,-3,7),(0,0,.5),4,560,'#fff6fb');area((6,0,4),(0,0,.5),3,230,'#ffc9e2');area((-3,5,5),(0,0,.5),4,260,'#d9c6ff')
