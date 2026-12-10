(() => {
 const KEY='mathlearn_theme';
 const saved=localStorage.getItem(KEY);
 const initial=saved==='dark'?'dark':'light';
 document.documentElement.setAttribute('data-theme',initial);
 function icon(theme){ return theme==='dark'?'☀':'☾'; }
 function label(theme){ return theme==='dark'?'Mode terang':'Mode gelap'; }
 function makeToggle(){
   if(document.querySelector('.ml-theme-toggle')) return;
   const btn=document.createElement('button');
   btn.type='button';btn.className='ml-theme-toggle';btn.setAttribute('aria-label',label(initial));btn.title=label(initial);btn.textContent=icon(initial);
   const targets=['.topbar-user','.topbar-right','.top-actions'];
   let host=null;
   for(const selector of targets){host=document.querySelector(selector);if(host)break;}
   if(host){host.insertBefore(btn,host.firstChild);}
   else {
     const header=document.querySelector('header');
     if(header){btn.style.marginInlineStart='auto';header.appendChild(btn);}
     else {btn.style.position='fixed';btn.style.top='14px';btn.style.right='16px';btn.style.zIndex='1000';document.body.appendChild(btn);}
   }
   btn.addEventListener('click',()=>{
     const next=document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark';
     document.documentElement.setAttribute('data-theme',next);
     localStorage.setItem(KEY,next);
     btn.textContent=icon(next);btn.title=label(next);btn.setAttribute('aria-label',label(next));
   });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',makeToggle);else makeToggle();
})();