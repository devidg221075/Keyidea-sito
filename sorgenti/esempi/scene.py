from oggetti import *
F='#b80a78';V='#5a14d6';N='#3a0f86';P='#ffb1cf';A='#7fead4';L='#c9b2ff';G='#ffc94d';C='#ffd9cb'
def logo_marchio():
    piatto(F);fo('or_costr',3.7,2.54,-.75,.2,0,-7);pila('card1',1.35,.87,1.75,.75,10,14);pila('card3',1.35,.87,2.05,-.75,5,-10,e2='#2b0720')
    cil(.62,.1,'#2b0720',.95,-1.25,0,.3);fregio(.5,.012,(.95,-1.25,.125))
def naming():
    cyc(V,.4);studio()
    for i,(im,x,y,r) in enumerate((('so_n1',-2.35,.55,16),('so_n2',-1.0,1.9,4),('so_n3',2.5,.75,-16))):pan(im,1.7,.95,x,y,r,.1,z=.0)
    cil(1.55,.24,'#ff8ab0',.25,-.55,0,.3);pan('so_nome',2.3,1.29,.25,-.5,-3,.14,'#ff6a3d',.24);palla(.2,G,1.75,-.9);palla(.13,'#e0484f',-1.6,-.75);cam((.1,-7.6,2.5),(-.05,.1,.75),52,3.2,(.2,-.5,.8))
def corporate_identity():
    piatto('#25707a');aperto('lu_guida','lu_guida2',-.35,.1,-6,1.02)
    for i,c in enumerate(('#e0484f','#3b1a2e','#ffb59d','#3d7f86','#ffd9a0')):slab(1.15,.62,.05,.05,mat(c,.35,coat=.4),loc=(2.3+i*.05,1.35-i*.62,.03+i*.028),rot=(0,0,rad(-8+i*5)))
    palla(.2,'#ffb59d',-2.7,-1.3)
def coordinato_aziendale():
    piatto('#ff9fc2');fo('or_cartella',1.75,2.39,-1.75,.2,0,8,t=.05,edge=mat('#2b0720'));fo('or_carta',1.7,2.4,.2,.1,.01,-4);fo('or_busta',2.0,1.01,1.95,.85,.035,9,edge=mat('#8a0f52'));pila('card1',1.15,.74,1.5,-.6,9,-12);pila('card2',1.15,.74,2.55,-.95,4,10,e2='#8a0f52')
    tubo([(-.95,-1.35,.06),(-.2,-1.5,.06),(.5,-1.62,.06)],.045,mat('#2b0720',.2,coat=1));tubo([(.5,-1.62,.06),(.62,-1.645,.06),(.66,-1.655,.06)],.035,ORO())
def packaging():
    cyc(G,.42);studio();cil(2.5,.16,'#ff6a3d',-.1,.2,0,.35);scatola(1.15,.85,2.3,'so_fronte','so_lato',-1.15,.45,12,z=.16);scatola(1.15,.85,2.3,'so_fronte2','so_lato',.35,1.0,-6,'#ffe3ea',.16);olio(1.25,-.05,.82,-6,.16);olio(-.1,-.75,.55,4,.16);palla(.16,'#5d7a1c',-1.7,-.95,.32);palla(.13,'#5d7a1c',-1.35,-1.15,.29);palla(.2,'#8a1240',2.5,-1.0);cam((.3,-8.4,2.9),(0,.2,1.35),52,3.5,(0,-.3,1))
def cataloghi():
    piatto(V,(0,-4.6,5.6),(0,-.1,.05));aperto('page1','page2',-.75,.0,7,1.0);libro('cover2',2.15,.35,.09,-13,s=.78,dorso='#1c1530');libro('cover1',2.0,.1,.24,-4,s=.78)
    m=mat('#d9d2ea',.18,.95);ruota(.5,18,.16,m,(-2.75,-1.15,.09));ruota(.3,12,.16,mat('#ff5a1f',.3,.3),(-2.12,-1.55,.09),(0,0,.2))
def brochure():
    piatto('#25707a',(0,-4.6,5.6),(0,-.1,.05));aperto('lu_br1','lu_br2',.65,.0,-6,1.02);libro('lu_cover',-2.15,.3,.06,10,.09,dorso='#c1303f',s=.8);libro('lu_cover',-2.05,.2,.16,3,.09,dorso='#c1303f',s=.8)
def depliant_volantini():
    cyc('#ff9f1c',.45);studio();e=gr(-.75,.2,0,-6,1.05)
    for i,(im,a) in enumerate((('no_an1',28),('no_an2',-28),('no_an3',28))):
        q=empty(((i-1)*1.06,(.0),1.2),(rad(90),0,rad(a)));q.parent=e;slab(1.2,2.4,.02,.002,BIA(),mat('#fff',.4,img=im),par=q)
    for i in range(6):fo('no_vol',1.25,1.77,2.05+i*.03,-.55+i*.02,i*.012,-16+i*3)
    palla(.24,'#2a0b7d',-2.7,-.85);palla(.15,'#ff4f8b',.55,-1.35);cam((.4,-7.2,3.5),(.15,-.05,.95),50,3.6,(-.6,0,1))
def siti_aziendali():
    cyc(V,.4);studio();portatile('va_sito',-.2,.1,-12,1.12);m=mat('#d9d2ea',.18,.95);ruota(.72,20,.26,mat('#ff5a1f',.3,coat=1),(2.45,.35,.72),(rad(90),0,rad(-20)));ruota(.42,14,.22,m,(1.95,-1.0,.12));cam((.35,-7.4,3.1),(.2,.35,1.0),54,3.2,(0,.6,1.2))
def siti_dinamici():
    cyc('#ff8f7a',.4);studio();portatile('lu_admin',-.55,.15,10,1.12);telefono('lu_casa',2.0,-.55,1.17,80,-16,.72,'#3b1a2e');palla(.2,'#3d7f86',-2.75,-.7);cam((.1,-7.4,2.9),(.2,.3,1.05),54,3.5,(.3,.2,1.2))
def e_commerce():
    cyc('#25707a',.4);studio();portatile('lu_prod',-.6,.2,9,1.12);telefono('lu_carr',1.95,-.5,1.17,80,-15,.72,'#3b1a2e')
    e=gr(2.9,.9,0,-24);rbox(1,.8,.75,mat('#d9a26a',.8),.02,3,(0,0,.375),par=e);rbox(1.01,.16,.76,mat('#e0484f',.5),.01,2,(0,0,.375),par=e);cam((.1,-7.4,2.9),(.25,.3,1.05),53,3.5,(.3,.2,1.2))
def domini_hosting():
    cyc(L,.4);studio();e=empty((0,.35,1.75),(rad(84),0,rad(-5)));slab(4.9,.86,.16,.42,mat('#7A00FF',.3,coat=1),par=e,edge=.03);slab(4.66,.7,.02,.34,mat('#fff'),mat('#fff',.4,img='lu_dom'),(0,0,.085),par=e)
    b=mat('#5a14d6',.35,coat=.5);k=mat('#2D0A5E',.4)
    for i in range(3):
        rbox(2.0,1.1,.3,b,.07,loc=(-1.25,.1,.17+i*.36));
        for j in range(5):rbox(.16,.02,.1,k,.01,loc=(-1.0+j*.2,-.46,.17+i*.36))
        palla(.055,'#5fe3c6',-2.05,-.46,.17+i*.36)
    tavoletta('lu_mail',1.9,1.21,1.45,-.35,.75,78,-13);cam((.2,-7.4,2.5),(.05,.2,1.08),52,3.5,(0,-.2,1.2))
