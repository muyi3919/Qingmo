(()=>{
 const steps=[...document.querySelectorAll('[data-step]')],next=document.querySelector('#next'),back=document.querySelector('#previous'),submit=document.querySelector('button[type=submit]'),head=document.querySelector('#setupSteps')
 let step=0
 function show(i){
    step=i;steps.forEach((el,k)=>el.hidden=k!==i)
    head.hidden=false;head.textContent=(i+1)+' / 3　'+steps[i].dataset.step
    next.hidden=i===2;submit.hidden=!next.hidden;back.hidden=i===0
    steps[i].querySelector('input,select')?.focus()
 }
 function advance(){
    const confirm=document.querySelector('#confirm')
    confirm.setCustomValidity(confirm.value===document.querySelector('#password').value?'':'两次密码不一致')
    for(const input of steps[step].querySelectorAll('input'))if(!input.reportValidity())return
    if(step<2)show(step+1)
 }
 next.onclick=advance;back.onclick=()=>show(step-1)
 document.querySelector('form').onkeydown=e=>{if(e.key==='Enter'&&step<2&&e.target.tagName==='INPUT'){e.preventDefault();advance()}}
 show(0)
})()
