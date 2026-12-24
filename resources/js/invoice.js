const lines = document.querySelector('#invoice-lines')
const initial = Array.from(document.querySelector('#initial-items').content.children, el=>el.dataset)
const template = lines.firstElementChild.cloneNode(true)
const estimate = document.querySelector('#estimate')
const add = document.querySelector('#add-line')
const scaled = (s,n) => {
  const [whole,decimal=''] = s.split('.')
  return BigInt(whole + decimal.padEnd(n,'0'))
}
function update() {
  let sum = 0n
  Array.from(lines.children).forEach((line,i)=>{
    for (const el of line.querySelectorAll('[data-field]')) el.name='items['+i+']['+el.dataset.field+']'
    line.querySelector('.remove-line').hidden = lines.children.length===1
    const price=line.querySelector('[data-field=price]').value
    const qty=line.querySelector('[data-field=quantity]').value
    if (/^\d{1,9}(\.\d{1,2})?$/.test(price) && /^\d{1,6}(\.\d{1,3})?$/.test(qty)) {
      sum += (scaled(price,2)*scaled(qty,3)+500n)/1000n
    }
  })
  estimate.textContent=estimate.dataset.currency+' '+(sum/100n).toLocaleString('en-US')+'.'+String(sum%100n).padStart(2,'0')
  add.disabled=lines.children.length>=50
}

let serial=0
function bind(line) {
  const field = key=>line.querySelector('[data-field='+key+']')
  const input=field('description'), id=field('product_id'), price=field('price')
  const list=line.querySelector('.matches'), unit=line.querySelector('.unit')
  list.id='options-'+(++serial)
  input.setAttribute('aria-controls', list.id)
  let timer, request, active=-1
  function close() {
    clearTimeout(timer)
    request?.abort()
    list.hidden=true
    input.setAttribute('aria-expanded','false')
    input.removeAttribute('aria-activedescendant')
    active=-1
  }
  function option(label, action) {
    const row=document.createElement('button')
    row.type='button'
    row.tabIndex=-1
    row.id=list.id+'-'+list.children.length
    row.setAttribute('role','option')
    row.textContent=label
    row.onmousedown=e=>e.preventDefault()
    row.onclick=action
    list.append(row)
  }
  function render(items,more,page) {
    list.replaceChildren()
    active=-1
    for (const item of items) {
      option([item.name,item.sku,item.balance].join(' · '),()=>{
        id.value=item.id
        input.value=item.name
        unit.textContent='('+item.unit+')'
        price.value=item.price
        close()
        update()
      })
    }
    if (more) option('More results →',()=>search(page+1))
    if (lines.dataset.custom==='1' && input.value.trim() && !id.value) option('Use typed name · '+input.value,close)
    if (!list.children.length) list.textContent=lines.dataset.custom==='1'?'Type a name to create an item':'No matching catalog products'
    input.setAttribute('aria-expanded','true')
    list.hidden=false
  }
  function search(page=1) {
    close()
    if (!input.value && page===1) return render(initial,lines.dataset.more==='1',1)
    const signal=(request=new AbortController()).signal
    timer=setTimeout(async()=>{
      try {
        const response=await fetch(location.pathname+'?'+new URLSearchParams({q:input.value,page}),{headers:{Accept:'application/json'},signal})
        if (!response.ok) throw Error()
        const data=await response.json()
        if (!signal.aborted) render(data.results,data.more,page)
      } catch {
        if (!signal.aborted) {
          list.textContent='Search unavailable. Click to retry.'
          list.hidden=false
        }
      }
    },150)
  }
  input.onfocus=input.onclick=()=>search()
  input.oninput=()=>{
    if(id.value) price.value=''
    id.value=''
    unit.textContent=''
    search()
  }
  input.onblur=close
  input.onkeydown=e=>{
    if (e.key==='Escape') return close()
    if (e.key==='Enter') {
      e.preventDefault()
      if (active>=0) list.children[active]?.click()
      else close()
    }
    if (!['ArrowUp','ArrowDown'].includes(e.key)) return
    e.preventDefault()
    if (list.hidden) search()
    if (!list.children.length) return
    active=(active+(e.key==='ArrowDown'?1:-1)+list.children.length)%list.children.length
    for (const option of list.children) option.setAttribute('aria-selected',String(option===list.children[active]))
    input.setAttribute('aria-activedescendant',list.children[active].id)
    list.children[active].scrollIntoView({block:'nearest'})
  }
  line.querySelector('.remove-line').onclick=()=>{close();line.remove();update()}
}
add.onclick=()=>{
  const row=template.cloneNode(true)
  for(const el of row.querySelectorAll('input')) el.value=el.dataset.field==='quantity'?'1':''
  lines.append(row)
  bind(row)
  update()
  row.querySelector('.lookup').focus()
}
for(const row of lines.children) bind(row)
lines.addEventListener('input',update)
update()
