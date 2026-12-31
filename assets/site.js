/* RatiLanna Site: behaviour of the approved HTML, for the Elementor build */
(()=>{
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
const reduce=matchMedia('(prefers-reduced-motion: reduce)'),still=reduce;
const clamp=(v,a=0,b=1)=>Math.min(b,Math.max(a,v));
const smooth=()=>reduce.matches?'auto':'smooth';
const api={};
const later=(()=>{let t;return m=>{const e=$('.toast');if(!e)return;e.textContent=m;e.classList.add('on');clearTimeout(t);t=setTimeout(()=>e.classList.remove('on'),3400)}})();
/* each part starts once per element; in the editor it starts again when a widget is redrawn */
const part=(sel,fn)=>{const el=$(sel);if(!el||el.dataset.rlOn)return;el.dataset.rlOn=1;try{fn(el)}catch(e){console.error('RatiLanna',sel,e)}};
/*sw>*/
/* ---------- one way to swipe, for every slider: finger, mouse drag and trackpad ---------- */
/* swipe: pictures or texts that change in place. go(1) = next, go(-1) = back. how: t finger, m mouse, w trackpad */
const swipe=(el,go,how='tmw',when=()=>true)=>{
  let x=null,y=0,mute=false,sum=0,done=false,quiet;
  const far=(dx,dy)=>Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)*1.2,skip=e=>!when(e)||e.target.closest('input,select,textarea,.rl-book');
  if(how.includes('t')){let a=null,b=0;el.style.touchAction='pan-y';
    el.addEventListener('touchstart',e=>{if(e.touches.length>1||skip(e)){a=null;return}a=e.touches[0].clientX;b=e.touches[0].clientY},{passive:true});
    el.addEventListener('touchend',e=>{if(a===null)return;const t=e.changedTouches[0],dx=t.clientX-a,dy=t.clientY-b;a=null;if(far(dx,dy))go(dx<0?1:-1)},{passive:true});
    el.addEventListener('touchcancel',()=>a=null,{passive:true})}
  if(how.includes('m')){
    el.addEventListener('dragstart',e=>e.preventDefault());
    el.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse'||e.button||skip(e))return;x=e.clientX;y=e.clientY});
    addEventListener('pointermove',e=>{if(x!==null&&far(e.clientX-x,e.clientY-y)){el.classList.add('drag');const s=getSelection();s&&s.removeAllRanges()}});
    /* letting go after a drag is not a click */
    addEventListener('pointerup',e=>{if(x===null)return;const dx=e.clientX-x,dy=e.clientY-y;x=null;el.classList.remove('drag');if(!far(dx,dy))return;mute=true;setTimeout(()=>{mute=false;go(dx<0?1:-1)},20)});
    addEventListener('pointercancel',()=>{x=null;el.classList.remove('drag')});
    el.addEventListener('click',e=>{if(mute){e.preventDefault();e.stopPropagation()}},true)}
  if(how.includes('w'))el.addEventListener('wheel',e=>{if(e.ctrlKey||Math.abs(e.deltaX)<=Math.abs(e.deltaY)||skip(e))return;e.preventDefault();
    /* one step for one push; the glide that follows does not count */
    clearTimeout(quiet);quiet=setTimeout(()=>{sum=0;done=false},160);if(done)return;sum+=e.deltaX;if(Math.abs(sum)>40){done=true;go(sum>0?1:-1)}},{passive:false});
};
/* pull: a row that scrolls by itself under a finger or trackpad can also be dragged with the mouse */
const pull=(tr,rest)=>{if(tr.dataset.rlPull)return;tr.dataset.rlPull=1;
  let x=null,l=0,moved=false,t;const max=()=>tr.scrollWidth-tr.clientWidth;
  tr.addEventListener('dragstart',e=>e.preventDefault());
  tr.addEventListener('pointerdown',e=>{moved=false;if(e.pointerType!=='mouse'||e.button||max()<4)return;clearTimeout(t);x=e.clientX;l=tr.scrollLeft});
  addEventListener('pointermove',e=>{if(x===null)return;const d=e.clientX-x;if(!moved&&Math.abs(d)<6)return;if(!moved){moved=true;tr.style.scrollSnapType='none';tr.style.scrollBehavior='auto';tr.style.userSelect='none'}tr.scrollLeft=l-d});
  const up=e=>{if(x===null)return;const d=(e.clientX||x)-x;x=null;if(!moved)return;tr.style.scrollBehavior='';tr.style.userSelect='';
    const s=[...tr.children].filter(c=>c.offsetWidth),at=s.map(c=>Math.min(max(),c.offsetLeft-s[0].offsetLeft)),now=tr.scrollLeft,w=s[0].offsetWidth*.15;
    if(rest)rest(d<0?1:-1,now);
    else{const to=d<0?at.find(p=>p>=now-w):at.filter(p=>p<=now+w).pop();tr.scrollTo({left:to??(d<0?max():0),behavior:smooth()})}
    t=setTimeout(()=>tr.style.scrollSnapType='',600);setTimeout(()=>moved=false,30)};
  addEventListener('pointerup',up);addEventListener('pointercancel',up);
  tr.addEventListener('click',e=>{if(moved){e.preventDefault();e.stopPropagation()}},true);
};
/*<sw*/
let gal=[],li=0;

/* ---------- overlays ---------- */
let lastFocus=null;
function openOvl(id){lastFocus=document.activeElement;$('#'+id).classList.add('on');document.documentElement.style.overflow='hidden';setTimeout(()=>{const f=$('#'+id+' button');f&&f.focus()},60)}
function closeAll(){const open=$$('.ovl.on,.lb.on');if(!open.length)return;open.forEach(x=>x.classList.remove('on'));const v=$('[data-lbvid]');v&&v.pause();document.documentElement.style.overflow='';lastFocus&&lastFocus.focus&&lastFocus.focus({preventScroll:true})}
document.addEventListener('keydown',e=>{
  if(e.key==='Escape')closeAll();
  if($('#lb.on')&&(e.key==='ArrowRight'||e.key==='ArrowLeft'))lbStep(e.key==='ArrowRight'?1:-1);
  const dlg=$('.ovl.on,.lb.on');                       // keep Tab inside an open dialog
  if(e.key==='Tab'&&dlg){const f=$$('button,a',dlg),a=f[0],z=f[f.length-1];if(e.shiftKey&&document.activeElement===a){e.preventDefault();z.focus()}else if(!e.shiftKey&&document.activeElement===z){e.preventDefault();a.focus()}}
});
/* ---------- picture viewer, fed by the gallery carousel ---------- */
function galItems(){gal=$$('.rl-gal .wppmw__item:not(.is-clone)')}
function lbOpen(i){galItems();if(!gal.length)return;li=i;lbShow();openOvl('lb')}
function lbStep(d){li=(li+d+gal.length)%gal.length;lbShow()}
function lbShow(){
  const b=gal[li],im=$('img',b),film=$('video',b),big=$('[data-lbimg]'),vid=$('[data-lbvid]');
  big.hidden=!!film;vid.hidden=!film;vid.pause();
  if(film){vid.poster=film.poster;vid.src=film.currentSrc||film.src;vid.controls=reduce.matches;if(!reduce.matches)vid.play().catch(()=>{})}
  else{big.src=im.src;big.alt=im.alt}
  $('[data-lbcap]').textContent=im?im.alt:'';
}

/* ---------- clicks ---------- */
document.addEventListener('click',e=>{
  /* a picture of the carousel, or one of its copies: found by where the pointer is */
  const tr=e.target.closest('.rl-gal .wppmw__track');
  if(tr){const all=[...tr.children],hit=all.findIndex(f=>{const r=f.getBoundingClientRect();return e.clientX>=r.left&&e.clientX<=r.right});
    galItems();if(hit>-1&&gal.length&&!e.target.closest('a'))lbOpen(hit%gal.length);return}
  const t=e.target.closest('button,a'); if(!t) return;
  if(t.dataset.pending!==undefined){e.preventDefault();const n=t.dataset.pending;setTimeout(()=>later(n==='Menu'?'The menu is in preparation.':n==='Thai'?'The Thai version is in preparation.':(n?n+': this':'This')+' page is in preparation.'),60);if(t.hasAttribute('data-close'))return;}
  if(t.dataset.open){openOvl(t.dataset.open);return}
  if(t.hasAttribute('data-close')) closeAll();
  if((t.getAttribute('href')||'')==='#book'){const f=$('#book');e.preventDefault();if(api.book){api.book(t,e.detail===0);return}if(f)f.scrollIntoView({behavior:smooth(),block:'center'});else location.href=($('.rl-logo')||{}).href+'#book';return}
  if(t.dataset.prev) api.day&&api.day(-1);
  if(t.dataset.next) api.day&&api.day(1);
  if(t.hasAttribute('data-rprev')) api.room(-1);
  if(t.hasAttribute('data-rnext')) api.room(1);
  if(t.dataset.room) api.room(+t.dataset.room,true);
  if(t.parentElement.matches('[data-qdots]')) api.quote($$('button',t.parentElement).indexOf(t),true);
  if(t.hasAttribute('data-view-gallery')) lbOpen(0);
  if(t.dataset.lb) lbStep(+t.dataset.lb);
});
/* a picture opens its room; a swipe or drag still turns the picture */
{let x=0,y=0;document.addEventListener('pointerdown',e=>{x=e.clientX;y=e.clientY},true);
document.addEventListener('click',e=>{if(Math.hypot(e.clientX-x,e.clientY-y)>8)return;if(e.target.closest('[data-rframe],[data-rname]'))$('[data-rlink]').click()})}

/* ---------- parts of the page ---------- */
function parts(){
part('.rl-slider .wppmw-gc',root=>{
  /* the line fills while the pictures change by themselves; once a visitor takes over, it stays full */
  const stop=()=>root.classList.add('is-still');if(reduce.matches)stop();
  root.addEventListener('click',e=>{if(e.target.closest('.wppmw-gc__arrow,.wppmw-gc__thumb'))stop()});
  const h=root.closest('.hero')||root,turn=d=>{const b=$('.wppmw-gc__arrow--'+(d<0?'prev':'next'),root);if(b)b.click()};
  swipe(h,turn,'mw');swipe(h,turn,'t',e=>!e.target.closest('.wppmw-gc__viewport'));
  let x=null;root.addEventListener('pointerdown',e=>x=e.clientX);root.addEventListener('pointerup',e=>{if(x!==null&&Math.abs(e.clientX-x)>40)stop();x=null});
});
part('[data-rail="day"]',dayEl=>{
const daySet=[...dayEl.children],dayN=daySet.length,rails={day:{el:dayEl,items:daySet}};
const railX=(r,i)=>r.items[i].offsetLeft-r.items[0].offsetLeft;
/* the day journey stops at both ends. One press moves one whole card; the last press stops where the last card is in full view */
let dayGoal=null,dayT=0,dayTouch=false,dayW=0;
let dayS=[0],dayE=0,dayLast=0;
function dayLay(){dayEl.parentElement.style.setProperty('--mid',$('.mask',dayEl).offsetHeight/2+'px');const end=Math.max(0,dayEl.scrollWidth-dayEl.clientWidth),near=railX(rails.day,1)*.25;
  dayS=[0];for(let i=1;i<dayN&&dayS[i-1]<end;i++){const x=railX(rails.day,i);dayS.push(i===dayN-1||x>end-near?end:x)}dayE=dayS.length-1;
  daySet.forEach((s,i)=>s.style.scrollMarginLeft=(railX(rails.day,i)-dayS[Math.min(i,dayE)])+'px')}
/* where the day is now, counted in presses, with the way between two as a fraction */
function dayAt(){if(dayGoal!==null)return dayGoal;if(!dayE)return 0;const x=clamp(dayEl.scrollLeft,0,dayS[dayE]);let k=0;while(k<dayE-1&&x>dayS[k+1])k++;return k+(x-dayS[k])/(dayS[k+1]-dayS[k])}
const dayNow=()=>Math.round(dayAt());
function dayMove(i){dayGoal=clamp(i,0,dayE);dayEl.scrollTo({left:dayS[dayGoal],behavior:smooth()});railSync()}
function dayRest(){if(!dayTouch)railSync()}
const daySoon=()=>{clearTimeout(dayT);dayT=setTimeout(dayRest,180)};
function railSync(){
  const i=dayLast=dayNow();$('[data-prev="day"]').setAttribute('aria-disabled',i===0);$('[data-next="day"]').setAttribute('aria-disabled',i===dayE)}
dayEl.addEventListener('scroll',()=>{requestAnimationFrame(railSync);daySoon()},{passive:true});
dayEl.addEventListener('touchstart',()=>{dayTouch=true;dayGoal=null},{passive:true});
['touchend','touchcancel'].forEach(e=>dayEl.addEventListener(e,()=>{dayTouch=false;daySoon()},{passive:true}));
dayEl.addEventListener('wheel',e=>{if(e.shiftKey||Math.abs(e.deltaX)>Math.abs(e.deltaY))dayGoal=null},{passive:true});
/* pressing a photograph brings its moment to the front; pressing the front one moves on to the next */
dayEl.addEventListener('click',e=>{const s=e.target.closest('.mask')&&e.target.closest('.slide');if(!s)return;const i=rails.day.items.indexOf(s),c=dayNow();dayMove(i===c?c+1:i)});
function dayHome(){if(innerWidth===dayW)return;const was=dayW?dayLast:0;dayW=innerWidth;dayLay();const i=dayGoal=Math.min(was,dayE);dayEl.scrollTo({left:dayS[i],behavior:'instant'});railSync()}
dayHome();addEventListener('resize',dayHome);
/* the photographs show together */
const dayShow=()=>$$('.mask',dayEl).forEach(m=>{m.classList.add('in');$('img',m).loading='eager'});
if('IntersectionObserver' in window)new IntersectionObserver((es,o)=>{if(es.some(e=>e.isIntersecting)){dayShow();o.disconnect()}},{rootMargin:'0px 0px -10% 0px',threshold:.06}).observe(dayEl);else dayShow();
dayEl.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();dayMove(dayNow()+(e.key==='ArrowRight'?1:-1))}});
api.day=d=>dayMove(dayNow()+d);railSync();
pull(dayEl,(d,x)=>{const w=60,k=d>0?dayS.findIndex(p=>p>=x-w):dayS.length-1-[...dayS].reverse().findIndex(p=>p<=x+w);dayMove(k<0||k>dayE?(d>0?dayE:0):k)});
});
part('#rooms[data-rooms]',sec=>{
const ROOMS=JSON.parse(sec.dataset.rooms||'[]');if(!ROOMS.length)return;
const frame=$('[data-rframe]'), thumbs=$('[data-rthumbs]');
ROOMS.forEach((r,i)=>{
  const im=new Image();im.loading='lazy';im.src=r.img;im.alt=r.n;if(!i)im.style.zIndex=1;frame.append(im);
  const b=document.createElement('button');b.dataset.room=i;b.setAttribute('aria-label',r.n);const ti=new Image();ti.loading='lazy';ti.src=r.th||r.img;ti.alt='';b.append(ti);thumbs.append(b);
});
let ri=0,rz=1,rt=null;
/* the new picture is ready before it fades in on top of the last one; quick clicks just add another layer */
function room(i,instant){
  i=(i+ROOMS.length)%ROOMS.length;if(i===ri&&!instant)return;ri=i;
  const r=ROOMS[i],info=$('[data-rinfo]'),cur=$$('img',frame)[i];
  const fill=()=>{$('[data-rkick]').textContent=r.k;$('[data-rname]').textContent=r.n;$('[data-rsize]').textContent=r.s;$('[data-rcount]').textContent=r.c;$('[data-rtext]').textContent=r.t;info.classList.remove('swap')};
  clearTimeout(rt);
  if(instant)fill();
  else{
    cur.loading='eager';
    Promise.race([cur.decode().catch(()=>{}),new Promise(d=>setTimeout(d,1500))]).then(()=>{
      if(ri!==i)return;
      cur.style.zIndex=++rz;
      if(!reduce.matches)cur.animate([{opacity:0,transform:'scale(1.035)'},{opacity:1,transform:'none'}],{duration:1100,easing:'cubic-bezier(.33,0,.2,1)'});
      info.classList.add('swap');clearTimeout(rt);rt=setTimeout(fill,reduce.matches?0:290);
    });
  }
  const rl=$('[data-rlink]');rl.href=r.page;r.page==='#'?rl.dataset.pending=r.n:rl.removeAttribute('data-pending');try{history.replaceState({...history.state,room:i},'')}catch(e){}
  $('[data-rcap]').textContent=r.cap||'';
  $('[data-rn]').innerHTML=String(i+1).padStart(2,'0')+' <small>/ '+String(ROOMS.length).padStart(2,'0')+'</small>';
  const bar=$('[data-rbar]');bar.style.width=(100/ROOMS.length)+'%';bar.style.left=(i*100/ROOMS.length)+'%';
  $$('button',thumbs).forEach((b,k)=>b.setAttribute('aria-current',k===i));
}
/* coming back from a room page shows the same room again */
let r0=0;try{r0=history.state?.room|0}catch(e){}
if(!ROOMS[r0])r0=0;$$('img',frame)[r0].style.zIndex=++rz;room(r0,true);
new IntersectionObserver((es,o)=>{if(es.some(e=>e.isIntersecting)){$$('img',frame).forEach(im=>{im.loading='eager';im.decode().catch(()=>{})});o.disconnect()}},{rootMargin:'900px'}).observe(frame);
/* the text keeps the same height for every room, so nothing below it jumps */
function roomText(){const d=$('[data-rtext]'),h=$('[data-rname]'),a=d.textContent,b=h.textContent;d.style.minHeight=h.style.minHeight='';let m=0,n=0;ROOMS.forEach(r=>{d.textContent=r.t;h.textContent=r.n;m=Math.max(m,d.offsetHeight);n=Math.max(n,h.offsetHeight)});d.textContent=a;h.textContent=b;d.style.minHeight=m+'px';if(matchMedia('(max-width: 900px)').matches)h.style.minHeight=n+'px'}
roomText();addEventListener('resize',roomText);document.fonts&&document.fonts.ready.then(roomText);
let sx=null;frame.addEventListener('pointerdown',e=>sx=e.clientX);frame.addEventListener('pointerup',e=>{if(sx!==null&&Math.abs(e.clientX-sx)>40)room(ri+(e.clientX<sx?1:-1));sx=null});
frame.addEventListener('dragstart',e=>e.preventDefault());
api.room=(d,abs)=>room(abs?d:ri+d);swipe(frame,d=>room(ri+d),'w');
});
part('.pillars',()=>{
/* ---------- essence cards: a tap opens the text where there is no mouse ---------- */
const pillars=$$('[data-pillar]');
pillars.forEach(a=>a.addEventListener('click',()=>{if(matchMedia('(hover: hover)').matches)return;const o=a.classList.contains('open');pillars.forEach(x=>x.classList.remove('open'));a.classList.toggle('open',!o)}));
});
part('[data-quotes]',()=>{
/* ---------- reviews ---------- */
let qi=0,qt=null,qSeen=false,qHold=false;const qs=$$('[data-quotes] blockquote'),qd=$$('[data-qdots] button');
/* moves on by itself while on screen; longer reviews stay longer, and a chosen one stays longer still */
function quoteRun(extra=0){clearTimeout(qt);if(reduce.matches||!qSeen||qHold||document.hidden)return;
  qt=setTimeout(()=>quote(qi+1),Math.min(11000,Math.max(5500,1500+qs[qi].textContent.trim().length*45))+extra)}
function quote(i,user){qi=(i+qs.length)%qs.length;qs.forEach((q,k)=>q.classList.toggle('on',k===qi));qd.forEach((b,k)=>b.setAttribute('aria-current',k===qi));quoteRun(user?4000:0)}
new IntersectionObserver(es=>{const s=es[es.length-1].isIntersecting;if(s!==qSeen){qSeen=s;quoteRun()}},{threshold:.2}).observe($('[data-quotes]'));
$('[data-qdots]').addEventListener('focusin',e=>{if(e.target.matches(':focus-visible')){qHold=true;quoteRun()}});
$('[data-qdots]').addEventListener('focusout',()=>{if(qHold){qHold=false;quoteRun()}});
document.addEventListener('visibilitychange',()=>quoteRun());reduce.addEventListener('change',()=>quoteRun());
/* keep room for the longest review at any width */
function quoteRoom(){const q=$('[data-quotes]');q.style.minHeight='';const n=Math.max(...qs.map(b=>{const c=$('cite',b);return c.offsetTop+c.offsetHeight}))+24;if(n>q.offsetHeight)q.style.minHeight=n+'px'}
quoteRoom();addEventListener('resize',quoteRoom);document.fonts&&document.fonts.ready.then(quoteRoom);
api.quote=quote;swipe($('[data-quotes]'),d=>quote(qi+d,true));
});
part('.rl-nav',()=>{
/* dropdowns: hover, click, touch and keyboard; only one is open at a time */
const shut=[];
$$('.rl-nav .has').forEach(w=>{
  const b=$('.rl-t',w),links=$$('.rl-p a',w);let t=0,pin=false;
  const isOpen=()=>w.classList.contains('open');
  const set=o=>{clearTimeout(t);if(o)shut.forEach(f=>f!==off&&f());w.classList.toggle('open',o);b.setAttribute('aria-expanded',o);if(!o)pin=false};
  const off=()=>{if(isOpen())set(false)};shut.push(off);
  w.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){clearTimeout(t);if(!isOpen())set(true)}});
  w.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'&&!pin){clearTimeout(t);t=setTimeout(()=>set(false),200)}});
  b.addEventListener('click',()=>{if(isOpen()&&!pin&&w.matches(':hover')&&!b.matches(':focus-visible')){pin=true;return}const o=!isOpen();set(o);pin=o});
  links.forEach(a=>a.addEventListener('click',()=>set(false)));
  document.addEventListener('pointerdown',e=>{if(isOpen()&&!w.contains(e.target))set(false)});
  w.addEventListener('focusout',e=>{if(e.relatedTarget&&!w.contains(e.relatedTarget))set(false)});
  w.addEventListener('keydown',e=>{
    const i=links.indexOf(document.activeElement),k=e.key;
    if(k==='Escape'&&isOpen()){e.stopPropagation();set(false);b.focus()}
    else if(k==='ArrowDown'||k==='ArrowUp'){e.preventDefault();if(!isOpen()){set(true);pin=true}
      const n=i<0?(k==='ArrowDown'?0:links.length-1):(i+(k==='ArrowDown'?1:-1)+links.length)%links.length;requestAnimationFrame(()=>links[n].focus())}
    else if(isOpen()&&i>-1&&(k==='Home'||k==='End')){e.preventDefault();links[k==='Home'?0:links.length-1].focus()}
  });
});
});
part('#menu',menu=>{
  const rows=$$('.rlm-l>li',menu),fold=(li,o)=>{li.classList.toggle('open',o);$('[aria-expanded]',li).setAttribute('aria-expanded',o)};
  rows.forEach(li=>{if(!$('.rlm-s',li))return;$$('.tg,.w',li).forEach(b=>b.addEventListener('click',()=>{const o=!li.classList.contains('open');rows.forEach(x=>x!==li&&x.classList.contains('open')&&fold(x,false));fold(li,o)}))});
  /* a chapter the visitor is already in stands open */
  rows.forEach(li=>{if($('.rlm-s [aria-current],.rlm-row [aria-current]',li)&&$('.rlm-s',li))fold(li,true)});
});
/* one panel at a time, on every page: opening one closes whatever else is open */
const solo=me=>{closeAll();$$('dialog[open]').forEach(d=>{if(d!==me)d.close()});
  $$('.new-reservation-form .show').forEach(x=>{if(!me||!me.contains(x))x.classList.remove('show')});
  try{if($$('.elementor-popup-modal').some(x=>x.offsetWidth))Object.values(elementorFrontend.documentsManager.documents).forEach(d=>{const m=d.getModal&&d.getModal();if(m&&m.isVisible())m.hide()})}catch(e){}};
