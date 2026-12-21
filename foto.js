const dots=document.querySelectorAll('.dots button')
dots.forEach((b,i)=>b.onclick=()=>{
 document.querySelector('.hero').classList.toggle('second',i===1)
 dots.forEach(x=>x.setAttribute('aria-pressed',String(b===x)))
})
