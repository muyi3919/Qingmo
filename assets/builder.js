(()=>{
 const form=document.getElementById('postForm'),frame=form.querySelector('iframe'),viewport=frame.parentElement,status=document.getElementById('previewStatus')
 let timer,serial=0,device=1152,controller
 function fit(){
    const scale=Math.min(1,viewport.clientWidth/device)
    frame.style.width=device+'px';frame.style.height=Math.round(viewport.clientHeight/scale)+'px'
    frame.style.transform='scale('+scale+')'
    frame.style.left=Math.max(0,(viewport.clientWidth-device*scale)/2)+'px'
 }
 new ResizeObserver(fit).observe(viewport)
 form.querySelectorAll('[data-width]').forEach(btn=>btn.onclick=()=>{
    device=parseInt(btn.dataset.width)==100?1152:Number(btn.dataset.width)
    form.querySelectorAll('[data-width]').forEach(el=>el.classList.toggle('chosen',el===btn));fit()
 })
 form.querySelector('[data-width]').click()
 function schedule(){
    clearTimeout(timer);controller?.abort()
    const id=++serial
    status.textContent='更新预览…'
    timer=setTimeout(async()=>{
       const data=new FormData(form);data.set('preview','1')
       controller=new AbortController()
       try{
         const r=await fetch(form.action,{method:'POST',body:data,signal:controller.signal})
         const html=await r.text()
         if(!r.ok||!html.includes('<base href="../">'))throw Error()
         if(id!==serial)return
         const doc=new DOMParser().parseFromString(html,'text/html')
         doc.querySelectorAll('script,iframe,object,embed,meta[http-equiv]').forEach(n=>n.remove())
         doc.querySelectorAll('a').forEach(n=>n.removeAttribute('href'))
         doc.querySelectorAll('img').forEach(n=>n.loading='eager')
         doc.querySelector('base').href=new URL('../',location.href).href
         frame.srcdoc='<!doctype html>'+doc.documentElement.outerHTML
         status.textContent='预览 · 未发布'
       }catch(err){if(id===serial)status.textContent='请检查区块或刷新页面'}
    },260)
 }
 form.addEventListener('input',schedule)
 form.addEventListener('change',schedule)
 form.querySelector('#layout').addEventListener('change',schedule)
 form.addEventListener('click',e=>{if(e.target.closest('#resetLayout,#layout button'))schedule()})
 schedule()
})()