document.addEventListener('click',e=>{if(e.target.closest('[data-open]'))solo(null)},true);
if(window.jQuery)jQuery(document).on('elementor/popup/show',(e,id)=>{if(id!=='rl-mp')$$('dialog#mp[open],dialog#bk[open],dialog#table[open],dialog#treat[open],dialog#spamenu[open]').forEach(d=>d.close())});
/* Book Now: the Travelanium form (class rl-bkform) kept beside this widget in the footer template, shown inside the panel */
/* ---------- rooms page: photographs of each room ---------- */
$$('[data-gal]').forEach(el=>{
  if(el.dataset.rlOn)return;el.dataset.rlOn=1;
  const f=$('[data-frame]',el),imgs=$$('img',f),n=imgs.length;let i=0;if(!n)return;
  const cnt=$('[data-count]',el),cap=$('[data-cap]',el),load=m=>{if(m.dataset.src){if(m.dataset.srcset)m.srcset=m.dataset.srcset;m.src=m.dataset.src;delete m.dataset.src}};
  const go=k=>{i=(k+n)%n;imgs.forEach((m,j)=>m.classList.toggle('on',j===i));load(imgs[i]);load(imgs[(i+1)%n]);cnt.textContent=String(i+1).padStart(2,'0')+' / '+String(n).padStart(2,'0');cap.textContent=imgs[i].alt};
  $('[data-gprev]',el).onclick=()=>go(i-1);$('[data-gnext]',el).onclick=()=>go(i+1);
  el.addEventListener('keydown',e=>{if(e.key==='ArrowRight')go(i+1);if(e.key==='ArrowLeft')go(i-1)});
  /* a swipe or drag turns the picture, a click opens the room */
  let sx=null;f.addEventListener('pointerdown',e=>sx=e.clientX);
  f.addEventListener('pointerup',e=>{if(sx===null)return;const d=e.clientX-sx;sx=null;if(Math.abs(d)>40)go(i+(d<0?1:-1));else if(Math.abs(d)<8&&!e.button){const a=$('.info h3 a',el.closest('.row'));if(a)a.click()}});
  f.addEventListener('dragstart',e=>e.preventDefault());swipe(f,d=>go(i+d),'w');go(0);
});
/* ---------- rooms page: find your room ---------- */
part('[data-finder]',sec=>{
  const chips=$$('[data-want]',sec),li=$$('[data-res]>li',sec),sum=$('[data-sum]',sec),B='<svg aria-hidden="true"><use href="#bul-a"/></svg>',want=new Set();
  const rooms=li.map(e=>({e,w:JSON.parse(e.dataset.w||'[]')}));
  const guide=()=>{
    chips.forEach(b=>b.setAttribute('aria-pressed',want.has(b.dataset.want)));
    const sel=chips.map(b=>b.dataset.want).filter(w=>want.has(w)),hits=r=>sel.filter(w=>r.w.includes(w));
    /* rooms that offer every selected preference; if none does, the closest matches */
    const none=sel.length&&!rooms.some(r=>hits(r).length===sel.length),top=Math.max(...rooms.map(r=>hits(r).length));
    rooms.forEach(r=>{const h=hits(r);r.e.hidden=h.length!==(none?top:sel.length);
      let y=$('.why',r.e);if(!y){y=document.createElement('p');y.className='why';$('.m',r.e).after(y)}y.style.display=h.length?'':'none';y.textContent='';h.forEach(w=>{const s=document.createElement('span');s.innerHTML=B;s.append(w);y.append(s)})});
    sum.textContent=!sel.length?sum.dataset.a:none?sum.dataset.c:sum.dataset.b};
  chips.forEach(b=>b.onclick=()=>{const w=b.dataset.want;want.has(w)?want.delete(w):want.add(w);guide()});
  $('[data-clear]',sec).onclick=()=>{want.clear();guide()};guide();
});
/* ---------- room page: the photographs, an endless strip ---------- */
part('.gal .track',tr=>{if(tr.children.length<2)return;
const g=tr.closest('.gal'),real=$$('figure',tr),n=real.length,cap=$('[data-cap]',g),bar=$('.pr i',g),pv=$('[data-gprev]',g),nx=$('[data-gnext]',g);
const copy=f=>{const c=f.cloneNode(true);c.setAttribute('aria-hidden','true');c.firstElementChild.alt='';return c};
tr.prepend(...real.map(copy));tr.append(...real.map(copy));
const fig=$$('figure',tr);bar.style.transition='transform .6s';
const lead=()=>parseFloat(getComputedStyle(tr).paddingLeft);
const pos=i=>fig[i].getBoundingClientRect().left-tr.getBoundingClientRect().left+tr.scrollLeft-lead();
const at=()=>{const x=tr.getBoundingClientRect().left+lead();let b=0,m=1e9;fig.forEach((f,i)=>{const d=Math.abs(f.getBoundingClientRect().left-x);if(d<m){m=d;b=i}});return b};
/* back into the middle set; returns how many photographs the strip moved by */
const wrap=()=>{const s=pos(n),w=pos(2*n)-s,x=tr.scrollLeft;if(x<s-2){tr.scrollLeft=x+w;return n}if(x>=s+w-2){tr.scrollLeft=x-w;return -n}return 0};
let now=0,aim=null,touch=false,rest,sx=null,sl=0,vx=0,lx=0;
const sync=()=>{now=at()%n;const c=real[now].dataset.c;if(cap.textContent!==c)cap.textContent=c;bar.style.setProperty('--p',(now+1)/n)};
const settle=()=>{if(touch||sx!==null||tr.classList.contains('drag'))return;aim=null;wrap();sync()};
const go=d=>{const from=aim??at(),to=from+wrap()+d;if(to<1||to>2*n+3)return;aim=to;tr.scrollTo({left:pos(to),behavior:still.matches?'auto':'smooth'})};
pv.onclick=()=>go(-1);nx.onclick=()=>go(1);swipe(tr,go,'w');
tr.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();go(1)}if(e.key==='ArrowLeft'){e.preventDefault();go(-1)}});
tr.addEventListener('scroll',()=>{sync();clearTimeout(rest);rest=setTimeout(settle,140)},{passive:true});
tr.addEventListener('touchstart',()=>{touch=true;aim=null},{passive:true});
for(const k of['touchend','touchcancel'])tr.addEventListener(k,()=>{touch=false;clearTimeout(rest);rest=setTimeout(settle,140)},{passive:true});
const home=()=>{tr.scrollLeft=pos(n+now)};
let tw=0;addEventListener('resize',()=>{if(tr.clientWidth!==tw){tw=tr.clientWidth;aim=null;home();sync()}});
/* load the whole strip once it is near, so no photograph is blank as it comes round */
new IntersectionObserver((es,o)=>{if(es.some(e=>e.isIntersecting)){$$('img',tr).forEach(i=>i.loading='eager');o.disconnect()}},{rootMargin:'600px 0px'}).observe(tr);
tr.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse'||e.button)return;aim=null;sx=lx=e.clientX;sl=tr.scrollLeft;vx=0;tr.classList.add('drag');tr.setPointerCapture(e.pointerId)});
tr.addEventListener('pointermove',e=>{if(sx===null)return;vx=e.clientX-lx;lx=e.clientX;tr.scrollLeft=sl-(e.clientX-sx);const x=tr.scrollLeft;if(wrap())sl+=tr.scrollLeft-x});
const up=()=>{if(sx===null)return;sx=null;let v=vx;const done=()=>{tr.classList.remove('drag');clearTimeout(rest);rest=setTimeout(settle,140)};const roll=()=>{tr.scrollLeft-=v;wrap();v*=.93;if(Math.abs(v)>.6&&sx===null)requestAnimationFrame(roll);else if(sx===null)done()};still.matches?done():roll()};
tr.addEventListener('pointerup',up);tr.addEventListener('pointercancel',up);
tw=tr.clientWidth;home();sync();
addEventListener('load',()=>{home();sync()});
});
/* ---------- room page: the other rooms, a row that slides ---------- */
part('[data-cards]',tr=>{
const a=$$('article',tr),box=tr.closest('.also'),bar=$('[data-cbar]',box),pv=$('[data-cprev]',box),nx=$('[data-cnext]',box),num=$('[data-ccount]',box),ln=$('.pr i',box);
const step=()=>a.length>1?a[1].offsetLeft-a[0].offsetLeft:1,max=()=>tr.scrollWidth-tr.clientWidth;
let aim=null,rest,sx=null,sl=0,moved=false;
const sync=()=>{const m=max(),x=tr.scrollLeft,see=Math.max(1,Math.round(tr.clientWidth/step())),end=x>=m-4,last=end?a.length:Math.min(a.length,Math.round(x/step())+see),first=end?Math.max(1,a.length-see+1):last-see+1;
  bar.hidden=m<4;pv.disabled=x<4;nx.disabled=end;const t=(first<last?first+'\u2013'+last:last)+' / '+a.length;if(num.textContent!==t)num.textContent=t;ln.style.setProperty('--p',last/a.length)};
const go=d=>{const s=step(),i=(aim??Math.round(tr.scrollLeft/s))+d;aim=Math.max(0,Math.min(Math.ceil(max()/s),i));tr.scrollTo({left:Math.min(max(),aim*s),behavior:still.matches?'auto':'smooth'})};
pv.onclick=()=>go(-1);nx.onclick=()=>go(1);
tr.addEventListener('keydown',e=>{const d=e.key==='ArrowRight'?1:e.key==='ArrowLeft'?-1:0;if(d){e.preventDefault();go(d)}});
tr.addEventListener('scroll',()=>{sync();clearTimeout(rest);rest=setTimeout(()=>{aim=null},160)},{passive:true});
/* the mouse can drag the row; a plain click still opens the room */
tr.addEventListener('dragstart',e=>e.preventDefault());
tr.addEventListener('pointerdown',e=>{moved=false;if(e.pointerType!=='mouse'||e.button||max()<4)return;sx=e.clientX;sl=tr.scrollLeft;aim=null});
addEventListener('pointermove',e=>{if(sx===null)return;const d=e.clientX-sx;if(!moved&&Math.abs(d)<6)return;moved=true;tr.classList.add('drag');tr.scrollLeft=sl-d});
const up=e=>{if(sx===null)return;const d=(e.clientX||sx)-sx;sx=null;if(!moved)return;const s=step(),i=sl/s-d/s;tr.scrollTo({left:Math.min(max(),Math.max(0,(d<0?Math.ceil(i-.15):Math.floor(i+.15))*s)),behavior:still.matches?'auto':'smooth'});setTimeout(()=>tr.classList.remove('drag'),500)};
addEventListener('pointerup',up);addEventListener('pointercancel',up);
tr.addEventListener('click',e=>{if(moved){e.preventDefault();e.stopPropagation();moved=false}},true);
/* no blank picture as the next room slides in */
new IntersectionObserver((es,o)=>{if(es.some(e=>e.isIntersecting)){$$('img',tr).forEach(i=>i.loading='eager');o.disconnect()}},{rootMargin:'600px 0px'}).observe(tr);
addEventListener('resize',sync);addEventListener('load',sync);sync();
});
/* rows that slide only on narrow screens */
$$('.pillars,.exps,.trio,.hil .wrap,.gtabs,.toc,.dl,.tabs nav,.idx,.mjump').forEach(t=>pull(t));
/*xp>*/
/* ---------- Experiences: guide to the city ---------- */
part('[data-mag]',mag=>{
  const toc=$('[data-toc]',mag),tb=$$('[data-ch]',toc),sps=$$('[data-sp]',mag),tabs=$('[data-tabs]'),rs=document.documentElement.style;
  if(!sps.length)return;let ci=0,di=0,t1,t2;
  const size=()=>{rs.setProperty('--tb',(tabs?tabs.offsetHeight:0)+'px');rs.setProperty('--toch',toc.offsetHeight+'px')};size();addEventListener('resize',size);
  const dest=(k,now)=>{
    const sp=sps[ci],bs=$$('[data-dest]',sp),ds=$$('[data-det]',sp),old=ds[di];di=k;
    bs.forEach((b,j)=>{b.setAttribute('aria-selected',j===k);b.tabIndex=j===k?0:-1});
    $$('.fr img',sp).forEach((im,j)=>im.classList.toggle('on',j===k));
    $('[data-pcap]',sp).textContent=bs[k].dataset.cap;
    const show=()=>ds.forEach((d,j)=>{d.hidden=j!==k;d.classList.remove('swap');shut(d)});
    clearTimeout(t1);if(now||reduce.matches){show();return}
    ds.forEach(d=>d.classList.add('swap'));t1=setTimeout(()=>{ds.forEach((d,j)=>{d.hidden=j!==k;shut(d)});ds[k].offsetWidth;ds.forEach(d=>d.classList.remove('swap'))},260)};
  const open=(d,o)=>{const t=$('[data-tog]',d);d.classList.toggle('open',o);if(t){t.setAttribute('aria-expanded',o);$('span',t).textContent=o?t.dataset.l:t.dataset.m}};
  const shut=d=>open(d,false);
  const chapter=(i,o={})=>{
    if(i===ci&&!o.k)return;const same=i===ci,was=sps[ci];ci=i;
    tb.forEach((b,k)=>{b.setAttribute('aria-selected',k===i);b.tabIndex=k===i?0:-1});
    if(o.focus){tb[i].focus();tb[i].scrollIntoView({block:'nearest',inline:'nearest',behavior:smooth()})}
    const show=()=>{sps.forEach((s,k)=>{s.hidden=k!==i;s.classList.remove('swap')});di=0;dest(o.k||0,true)};
    clearTimeout(t2);if(reduce.matches||o.now||same){show();return}
    was.classList.add('swap');t2=setTimeout(()=>{const n=sps[i];n.classList.add('swap');sps.forEach((s,k)=>s.hidden=k!==i);di=0;dest(o.k||0,true);n.offsetWidth;sps.forEach(s=>s.classList.remove('swap'));
      const r=n.getBoundingClientRect();if(r.top<0||r.top>innerHeight*.6)n.scrollIntoView({behavior:smooth(),block:'start'})},340)};
  const toMag=()=>{const t=parseFloat(getComputedStyle(toc).top)||(tabs?tabs.getBoundingClientRect().bottom:0),r=mag.getBoundingClientRect();if(r.top<t-2)scrollTo({top:r.top+scrollY-t,behavior:smooth()})};
  const dir=e=>['ArrowDown','ArrowRight'].includes(e.key)?1:['ArrowUp','ArrowLeft'].includes(e.key)?-1:0;
  toc.addEventListener('click',e=>{const b=e.target.closest('[data-ch]');if(b){chapter(+b.dataset.ch);toMag()}});
  toc.addEventListener('keydown',e=>{const d=dir(e);if(d){e.preventDefault();chapter((ci+d+sps.length)%sps.length,{focus:true})}});
  mag.addEventListener('click',e=>{
    if(e.target.closest('[data-nextch]')){chapter((ci+1)%sps.length);toMag();return}
    const b=e.target.closest('[data-dest]');if(b&&+b.dataset.dest!==di)dest(+b.dataset.dest);
    const t=e.target.closest('[data-tog]');if(t){const d=t.closest('[data-det]');open(d,!d.classList.contains('open'))}});
  mag.addEventListener('keydown',e=>{const b=e.target.closest('[data-dest]'),d=dir(e);if(!b||!d)return;e.preventDefault();const bs=$$('[data-dest]',sps[ci]),k=(di+d+bs.length)%bs.length;dest(k);bs[k].focus()});
  sps.forEach(sp=>$$('.fr',sp).forEach(f=>{const n=$$('[data-dest]',sp).length;if(n>1)swipe(f,d=>dest((di+d+n)%n))}));
  api.dest=b=>{const sp=b.closest('[data-sp]');chapter(sps.indexOf(sp),{now:true,k:+b.dataset.dest})};
});
/* ---------- Experiences: the seasons ---------- */
part('[data-panels]',pn=>{
  const wrap=pn.parentElement,pans=$$('.pan',pn),sb=$('[data-sbox]',wrap),sg=$('[data-sguide]'),small=matchMedia('(max-width:900px)');
  if(!pans.length)return;let sk=0,st,hlT;
  const box=(r,k)=>$$('[data-season-box]',r).forEach((b,i)=>b.hidden=i!==k);
  const lis=k=>$$('.hl2 li',$$('[data-season-box]',sb)[k]);
  const place=()=>{if(small.matches){sb.style.left=sb.style.width='';return}const p=pans[sk],w=Math.round(p.offsetWidth*(innerWidth<1400?.48:.44));sb.style.width=w+'px';sb.style.left=(p.offsetLeft+p.offsetWidth-w)+'px';p.style.setProperty('--bw',w+'px')};
  /* the season's panel shows the chosen highlight */
  const showHl=(k,i,u)=>{
    const pan=pans[k],l=lis(k),b=$('.pick',l[i]),im=$('img',pan),f=JSON.parse(b.dataset.f||'[]');clearTimeout(hlT);
    const ov=$('.ov',pan),lb=$('.label',ov),h3=$('h3',ov);
    if(!ov.dataset.dl){ov.dataset.dl=lb.textContent;ov.dataset.dh=h3.textContent;ov.dataset.cur=ov.dataset.dl+'|'+ov.dataset.dh}
    const nl=u?b.dataset.w:ov.dataset.dl,nh=u?$('.h5',b).textContent:ov.dataset.dh;
    if(ov.dataset.cur!==nl+'|'+nh){ov.dataset.cur=nl+'|'+nh;const set=()=>{lb.textContent=nl;h3.textContent=nh;ov.classList.remove('swap')};if(reduce.matches)set();else{ov.classList.add('swap');setTimeout(set,300)}}
    const show=x=>{if(!im||(im.getAttribute('src')===x[0]&&im.style.objectPosition===x[2]))return;const go=()=>{if(x[1])im.srcset=x[1];else im.removeAttribute('srcset');im.src=x[0];im.style.objectPosition=x[2];im.classList.remove('fade')};if(reduce.matches)go();else{im.classList.add('fade');setTimeout(go,350)}};
    if(f.length)show(f[0]);
    if(f.length>1&&!reduce.matches){let n=0;const next=()=>{hlT=setTimeout(()=>{n=(n+1)%f.length;show(f[n]);next()},4500)};next()}
    l.forEach((li,n)=>{li.classList.toggle('on',n===i);$('.pick',li).setAttribute('aria-pressed',n===i)})};
  const fill=k=>{box(sg,k);box(sb,k);sb.scrollTop=0;sg.setAttribute('aria-labelledby','t-'+k);place();showHl(k,0)};
  const season=(k,o={})=>{sk=k;pans.forEach((p,i)=>{p.setAttribute('aria-selected',i===k);p.tabIndex=i===k?0:-1});
    if(o.focus)pans[k].focus();clearTimeout(st);if(reduce.matches||o.now){fill(k);sg.classList.remove('swap');sb.classList.remove('swap');return}
    sg.classList.add('swap');sb.classList.add('swap');st=setTimeout(()=>{fill(k);sg.classList.remove('swap');setTimeout(()=>{place();sb.classList.remove('swap')},800)},320)};
  const centre=k=>{if(!small.matches)return;wrap.classList.add('open');const c=pans[k];pn.scrollTo({left:c.offsetLeft-(pn.clientWidth-c.offsetWidth)/2,behavior:smooth()})};
  const more=(li,o)=>{const t=$('[data-htog]',li);if(!t)return;li.classList.toggle('open',o);t.setAttribute('aria-expanded',o);$('span',t).textContent=o?t.dataset.l:t.dataset.m};
  sb.addEventListener('click',e=>{const li=e.target.closest('.hl2 li');if(!li)return;const t=e.target.closest('[data-htog]'),n=lis(sk).indexOf(li);
    if(t)more(li,!li.classList.contains('open'));
    if(t||e.target.closest('.pick')){showHl(sk,n,1);if(small.matches&&pn.getBoundingClientRect().bottom<innerHeight*.3)pn.scrollIntoView({behavior:smooth(),block:'center'})}});
  pans.forEach(p=>p.addEventListener('transitionend',e=>{if(e.target===p&&e.propertyName==='flex-grow'){place();sb.classList.remove('swap')}}));
  addEventListener('resize',place);
  /* drag or swipe sideways across the panels to move between seasons */
  swipe(wrap,d=>{const k=clamp(sk+d,0,pans.length-1);if(k!==sk)season(k)},'mw',()=>!small.matches);
  {let a=null,b=0;pn.addEventListener('touchstart',e=>{a=e.touches[0].clientX;b=e.touches[0].clientY},{passive:true});
  pn.addEventListener('touchend',e=>{if(a===null)return;const dx=e.changedTouches[0].clientX-a,dy=e.changedTouches[0].clientY-b;a=null;if(small.matches||Math.abs(dx)<60||Math.abs(dx)<Math.abs(dy)*1.2)return;const k=clamp(sk+(dx<0?1:-1),0,pans.length-1);if(k!==sk)season(k)},{passive:true})}
  pans.forEach((p,i)=>{p.addEventListener('click',()=>{if(i!==sk)season(i);centre(i)});
    p.addEventListener('keydown',e=>{const d=e.key==='ArrowRight'||e.key==='ArrowDown'?1:e.key==='ArrowLeft'||e.key==='ArrowUp'?-1:0;if(d){e.preventDefault();season((i+d+pans.length)%pans.length,{focus:true})}})});
  fill(0);
  api.high=li=>{const k=$$('[data-season-box]',sb).indexOf(li.closest('[data-season-box]'));season(k,{now:true});centre(k);setTimeout(()=>{place();showHl(k,lis(k).indexOf(li),1);more(li,true);if(!small.matches)sb.scrollTop=Math.max(0,li.offsetTop-40)},900)};
});
/* ---------- Experiences: links to the parts, the boat and the lanterns ---------- */
part('[data-tabs]',tabs=>{
  const a=$$('[data-spy]',tabs),to=a.map(x=>document.getElementById(x.dataset.spy)),boat=$('[data-boat]'),sky=$('[data-sky]');let last,raf=0;
  const rise=()=>sky&&sky.style.setProperty('--rise',(sky.offsetHeight+180)+'px');rise();addEventListener('resize',rise);
  const spy=()=>{raf=0;const y=innerHeight*.35;let cur=null;to.forEach(c=>{if(!c)return;const r=c.getBoundingClientRect();if(r.top<=y&&r.bottom>y)cur=c.id});
    if(cur!==last){last=cur;a.forEach(x=>x.setAttribute('aria-current',x.dataset.spy===cur));const on=a.find(x=>x.dataset.spy===cur),n=on&&on.parentElement;if(n&&n.scrollWidth>n.clientWidth)n.scrollTo({left:on.offsetLeft-20,behavior:smooth()})}
    if(boat&&!reduce.matches&&innerWidth>900){const r=boat.getBoundingClientRect();if(r.bottom>0&&r.top<innerHeight)boat.style.setProperty('--py',((r.top+r.height/2-innerHeight/2)*-.12).toFixed(1)+'px')}};
  addEventListener('scroll',()=>{raf=raf||requestAnimationFrame(spy)},{passive:true});addEventListener('resize',spy);spy();
  /* an address with #name opens that experience */
  const open=()=>{let id='';try{id=decodeURIComponent(location.hash.slice(1))}catch(e){}const el=id&&document.getElementById(id);if(!el)return;
    const go=(x,b)=>setTimeout(()=>x.scrollIntoView({behavior:'instant',block:b}),60);
    if(el.matches('[data-dest]')&&api.dest){api.dest(el);go(innerWidth>900?el.closest('.spread2'):el,innerWidth>900?'start':'center')}else if(el.matches('.hl2 li')&&api.high){api.high(el);setTimeout(()=>go(innerWidth>900?$('[data-panels]'):el,'center'),innerWidth>900?0:1200)}};
  addEventListener('hashchange',open);if(document.readyState==='complete')open();else addEventListener('load',open);
});
/*<xp*/
/*dn>*/
/* ---------- Dining: a row of cards that slides ---------- */
$$('[data-car]').forEach(c=>{if(c.dataset.rlOn)return;c.dataset.rlOn=1;const tr=$('.ctr',c),it=[...tr.children],pv=$('[data-cprev]',c),nx=$('[data-cnext]',c);if(it.length<2){$('.cbar',c).hidden=true;return}
  const step=()=>it[1].offsetLeft-it[0].offsetLeft,max=()=>tr.scrollWidth-tr.clientWidth;
  const sync=()=>{c.style.setProperty('--p',Math.min(1,(tr.scrollLeft+tr.clientWidth)/tr.scrollWidth));pv.disabled=tr.scrollLeft<4;nx.disabled=tr.scrollLeft>=max()-4};
  const go=d=>tr.scrollTo({left:Math.max(0,Math.min(max(),(Math.round(tr.scrollLeft/step())+d)*step())),behavior:reduce.matches?'auto':'smooth'});
  pv.addEventListener('click',()=>go(-1));nx.addEventListener('click',()=>go(1));
  tr.addEventListener('keydown',e=>{if(e.target===tr&&(e.key==='ArrowRight'||e.key==='ArrowLeft')){e.preventDefault();go(e.key==='ArrowRight'?1:-1)}});
  let sx=null,sl=0;tr.addEventListener('dragstart',e=>e.preventDefault());
  tr.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse'||e.button)return;sx=e.clientX;sl=tr.scrollLeft});
  addEventListener('pointermove',e=>{if(sx===null)return;if(Math.abs(e.clientX-sx)>5)tr.classList.add('drag');tr.scrollLeft=sl-(e.clientX-sx)});
  addEventListener('pointerup',()=>{if(sx===null)return;sx=null;setTimeout(()=>tr.classList.remove('drag'))});
  tr.addEventListener('scroll',sync,{passive:true});addEventListener('resize',sync);sync()});