def app_telefono():
    cyc('#2f9d8f',.4);studio();rbox(5.4,2.6,.1,mat('#c9fff2',.35),.05,loc=(0,.35,0));telefono('app2',-1.75,.45,1.68,80,16);telefono('app1',0,-.15,1.68,80,0);telefono('app3',1.75,.45,1.68,80,-16)
    for x,h,r,c in((-2.95,1.3,.55,'#0c4643'),(2.95,.95,.45,'#ff5a7a')):
        bpy.ops.mesh.primitive_cone_add(radius1=r,radius2=.02,depth=h,vertices=96,location=(x,.9,h/2+.05));o=bpy.context.object;o.data.materials.append(mat(c,.35,coat=.6));bpy.ops.object.shade_smooth()
    cam((.2,-8.9,2.5),(0,.2,1.55),50,3.2,(0,-.2,1.6))
def piano_web_marketing():
    piatto(N);fo('va_piano',3.5,2.47,-.75,.15,0,5)
    for i,(c,x,y,r) in enumerate((('#ff5a1f',1.75,1.0,-9),('#b7a8e6',2.45,.35,8),('#ffd0b8',1.75,-.3,-4))):slab(.85,.85,.02,.01,mat(c,.7),loc=(x,y,.02+i*.012),rot=(0,0,rad(r)))
    m=mat('#ff5a1f',.3,coat=1);cil(.34,.42,m,2.35,-1.15,0);giro([(.3,.43),(.27,.38),(0,.37)],mat('#2a1008',.1),(2.35,-1.15,0));toro(.2,.05,m,(2.72,-1.15,.22),(rad(90),0,0));tubo([(-1.0,-1.6,.05),(.3,-1.46,.05),(1.0,-1.38,.05)],.045,mat(G,.4));palla(.05,'#ff2e91',1.72,1.28,.06);palla(.05,'#7a00ff',2.42,.66,.07)
def seo():
    cyc(V,.4);studio();portatile('lu_serp',-.35,.15,-9,1.15);m=mat('#ff2e91',.25,coat=1);e=empty((2.35,-.5,1.05),(rad(80),rad(0),rad(-22)));toro(.55,.1,m,par=e);cil(.5,.03,mat('#ffffff',.02,trans=1),0,0,-.015,par=e);q=empty((0,0,0),(0,0,rad(-42)));q.parent=e;slab(.17,.9,.17,.08,mat('#2D0A5E',.3,coat=1),loc=(0,-1.08,0),par=q,edge=.03);cam((.3,-7.4,3.0),(.2,.35,1.05),54,3.4,(0,.4,1.2))
def annunci_motori_ricerca():
    cyc(G,.4);studio();telefono('no_ann',-.9,-.1,1.75,80,12,1.06,'#2a0b7d');pan('no_vert',.85,2.12,.75,.6,-8,.08);pan('no_quad',1.7,1.43,2.1,.75,-14,.08)
    e=empty((.85,-.95,.52),(rad(62),rad(0),rad(-14)));K='#ff4f8b';c=[(0,.5),(0,-.45),(.2,-.26),(.33,-.55),(.47,-.48),(.34,-.2),(.62,-.18)]
    me=bpy.data.meshes.new('f');me.from_pydata([(x*1.25,y*1.25,z) for z in(.08,-.08) for x,y in c],[],[list(range(6,-1,-1)),list(range(7,14))]+[[i,(i+1)%7,(i+1)%7+7,i+7]for i in range(7)]);me.materials.append(mat(K,.25,coat=1));o=bpy.data.objects.new('f',me);S.collection.objects.link(o);o.parent=e;b=o.modifiers.new('b','BEVEL');b.width=.035;b.segments=4;b.limit_method='ANGLE'
    cam((.2,-7.8,2.5),(.35,.2,1.45),50,3.4,(0,0,1.5))
def banner_display():
    cyc('#ff6fa3',.4);studio();pan('no_oriz',3.3,1.1,-.55,.9,6,.1,z=1.75);cil(.05,1.75,'#2D0A5E',-1.6,.92,0);cil(.05,1.75,'#2D0A5E',.5,1.14,0);pan('no_vert',.92,2.3,2.05,.45,-13,.1);pan('no_quad',1.75,1.47,-1.5,-.15,12,.1);pan('no_post',1.35,1.35,.45,-.25,-4,.1);palla(.2,G,1.35,-1.05);cam((.2,-7.9,2.4),(.1,.3,1.38),50,3.6,(0,0,1.2))
def social_media():
    cyc('#c1303f',.4);studio();telefono('lu_feed',-1.35,-.1,1.72,80,12,1.05,'#3b1a2e')
    for im,x,y,z,r,s in(('lu_post',.65,.35,1.35,-5,1.6),('lu_post3',2.15,.8,1.85,-12,1.4),('lu_post2',2.05,-.35,.2,-14,1.15)):pan(im,s,s,x,y,r,.09,z=z-(.8 if s==1.6 else .35 if s==1.4 else .2))
    e=gr(.75,-1.15,.32,0,.3);h=[(0,-1),(1.05,.15),(.95,.75),(.5,1),(0,.6),(-.5,1),(-.95,.75),(-1.05,.15)]
    stoffa([(.95*16*math.sin(t)**3/16,(13*math.cos(t)-5*math.cos(2*t)-2*math.cos(3*t)-math.cos(4*t))/16) for t in[-i*2*math.pi/60 for i in range(60)]],'#ff2e91','lu_post',.001,.001,9,(.75,-1.15,.42),(rad(82),0,rad(-10)),.42,.5);cam((.2,-7.8,2.5),(.2,.2,1.4),50,3.4,(0,0,1.5))
def newsletter():
    cyc('#8a1240',.4);studio();tavoletta('so_news',2.1,2.94,-.8,.1,1.6,80,8)
    e=empty((1.65,.15,.98),(rad(80),rad(8),rad(-16)));b=mat('#fff4e2',.5);slab(2.0,1.35,.12,.06,b,par=e,edge=.02);me=bpy.data.meshes.new('t');me.from_pydata([(-1,.67,.075),(1,.67,.075),(0,-.12,.12)],[],[[2,1,0]]);me.materials.append(mat('#ffcf5c',.5));o=bpy.data.objects.new('t',me);S.collection.objects.link(o);o.parent=e;so=o.modifiers.new('s','SOLIDIFY');so.thickness=.03;cil(.17,.06,'#ff6a3d',0,-.12,.1,par=e)
    olio(2.75,.9,.7,-10);palla(.13,'#5d7a1c',.75,-1.0);palla(.11,'#5d7a1c',1.02,-1.15);cam((.2,-7.8,2.5),(.35,.2,1.4),51,3.4,(0,0,1.5))
