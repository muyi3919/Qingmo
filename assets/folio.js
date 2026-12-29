(()=>{
 const form=document.querySelector('.studio form')
 let dragging
 function arrows(row){
   if(row.parentElement?.classList.contains('media-grid'))return
   row.draggable=true
   row.ondragstart=e=>{dragging=row;e.dataTransfer.setData('text/plain','sort');row.classList.add('dragging')}
   row.ondragend=()=>{dragging=null;row.classList.remove('dragging')}
   row.ondragover=e=>{
     if(!dragging||dragging===row||dragging.parentElement!==row.parentElement)return
     e.preventDefault()
     const box=row.getBoundingClientRect()
     if(e.clientY>box.top+box.height/2)row.after(dragging)
     else row.before(dragging)
     row.parentElement.dispatchEvent(new Event('change'))
   }

   for(const up of [true,false]){
     const b=document.createElement('button')
     b.type='button';b.textContent=up?'↑':'↓';b.title=up?'上移':'下移'
     b.onclick=()=>{const sibling=up?row.previousElementSibling:row.nextElementSibling
       if(sibling)up?sibling.before(row):sibling.after(row)}
     row.append(b)
   }
 }
 form.querySelectorAll('.line').forEach(arrows)
 const grid=form.querySelector('.tpl-grid')
 if(grid){
   const list=form.querySelector('#layout'),status=form.querySelector('#combination')
   const choices=[...grid.querySelectorAll('[data-preset]')],plans=JSON.parse(grid.dataset.combos)
   const flag=document.createElement('input')
   flag.type='hidden';flag.name='enhanced';flag.value='1';form.append(flag)
   function describe(){
     const labels=JSON.parse(list.dataset.labels)
     status.textContent=[...list.querySelectorAll(':checked')].map(i=>labels[i.value]).join(' › ')||'请选择区块'
   }
   list.addEventListener('change',describe)
   list.addEventListener('click',e=>{if(e.target.matches('button'))describe()})
   describe()
   function restore(btn){
     const modes=choices.filter(i=>i.checked).map(i=>i.value)
     if(!modes.length){btn.checked=true;status.textContent='请至少保留一套模板';return}
     list.querySelectorAll('input').forEach(i=>i.checked=false)
     for(const k of [...plans[modes.join('+')]].reverse()){
       const i=list.querySelector('[value="'+k+'"]')
       i.checked=true;list.prepend(i.closest('.line'))
     }
     describe()
   }
   choices.forEach(btn=>btn.onchange=()=>restore(btn))
   document.getElementById('resetLayout').onclick=()=>restore(choices[0])
   document.getElementById('classicHome').onclick=()=>{
     form.elements.design.value='default'
     choices.forEach(i=>i.checked=i.value==='博客')
     restore(choices[0])
     form.elements.design.dispatchEvent(new Event('change',{bubbles:true}))
   }
 }
 const upload=form.querySelector('#upload')
 if(!upload)return
 const find=form.querySelector('#findMedia')
 find.addEventListener('input',()=>{
   for(const row of form.querySelectorAll('#choices .line'))
     row.hidden=!row.dataset.path.toLowerCase().includes(find.value.toLowerCase().trim())
 })
 upload.onchange=async()=>{
   const notice=form.querySelector('output'),save=form.querySelector('.save')
   if(save)save.disabled=true
   try{
     for(const file of upload.files){
       notice.textContent='上传中 '+file.name
       const d=new FormData()
       d.append('image',file);d.append('csrf_token',form.elements.csrf_token.value)
       const res=await (await fetch('upload.php',{method:'POST',body:d})).json()
       if(!res.ok)throw Error(res.error)
       const row=document.createElement('div')
       row.className='line'
       row.innerHTML='<label><input type="checkbox" name="images[]" checked><img width="64" alt=""></label><a target="_blank">原图 ↗</a>'
       row.querySelector('input').value=res.media_id
       row.querySelector('a').href=row.querySelector('img').src='../'+res.path
       if(!save)row.querySelector('input').remove()
       row.dataset.path=res.path
       form.querySelector('#choices').append(row);arrows(row)
       find.value='';find.dispatchEvent(new Event('input'))
     }
     notice.textContent='上传完成';if(!save)location.reload()
   }catch(e){notice.textContent=e.message}finally{if(save)save.disabled=false;upload.value=''}
 }
})()
