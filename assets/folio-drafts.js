function folioDrafts(form,choices,sync,restore){
    const message=document.getElementById('workStatus'), picker=document.getElementById('workList')
    const offline=document.getElementById('offlineWork'),version=form.elements.draft_version
    const fields=['title','slug','summary','category_id','tags']
    const prefix='qingmo.work.'+form.dataset.draftKey+'.'
    const slot=prefix+Date.now()+'-'+Math.random().toString(36).slice(2)
    const workId=form.elements.work_id.value
    if(workId.startsWith('new') && !new URL(location.href).searchParams.has('work_id')){
        const url=new URL(location.href)
        url.searchParams.set('work_id',workId)
        history.replaceState(history.state,'',url)
    }
    const hidden=document.createElement('input')
    hidden.type='hidden';hidden.name='local_slot';hidden.value=slot.slice(prefix.length);form.append(hidden)
    let dirty=false,busy=false,timer,generation=0,stored=false,recovered=null
    function read(){
        sync()
        const d={time:Date.now(),format:form.elements.editor_format.value,text:form.elements.content.value,
            base:form.elements.base_version.value,previous:version.value}
        fields.forEach(k=>d[k]=form.elements[k].value)
        return d
    }
    function forget(k){
        try{localStorage.removeItem(k)}catch{}
    }
    function persist(){
        try{localStorage.setItem(slot,JSON.stringify(read()));stored=true}
        catch{stored=false;message.textContent='浏览器存储不可用，请勿关闭页面'}
    }
    function edited(){
        dirty=true;generation++;clearTimeout(timer);persist()
        if(stored)message.textContent=navigator.onLine?'已在此浏览器暂存':'离线 · 草稿已在本机暂存'
        timer=setTimeout(()=>{if(dirty&&navigator.onLine)save()},2500)
    }
    function use(d){
        fields.forEach(k=>form.elements[k].value=d[k]??'')
        restore(d)
        document.querySelector('.versions').open=false
        dirty=true;generation++;clearTimeout(timer);persist()
        message.textContent='已载入编辑器，请核对后存草稿或发布'
    }
    function showLocal(){
        offline.replaceChildren()
        try{
            const local=[]
            for(let i=0;i<localStorage.length;i++){
                const k=localStorage.key(i)
                if(!k?.startsWith(prefix)||k===slot)continue
                try{const d=JSON.parse(localStorage.getItem(k));if(typeof d.text==='string')local.push([k,d])}catch{}
            }
            for(const [k,d] of local.sort((a,b)=>b[1].time-a[1].time)){
                const row=document.createElement('div')
                const conflict=d.base!==form.elements.base_version.value||d.previous!==version.value
                row.textContent='本机草稿 · '+new Date(d.time).toLocaleString()+' · '+(d.title||'无标题').slice(0,26)+(conflict?'（服务器版本已变）':'')
                for(const label of ['恢复到编辑器','丢弃']){
                    const button=document.createElement('button')
                    button.type='button';button.textContent=label
                    button.onclick=()=>{
                        if(label==='丢弃'){
                            if(confirm('仅删除这份浏览器草稿？')){forget(k);showLocal()}
                        }else if(confirm('替换当前编辑区？不会直接修改公开文章。')){
                            use(d);if(stored){forget(k);showLocal()}recovered=k
                        }
                    }
                    row.append(button)
                }
                offline.append(row)
            }
        }catch{}
        offline.hidden=!offline.childElementCount
    }
    showLocal()
    document.getElementById('loadWork').onclick=()=>{
        if(picker.value!==''&&confirm('用此版本替换编辑器中的内容？不会直接发布。'))use(choices[picker.value])
    }
    const list=document.querySelector('.versions > div')
    function updateRow(d){
        if(!workId.startsWith('new')&&workId!=='0')return
        let button=list.querySelector('[data-delete-work="'+workId+'"]')
        if(!button){
            const row=document.createElement('p'),a=document.createElement('a')
            button=document.createElement('button')
            button.type='button';button.dataset.deleteWork=workId;button.textContent='删除草稿'
            a.href=location.href
            row.append(a,' ',button);list.prepend(row)
        }
        button.dataset.version=version.value
        button.parentElement.querySelector('a').textContent=(d.title||'未命名草稿')+' · 刚刚'
    }
    list.addEventListener('click',async event=>{
        const button=event.target.closest('[data-delete-work]')
        if(!button||busy)return
        const key=button.dataset.deleteWork,current=key===workId
        if(current&&dirty){message.textContent='请先保存当前更改，再删除草稿';return}
        const title=button.parentElement.querySelector('a').textContent
        if(!confirm('永久删除工作草稿「'+title+'」？此操作无法撤销。'))return
        const body=new FormData()
        body.set('csrf_token',form.elements.csrf_token.value)
        body.set('delete_work',key);body.set('delete_version',button.dataset.version)
        const seq=generation
        busy=true;button.disabled=true
        try{
            const response=await fetch('index.php?page=post-edit',{method:'POST',body})
            if(response.status===409)throw Error('草稿已更新或已删除，请刷新后核对')
            if(!response.ok||!(await response.json()).deleted)throw Error('删除失败，请检查登录状态')
            button.parentElement.remove()
            if(current){
                if(seq===generation){location.replace('index.php?page=post-edit');return}
                // Keep edits made while the deletion request was in flight.
                version.value=''
                delete choices.current
                picker.querySelector('[value=current]')?.remove()
                persist()
            }
            message.textContent='工作草稿已删除'
        }catch(err){button.disabled=false;message.textContent=err.message}
        finally{busy=false;if(dirty)timer=setTimeout(save,2500)}
    })
    async function save(){
        if(busy)return
        clearTimeout(timer);persist()
        if(!navigator.onLine){message.textContent=stored?'离线 · 已暂存，联网后重试':'无法暂存，请勿关闭';return}
        busy=true
        const seq=generation,d=read(),data=new FormData(form)
        data.set('save_work','1')
        message.textContent='正在保存…'
        const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000)
        try{
            const res=await fetch(location.href,{method:'POST',body:data,signal:controller.signal})
            if(res.status===409)throw Error('其他窗口已更新，保留本机副本，请刷新核对')
            if(!res.ok||!res.headers.get('content-type')?.includes('application/json'))throw Error('未能同步，请检查登录或网络')
            const json=await res.json()
            if(!json.version)throw Error('同步未确认')
            version.value=json.version;choices.current=d;updateRow(d)
            if(!picker.querySelector('[value=current]'))picker.add(new Option('最新工作草稿','current'))
            picker.value='current';picker.selectedOptions[0].textContent='最新工作草稿'
            if(seq===generation){
                dirty=false;forget(slot)
                if(recovered){forget(recovered);recovered=null;showLocal()}
                message.textContent='工作草稿已保存 '+new Date().toLocaleTimeString()
            }else{persist();timer=setTimeout(save,1200)}
        }catch(err){
            message.textContent=err.message+(stored?' · 本机已暂存':' · 请勿关闭')
            dirty=true
        }finally{clearTimeout(timeout);busy=false}
    }
    form.addEventListener('input',e=>{if(e.target!==picker&&e.target.name!=='status')edited()})
    window.addEventListener('online',()=>{if(dirty&&!recovered)save()})
    document.getElementById('saveWork').onclick=save
    form.addEventListener('submit',e=>{
        if(busy||!navigator.onLine){
            e.preventDefault();persist()
            message.textContent=busy?'正在同步，请稍后再提交':stored?'离线 · 已本机暂存，联网后再发布':'离线且暂存失败，请勿关闭'
            return
        }
        clearTimeout(timer);dirty=false
    })
    window.addEventListener('beforeunload',e=>{if((dirty||busy)&&!stored){e.preventDefault();e.returnValue=''}})
}