def marketing_mobile():
    cyc(A,.4);studio();telefono('pa_mappa',-.2,-.2,1.75,80,8,1.06,'#0c4643')
    for x,y,h,r,c in((-2.3,.9,2.1,.95,'#2f9d8f'),(-1.6,1.3,1.4,.7,'#0c4643'),(2.6,1.2,1.7,.85,'#2f9d8f')):
        bpy.ops.mesh.primitive_cone_add(radius1=r,radius2=.02,depth=h,vertices=5,location=(x,y,h/2));bpy.context.object.data.materials.append(mat(c,.45,coat=.4))
    g=mat('#ff5a7a',.25,coat=1);giro([(0,.0),(.1,.18),(.34,.62),(.42,.88),(.36,1.14),(.2,1.28),(0,1.32)],g,(1.6,-.1,.05));palla(.17,'#ffffff',1.6,-.36,.93)
    tubo([(.75,-.9,.03),(1.2,-1.2,.03),(2.0,-.95,.03),(1.6,-.1,.03)],.03,mat('#ffe45c',.4));cam((.2,-7.8,2.5),(.1,.2,1.4),50,3.4,(0,-.1,1.5))
def content_marketing():
    cyc('#ffb35c',.4);studio();portatile('so_art',-.35,.15,8,1.15);olio(2.1,.35,.78,-8);giro([(0,.03),(.42,.03),(.56,.16),(.6,.2),(.55,.17),(.4,.07),(0,.06)],mat('#fff4e2',.3),(1.75,-.95,0));giro([(0,.1),(.46,.1)],mat('#c9b01e',.05,coat=1),(1.75,-.95,0));palla(.12,'#5d7a1c',2.65,-.75);palla(.1,'#5d7a1c',2.42,-.95);cam((.3,-7.4,3.0),(.2,.35,1.05),54,3.4,(0,.4,1.2))
def testi_web():
    cyc(V,.4);studio();pan('lu_leader',2.1,2.1,-1.5,.65,12,.1);pan('lu_umano',2.45,2.45,1.05,-.05,-7,.12);e=empty((-.2,-1.05,.12),(0,rad(90),rad(24)));cil(.09,1.5,G,0,0,-.75,par=e,b=.01);cil(.09,.18,'#ff2e91',0,0,-.93,par=e);giro([(.09,0),(.03,.22),(0,.26)],mat('#ffe3c4',.6),(0,0,.75),par=e);cam((.1,-7.6,2.3),(0,.2,1.15),51,3.4,(.8,0,1.2))
def storytelling():
    piatto('#8a1240',(0,-4.7,5.4),(0,-.05,.1));aperto('so_st1','so_st2',-.2,.05,-5,1.1)
    for x,y,r in((2.35,.9,.17),(2.62,.62,.14),(2.2,.55,.12),(-2.75,-1.1,.15)):palla(r,'#5d7a1c',x,y)
    tubo([(1.9,1.55,.05),(2.35,1.1,.1),(2.7,.3,.05),(2.75,-.35,.05)],.03,mat('#7a4a22',.7))
    for i in range(7):
        o=palla(.2,'#7d9b2c' if i%2 else '#98b545',2.05+i*.11+(.24 if i%2 else -.12),1.35-i*.27,.08);o.scale=(.34,1,.12);o.rotation_euler=(0,0,rad(-60 if i%2 else 35))
def comunicati_stampa():
    piatto(G);e=fo('no_giorn',3.3,2.54,-.95,.15,0,6,t=.05);fo('no_com',1.75,2.47,1.65,.0,.03,-7);slab(.5,.16,.03,.04,mat('#d9d2ea',.2,1),loc=(1.8,1.2,.08),rot=(0,0,rad(-7)));palla(.2,'#ff4f8b',2.75,-1.2)
def analisi_dati():
    cyc(V,.4);studio();portatile('lu_dash',-.55,.2,9,1.15)
    for i,(h,c) in enumerate(((.5,'#c9b2ff'),(.85,'#a07bff'),(1.25,'#ff9fc2'),(1.75,'#FF2E91'))):rbox(.36,.36,h,mat(c,.28,coat=1),.05,loc=(1.55+i*.45,-.35+i*.1,h/2))
    palla(.2,G,2.9,-.05,1.97);cam((.3,-7.4,3.0),(.25,.35,1.05),54,3.4,(0,.4,1.2))
def campagne_pubblicitarie():
    sala('#4a16b4','#240650');rbox(5.3,.14,2.45,mat('#12032e',.3),.02,loc=(-.55,2.3,2.55));slab(5.1,2.25,.01,.002,BIA(),mat('#fff',.35,img='no_spot'),(-.55,2.22,2.55),(rad(90),0,0));faro(-1.9,1.2,4.9,(-1.9,2.2,2.5),170);faro(.9,1.2,4.9,(.9,2.2,2.5),170)
    pan('poster2',1.35,1.89,2.55,.9,-16,.09,'#12032e');telefono('no_ann',.95,-.3,1.0,82,-6,.62,'#2a0b7d');pan('no_vol',.95,1.34,-1.0,-.35,9,.03);pan('no_post',.95,.95,-2.3,.15,16,.06);area((-6,-5,5),(0,0,1),3,260,'#FF2E91');area((6,-5,4),(0,0,1),3,220,'#7A00FF');cam((.1,-7.9,2.0),(.05,.5,1.7),40,5,(0,0,1.2))
def headline_claim():
    bg.inputs[0].default_value=lin('#ffb1cf');bg.inputs[1].default_value=.9;cyc('#ff9fc2',.6);studio();rbox(6.0,.24,2.85,mat('#3b1a2e',.4),.03,loc=(0,.6,2.35));slab(5.8,2.66,.01,.002,BIA(),mat('#fff',.45,img='lu_big'),(0,.47,2.35),(rad(90),0,0))
    for x in(-1.8,1.8):cil(.11,1.1,'#3b1a2e',x,.6,0)
    for x in(-2,0,2):tubo([(x,.45,3.85),(x,.1,4.0),(x,-.25,3.95)],.03,mat('#3b1a2e',.4));faro(x,-.3,3.95,(x,.5,2.4),70,s=.4)
    for x,y,s,c in((-3.0,-.35,.5,'#e0484f'),(-2.55,-.8,.3,'#ffd9a0'),(3.0,-.4,.42,'#3d7f86')):palla(s,c,x,y)
    cam((-1.6,-8.3,1.5),(.0,.4,1.95),44)
def copywriting():
    piatto('#ff8f5c',(0,-4.6,5.6),(0,-.1,.05));aperto('so_adv','so_testo',-.15,.0,5,1.12);olio(2.75,1.3,.45);palla(.14,'#5d7a1c',2.35,-1.0);palla(.11,'#5d7a1c',2.62,-1.15);tubo([(-2.9,-1.0,.05),(-2.55,.2,.05),(-2.35,.9,.05)],.045,mat('#2D0A5E',.2,coat=1))
def direct_marketing():
    piatto('#c1303f');fo('lu_indir',2.7,1.8,1.05,.55,0,-9);fo('lu_invito',3.0,2.0,-.85,-.25,.03,6);e=gr(2.2,-1.25,0,20,.62);cil(.55,.05,'#fff4ee',0,0,0,par=e);giro([(.0,.06),(.24,.06),(.38,.26),(.42,.6),(.39,.6),(.35,.28),(.2,.12),(0,.12)],mat('#ffd9a0',.3,coat=1),par=e);giro([(0,.5),(.39,.5)],mat('#3a1a0c',.08,coat=1),par=e);toro(.17,.045,mat('#ffd9a0',.3,coat=1),(.52,0,.36),(rad(90),0,0),par=e)