/* full pictures in turn: they change by themselves while on screen, and rest under the pointer or keyboard focus */
part('[data-seasons]',s=>{const im=$$('.mask>img',s),dt=$$('[data-to]',s),HOLD=6000,fa=$$('[data-fa]',s);if(im.length<2){fa.forEach(b=>b.hidden=true);return}let n=0,t=0,seen=false,rest=false,x0=null;
  s.style.setProperty('--hold',HOLD+'ms');
  const wait=()=>{clearTimeout(t);s.classList.remove('play');if(!seen||rest||reduce.matches||document.hidden)return;void s.offsetWidth;s.classList.add('play');t=setTimeout(()=>to(n+1),HOLD)};
  const to=i=>{n=(i+im.length)%im.length;im.forEach((e,k)=>{e.classList.toggle('on',k===n);k===n?e.removeAttribute('aria-hidden'):e.setAttribute('aria-hidden','true')});dt.forEach((b,k)=>k===n?b.setAttribute('aria-current','true'):b.removeAttribute('aria-current'));wait()};
  dt.forEach((b,k)=>b.addEventListener('click',()=>to(k)));
  /* the arrow goes where the mouse is; reached with the keyboard it stands in the middle */
  fa.forEach(b=>{b.addEventListener('click',()=>to(n+ +b.dataset.fa));b.addEventListener('keydown',()=>{b.style.removeProperty('--fx');b.style.removeProperty('--fy')})});
  swipe(s,d=>to(n+d),'mw');
  s.addEventListener('pointermove',e=>{if(e.pointerType!=='touch')fa.forEach(b=>{const r=b.getBoundingClientRect();b.style.setProperty('--fx',e.clientX-r.left+'px');b.style.setProperty('--fy',e.clientY-r.top+'px')})},{passive:true});
  s.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();to(n+(e.key==='ArrowRight'?1:-1))}});
  const ctl=$$('.over,.bar',s),hold=v=>{if(rest!==v){rest=v;wait()}};
  ctl.forEach(c=>{c.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse')hold(true)});c.addEventListener('pointerleave',()=>{if(!$(':focus-visible',s))hold(false)})});
  s.addEventListener('focusin',e=>{if(e.target.matches(':focus-visible'))hold(true)});s.addEventListener('focusout',e=>{if(!s.contains(e.relatedTarget)&&!ctl.some(c=>c.matches(':hover')))hold(false)});
  s.addEventListener('touchstart',e=>{x0=e.touches[0].clientX},{passive:true});s.addEventListener('touchend',e=>{if(x0===null)return;const d=e.changedTouches[0].clientX-x0;x0=null;if(Math.abs(d)>50)to(n+(d<0?1:-1))},{passive:true});
  document.addEventListener('visibilitychange',wait);reduce.addEventListener('change',wait);
  new IntersectionObserver(es=>{const v=es[es.length-1].isIntersecting;if(v!==seen){seen=v;wait()}},{threshold:.35}).observe(s)});
