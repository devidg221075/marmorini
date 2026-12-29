'use strict';
// Nell’archivio estratto, apri il documento locale anziché l’elenco dei file.
if(location.protocol==='file:'){
 document.querySelectorAll('a[href]').forEach(a=>{
  const link=new URL(a.href);
  if(link.protocol==='file:' && link.pathname.endsWith('/')){
   link.pathname+='index.html';
   a.href=link.href;
  }
 });
}
const one=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
const header=one('header'),menu=one('#toggle'),expand=one('.expand'),voci=one('#voci');
function subMenu(open){
 voci.hidden=!open;
 expand.setAttribute('aria-expanded',String(open));
}
function openMenu(open){
 header.classList.toggle('open',open);
 menu.setAttribute('aria-expanded',String(open));
 menu.setAttribute('aria-label',open?'Chiudi menu':'Apri menu');
 if(!open) subMenu(false);
}
menu.onclick=()=>openMenu(!header.classList.contains('open'));
expand.onclick=()=>subMenu(voci.hidden);
document.addEventListener('click',e=>{
 if(e.target.closest('#toggle,.expand'))return;
 if(!e.target.closest('.nav-group'))subMenu(false);
 if(e.target.closest('a')||!header.contains(e.target))openMenu(false);
});
document.addEventListener('keydown',e=>{
 if(e.key!=='Escape')return;
 if(!voci.hidden){subMenu(false);expand.focus()}
 else if(header.classList.contains('open')){openMenu(false);menu.focus()}
});
document.addEventListener('focusin',e=>{
 if(!header.contains(e.target))openMenu(false);
 else if(!e.target.closest('.nav-group'))subMenu(false);
});
const mq=matchMedia('(max-width:920px)');
mq.addEventListener('change',()=>openMenu(false));
function scrollState(){header.classList.toggle('solid',scrollY>25)}
window.addEventListener('pageshow',()=>{openMenu(false);scrollState()});
window.addEventListener('scroll',scrollState,{passive:true});
scrollState();
if('IntersectionObserver' in window&&!matchMedia('(prefers-reduced-motion: reduce)').matches){
 const io=new IntersectionObserver(entries=>{
   for(const e of entries)if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}
 },{threshold:.02});
 all('.reveal').forEach(el=>io.observe(el));
}
const indice=one('.policy details');
if(indice){
 indice.open=innerWidth>920;
 indice.addEventListener('click',e=>{if(e.target.closest('a')&&innerWidth<=920)indice.open=false});
}
const avviso=one('#avviso');
if(avviso){
 const key='fm-avviso',v=avviso.dataset.v;
 let seen=null;
 try{seen=localStorage.getItem(key)}catch{}
 avviso.hidden=seen===v;
 avviso.querySelector('button').onclick=()=>{
  try{localStorage.setItem(key,v)}catch{}
  avviso.hidden=true;
 };
}