def fotografia_prodotto():
    cyc('#ff9fc2',.45);studio();rbox(4.2,2.4,.06,mat('#ffd9ec',.3),.02,loc=(-.2,.5,0));cil(.95,.55,'#b80a78',-.2,.1,.03,.35);cil(.62,.42,'#ffd0e4',-.2,.1,.58,.35);o=ORO()
    for i,(a,b) in enumerate(((0,0),(62,14),(-62,-14))):toro(.56,.052,o,(-.2,.1,1.6),(rad(90+b),0,rad(a)))
    palla(.13,'#ffffff',-.2,.1,2.24,.02)
    n=mat('#160a2c',.35,.4)
    for x,y,r,z in((-2.35,.4,38,1.95),(2.2,.5,-38,2.05)):
        cil(.035,z,n,x,y,0);e=empty((x,y,z),(rad(78),0,rad(r)));slab(1.35,1.7,.35,.1,n,mat('#fff',emit=2.2),par=e,edge=.03)
    e=gr(1.35,-1.5,1.02,24,.62);rbox(1.25,.55,.85,n,.1,loc=(0,0,0),par=e);rbox(.5,.4,.25,n,.05,loc=(0,0,.5),par=e);q=empty((0,.5,0),(rad(90),0,0));q.parent=e;cil(.34,.5,n,0,0,-.25,par=q);cil(.29,.04,mat('#5a14d6',.03,.6,coat=1),0,0,-.27,par=q)
    for a in(0,120,240):tubo([(1.35,-1.5,.8),(1.35+.45*math.cos(rad(a)),-1.5+.45*math.sin(rad(a)),0)],.025,n) if 0 else None
    cil(.05,.75,n,1.35,-1.5,0);cil(.35,.05,n,1.35,-1.5,0);cam((.15,-7.6,2.6),(0,.15,1.3),50,4,(-.2,.1,1.5))
def stampa_tipografica_digitale():
    piatto('#2fb8a0');h=pila('no_vol',1.5,2.12,-1.75,.25,26,8,.018,j=.02);h=pila('no_post',1.6,1.6,.2,.45,18,-6,.018,j=.02);pila('card1',1.2,.78,.35,-1.1,14,9)
    for i,c in enumerate(('#00a6d6','#e5007e','#ffde00','#1c1530','#ff5a1f','#7A00FF','#ff9fc2')):slab(.42,1.7,.018,.03,BIA(),mat(c,.4),(2.15+.62*math.sin(rad(38-i*13)),-.75+.95*math.cos(rad(38-i*13)),.02+i*.02),(0,0,rad(-38+i*13)))
    palla(.07,'#2D0A5E',2.15,-.95,.17,.3)
def grande_formato():
    bg.inputs[0].default_value=lin('#ff9fc2');bg.inputs[1].default_value=1.0;rbox(40,40,.2,mat('#ff8fb8',.6),.01,loc=(0,8,-.1));area((-6,-6,9),(0,1,2.5),5,1500,'#fff1e0');area((8,-3,5),(0,1,2),4,420,'#FF2E91')
    w=mat('#f7d3e4',.75);k=mat('#5a2ab0',.15,.3);rbox(6.4,3,6.2,w,.04,loc=(0,2.2,3.1))
    for x in(-2.55,2.55):
        for z in(1.6,2.9,4.2,5.4):rbox(.62,.1,.85,k,.03,loc=(x,.7,z));rbox(.78,.16,.08,mat('#fff',.5),.02,loc=(x,.66,z-.5))
    slab(3.5,4.67,.05,.01,BIA(),mat('#fff',.55,img='no_facc'),(0,.62,3.45),(rad(90),0,0));rbox(1.2,.1,.9,k,.03,loc=(0,.7,.45))
    for x,s in((-4.3,1.3),(4.4,1.5),(-5.6,1.0)):cil(.09*s,1.0*s,'#7a3a5c',x,.2,0);palla(.72*s,'#7A00FF' if x>0 else '#2f9d8f',x,.2,1.45*s,.6)
    for x,c in((-1.6,'#2a0b7d'),(-1.2,'#ff4f8b'),(1.9,'#ffc94d')):
        giro([(0,0),(.12,0),(.16,.3),(.09,.44),(0,.46)],mat(c,.5),(x,-1.0,0));palla(.09,'#5b2a1c',x,-1.0,.55,.6)
    cam((-3.2,-12.5,1.3),(0,.6,2.75),40)
def totem_espositori():
    cyc(F,.42);studio();cil(3.3,.14,'#8a0f52',.3,.35,0);pan('va_totem',1.35,3.18,-1.35,.45,14,.32,'#ff5a1f',.14)
    e=gr(.6,.75,.14,-6);pan('so_roll',1.3,3.06,0,0,0,.02,z=.12,par=e);rbox(1.42,.3,.13,mat('#b9b0cc',.25,.9),.04,loc=(0,0,.06),par=e);rbox(1.36,.05,.05,mat('#b9b0cc',.25,.9),.01,loc=(0,0,3.2),par=e)
    e=gr(2.15,-.15,.14,-16);
    for z in(.0,.75,1.5):rbox(1.15,.65,.07,mat('#fff4e2',.4),.02,loc=(0,0,z+.06),par=e)
    for x in(-.54,.54):rbox(.06,.65,2.1,mat('#ff6a3d',.4),.02,loc=(x,0,1.05),par=e)
    for z,b in((.24,rosso),(.99,olio),(1.74,rosato)):
        for x in(-.28,.0,.28):b(2.15+x*math.cos(rad(-16)),-.15+x*math.sin(rad(-16)),.2 if b!=olio else .24,-16,z)
    cam((.1,-8.8,2.4),(.25,.3,1.68),46,4,(0,0,1.6))
def stand_fiere():
    rbox(40,40,.2,mat('#3a0f86',.3),.01,loc=(0,6,-.1));bg.inputs[1].default_value=.7;area((-6,-5,7),(0,0,1),4,800,'#ffd9ec');area((7,-3,4),(0,0,1),3,420,'#FF2E91');area((-7,3,3),(0,0,1),3,420,'#7A00FF')
    rbox(6.4,3.6,.12,mat('#ff5a1f',.4),.02,loc=(0,.6,.06));rbox(6.2,.2,3.0,mat('#1c1530',.5),.02,loc=(0,2.25,1.62));slab(6.1,2.8,.01,.002,BIA(),mat('#fff',.45,img='va_stand'),(0,2.14,1.62),(rad(90),0,0));rbox(.2,2.4,3.0,mat('#ffd0b8',.5),.02,loc=(-3.05,1.1,1.62));schermo('va_f2',1.5,.93,-2.92,.95,1.95,90,False)
    rbox(1.9,.6,1.0,mat('#fff',.35),.05,loc=(1.75,-.35,.62));rbox(2.0,.7,.07,mat('#ff5a1f',.3),.03,loc=(1.75,-.35,1.15));ruota(.3,16,.14,mat('#d9d2ea',.15,.95),(2.35,-.35,1.49),(rad(90),0,rad(-20)));libro('cover1',1.45,-.35,1.21,10,.05,s=.2)
    for x in(-1.7,-.75):cil(.24,.08,'#ff5a1f',x,-.2,.75);cil(.03,.66,mat('#d9d2ea',.2,.9),x,-.2,.12);cil(.2,.03,mat('#d9d2ea',.2,.9),x,-.2,.12)
    cil(.42,.05,'#fff',-1.2,.35,1.0);cil(.04,.9,mat('#d9d2ea',.2,.9),-1.2,.35,.12);rbox(6.4,.12,.12,mat('#1c1530',.4),.02,loc=(0,-1.1,3.2))
    for x in(-3.1,3.1):rbox(.12,.12,3.2,mat('#1c1530',.4),.02,loc=(x,-1.1,1.6))
    for x in(-2,0,2):palla(.09,'#fff1c9',x,-1.1,3.08);faro(x,-1.0,3.05,(x,2,1.4),90,s=.4)
    cam((1.9,-9.6,2.5),(-.05,.5,1.55),42)
