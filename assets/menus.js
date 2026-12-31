(()=>{
 const menus=document.querySelectorAll('.qm-drop,.qm-sidegroup')
 for(const m of menus){
   m.addEventListener('toggle',()=>{
     if(!m.open)return
     for(const other of menus)if(other!==m)other.open=false
     if(!m.matches('.qm-drop'))return
     const panel=m.querySelector('div')
     panel.style.left='0px'
     const box=panel.getBoundingClientRect()
     panel.style.left=Math.max(8-box.left,Math.min(0,innerWidth-box.right-10))+'px'
   })
   m.addEventListener('keydown',e=>{
     if(e.key==='Escape'){m.open=false;m.querySelector('summary').focus()}
   })
 }
 function dismiss(e){
   for(const m of menus)if(m.matches('.qm-drop')&&!m.contains(e.target))m.open=false
 }
 document.addEventListener('click',dismiss)
 document.addEventListener('focusin',dismiss)
})()
;(()=>{
 const btn=document.getElementById('menuScope')
 if(btn){
   function show(all){
     document.querySelector('.admin-menu').classList.toggle('compact',!all)
     btn.textContent=all?'只看常用':'全部功能'
     btn.setAttribute('aria-pressed',String(all))
   }
   const key='qm-scope:'+location.pathname
   try{show(sessionStorage.getItem(key)==='all')}catch{show(false)}
   btn.onclick=()=>{
     const all=btn.getAttribute('aria-pressed')!=='true'
     show(all)
     try{sessionStorage.setItem(key,all?'all':'common')}catch{}
   }
 }
 document.querySelectorAll('.setting-section input').forEach(input=>input.addEventListener('invalid',()=>input.closest('details').open=true))
})()
