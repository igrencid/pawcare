// Procedural PawCare character. All wearable geometry is parented to animated joints.
let library;
async function loadThree() {
    if (!library) library = import('./three.module.js').catch(() => import('https://cdn.jsdelivr.net/npm/three@0.160.1/build/three.module.js'));
    return library;
}
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
async function mount(stage, config) {
    const T = await loadThree();
    const renderer = new T.WebGLRenderer({antialias:true, alpha:true});
    renderer.setPixelRatio(Math.min(devicePixelRatio, 1.75));
    renderer.outputColorSpace = T.SRGBColorSpace;
    const scene = new T.Scene();
    const camera = new T.PerspectiveCamera(36,1,.1,50);
    const root = new T.Group(); scene.add(root);
    scene.add(new T.HemisphereLight(0xfff8e9,0x91a89a,2.3));
    const key = new T.DirectionalLight(0xfff4e4,3); key.position.set(4,6,5); scene.add(key);
    const rim = new T.DirectionalLight(0xd7e8ff,1.4); rim.position.set(-3,3,-4); scene.add(rim);
    const mat = c => new T.MeshStandardMaterial({color:c,roughness:.78});
    const fur = mat(0xf4a259), cream=mat(0xffecd8), pink=mat(0xe49d9b), dark=mat(0x26342f), white=mat(0xffffff), green=mat(0x397e63), trim=mat(0x235746), red=mat(0xb95151), gold=mat(0xe9b954), blue=mat(0x5879a4);
    const sphere = new T.SphereGeometry(1,32,24);
    function mesh(parent,geo,material,x=0,y=0,z=0){const m=new T.Mesh(geo,material);m.position.set(x,y,z);parent.add(m);return m;}
    function ell(parent,material,x,y,z,a,b,c){const m=mesh(parent,sphere,material,x,y,z);m.scale.set(a,b,c);return m;}
    function group(parent,x=0,y=0,z=0){const g=new T.Group();g.position.set(x,y,z);parent.add(g);return g;}
    function torus(parent,material,x,y,z,r,t){return mesh(parent,new T.TorusGeometry(r,t,12,40),material,x,y,z);}
    function tube(parent,material,points,r=.035){return mesh(parent,new T.TubeGeometry(new T.CatmullRomCurve3(points.map(p=>new T.Vector3(...p))),24,r,8,false),material);}
    function shell(parent,material,profile,depth=0.8){const m=mesh(parent,new T.LatheGeometry(profile.map(p=>new T.Vector2(...p)),48),material);m.scale.z=depth;return m;}
    const torso=group(root,0,.84,0); ell(torso,fur,0,0,0,.59,.69,.47); const belly=ell(torso,cream,0,-.08,.32,.37,.46,.18);
    const head=group(torso,0,.86,.02); ell(head,fur,0,.23,0,.72,.65,.57);
    const catEars=group(head), dogEars=group(head);
    for(const s of [-1,1]){let e=mesh(catEars,new T.ConeGeometry(.29,.65,32),fur,s*.46,.75,0);e.rotation.z=-s*.25; e.scale.z=.64;let inner=mesh(catEars,new T.ConeGeometry(.15,.39,24),pink,s*.46,.76,.16);inner.rotation.z=-s*.25;inner.scale.z=.36;let d=ell(dogEars,fur,s*.63,.19,-.02,.22,.48,.22);d.rotation.z=s*.23;}
    const eyes=[];
    for(const s of [-1,1]){const eye=group(head,s*.27,.28,.49);ell(eye,dark,0,0,0,.105,.145,.065);ell(eye,white,-.025,.045,.052,.025,.03,.016);eyes.push(eye);ell(head,cream,s*.13,.02,.49,.19,.15,.16);}
    ell(head,pink,0,.12,.64,.09,.065,.045);tube(head,dark,[[0,.08,.665],[0,-.005,.64],[-.10,-.045,.62],[-.15,-.015,.61]],.016);tube(head,dark,[[0,-.005,.64],[.10,-.045,.62],[.15,-.015,.61]],.016);
    const arms=[], sleeves=[];
    for(const s of [-1,1]){const arm=group(torso,s*.48,.27,.03);arm.rotation.z=s*.20;ell(arm,fur,0,-.27,0,.19,.39,.19);ell(arm,fur,0,-.57,.06,.20,.19,.23);arms.push(arm);const sleeve=group(arm);ell(sleeve,green,0,-.13,0,.225,.28,.225);let cuff=torus(sleeve,trim,0,-.34,0,.193,.035);cuff.rotation.x=Math.PI/2;sleeves.push(sleeve);ell(root,fur,s*.34,.22,.19,.28,.20,.38);}
    const tail=group(torso,.39,-.4,-.25);tube(tail,fur,[[0,0,0],[.43,.03,-.16],[.66,.37,-.24],[.49,.66,-.25]],.125);
    const wear={head:{},eyes:{},neck:{},body:{}};
    function item(slot,id,parent){const g=group(parent);wear[slot][id]=g;return g;}
    let g=item('head','party_hat',head);mesh(g,new T.ConeGeometry(.34,.75,40),blue,0,1.08,0);ell(g,gold,0,1.48,0,.10,.10,.10);
    g=item('head','crown',head);let band=torus(g,gold,0,.78,0,.35,.075);band.rotation.x=Math.PI/2;for(let i=0;i<8;i++){const a=i*Math.PI/4;mesh(g,new T.ConeGeometry(.10,.29,4),gold,.34*Math.cos(a),.95,.34*Math.sin(a));}
    g=item('head','santa',head);let hat=mesh(g,new T.ConeGeometry(.37,.71,32),red,.10,1.04,0);hat.rotation.z=-.36;let brim=torus(g,white,0,.76,0,.36,.09);brim.rotation.x=Math.PI/2;ell(g,white,.23,1.40,0,.12,.12,.12);
    function bow(parent,x,y,z,material){for(const s of [-1,1]){const m=ell(parent,material,x+s*.12,y,z,.15,.095,.07);m.rotation.z=s*.35;}ell(parent,material,x,y,z+.045,.07,.08,.07);}
    g=item('head','bow',head);bow(g,.39,.74,.25,red);
    for(const id of ['round_glasses','sunglasses']){g=item('eyes',id,head);for(const s of [-1,1]){torus(g,dark,s*.27,.28,.60,.184,.027);if(id==='sunglasses')ell(g,dark,s*.27,.28,.60,.17,.17,.036);tube(g,dark,[[s*.44,.29,.60],[s*.61,.30,.38],[s*.64,.30,.02]],.024);}tube(g,dark,[[-.085,.30,.61],[0,.35,.64],[.085,.30,.61]],.025);}
    g=item('neck','scarf',torso);let scarf=torus(g,red,0,.62,0,.37,.11);scarf.rotation.x=Math.PI/2;scarf.scale.y=.85;ell(g,red,.22,.34,.43,.12,.32,.075);
    g=item('neck','bowtie',torso);bow(g,0,.61,.43,red);
    // Open garment shell follows the torso's volume rather than covering its front with a decal.
    g=item('body','shirt',torso);shell(g,green,[[.39,-.48],[.55,-.34],[.60,-.08],[.59,.19],[.49,.41],[.34,.56]],.84);let collar=torus(g,trim,0,.56,0,.34,.045);collar.rotation.x=Math.PI/2;
    g=item('body','hoodie',torso);shell(g,green,[[.39,-.48],[.55,-.34],[.61,-.08],[.60,.19],[.50,.41],[.34,.56]],.85);let hood=torus(g,trim,0,.60,-.22,.39,.14);hood.rotation.x=Math.PI/2;ell(g,trim,0,-.16,.49,.27,.16,.045);for(const s of [-1,1])tube(g,cream,[[s*.12,.51,.43],[s*.12,.34,.49],[s*.16,.23,.50]],.017);
    g=item('body','pajamas',torso);shell(g,blue,[[.39,-.48],[.55,-.34],[.60,-.08],[.59,.19],[.49,.41],[.34,.56]],.84);for(const y of [-.26,-.07,.12,.31])ell(g,cream,0,y,.50,.045,.045,.025);
    g=item('body','cape',torso);const capeMat=red.clone();capeMat.side=T.DoubleSide;const geo=new T.PlaneGeometry(1.35,1.32,24,24);const pos=geo.attributes.position;for(let i=0;i<pos.count;i++){let x=pos.getX(i),y=pos.getY(i);let v=(.66-y)/1.32;pos.setXYZ(i,x*(.54+.46*v),y,-.34-.28*v+.12*Math.cos(x*5)*v);}geo.computeVertexNormals();mesh(g,geo,capeMat,0,-.04,0);let clasp=torus(g,gold,0,.57,0,.37,.055);clasp.rotation.x=Math.PI/2;
    const bowl=group(scene,0,.04,1.02);shell(bowl,blue,[[.29,0],[.38,.04],[.43,.21],[.39,.23],[.32,.10],[.05,.10]],1);ell(bowl,mat(0xa46c44),0,.14,0,.30,.09,.30);
    const shadow=mesh(scene,new T.CircleGeometry(1.15,48),new T.MeshBasicMaterial({color:0x375747,transparent:true,opacity:.12}),0,.012,0);shadow.rotation.x=-Math.PI/2;shadow.scale.y=.75;
    let state={};function set(next){state=next;fur.color.set(/^#[0-9a-f]{6}$/i.test(next.color||'')?next.color:'#f4a259');catEars.visible=next.species!=='Anjing';dogEars.visible=!catEars.visible;for(const [slot,items] of Object.entries(wear))for(const [id,obj] of Object.entries(items))obj.visible=next.outfit?.[slot]===id;belly.visible=!['shirt','hoodie','pajamas'].includes(next.outfit?.body);for(const sleeve of sleeves){sleeve.children[0].scale.y=(['hoodie','pajamas'].includes(next.outfit?.body)? .39 : .28);sleeve.children[0].position.y=next.outfit?.body==='hoodie'||next.outfit?.body==='pajamas'?-.24:-.13;sleeve.children[1].position.y=next.outfit?.body==='hoodie'||next.outfit?.body==='pajamas'?-.56:-.34;sleeve.visible=['shirt','hoodie','pajamas'].includes(next.outfit?.body);sleeve.children[0].material=next.outfit?.body==='pajamas'?blue:green;}bowl.visible=next.animation==='eat';}
    set(config);let angle=.18,distance=6.8,drag=null,visible=true,disposed=false,raf=0;
    function resize(){const w=stage.clientWidth||300,h=stage.clientHeight||300;renderer.setSize(w,h,false);camera.aspect=w/h;camera.updateProjectionMatrix();}
    renderer.domElement.setAttribute('aria-label','Avatar 3D interaktif');renderer.domElement.setAttribute('role','img');stage.append(renderer.domElement);resize();const ro=new ResizeObserver(resize);ro.observe(stage);
    const io=new IntersectionObserver(([e])=>{visible=e.isIntersecting;});io.observe(stage);
    const canvas=renderer.domElement;canvas.addEventListener('pointerdown',e=>{drag=e.clientX;canvas.setPointerCapture(e.pointerId);});canvas.addEventListener('pointermove',e=>{if(drag!==null){angle+=(e.clientX-drag)*.012;drag=e.clientX;}});for(const ev of ['pointerup','pointercancel','lostpointercapture'])canvas.addEventListener(ev,()=>drag=null);
    function frame(ms){if(disposed)return;raf=requestAnimationFrame(frame);if(!visible||document.hidden)return;const t=reduced.matches?0:ms/1000;const a=state.animation||'idle';const wave=Math.sin(t*3);let jump=0,tilt=0,lean=0,nod=0; if(a==='happy')jump=Math.abs(Math.sin(t*3))*.20; if(a==='dance'){tilt=wave*.17;jump=Math.abs(wave)*.10;}if(a==='sleep'){tilt=.48;lean=.15;}if(a==='eat'){lean=.25;nod=.35+wave*.12;}
    root.position.y=jump;root.rotation.z=T.MathUtils.lerp(root.rotation.z,tilt,.12);torso.rotation.x=T.MathUtils.lerp(torso.rotation.x,lean,.12);torso.scale.y=1+Math.sin(t*2)*.018;head.rotation.x=T.MathUtils.lerp(head.rotation.x,nod,.12);head.rotation.y=Math.sin(t*1.3)*.075;tail.rotation.y=Math.sin(t*2.1)*.27;arms.forEach((arm,i)=>{const s=i===0?-1:1;arm.rotation.z=s*(.20+(a==='dance'||a==='happy'? .3+.18*wave:0));});const blink=a==='sleep'?.08:(t%4.7>4.53?.10:1);eyes.forEach(e=>e.scale.y=blink);camera.position.set(Math.sin(angle)*distance,2.65,Math.cos(angle)*distance);camera.lookAt(0,1.48,0);renderer.render(scene,camera);}
    raf=requestAnimationFrame(frame);stage.classList.add('pc3d-ready');return {set, rotate:delta=>angle+=delta,zoom:delta=>distance=T.MathUtils.clamp(distance+delta,5.4,9),dispose(){disposed=true;cancelAnimationFrame(raf);io.disconnect();ro.disconnect();scene.traverse(o=>{if(o.geometry)o.geometry.dispose();if(o.material)o.material.dispose();});renderer.dispose();canvas.remove();}};
}
const by=id=>document.getElementById(id);
const editor=by('avatar-stage');
if(editor){const slots=['head','eyes','neck','body'];let engine;const selects=slots.map(s=>by('outfit-'+s));const state=()=>({color:by('avatar-color').value,animation:by('avatar-animation').value,species:by('pet-species').value,outfit:Object.fromEntries(slots.map((s,i)=>[s,selects[i].value]))});function update(){const s=state();by('avatar-name').textContent=by('pet-name').value.trim()||'Mochi';by('avatar-species-label').textContent=s.species||'Pilih jenis hewan';editor.style.setProperty('--fur-color',s.color);by('cat-ears').style.display=s.species==='Anjing'?'none':'';by('dog-ears').style.display=s.species==='Anjing'?'':'none';engine?.set(s);}
    [by('pet-name'),by('pet-species'),by('avatar-color'),by('avatar-animation'),...selects].forEach(el=>{el.addEventListener('input',update);el.addEventListener('change',update);});by('clear-outfit').addEventListener('click',()=>{selects.forEach(s=>s.value='none');update();});by('random-outfit').addEventListener('click',()=>{selects.forEach(s=>s.selectedIndex=Math.floor(Math.random()*s.options.length));update();});
    update();mount(editor,state()).then(e=>{engine=e;update();by('pc3d-status').textContent='Geser untuk memutar karakter.';document.querySelectorAll('[data-avatar-rotate]').forEach(b=>{b.disabled=false;b.addEventListener('click',()=>engine.rotate(Number(b.dataset.avatarRotate)));});document.querySelectorAll('[data-avatar-zoom]').forEach(b=>{b.disabled=false;b.addEventListener('click',()=>engine.zoom(Number(b.dataset.avatarZoom)));});}).catch(e=>{console.warn('PawCare 3D unavailable',e);by('pc3d-status').textContent='Pratinjau 3D tidak tersedia. Data dan pilihan outfit tetap dapat disimpan; mode 2D hanya menampilkan warna.';});
}
// Only one WebGL context on the profile list, opened on demand.
let active=null, opening=false;document.querySelectorAll('[data-avatar-open]').forEach(button=>button.addEventListener('click',async()=>{if(opening)return;const card=button.closest('.pet-card');const stage=card.querySelector('.pc3d-profile');if(active){active.engine.dispose();active.stage.classList.remove('pc3d-ready');active.button.textContent='Lihat avatar 3D';if(active.stage===stage){active=null;return;}active=null;}opening=true;button.disabled=true;try{const engine=await mount(stage,JSON.parse(stage.dataset.avatar));active={engine,stage,button};button.textContent='Tutup avatar 3D';}catch(e){button.textContent='3D tidak tersedia – coba lagi';console.warn(e);}finally{opening=false;button.disabled=false;}}));