def gadget_abbigliamento():
    piatto('#ffc94d',(0,-4.4,6.2),(0,-.1,0),50);stoffa(MAG,'#0c4643','pa_petto',.95,.95,.12,(-1.25,.05,.1),(0,0,rad(6)),1.12)
    stoffa([(-.75,.8),(-.7,-.95),(.7,-.95),(.75,.8)],'#e6fff8','pa_borsa',1.1,1.21,-.12,(1.35,-.35,.1),(0,0,rad(-7)),.95,.07,3)
    for d in(-.06,.02):tubo([(.98+d,.42,.13),(1.0+d,1.0,.14),(1.3+d,1.32,.15),(1.7+d,.95,.14),(1.68+d,.34,.13)],.035,mat('#2f9d8f',.8))
    m=mat('#ff5a7a',.25,coat=1);e=gr(2.55,1.0,0,-10,.85);giro([(0,0),(.36,0),(.4,.05),(.4,.9),(.36,.92),(.34,.88),(.34,.1),(0,.08)],m,par=e);giro([(.402,.06),(.402,.86)],mat('#fff',.25,img='pa_tazza'),par=e,a0=-100,a1=100,rot=0);toro(.24,.055,m,(.55,0,.46),(rad(90),0,0),par=e)
    for x,y,i,r in((2.65,-.55,'pa_logo',.24),(2.45,-1.25,'pa_logo',.2),(.15,-1.35,'pa_logo',.2)):cil(r,.06,'#d9d2ea',x,y,0,.2,metal=.9);slab(r*1.8,r*1.8,.01,r*.89,BIA(),mat('#fff',.2,img=i,coat=1),(x,y,.068))
def spot_video():
    rbox(24,24,.2,mat('#12032e',.2),.01,loc=(0,0,-.1));rbox(24,.4,12,mat('#2D0A5E',.7),.01,loc=(0,4.2,5));bg.inputs[1].default_value=.25;schermo('no_spot',7.4,3.145,0,3.8,2.75,0,False,2.0,.08);area((0,3.0,2.7),(0,-3,.6),3,300,'#b9a0ff',2)
    random.seed(8)
    for r in range(3):
        for i in range(9):
            x=-3.6+i*.9+(r%2)*.45;y=.9-r*1.15;c=['#b80a78','#8a0f52','#D4008F'][(i+r)%3];rbox(.72,.16,.85,mat(c,.7),.09,loc=(x,y-.25,.62));rbox(.7,.55,.2,mat(c,.7),.08,loc=(x,y+.05,.3))
    area((-5,-5,4),(0,0,.5),3,150,'#FF2E91');area((5,-5,4),(0,0,.5),3,130,'#7A00FF');cam((0,-7.2,2.5),(0,1.5,1.85),36)
def video_aziendali():
    cyc(V,.4);studio();schermo('va_film',4.3,2.42,-.45,.7,1.78,5);m=mat('#ff5a1f',.3,coat=1);ruota(.55,18,.24,m,(2.35,-.1,.55),(rad(90),0,rad(-25)));ruota(.34,13,.24,mat('#d9d2ea',.18,.95),(1.55,-.55,.13));palla(.17,'#ffd0b8',2.9,-.9);cam((.2,-7.8,2.3),(.15,.3,1.45),50,3.6,(-.3,.5,1.6))
def video_prodotto():
    cyc('#ff8a4d',.4);studio()
    for i,(im,x,y,r) in enumerate((('va_f1',-2.05,.75,14),('va_f2',0,1.0,0),('va_f3',2.05,.75,-14))):schermo(im,1.95,1.21,x,y,2.0,r,False,1.05);cil(.03,1.4,'#1c1530',x,y+.05,0)
    e=gr(0,-.25,0,0);cil(1.0,.14,'#1c1530',0,-.25,0,.25);ruota(.62,20,.24,mat('#d9d2ea',.14,.95),(0,-.25,.78),(rad(82),0,rad(-18)));cil(.24,.05,'#ff5a1f',0,-.25,.14);cam((.0,-7.6,2.3),(0,.2,1.32),50,4,(0,-.2,.9))
def video_eventi():
    sala('#2D0A5E','#160443');bg.inputs[1].default_value=.4;rbox(5.2,2.0,.35,mat('#5a14d6',.3),.04,loc=(0,1.2,.17))
    for i,im in enumerate(('no_e1','no_e3','no_e2')):schermo(im,1.95,1.21,(i-1)*2.1,1.95-(0 if i==1 else .25),1.55,[14,0,-14][i],False,1.3)
    for i,(x,c) in enumerate(((-2.2,'#FF2E91'),(-.75,'#ffc94d'),(.75,'#7A00FF'),(2.2,'#FF2E91'))):
        cil(.12,.22,'#12032e',x,1.0,3.3);bpy.ops.mesh.primitive_cone_add(radius1=.55,radius2=.09,depth=2.9,vertices=64,location=(x*.93,.85,1.85));o=bpy.context.object;q=mat(c,emit=.55);b=q.node_tree.nodes['Principled BSDF'];b.inputs['Alpha'].default_value=.12;o.data.materials.append(q);bpy.ops.object.shade_smooth();faro(x,.8,3.25,(x*.8,.6,0),130,c,.2)
    random.seed(3)
    for r in range(3):
        for i in range(12):
            x=-3.3+i*.6+random.uniform(-.12,.12)+(r%2)*.3;y=-.9-r*.62;c=random.choice(['#b80a78','#7A00FF','#ffc94d','#ff4f8b','#2f9d8f']);giro([(0,0),(.17,0),(.2,.42),(.12,.6),(0,.62)],mat(c,.5),(x,y,0),32);palla(.13,random.choice(['#5b2a1c','#ffcfa8','#8a4a2c']),x,y,.74,.6)
    area((0,-7,6),(0,-1,0),4,240,'#c8a8ff');cam((0,-8.4,3.0),(0,.4,1.4),42)
