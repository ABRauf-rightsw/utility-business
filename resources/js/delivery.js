const form = document.querySelector('#delivery')
const search = form.querySelector('#delivery-search')
const items = form.querySelector('#delivery-results')
const cart = form.querySelector('#delivery-cart')
const status = form.querySelector('#delivery-status')
const previous = form.querySelector('#delivery-back')
const next = form.querySelector('#delivery-next')
const submit = form.querySelector('#post-receipt')
let page = 1
let pending, timer

function update() {
  const selected = new Set(Array.from(cart.children, row => row.dataset.id))
  form.querySelector('#delivery-empty').hidden = selected.size > 0
  submit.disabled = !selected.size
  for (const option of items.children) {
    option.disabled = selected.has(option.dataset.id) || selected.size >= 50
    option.lastElementChild.textContent = selected.has(option.dataset.id) ? 'Added' : '+'
  }
}
function add(product) {
  const row = document.createElement('div')
  row.className = 'delivery-row'
  row.dataset.id = product.id
  const label = document.createElement('label')
  label.textContent = product.name+' · '+product.sku+' · Received ('+product.unit+')'
  const input = document.createElement('input')
  Object.assign(input,{type:'number',name:'quantities['+product.id+']',min:'0.001',max:'999999999999.999',step:'0.001',required:true})
  label.append(input)
  const remove = document.createElement('button')
  Object.assign(remove,{type:'button',textContent:'Remove',className:'link'})
  row.append(label,remove)
  cart.append(row)
  update()
  input.focus()
}
items.onclick = event => {
  const button = event.target.closest('button')
  if (button && !button.disabled) add(button.dataset)
}
cart.onclick = event => {
  if (!event.target.closest('button')) return
  event.target.closest('.delivery-row').remove()
  update()
}
function render(item) {
  const option = document.createElement('button')
  Object.assign(option,{type:'button',className:'pick-item'})
  Object.assign(option.dataset,item)
  const text = document.createElement('span')
  const name = document.createElement('b')
  const code = document.createElement('small')
  name.textContent = item.name
  code.textContent = item.sku+' · '+item.balance
  text.append(name,code)
  option.append(text,document.createElement('span'))
  return option
}
function load(target) {
  clearTimeout(timer)
  pending?.abort()
  const signal = (pending = new AbortController()).signal
  previous.disabled = next.disabled = true
  items.replaceChildren()
  status.textContent = 'Searching…'
  timer = setTimeout(async()=>{
    try {
      const res = await fetch(location.pathname+'?'+new URLSearchParams({q:search.value,page:target}),{headers:{Accept:'application/json'},signal})
      if (!res.ok) throw Error()
      const result = await res.json()
      if (signal.aborted) return
      page = target
      items.replaceChildren(...result.items.map(render))
      status.textContent = result.items.length ? '' : 'No tracked products found.'
      previous.disabled = page === 1
      next.disabled = !result.more
      update()
    } catch {
      if (!signal.aborted) status.textContent = 'Search failed. Change your search to retry.'
    }
  },180)
}
previous.onclick = () => load(page-1)
next.onclick = () => load(page+1)
search.oninput = () => load(1)
search.onkeydown = event => { if(event.key==='Enter') event.preventDefault() }
form.onsubmit = () => {submit.disabled = true}
window.addEventListener('pageshow',update)
update()
