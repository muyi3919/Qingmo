(()=>{
 const form=document.querySelector('#menuEditor'),root=document.querySelector('#menuTree')
 let drag
 function entry(item={},nested=false){
    const row=document.createElement('div')
    row.className='menu-node'
    row.innerHTML='<div class="nav-entry"><span draggable="true" title="拖动排序">⠿</span><input required aria-label="名称" placeholder="名称"><input required list="destinations" aria-label="地址" placeholder="选择或输入网址"><button type="button" title="上移">↑</button><button type="button" title="下移">↓</button><button type="button" title="删除">×</button></div><div class="subentries"></div>'
    const [label,url]=row.querySelectorAll('input'),[up,down,del]=row.querySelectorAll('button')
    const kids=row.lastChild
    label.value=item.label||'';url.value=item.url||''
    url.onchange=()=>{if(!label.value)label.value=Array.from(document.querySelector('#destinations').options).find(o=>o.value===url.value)?.label||''}
    up.onclick=()=>row.previousElementSibling?.before(row)
    down.onclick=()=>row.nextElementSibling?.after(row)
    del.onclick=()=>{const parent=row.parentElement;row.remove();parent.dispatchEvent(new Event('refresh'))}
    row.querySelector('span').ondragstart=e=>{drag=row;e.dataTransfer.setData('text/plain','move')}
    row.ondragend=()=>drag=null
    row.ondragover=e=>{
      if(!drag||drag===row||drag.parentElement!==row.parentElement)return
      e.preventDefault();e.stopPropagation()
      if(e.clientY<row.getBoundingClientRect().top+row.offsetHeight/2)row.before(drag);else row.after(drag)
    }
    if(!nested){
      const plus=document.createElement('button')
      plus.type='button';plus.textContent='＋ 子项'
      row.firstChild.append(plus)
      function refresh(){url.hidden=url.disabled=!!kids.children.length}
      kids.addEventListener('refresh',refresh)
      for(const child of item.children||[])kids.append(entry(child,true))
      plus.onclick=()=>{kids.append(entry({},true));refresh();kids.lastChild.querySelector('input').focus()}
      refresh()
    }
    row.read=()=>({label:label.value,url:url.value,children:Array.from(kids.children,n=>n.read())})
    return row
 }
 for(const item of JSON.parse(form.elements.tree.value))root.append(entry(item))
 document.getElementById('addEntry').onclick=()=>root.append(entry())
 form.onsubmit=e=>{if(e.submitter?.name!=='reset')form.elements.tree.value=JSON.stringify(Array.from(root.children,n=>n.read()))}
 form.querySelector('.save').disabled=false
})()