def video_news():
    sala('#0c5a55','#0c4643');schermo('pa_news',4.6,2.59,-.3,2.0,2.05,0,False,1.15);rbox(2.9,.9,1.0,mat('#ff5a7a',.3,coat=.6),.16,loc=(1.55,-.1,.5),rot=(0,0,rad(-10)));rbox(3.05,1.0,.09,mat('#fff',.25),.04,loc=(1.55,-.1,1.05),rot=(0,0,rad(-10)));e=empty((1.62,-.62,.52),(rad(90),0,rad(-10)));slab(.62,.62,.03,.14,BIA(),mat('#fff',.3,img='pa_logo'),par=e)
    n=mat('#1b1030',.4);tubo([(1.1,-.05,1.1),(1.1,-.2,1.4),(1.12,-.4,1.5)],.02,n);palla(.075,'#1b1030',1.12,-.42,1.51,.7);e=gr(-2.45,-.7,1.55,-28,.7);rbox(.6,1.0,.6,n,.08,par=e);cil(.22,.4,n,0,.65,-.2,rot=(rad(90),0,0),par=e);cil(.045,1.3,n,-2.45,-.7,0);cil(.4,.05,n,-2.45,-.7,0);palla(.06,'#ff2e55',-2.45,-1.07,1.9,.3)
    area((-6,-5,6),(0,0,1),4,520,'#e6fff8');area((6,-5,4),(0,0,1),3,260,'#ff9fc2');cam((-.3,-8.0,2.2),(0,.6,1.55),42)
def brand_fiction_web_tv():
    cyc('#5b1a8c',.4);studio();schermo('so_serie',4.5,2.53,-.1,.9,1.95,0)
    for im,x,y,r in(('so_ep1',-2.35,-.55,16),('so_ep2',2.35,-.55,-16),('so_ep3',.95,-1.0,-7)):pan(im,1.35,.84,x,y,r,.07)
    n='#ff6a3d';giro([(.42,.0),(.5,.72),(.46,.72),(.39,.03),(0,.03)],mat(n,.4),(-.95,-1.0,0));random.seed(2)
    for i in range(34):a=random.uniform(0,6.28);q=random.uniform(0,.38);palla(random.uniform(.07,.11),'#fff1c4',-.95+q*math.cos(a),-1.0+q*math.sin(a),.7+random.uniform(0,.16)*(1-q),.8)
    cam((0,-8.0,2.4),(0,.2,1.5),50,4,(0,0,1.4))
def documentario_aziendale():
    cyc('#8a0f52',.4);studio();schermo('or_foto',4.4,2.475,-.35,.8,1.8,5);k=gr(2.2,-.35,.02,-20,1.0);n=mat('#1b1030',.35);n=mat('#4b2a80',.35);rbox(1.5,.09,.95,n,.02,loc=(0,0,.5),par=k)
    for zz,rr in((1.04,0),(1.3,-14)):
        e=empty((-.73,0,zz-.0),(0,rad(rr),0));e.parent=k;rbox(1.5,.1,.16,n,.01,loc=(.73,0,0),par=e)
        for i in range(5):rbox(.14,.012,.16,mat('#ffe0ab',.4),.002,2,(.15+i*.29,-.052,0),(0,rad(25),0),e)
    fregio(.27,.01,(0,-.06,.5),(rad(90),0,0),k)
    cil(.42,.1,'#2b0720',.95,-1.05,0);o=ORO();toro(.24,.035,o,(.95,-1.05,.37),(rad(90),0,rad(25)));toro(.24,.035,o,(1.03,-1.02,.37),(rad(90),0,rad(-40)));cam((.2,-7.8,2.3),(.2,.3,1.45),50,3.6,(.3,0,1.4))
def grafica_3d():
    cyc('#ff5a1f',.42);studio();e=empty((0,.2,1.62),(rad(0),rad(0),rad(-24)));m=mat('#d9d2ea',.13,.95);o=mat('#ff7a3d',.3,coat=1);k=mat('#1c1530',.25,.5,coat=.6);X=lambda x:((x,0,0),(rad(90),0,rad(90)))
    q=empty((0,0,0),(0,rad(90),0));q.parent=e;cil(.13,5.4,m,0,0,-2.7,par=q)
    for x,r,n,t,mm in((-1.9,.62,16,.3,k),(-.75,1.15,26,.34,m),(.75,.85,20,.34,mat('#5a14d6',.25,coat=1)),(1.95,.5,14,.3,mat('#ffc94d',.3,coat=1))):ruota(r,n,t,mm,*X(x),.3,e)
    for x in(-2.5,-1.35,.05,1.4,2.45):toro(.24,.05,k,(x,0,0),(0,rad(90),0),par=e)
    cam((.6,-8.2,2.7),(0,.15,1.55),50,5,(0,-.3,1.6))
def montaggio_video():
    cyc(N,.4);studio();portatile('no_mont',-.3,.15,8,1.18);n=mat('#ff4f8b',.35,coat=.8);e=gr(2.25,-.2,0,-20)
    P_=[(-.62,0,.55),(-.62,0,1.25),(0,0,1.62),(.62,0,1.25),(.62,0,.55)];tubo(P_,.07,n,par=e)
    for x in(-.62,.62):
        q=empty((x,0,.48),(0,rad(90),0));q.parent=e;cil(.32,.22,'#2D0A5E',0,0,-.11,par=q);toro(.26,.09,mat('#ffc94d',.6),(0,0,-.1 if x>0 else .1),par=q)
    palla(.17,'#ffc94d',1.35,-1.05);cam((.3,-7.4,3.0),(.2,.35,1.05),54,3.4,(0,.4,1.2))
def catena(P,passo,R_,r,m,ciclo=False):
    # maglie vere: una distesa e una di taglio, lungo una curva
    import numpy as np
    P=[Vector(p) for p in P];Q=[]
    for i in range(len(P)-1):
        a=P[max(i-1,0)];b=P[i];c=P[i+1];d=P[min(i+2,len(P)-1)]
        for k in range(40):
            t=k/40;Q.append(.5*((2*b)+(c-a)*t+(2*a-5*b+4*c-d)*t*t+(3*b-a-3*c+d)*t**3))
    d=0;l=0;n=0
    for i in range(1,len(Q)):
        d+=(Q[i]-Q[i-1]).length
        if d-l>=passo:
            l=d;t=(Q[i]-Q[i-1]).normalized();o=toro(R_,r,m,Q[i],(rad(18) if n%2==0 else rad(72),0,math.atan2(t.y,t.x)),(1.45,1,1));n+=1
def aziende_orafe():
    piatto('#4a1690',(0,-4.6,5.6),(0,-.1,.05));aperto('or_cat1','or_cat2',-.55,.05,6,1.0);libro('or_cartella',2.25,.55,.09,-12,s=.78,dorso='#2b0720');o=ORO()
    catena([(-3.6,-1.0,.09),(-2.9,-1.5,.09),(-2.2,-1.72,.09),(-1.2,-1.75,.09),(-.2,-1.62,.09),(.7,-1.78,.09),(1.5,-1.5,.09),(2.2,-1.2,.09),(2.9,-1.35,.09),(3.7,-1.0,.09)],.15,.082,.026,o)
    toro(.27,.055,o,(2.0,.45,.36),(rad(62),0,rad(20)));fregio(.3,.015,(1.75,-.98,.1),(rad(14),0,0))
def orafi_sito():
    cyc('#c2307c',.42);studio();portatile('or_sito',-.6,.2,9,1.12);telefono('or_tel',1.98,-.5,1.17,80,-15,.72,'#2b0720');cam((.1,-7.4,2.9),(.2,.3,1.05),53,3.5,(.3,.2,1.2))
