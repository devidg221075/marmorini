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
const header=one('header'),menu=one('#toggle'),groups=all('.nav-group');
// Un solo sottomenu aperto alla volta. Senza argomento li chiude tutti.
function subMenu(group){
 for(const g of groups){
  g.querySelector('.voci').hidden=g!==group;
  g.querySelector('.expand').setAttribute('aria-expanded',String(g===group));
 }
}
function openMenu(open){
 header.classList.toggle('open',open);
 menu.setAttribute('aria-expanded',String(open));
 menu.setAttribute('aria-label',open?'Chiudi menu':'Apri menu');
 if(!open) subMenu();
}
menu.onclick=()=>openMenu(!header.classList.contains('open'));
groups.forEach(g=>g.querySelector('.expand').onclick=()=>subMenu(g.querySelector('.voci').hidden?g:null));
document.addEventListener('click',e=>{
 if(e.target.closest('#toggle,.expand'))return;
 if(!e.target.closest('.nav-group'))subMenu();
 if(e.target.closest('a')||!header.contains(e.target))openMenu(false);
});
document.addEventListener('keydown',e=>{
 if(e.key!=='Escape')return;
 const open=groups.find(g=>!g.querySelector('.voci').hidden);
 if(open){subMenu();open.querySelector('.expand').focus()}
 else if(header.classList.contains('open')){openMenu(false);menu.focus()}
});
document.addEventListener('focusin',e=>{
 if(!header.contains(e.target))openMenu(false);
 else if(!e.target.closest('.nav-group'))subMenu();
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
