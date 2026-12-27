import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

const panel = document.querySelector('#memo-guide');
const canvas = panel.querySelector('canvas');
const context = canvas.getContext('webgl2', {alpha:true, antialias:true, premultipliedAlpha:true});
if (context) animateBuddy();

function animateBuddy() {
    const renderer = new T.WebGLRenderer({ canvas, context, alpha:true, antialias:true });
    renderer.setSize(520,520,false);
    const scene = new T.Scene();
    const camera = new T.OrthographicCamera(-2.45,2.45,2.45,-2.45,.1,30);
    camera.position.set(0,.45,10);
    camera.lookAt(0,0,0);
    scene.add(new T.HemisphereLight(0xfffaff,0xb6b9ff,1.85));
    function light(x,y,z,power,color) {
        const source = new T.DirectionalLight(color,power);
        source.position.set(x,y,z);
        scene.add(source);
    }
    light(-4,6,4,2.15,0xfff5ea);
    light(3,4,-3,3,0xc2ffff);
    const sky=0x99c6ff, mint=0x28ceb9, purple=0x6253eb, ink=0x15132e;
    const sphere=new T.SphereGeometry(1,32,22);
    function add(parent,obj,x,y,z) {
        obj.position.set(x,y,z);
        parent.add(obj);
        return obj;
    }
    function part(parent,shape,color,x,y,z) {
        return add(parent,new T.Mesh(shape,new T.MeshStandardMaterial({color,roughness:.46})),x,y,z);
    }
    function ball(parent,color,x,y,z,w,h,d) {
        const obj=part(parent,sphere,color,x,y,z);
        obj.scale.set(w,h,d);
        return obj;
    }
    function box(parent,color,x,y,z,w,h,d,r) {
        return part(parent,new RoundedBoxGeometry(w,h,d,5,r),color,x,y,z);
    }
    const body=add(scene,new T.Group(),0,0,0);
    const head=add(body,new T.Group(),0,.89,0);
    box(head,sky,0,0,0,2.58,1.85,1.49,.54);
    box(body,purple,0,-.69,0,1.66,1.36,1.14,.42);
    ball(body,0x443cb9,0,-.08,0,.57,.17,.53);
    const star=box(body,0xfffafa,0,-.65,.59,.33,.33,.09,.07);
    star.rotation.z=Math.PI/4;
    const eyes=[], arms=[];
    for (const side of [-1,1]) {
        ball(head,0x779bf4,1.25*side,0,0,.21,.31,.28);
        const eye=add(head,new T.Group(),side*.57,.04,.73);
        eyes.push(eye);
        ball(eye,0xffffff,0,0,0,.316,.36,.103);
        ball(eye,ink,0,0,.08,.248,.29,.09);
        ball(eye,0xffffff,-.075,.11,.165,.068,.074,.02);
        ball(eye,0xffffff,.085,-.12,.166,.029,.029,.012);
        ball(head,0xffa79c,.88*side,-.33,.712,.165,.096,.034);
        ball(head,0x4765ce,.57*side,.51,.726,.18,.055,.04).rotation.z=-side*.1;
        ball(head,side===1?mint:0x73efd2,.18*side,1.01,0,.19,side===1?.44:.33,.19).rotation.z=-side*.65;
        const arm=add(body,new T.Group(),side*.76,-.39,0);
        arms.push(arm);
        box(arm,purple,0,-.34,0,.53,.91,.64,.24);
        ball(arm,sky,0,-.9,0,.23,.255,.23);
        ball(arm,sky,side*.19,-.82,.12,.09,.14,.095);
        for (let i=-1;i<=1;i++) ball(arm,sky,i*.133,-1.07,0,.086,.16,.11);
        ball(body,0x7195e7,side*.43,-1.55,0,.215,.39,.23);
        box(body,mint,side*.46,-2,.13,.73,.2,1,.099);
        box(body,0xfafaff,side*.46,-1.86,.13,.74,.37,1,.18);
    }
    const mouth=add(head,new T.Group(),0,-.321,.76);
    ball(mouth,ink,0,0,0,.225,.15,.046);
    ball(mouth,0xff7385,0,-.068,.039,.125,.063,.02);
    const reduced=matchMedia('(prefers-reduced-motion: reduce)');
    let frame, visible=false, previous=0;
    function draw(ms) {
        frame=requestAnimationFrame(draw);
        if(ms-previous<32) return;
        previous=ms;
        const t=ms*.001, moving=!reduced.matches;
        const talking=panel.dataset.state==='speaking', listening=panel.dataset.state==='listening';
        const wave=moving && !listening && t%9<2;
        const ease=(a,b)=>a+(b-a)*.18;
        body.position.y=moving?.032*Math.sin(t*2.6):0;
        body.rotation.y=moving?.10*Math.sin(t*1.25):0;
        head.rotation.z=ease(head.rotation.z,listening?-.23:wave?.105:0);
        head.rotation.x=moving && talking?.052*Math.sin(t*6):0;
        eyes.forEach(eye=>eye.scale.y=moving && t%3.9<.14?.09:1);
        mouth.scale.y=talking?.54+.65*Math.abs(Math.sin(t*12)*Math.cos(t*4)):.42;
        arms[0].rotation.z=ease(arms[0].rotation.z,wave?-2.26+.28*Math.sin(t*9):-.39);
        arms[1].rotation.z=ease(arms[1].rotation.z,listening?2.39:.39);
        renderer.render(scene,camera);
        canvas.classList.add('live');
    }
    function refresh() {
        cancelAnimationFrame(frame);
        if(visible && !document.hidden) frame=requestAnimationFrame(draw);
    }
    new IntersectionObserver(([entry])=>{visible=entry.isIntersecting; refresh()}).observe(canvas);
    document.addEventListener('visibilitychange',refresh);
    canvas.addEventListener('webglcontextlost',()=>canvas.classList.remove('live'));
}