def orafi_astucci():
    cyc('#5a1fc0',.42);studio();cil(2.75,.14,'#2D0A5E',0,.15,0,.3);v=mat('#2b0720',.55);w=mat('#f7d3b5',.9);o=ORO()
    scatola(1.55,.7,2.1,'or_cartella','or_seta',-1.45,.75,12,'#2b0720',.14)
    for y in(-.18,.18):
        e=gr(-1.45,.75,2.22,12);tubo([(-.35,y,0),(-.34,y,.35),(-.2,y,.66),(.2,y,.66),(.34,y,.35),(.35,y,0)],.022,o,par=e)
    e=gr(.45,.55,.14,-6);rbox(1.35,1.35,.5,v,.05,loc=(0,0,.25),par=e);rbox(1.18,1.18,.1,w,.04,loc=(0,0,.48),par=e);q=empty((0,.68,.5),(rad(100),0,0));q.parent=e;slab(1.35,1.2,.18,.05,v,mat('#fff',.8,img='or_seta'),(0,.6,0),par=q,edge=.03)
    bpy.context.view_layer.update();toro(.33,.055,o,(.45,.5,1.0),(rad(84),0,rad(18)));gemma((.45,.5,1.4),.17,o)
    e=gr(1.55,-.72,.14,-16);rbox(2.0,.62,.3,v,.05,loc=(0,0,.15),par=e);rbox(1.84,.48,.06,w,.03,loc=(0,0,.29),par=e);bpy.context.view_layer.update()
    a=rad(-16);catena([(1.55+u*math.cos(a)-h*math.sin(a),-.72+u*math.sin(a)+h*math.cos(a),.5) for u,h in((-.8,0),(-.5,.08),(-.15,-.06),(.2,.07),(.5,-.05),(.8,.02))],.115,.063,.02,o)
    cam((.2,-8.2,3.5),(.05,.2,1.3),51,3.4,(.3,.1,1.0))
def gemma(p,r,o,c='#ff2e91'):
    # pietra sfaccettata con quattro griffe
    n=12;v=[(0,0,-r*.95)]+[(r*math.cos(2*math.pi*i/n),r*math.sin(2*math.pi*i/n),0) for i in range(n)]+[(r*.58*math.cos(2*math.pi*(i+.5)/n),r*.58*math.sin(2*math.pi*(i+.5)/n),r*.36) for i in range(n)]
    f=[(0,1+(i+1)%n,1+i) for i in range(n)]+[(1+i,1+(i+1)%n,13+i) for i in range(n)]+[(1+(i+1)%n,13+(i+1)%n,13+i) for i in range(n)]+[tuple(range(13,13+n))]
    me=bpy.data.meshes.new('ge');me.from_pydata(v,[],f);me.materials.append(mat(c,.04,0,1));g=bpy.data.objects.new('ge',me);S.collection.objects.link(g);g.location=p
    for i in range(4):
        a=math.pi/4+i*math.pi/2;tubo([(p[0]+.12*r*math.cos(a),p[1]+.12*r*math.sin(a),p[2]-r*1.15),(p[0]+.8*r*math.cos(a),p[1]+.8*r*math.sin(a),p[2]-r*.5),(p[0]+1.05*r*math.cos(a),p[1]+1.05*r*math.sin(a),p[2]+r*.12)],r*.09,o);palla(r*.12,o,p[0]+1.03*r*math.cos(a),p[1]+1.03*r*math.sin(a),p[2]+r*.13)
def orafi_stand():
    rbox(40,40,.2,mat('#3a0f86',.3),.01,loc=(0,6,-.1));bg.inputs[1].default_value=.7;area((-6,-5,7),(0,0,1),4,800,'#ffd9ec');area((7,-3,4),(0,0,1),3,420,'#FF2E91');area((-7,3,3),(0,0,1),3,420,'#7A00FF')
    rbox(6.4,3.6,.12,mat('#8a0f52',.4),.02,loc=(0,.6,.06));rbox(6.2,.2,3.0,mat('#2b0720',.5),.02,loc=(0,2.25,1.62));slab(6.1,2.8,.01,.002,BIA(),mat('#fff',.45,img='or_stand'),(0,2.14,1.62),(rad(90),0,0));rbox(.2,2.4,3.0,mat('#f7d3b5',.5),.02,loc=(-3.05,1.1,1.62));o=ORO();ve=mat('#ffffff',.02,0,0,trans=1)
    for i,x in enumerate((-2.1,-.75,.6)):
        rbox(.8,.8,.95,mat('#fffaf4',.35),.03,loc=(x,.0,.6));rbox(.84,.84,.05,mat('#2b0720',.4),.02,loc=(x,0,1.09));rbox(.74,.74,.7,ve,.01,2,loc=(x,0,1.47))
        if i==0:toro(.19,.04,o,(x,0,1.36),(rad(84),0,rad(20)));gemma((x,0,1.6),.1,o)
        elif i==1:cil(.16,.12,'#ff9fc2',x,0,1.12);fregio(.2,.011,(x,0,1.46),(rad(84),0,rad(-10)))
        else:
            for a in(0,60,-60):toro(.2,.025,o,(x,0,1.36),(rad(90),0,rad(a+10)))
    rbox(1.7,.6,1.0,mat('#fffaf4',.35),.05,loc=(2.1,-.35,.62));rbox(1.8,.7,.07,mat('#8a0f52',.3),.03,loc=(2.1,-.35,1.15));libro('or_cartella',1.8,-.35,1.21,10,.05,s=.2);libro('or_cartella',2.35,-.3,1.21,-8,.05,s=.2)
    rbox(6.4,.12,.12,mat('#2b0720',.4),.02,loc=(0,-1.1,3.2))
    for x in(-3.1,3.1):rbox(.12,.12,3.2,mat('#2b0720',.4),.02,loc=(x,-1.1,1.6))
    for x in(-2,0,2):palla(.09,'#fff1c9',x,-1.1,3.08);faro(x,-1.0,3.05,(x,1.4,1.4),90,s=.4)
    cam((1.6,-9.2,2.6),(-.05,.5,1.5),51)
def orafi_marchio():
    piatto('#f3b899',(0,-4.4,5.4),(0,-.05,.05));o=ORO();cil(1.12,.16,o,-1.2,.1,.02,b=.05);toro(.98,.025,o,(-1.2,.1,.185));fregio(.78,.02,(-1.2,.1,.19),m=mat('#7a2b10',.35,.9));toro(.2,.05,o,(-1.2,1.33,.1),(0,0,0))
    catena([(-1.2,1.5,.1),(-.5,1.72,.1),(.4,1.45,.1),(1.1,1.62,.1),(1.9,1.35,.1),(2.7,1.6,.1),(3.8,1.3,.1)],.15,.082,.026,o);catena([(-1.35,1.5,.1),(-2.0,1.75,.1),(-2.8,1.4,.1),(-3.8,1.6,.1)],.15,.082,.026,o)
    fo('or_tag',1.2,2.0,1.45,-.25,.06,-14,t=.03);tubo([(1.21,.52,.1),(1.0,.95,.16),(.75,1.2,.2),(.72,1.52,.22),(.95,1.55,.2),(1.12,1.1,.16),(1.26,.54,.1)],.014,mat('#2b0720',.6))