/* ---------- table reservation panel ---------- */
const reserve=(tb,box,link,pre,what)=>{
  const slot=$('[data-tbslot]',tb),edit=document.body.classList.contains('elementor-editor-active');document.body.append(tb);if(edit)return;
  const form=box&&$('form',box),f=n=>form&&$('[name="form_fields['+pre+n+']"]',form);let from=null,sent=false;
  /* In-Room Dining has its own heading and asks for the room number */const wl=form&&$('.elementor-field-group-wish label',form),w0=wl&&wl.textContent,kind=()=>{const p=f(what),r=!!p&&p.value==='In-Room Dining';$$('[data-tbh]',tb).forEach(h=>h.hidden=(h.dataset.tbh==='room')!==r);if(wl)wl.textContent=r&&slot.dataset.wish||w0};
  if(form)form.addEventListener('change',kind);
  const iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const ready=()=>{const d=f('day'),n=new Date();if(!d)return;d.min=iso(n);if(!d.value||d.value<d.min){n.setDate(n.getDate()+1);d.value=iso(n)}
    /* the spa's opening hours, as written on its page */const o=pre&&$('.visit[data-from]'),t=f('time');if(o&&t){t.min=o.dataset.from;t.max=o.dataset.to}};
  const open=(b,name,key)=>{if(tb.open)return;const m=b&&b.closest('#menu');solo(tb);from=m?$$('.hd [data-open=menu]').find(x=>x.offsetWidth):b;
    /* moved on first use, once Elementor has set the form up */if(box&&!slot.contains(box))slot.append(box);
    if(sent){sent=false;$$('.elementor-message',form).forEach(x=>x.remove());tb.classList.remove('sent')}
    ready();const p=f(what),o=p&&[...p.options].find(o=>o.value===name);if(o)p.value=o.value;kind();
    tb.showModal();tb.scrollTop=0;$('[data-tbx]',tb).focus({preventScroll:true,focusVisible:key})};
  document.addEventListener('click',e=>{const b=e.target.closest('a[href="'+link+'"]');if(b){e.preventDefault();open(b,b.dataset.table||b.dataset.at,e.detail===0)}});
  tb.addEventListener('click',e=>{e.stopPropagation();if(e.target===tb||e.target.closest('[data-tbx]'))tb.close()});
  tb.addEventListener('close',()=>{if(from&&!$('dialog[open]'))from.focus({preventScroll:true,focusVisible:false})});
  /* Elementor refuses a phone number with spaces in it */if(form)form.addEventListener('submit',()=>{const t=f('phone');if(t)t.value=t.value.replace(/[^\d()#&+*=.-]/g,'')},true);
  if(window.jQuery)jQuery(document).on('submit_success',e=>{if(form!==e.target)return;sent=true;tb.classList.add('sent');setTimeout(()=>{ready();const m=$('.elementor-message',form);if(m)m.scrollIntoView({block:'center'})},80)});
  /* a link from another page: …/#treatment=Ancient Bamboo Massage */if(pre&&location.hash.split('=')[0]===link)open(null,decodeURIComponent(location.hash.split('=')[1]||''),false);
};
part('#table',tb=>reserve(tb,$('.rl-tbform:not(.rl-spform)'),'#table','','place'));
part('#treat',tb=>reserve(tb,$('.rl-spform'),'#treatment','sp_','treatment'));
/*<dn*/
/* figures of the Rooms page count up from 0 once, when they come into view; "40–320 m²" counts both numbers */
part('.figs',box=>{
  if(reduce.matches||!('IntersectionObserver' in window)||document.body.classList.contains('elementor-editor-active'))return;
  const RE=/\d[\d,]*(?:\.\d+)?/g,list=[];
  $$('b',box).forEach(b=>{const w=document.createTreeWalker(b,NodeFilter.SHOW_TEXT);while(w.nextNode()){const n=w.currentNode;if(/\d/.test(n.data))list.push([n,n.data])}});
  if(!list.length)return;
  const at=k=>list.forEach(([n,s])=>n.data=k===1?s:s.replace(RE,m=>{const d=(m.split('.')[1]||'').length,v=parseFloat(m.replace(/,/g,''))*k;return m.includes(',')?v.toLocaleString('en-US',{minimumFractionDigits:d,maximumFractionDigits:d}):v.toFixed(d)}));
  at(0);
  const o=new IntersectionObserver(es=>{if(!es.some(e=>e.isIntersecting))return;o.disconnect();
    setTimeout(()=>{const t0=performance.now(),D=2000;(function f(n){const p=Math.min(1,Math.max(0,(n-t0)/D));at(p<1?1-Math.pow(1-p,3):1);if(p<1)requestAnimationFrame(f)})(t0)},250)},{threshold:.4});
  o.observe(box);
});
/*sp>*/
/* ---------- spa page: The Rose of RatiLanna in parts, and the Spa Menu to read ---------- */
part('[data-show]',sh=>{
  const tb=$$('[role=tab]',sh),pn=$$('[role=tabpanel]',sh),pc=$$('.pics img',sh),box=$('.pics',sh);let i=0;if(!tb.length)return;
  pc.forEach(p=>p.loading='eager');
  const go=(n,focus)=>{i=(n+tb.length)%tb.length;tb.forEach((t,k)=>{t.setAttribute('aria-selected',k===i);t.tabIndex=k===i?0:-1});pn.forEach((p,k)=>p.classList.toggle('on',k===i));pc.forEach((p,k)=>{p.classList.toggle('on',k===i);k===i?p.removeAttribute('aria-hidden'):p.setAttribute('aria-hidden','true')});if(focus)tb[i].focus({preventScroll:true})};
  tb.forEach((t,k)=>{t.addEventListener('click',()=>go(k));t.addEventListener('keydown',e=>{const d={ArrowRight:i+1,ArrowDown:i+1,ArrowLeft:i-1,ArrowUp:i-1,Home:0,End:tb.length-1}[e.key];if(d===undefined)return;e.preventDefault();go(d,true)})});
  swipe(box,d=>go(clamp(i+d,0,tb.length-1)));go(0);
});
part('#spamenu',d=>{
  document.body.append(d);
  const view=$('.mview',d),pages=$$('.mpages img',d),out=$('output',d),less=$('[data-z="-1"]',d),more=$('[data-z="1"]',d),row=$('.mjump',d),jumps=$$('[data-pg]',d),STEP=[1,1.5,2,2.75];let z=0,from=null,raf=0;
  if(!pages.length)return;
  const zoom=n=>{const cx=(view.scrollLeft+view.clientWidth/2)/view.scrollWidth,cy=(view.scrollTop+view.clientHeight/2)/view.scrollHeight;
    z=clamp(n,0,STEP.length-1);d.style.setProperty('--z',STEP[z]);d.classList.toggle('big',z>0);out.textContent=Math.round(STEP[z]*100)+'%';less.disabled=!z;more.disabled=z===STEP.length-1;
    view.scrollTo(cx*view.scrollWidth-view.clientWidth/2,cy*view.scrollHeight-view.clientHeight/2)};
  const top=p=>pages[p-1].getBoundingClientRect().top-view.getBoundingClientRect().top+view.scrollTop;
  const to=p=>view.scrollTo({top:Math.max(0,top(clamp(p||1,1,pages.length))-12),behavior:'instant'});
  const mark=()=>{const y=view.scrollTop+view.clientHeight*.4;let c=null;jumps.forEach(j=>{if(top(+j.dataset.pg)<=y)c=j});jumps.forEach(j=>{if((j===c)===(j.getAttribute('aria-current')==='true'))return;j.setAttribute('aria-current',j===c);if(j===c)row.scrollTo({left:j.offsetLeft-row.offsetLeft-(row.clientWidth-j.offsetWidth)/2,behavior:smooth()})})};
  less.addEventListener('click',()=>zoom(z-1));more.addEventListener('click',()=>zoom(z+1));
  jumps.forEach(j=>j.addEventListener('click',()=>to(+j.dataset.pg)));
  view.addEventListener('scroll',()=>{raf=raf||requestAnimationFrame(()=>{raf=0;mark()})},{passive:true});
  /* the mouse can hold a page and move it, as a finger does */
  let x=null,y=0,l=0,t=0;view.addEventListener('dragstart',e=>e.preventDefault());
  view.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse'||e.button||e.offsetX>view.clientWidth)return;x=e.clientX;y=e.clientY;l=view.scrollLeft;t=view.scrollTop});
  addEventListener('pointermove',e=>{if(x===null)return;view.classList.add('hold');view.scrollLeft=l-(e.clientX-x);view.scrollTop=t-(e.clientY-y)});
  ['pointerup','pointercancel'].forEach(n=>addEventListener(n,()=>{x=null;view.classList.remove('hold')}));
  const open=(b,p)=>{if(d.open)return;solo(d);from=b;d.showModal();zoom(0);to(p);mark();view.focus({preventScroll:true,focusVisible:false})};
  document.addEventListener('click',e=>{const b=e.target.closest('a[href="#spamenu"]');if(b){e.preventDefault();open(b,+b.dataset.at)}});
  d.addEventListener('click',e=>{e.stopPropagation();if(e.target.closest('[data-smx]'))d.close()});
  d.addEventListener('close',()=>{if(from&&!$('dialog[open]'))from.focus({preventScroll:true,focusVisible:false})});
  const h=/^#spamenu(?:=(\d+))?$/.exec(location.hash);if(h&&!document.body.classList.contains('elementor-editor-active'))open(null,+h[1]);
});
/*<sp*/
part('#bk',bk=>{
  const slot=$('[data-bkslot]',bk),box=$('.rl-bkform');let from=null;
  /* the Why Book Direct block is the Member Privileges panel's own, so it is edited in one place */const why=$('#mp .mp-d');if(why)bk.append(why.cloneNode(true));
  document.body.append(bk);if(!box||document.body.classList.contains('elementor-editor-active'))return;
  api.book=(b,key)=>{if(bk.open)return;const m=b.closest('#menu');solo(bk);from=m?$$('.hd [data-open=menu]').find(x=>x.offsetWidth):b;
    /* moved on first use, once Elementor has set the form up */if(!slot.contains(box))slot.append(box);bk.showModal();bk.scrollTop=0;$('[data-bkx]',bk).focus({preventScroll:true,focusVisible:key})};
  bk.addEventListener('click',e=>{if(e.target===bk||e.target.closest('[data-bkx]'))bk.close()});
  bk.addEventListener('close',()=>{$$('.show',box).forEach(x=>x.classList.remove('show'));if(from&&!$('dialog[open]'))from.focus({preventScroll:true,focusVisible:false})});
});
part('#mp',mp=>{
document.body.append(mp);
/* the form is an Elementor form (WP Pro Member) kept beside this widget in the footer template; it is shown inside the panel */
  const slot=$('[data-mpslot]',mp),edit=document.body.classList.contains('elementor-editor-active'),box=$('.rl-mpform'),note=$('[role=status]',mp);let from=null,t=0;
  if(!box)slot.closest('.mp-f').hidden=true;
  const form=box&&!edit?$('form',box):null,need=form?$$('input[required]',form):[],jq=window.jQuery,tell=n=>jq&&jq(document).triggerHandler('elementor/popup/'+n,['rl-mp']);
  const good=i=>i.type==='checkbox'?i.checked:i.type==='email'?/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(i.value.trim()):!!i.value.trim();
  const says=i=>i.type==='checkbox'?'Please tick this box to continue.':i.type==='email'?'Please enter a valid email address.':'Please enter your name.';
  const mark=(i,ok)=>{const g=i.closest('.elementor-field-group');let e=$('.mp-e',g);if(!e){if(ok)return;e=document.createElement('p');e.className='mp-e';e.id='mp-e-'+i.id;e.textContent=says(i);g.append(e);i.setAttribute('aria-describedby',e.id)}ok?i.removeAttribute('aria-invalid'):i.setAttribute('aria-invalid','true');e.hidden=ok};
  if(form)form.noValidate=true;
  const fresh=()=>{note.textContent='';need.forEach(i=>mark(i,true));if(form)$$('.elementor-message',form).forEach(m=>m.remove());tell('hide')};
  document.addEventListener('click',e=>{const b=e.target.closest('[data-mp]');if(!b||mp.open)return;e.preventDefault();clearTimeout(t);
    /* chosen from the open menu: the menu closes first, and focus later returns to the header */
    const m=b.closest('#menu');if(m)$('[data-close]',m).click();
    from=m?$$('.hd .rl-mp').find(x=>x.offsetWidth):b;
    /* moved on first use, once Elementor has set the form up */if(form&&!slot.contains(box))slot.append(box);solo(mp);mp.showModal();mp.scrollTop=0;tell('show');$('[data-mpx]',mp).focus({preventScroll:true,focusVisible:e.detail===0})});
  /* the panel answers its own clicks, so no page script mistakes them for its own */
  mp.addEventListener('click',e=>{e.stopPropagation();const b=e.target.closest('button');
    if(e.target===mp||b&&b.matches('[data-mpx]'))return mp.close();
    if(b&&b.matches('[data-mpv]'))note.textContent='This page is in preparation.';
    /* the header's own Book Now is pressed: the booking bar on Home, the booking sheet elsewhere */
    if(b&&b.matches('[data-mpb]')){from=null;mp.close();$('.rl-r .btn.solid').click()}});
  mp.addEventListener('close',()=>{if(from&&!$('dialog[open]'))from.focus({preventScroll:true,focusVisible:false});t=setTimeout(fresh,700)});
  need.forEach(i=>i.addEventListener('input',()=>{if(i.hasAttribute('aria-invalid')&&good(i))mark(i,true)}));
  slot.addEventListener('submit',e=>{const bad=need.filter(i=>{const ok=good(i);mark(i,ok);return !ok});
    if(bad.length){e.preventDefault();e.stopImmediatePropagation();bad[0].focus()}},true);
  if(jq)jq(document).on('submit_success',e=>{if(slot.contains(e.target))setTimeout(()=>{const p=$('.wppm-panel',slot);if(p)p.scrollIntoView({block:'center',behavior:still.matches?'auto':'smooth'})},60)});
  /* a member's button reads View Member Code: the icon-only one on phones says so too */
  $$('.rl-mp[aria-label]').forEach(b=>new MutationObserver(()=>b.setAttribute('aria-label',b.textContent.trim())).observe(b,{childList:true,subtree:true,characterData:true}));
});
/* ---------- the drawn city map ---------- */
part('[data-citymap]',map=>{
  const root=map.closest('.wppmw-map'),pins=$$('.wppmw-map__pin',map),cnt=$('.wppmw-map__count',root);
  if(cnt)cnt.innerHTML=cnt.innerHTML.replace(/\/ (\d+)/,(m,n)=>'/ '+n.padStart(2,'0'));
  const now=$('.wppmw-map__count-now',root);
  const mark=()=>{const i=pins.findIndex(p=>p.getAttribute('aria-pressed')==='true'),id=pins[i]&&pins[i].dataset.id;$$('.lm',map).forEach(g=>g.classList.toggle('on',g.classList.contains('m-'+id)));if(now)now.textContent=String(i+1).padStart(2,'0')};
  const mo=new MutationObserver(mark);pins.forEach(p=>mo.observe(p,{attributes:true,attributeFilter:['aria-pressed']}));mark();
  const k=()=>map.style.setProperty('--k',(1200/(map.offsetWidth||1200)).toFixed(3));k();addEventListener('resize',k);
  const small=matchMedia('(max-width: 900px)');
  map.addEventListener('click',e=>{const p=e.target.closest('.wppmw-map__pin');if(!p||!small.matches)return;const r=$('.lx-side',root).getBoundingClientRect();if(r.bottom>innerHeight)scrollBy({top:r.bottom-innerHeight+20,behavior:smooth()})});
  const get=()=>fetch(RLS.city).then(r=>r.text()).then(t=>{
    map.insertAdjacentHTML('afterbegin',t);
    $$('svg .rt,svg .rc',map).forEach(r=>r.remove());$$(':scope>svg path,:scope>svg line,:scope>svg polyline',map).forEach(p=>{if(getComputedStyle(p).stroke==='rgb(126, 42, 34)')p.remove()});
    /* the drawn temples and markets can be chosen too */
    $$('.lm',map).forEach(g=>{const m=[...g.classList].find(x=>x.startsWith('m-')),p=m&&pins.find(q=>q.dataset.id===m.slice(2));if(!p)return;g.classList.add('lk');g.addEventListener('click',()=>p.click())});mark()});
  if('IntersectionObserver' in window){const o=new IntersectionObserver(es=>{if(es.some(e=>e.isIntersecting)){o.disconnect();get();$$('.lx-ph img',root).forEach(p=>p.loading='eager')}},{rootMargin:'1600px 0px'});o.observe(map)}else get();
});
}
parts();
const hero=$('.hero,.h2s'),hd=$('.hd');

/* ---------- reveal ---------- */
if(reduce.matches||!('IntersectionObserver' in window)) $$('.rv,.mask').forEach(e=>e.classList.add('in'));
else{const io=new IntersectionObserver(es=>es.forEach(en=>{if(en.isIntersecting){en.target.classList.add('in');io.unobserve(en.target)}}),{rootMargin:'0px 0px -10% 0px',threshold:.06});$$('.rv,.mask').forEach(e=>io.observe(e))}
/* ---------- signature motion: draw, carry, settle ---------- */
const flows=$$('[data-flow]'), draws=$$('[data-draw]');
/* keep line art at one CSS pixel, whatever size it is shown at */
function weigh(){$$('svg.ln').forEach(sv=>{const vb=sv.viewBox.baseVal,w=sv.getBoundingClientRect().width;if(vb&&w)sv.style.setProperty('--sw',(vb.width/w).toFixed(4))})}
weigh();addEventListener('resize',weigh);
function tick(){
  const vh=innerHeight, still=reduce.matches;
  flows.forEach(el=>{
    const r=el.getBoundingClientRect(); if(r.bottom<-vh*.5||r.top>vh*1.5) return;
    const p=clamp((vh-r.top)/(vh+r.height));                   // 0 as it enters at the bottom, 1 as it leaves at the top
    const d=still?1:clamp((p-.04)/parseFloat(el.dataset.span||.42));                        // drawn on along its contour
    const x=still?0:(p-.5)*parseFloat(el.dataset.dx||0);       // carried sideways, like the current
    const y=still?0:Math.sin(p*Math.PI*2)*parseFloat(el.dataset.dy||0)*.5; // a slow rise and settle
    const rot=still?0:(p-.5)*parseFloat(el.dataset.rot||0);
    el.style.setProperty('--d',d.toFixed(4));el.style.setProperty('--x',x.toFixed(1)+'px');el.style.setProperty('--y',y.toFixed(1)+'px');el.style.setProperty('--r',rot.toFixed(2)+'deg');
  });
  draws.forEach(el=>{const r=el.getBoundingClientRect();const p=still?1:clamp((vh*.95-r.top)/(vh*.6*parseFloat(el.dataset.range||1)));el.style.setProperty('--d',p.toFixed(4))});
  const hb=hero?hero.getBoundingClientRect().bottom:0,hd=$('[data-hd]'),mb=$('[data-mbook]');
  if(hd)hd.classList.toggle('solid',hb<90);
  if(mb)mb.classList.toggle('on',!!hero&&hb<0&&!!$('#book,.rl-bkform'));
}
let raf=0;addEventListener('scroll',()=>{if(!raf)raf=requestAnimationFrame(()=>{raf=0;tick()})},{passive:true});
addEventListener('resize',tick);reduce.addEventListener('change',tick);
tick();
if(hd){const end=$('.rl-end');
/* closing scene: one pinned view, read in screen heights of scroll (t).
   -1 to 0 the morning picture arrives | .3 to .85 the statement leaves | .4 to 1.9 evening rises over morning
   2.05 to 2.95 the panel rises to the middle | to 3.7 it stays there | then the scene lets go and the footer follows.
   .rl-end is 470% of a screen tall in nav-rooms.css: 1 screen + the 3.7 above. */
const c01=v=>Math.max(0,Math.min(1,v)),soft=v=>v*v*(3-2*v);
const stage=end&&$('.rl-st',end);let now=null,goal=0,last=0,raf=0,near=false;
const read=()=>{
  if(hero)hd.classList.toggle('rl-s',hero.getBoundingClientRect().bottom<(innerWidth>1023?170:110));
  if(!end)return;
  const top=end.getBoundingClientRect().top;
  /* while a page is still loading its content the scene would sit at the top: keep it unseen until then */
  end.style.visibility=top+scrollY<innerHeight*.9?'hidden':'';
  goal=Math.max(-1,Math.min(3.7,-top/(stage.offsetHeight||1)));
  if(!near&&top<innerHeight*3){near=true;$$('img',end).forEach(i=>i.loading='eager')}};
const draw=t=>{const set=(k,v)=>end.style.setProperty(k,v.toFixed(4));
  set('--in',c01(t+1));set('--say',soft(c01((t-.3)/.55)));const e=c01((t-.4)/1.5),u=c01((t-2.05)/.9);
  /* both movements start and settle gently, and keep the pace of the scroll in between */
  set('--eve',e*.45+soft(e)*.55);set('--up',u*.55+(1-(1-u)*(1-u))*.45)};
/* the scene eases after the scroll, forwards and backwards, so a wheel step never shows as a jump */
const frame=ms=>{raf=0;read();if(!end)return;
  const dt=Math.min(64,ms-last||16);last=ms;
  if(now===null||still.matches||Math.abs(goal-now)>1.6)now=goal;else now+=(goal-now)*(1-Math.exp(-dt/90));
  if(Math.abs(goal-now)<.0006)now=goal;
  draw(now);if(now!==goal)raf=requestAnimationFrame(frame);else last=0};
const soon=()=>{raf=raf||requestAnimationFrame(frame)};
addEventListener('scroll',soon,{passive:true});addEventListener('resize',soon);addEventListener('load',soon);read();now=goal;if(end)draw(now);
if(end&&window.ResizeObserver)new ResizeObserver(soon).observe(document.body);
/* reaching Book Now with the keyboard brings the panel into view */
if(end)$('.rl-pan',end).addEventListener('focusin',()=>{if(goal<2.95)scrollTo({top:scrollY+end.getBoundingClientRect().top+stage.offsetHeight*3.2,behavior:'instant'})});
}
/* Travelanium form: dates and guests written as in the design */
const hooks=()=>{const h=window.elementorFrontend&&elementorFrontend.hooks;if(!h)return;
  const pan=i=>{try{return i.$element.hasClass('rl-bkform')}catch(e){return false}},wd=d=>{d=new Date(d);return d.toLocaleDateString('en-GB',{weekday:'short'})+', '+String(d.getDate()).padStart(2,'0')+' '+d.toLocaleDateString('en-GB',{month:'short'})},ours=i=>{try{return i.$element?i.$element.hasClass('rl-book')||pan(i):!!$('.rl-book')}catch(e){return true}},f=d=>{d=new Date(d);return [d.getDate(),d.getMonth()+1].map(n=>String(n).padStart(2,'0')).join('/')+'/'+d.getFullYear()};
  h.addFilter('travelanium_elementor/new_reservation_form/default/dates_text',(t,d,i)=>pan(i)?`<span>${wd(d.start)}</span> \u2014 <span>${wd(d.end)}</span>`:ours(i)?`<span>${f(d.start)}</span><span>${f(d.end)}</span>`:t);
  h.addFilter('travelanium_elementor/new_reservation_form/default/capacity_text',(t,d,i)=>{if(!ours(i))return t;const a=+d.adult,c=+d.child,r=+d.room;const g=a+c;return r+(r===1?' room, ':' rooms, ')+g+(g===1?' guest':' guests')});
  if(elementorFrontend.isEditMode&&elementorFrontend.isEditMode())h.addAction('frontend/element_ready/global',()=>{parts();$$('.rv,.mask').forEach(e=>e.classList.add('in'))})};
if(window.elementorFrontend&&elementorFrontend.hooks)hooks();else addEventListener('elementor/frontend/init',hooks);
/* coming back to a page never shows its menu still open */
addEventListener('pageshow',e=>{if(!e.persisted)return;document.querySelectorAll('dialog[open]').forEach(d=>d.close());document.querySelectorAll('.ovl.on').forEach(o=>o.classList.remove('on'));document.documentElement.style.overflow=''});
})();

/* RatiLanna motion, shared by every page. Uses Lenis (MIT) for the weighted wheel scroll.
   Off entirely for visitors who ask for reduced motion; phones and tablets keep their own native scrolling. */
(()=>{
/* a page change that is interrupted simply skips its dissolve */
['pageswap','pagereveal'].forEach(n=>addEventListener(n,e=>{const v=e.viewTransition;if(v)[v.ready,v.finished,v.updateCallbackDone].forEach(q=>q&&q.catch(()=>{}))}));
const still=matchMedia('(prefers-reduced-motion: reduce)'),root=document.documentElement;
if(still.matches||!('IntersectionObserver' in window))return;
const $$=s=>[...document.querySelectorAll(s)];
root.classList.add('mo');

/* photographs fade in; blocks that already rise keep their own reveal */
$$('.mask').forEach(m=>{if(!m.matches('.rv,.frame')&&!m.closest('.rv')&&m.querySelectorAll(':scope>img').length===1)m.classList.add('fade')});

/* gallery pictures arrive in sequence */
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target)}}),{threshold:.12});
$$('.track').forEach(t=>{[...t.children].forEach((f,i)=>f.style.setProperty('--n',Math.min(i,3)));t.classList.add('seq');io.observe(t)});

