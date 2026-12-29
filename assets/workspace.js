(()=>{
 const dialog=document.querySelector('#jump'),q=dialog.querySelector('input'),results=dialog.querySelector('div')
 const actions=[...document.querySelectorAll('.admin-menu a')].map(a=>[a.textContent.trim(),a.getAttribute('href')])
 document.querySelectorAll('.setting-section summary').forEach((node,i)=>node.closest('.setting-section').id='option-'+i)
 actions.push(['评论邮件通知','index.php?page=settings#option-1'],['邮件发送方式 SMTP','index.php?page=settings#option-4'],['自定义页脚','index.php?page=settings#option-2'],['网站标题 · 描述 · 邮件 SMTP','index.php?page=settings'],['模板与名片 · 首页区块','index.php?page=folio&tab=home'])
 function reveal(){
   if(location.search.includes('page=settings')){
     const section=document.getElementById(location.hash.slice(1))
     if(section?.matches('.setting-section')){section.open=true;section.scrollIntoView()}
   }
 }
 window.addEventListener('hashchange',reveal);reveal()
 let loaded=false,pos=0
 function render(){
    const word=q.value.toLowerCase().trim()
    results.replaceChildren();pos=0
    for(const [name,url] of actions.filter(([name])=>name.toLowerCase().includes(word))){
       const a=document.createElement('a');a.href=url;a.textContent=name;results.append(a)
    }
    if(!results.childElementCount)results.textContent='没有匹配的结果'
    highlight()
 }
 function highlight(){Array.from(results.children).forEach((a,i)=>a.classList.toggle('chosen',i===pos));results.children[pos]?.scrollIntoView({block:'nearest'})}
 async function open(){
    if(dialog.open){dialog.close();return}
    dialog.showModal();q.value='';render();q.focus()
    if(!loaded)try{
       const r=await fetch('quick.php');const posts=await r.json()
       actions.push(...posts);loaded=true;render()
    }catch{dialog.querySelector('small').textContent='文章加载失败，当前仅搜索功能'}
 }
 q.oninput=render
 q.onkeydown=e=>{
   const count=results.childElementCount
   if(!count)return
   if(['ArrowUp','ArrowDown'].includes(e.key)){e.preventDefault();pos=(pos+count+(e.key==='ArrowUp'?-1:1))%count;highlight()}
   if(e.key==='Enter'){e.preventDefault();results.children[pos]?.click()}
 }
 document.querySelector('#openJump').onclick=open
 dialog.querySelector('button').onclick=()=>dialog.close()
 const editor=document.querySelector('#qmEditor'),button=document.querySelector('#focusMode')
 function exit(){
    document.body.classList.remove('writing')
    if(button)button.textContent='专注写作'
    if(document.fullscreenElement)document.exitFullscreen().catch(()=>{})
 }
 async function focus(){
    if(document.body.classList.contains('writing')){exit();return}
    document.body.classList.add('writing')
    button.textContent='退出专注 · Esc'
    try{await document.documentElement.requestFullscreen?.()}catch{}
    editor.querySelector('#mdArea:not([style*="display: none"]),#richArea:not([style*="display: none"]),#sourceArea:not([style*="display: none"])')?.focus()
 }
 if(button)button.onclick=focus
 document.addEventListener('fullscreenchange',()=>{if(!document.fullscreenElement)exit()})
 document.addEventListener('keydown',e=>{
    if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();open()}
    if(e.key==='Escape'&&!dialog.open&&button)exit()
 })
})()