def orafi_oro(c):
    cyc('#fbe9e2',.5);studio();bg.inputs[0].default_value=lin('#fff1ea');bg.inputs[1].default_value=.55;area((0,-7,3),(0,0,1.4),5,150,'#fff6ee');area((-4,-1,6),(0,0,1.4),3,260,'#fffaf4');cil(1.7,.2,'#5a1fc0',0,.15,0,.3);cil(1.25,.14,'#2D0A5E',0,.15,.2,.35);o=mat(c,.16,1);toro(.92,.13,o,(0,.15,1.38),(rad(88),0,rad(24)));gemma((0,.15,2.62),.4,o)
    for i in range(3):
        for s in(-1,1):a=rad(90-s*(21+i*11));palla(.062,mat('#fff4fb',.05,0,1),.92*math.cos(a)*math.cos(rad(24))+.13*math.sin(rad(24))*.9,.15+.92*math.cos(a)*math.sin(rad(24))-.13*math.cos(rad(24))*.9,1.38+.92*math.sin(a))
    cam((.1,-7.4,2.9),(0,.15,1.55),58,3.4,(0,.1,1.8))
def orafi_giallo():orafi_oro('#f6c65c')
def orafi_bianco():orafi_oro('#e9eaee')
def orafi_rosa():orafi_oro('#efae98')
def tornio(P,m,loc,par=None,n=96):
    # solido di rotazione da un profilo (raggio, altezza)
    v=[(r*math.cos(2*math.pi*k/n),r*math.sin(2*math.pi*k/n),z) for r,z in P for k in range(n)];f=[(i*n+k,i*n+(k+1)%n,(i+1)*n+(k+1)%n,(i+1)*n+k) for i in range(len(P)-1) for k in range(n)]
    me=bpy.data.meshes.new('to');me.from_pydata(v,[],f);me.materials.append(m);o=bpy.data.objects.new('to',me);S.collection.objects.link(o);o.location=loc;o.parent=par
    for p in me.polygons:p.use_smooth=True
    d=o.modifiers.new('s','SUBSURF');d.levels=d.render_levels=2;return o
def artigianato_premium():
    cyc('#5a1fc0',.42);studio();cil(2.75,.14,'#2D0A5E',0,.15,0,.3);le=mat('#c98a4b',.5);
    # sgabello di legno con il vaso di ceramica
    cil(.72,.13,le,-1.15,.55,1.16,b=.05)
    for k in range(3):
        a=rad(90+k*120+18);tubo([(-1.15+.42*math.cos(a),.55+.42*math.sin(a),1.2),(-1.15+.55*math.cos(a),.55+.55*math.sin(a),.65),(-1.15+.68*math.cos(a),.55+.68*math.sin(a),.16)],.065,le)
        b=a+rad(120);tubo([(-1.15+.59*math.cos(a),.55+.59*math.sin(a),.5),(-1.15+.59*math.cos(b),.55+.59*math.sin(b),.5)],.032,le)
    sm=mat('#c1303f',.12,coat=1);cr=mat('#fff1e6',.35);z=1.29;V=[(.001,0),(.2,0),(.24,.03),(.36,.25),(.42,.5),(.37,.75),(.22,.95),(.15,1.06),(.16,1.16),(.25,1.28),(.22,1.285),(.12,1.15),(.11,1.05)]
    tornio(V,cr,(-1.15,.55,z));tornio([(.425,.44),(.436,.5),(.385,.755),(.235,.958),(.165,1.06),(.175,1.16),(.268,1.295),(.215,1.3),(.112,1.15)],sm,(-1.15,.55,z))
    for sg in(-1,1):tubo([(-1.15+sg*.15,.55,z+1.06),(-1.15+sg*.42,.55,z+1.12),(-1.15+sg*.5,.55,z+.9),(-1.15+sg*.38,.55,z+.7)],.04,sm)
    # borsa in pelle
    cu=mat('#b4562c',.45,coat=.25);cs=mat('#8f3a1c',.42,coat=.3);e=gr(.72,.1,.14,-14,1.12);rbox(1.35,.42,.95,cu,.09,loc=(0,0,.48),par=e);rbox(1.38,.06,.52,cs,.05,loc=(0,-.225,.72),par=e);rbox(1.38,.48,.07,cs,.035,loc=(0,0,.96),par=e)
    tubo([(-.4,0,.95),(-.4,0,1.35),(-.2,0,1.62),(.2,0,1.62),(.4,0,1.35),(.4,0,.95)],.045,cs,par=e);o=ORO();cil(.1,.05,o,0,-.29,.48,rot=(rad(90),0,0),par=e)
    for k in range(17):q=palla(.014,'#ffd9b0',0,0,0);q.parent=e;q.location=(-.6+k*.075,-.262,.5)
    for sg in(-1,1):toro(.06,.018,o,(sg*.4,-.0,1.0),(rad(90),0,0),par=e)
    # scatola, biglietti e cartellino con lo stesso marchio
    scatola(1.0,.72,.62,'lu_scat','lu_scat',2.24,.7,-20,'#c1303f',.14)
    fo('lu_tag',.42,.7,1.62,-1.02,.15,18,t=.02,rx=0);tubo([(1.53,-.75,.18),(1.5,-.5,.25),(1.3,-.32,.3),(1.2,-.3,.4)],.01,mat('#fff1e6',.7))
    pila('lu_tag',.42,.7,-.35,-1.05,6,-24)
    cam((.2,-7.6,3.2),(.05,.2,1.2),52,3.6,(0,.1,1.2))
def aziende_manifatturiere():
    cyc(N,.4);studio();portatile('va_sito',-.9,.35,14,1.0);pan('va_totem',1.05,2.47,1.45,.95,-10,.26,'#ff5a1f');libro('cover1',1.35,-.85,.1,-14,s=.62);ruota(.42,16,.2,mat('#d9d2ea',.15,.95),(2.7,-.1,.42),(rad(90),0,rad(-26)));ruota(.26,12,.18,mat('#ff5a1f',.3,coat=1),(-2.75,-.75,.1));cam((.25,-7.8,2.8),(.15,.3,1.15),52,3.6,(0,.2,1.1))
if __name__=='__main__':
    globals()[sc_name.replace('-','_')]();S.camera.data.lens*={'fotografia-prodotto':.86,'grafica-3d':.92,'packaging':.95,'video-news':.92,'aziende-manifatturiere':.9,'stand-fiere':1,'spot-video':1,'video-eventi':1,'campagne-pubblicitarie':1.02,'grande-formato':1.02,'totem-espositori':.98,'headline-claim':.92,'domini-hosting':.88,'annunci-motori-ricerca':.8,'newsletter':.82,'social-media':.82,'marketing-mobile':.8,'depliant-volantini':.8,'video-prodotto':.85,'naming':.88}.get(sc_name,.85)
    for o in S.objects:
        if o.type=='LIGHT' and o.data.energy in(520.0,420.0) and abs(o.location.z-3.4)+abs(o.location.z-2.5)<1:o.data.energy*=.42
    if bg.inputs[1].default_value==.35 or abs(bg.inputs[1].default_value-.35)<.001:bg.inputs[0].default_value=lin('#b9a6e8');bg.inputs[1].default_value=.42
    S.render.threads=int(sys.argv[5]) if len(sys.argv)>5 else 2;S.cycles.use_adaptive_sampling=True;S.cycles.adaptive_threshold=.03
    S.render.filepath=R+'raw/'+sc_name+('' if W>1200 else '-p')+'.png';bpy.ops.render.render(write_still=True)