/* opening picture: moves a little slower than the page (wide screens) */
const hero=document.querySelector('.hero,.h2s'),pics=hero?[...hero.querySelectorAll('.wppmw-gc__slide img,:scope>img')]:[],wide=matchMedia('(min-width: 768px)');
let raf=0,was='';
const drift=()=>{raf=0;const h=hero.offsetHeight,y=Math.min(Math.max(scrollY-hero.offsetTop,0),h),v=wide.matches?(y*.2).toFixed(1)+'px':'0px';if(v===was)return;was=v;pics.forEach(p=>p.style.translate='0 '+v)};
if(pics.length){addEventListener('scroll',()=>{raf=raf||requestAnimationFrame(drift)},{passive:true});addEventListener('resize',drift);drift()}

/* weighted wheel scroll, mouse and trackpad only */
if(window.Lenis&&matchMedia('(hover: hover) and (pointer: fine)').matches){
  const lenis=new Lenis({autoRaf:true,lerp:.11,smoothWheel:true,syncTouch:false,allowNestedScroll:true,
    prevent:n=>root.style.overflow==='hidden'||!!document.querySelector('dialog[open]')||(n.matches&&n.matches('dialog,.ovl,.lb')),
    virtualScroll:({deltaX,deltaY})=>Math.abs(deltaX)<Math.abs(deltaY)});
  still.addEventListener('change',()=>{if(still.matches)lenis.destroy()});
  addEventListener('pagehide',()=>lenis.stop());addEventListener('pageshow',()=>lenis.start());
  window.__lenis=lenis;
}
})();
