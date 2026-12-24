import './digital.js'
import Alpine from '@alpinejs/csp'
import {createIcons} from 'lucide'
import * as icons from './icons.js'

const root = document.documentElement
const $ = (selector, scope = document) => scope.querySelector(selector)
const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector))

createIcons({icons})
// Render icons inside markup inserted later (catalog refreshes, pickers, pagers).
new MutationObserver(records => {
  const scopes = new Set()
  for (const record of records) for (const node of record.addedNodes) {
    if (node.nodeType !== 1 || node.namespaceURI !== 'http://www.w3.org/1999/xhtml') continue
    if (node.matches('i[data-lucide]')) scopes.add(node.parentElement)
    else if (node.querySelector('i[data-lucide]')) scopes.add(node)
  }
  for (const scope of scopes) if (scope?.isConnected) createIcons({icons, root: scope})
}).observe(document.body, {childList: true, subtree: true})

/* ---------- Theme ---------- */
for (const button of $$('[data-theme-toggle]')) {
  button.addEventListener('click', () => {
    const dark = root.classList.toggle('dark')
    localStorage.setItem('palette', dark ? 'dark' : 'light')
  })
}

/* ---------- Navigation: public sheet and panel drawer ---------- */
const toggle = $('#toggle')
const menu = $('#menu')
const desk = document.body.classList.contains('desk')
const openClass = desk ? 'menu-open' : 'nav-open'
function setMenu(open) {
  if (!toggle || !menu) return
  root.classList.toggle(openClass, open)
  menu.classList.toggle('open', open)
  toggle.setAttribute('aria-expanded', String(open))
  if (open) menu.querySelector('a')?.focus({preventScroll: true})
}
toggle?.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'))
$('.side-scrim')?.addEventListener('click', () => setMenu(false))
menu?.addEventListener('click', event => {
  if (event.target.closest('a') && toggle?.getAttribute('aria-expanded') === 'true') setMenu(false)
})
const wide = matchMedia('(min-width: 1024px)')
wide.addEventListener('change', () => setMenu(false))

/* Collapsible sidebar rail (desktop) */
const collapse = $('#collapse')
function syncRail() {
  const collapsed = root.getAttribute('data-sidebar') === 'collapsed'
  root.classList.toggle('tip-on', collapsed && wide.matches)
  collapse?.setAttribute('aria-pressed', String(collapsed))
  collapse?.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar')
}
collapse?.addEventListener('click', () => {
  const collapsed = root.getAttribute('data-sidebar') !== 'collapsed'
  if (collapsed) root.setAttribute('data-sidebar', 'collapsed')
  else root.removeAttribute('data-sidebar')
  localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'expanded')
  syncRail()
})
wide.addEventListener('change', syncRail)
syncRail()

/* Active sidebar item: the longest matching path wins */
const sideLinks = $$('.side-nav a').filter(link => !link.hash)
let best = null
for (const link of sideLinks) {
  const path = link.pathname.replace(/\/$/, '') || '/'
  const here = location.pathname.replace(/\/$/, '') || '/'
  if ((here === path || here.startsWith(path + '/')) && (!best || path.length > best.pathname.length)) best = link
}
best?.setAttribute('aria-current', 'page')

/* ---------- Dropdowns ---------- */
function closeDropdowns(except) {
  for (const button of $$('[data-dropdown][aria-expanded=true]')) {
    if (button === except) continue
    button.setAttribute('aria-expanded', 'false')
    document.getElementById(button.getAttribute('aria-controls')).hidden = true
  }
}
for (const button of $$('[data-dropdown]')) {
  const panel = document.getElementById(button.getAttribute('aria-controls'))
  button.addEventListener('click', event => {
    event.stopPropagation()
    const open = button.getAttribute('aria-expanded') !== 'true'
    closeDropdowns(button)
    button.setAttribute('aria-expanded', String(open))
    panel.hidden = !open
    if (open) panel.querySelector('a,button')?.focus()
  })
  panel.addEventListener('keydown', event => {
    if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return
    event.preventDefault()
    const items = $$('a,button', panel)
    const index = items.indexOf(document.activeElement)
    items[(index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus()
  })
}
document.addEventListener('click', event => {
  if (!event.target.closest('.menu-pop')) closeDropdowns()
})
document.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return
  const open = $('[data-dropdown][aria-expanded=true]')
  if (open) { closeDropdowns(); open.focus() }
  if (toggle?.getAttribute('aria-expanded') === 'true') { setMenu(false); toggle.focus() }
})

/* ---------- Toasts ---------- */
for (const toast of $$('.toast')) {
  const dismiss = () => {
    toast.classList.add('leaving')
    toast.addEventListener('animationend', () => toast.remove(), {once: true})
  }
  toast.querySelector('[data-dismiss]')?.addEventListener('click', dismiss)
  if (toast.dataset.autohide) {
    let timer = setTimeout(dismiss, 6500)
    toast.addEventListener('mouseenter', () => clearTimeout(timer))
    toast.addEventListener('mouseleave', () => { timer = setTimeout(dismiss, 3000) })
  }
}

/* ---------- Forms ---------- */
for (const button of $$('[data-password-toggle]')) {
  const input = button.parentElement.querySelector('input')
  button.addEventListener('click', () => {
    const show = input.type === 'password'
    input.type = show ? 'text' : 'password'
    button.setAttribute('aria-pressed', String(show))
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password')
    button.querySelector('.when-hidden').toggleAttribute('hidden', show)
    button.querySelector('.when-shown').toggleAttribute('hidden', !show)
  })
}
// Busy indicator for full-page submissions only; scripted submissions call preventDefault first.
document.addEventListener('submit', event => {
  if (event.defaultPrevented || event.target.method === 'get') return
  const button = event.submitter
  if (button?.classList.contains('btn')) button.setAttribute('data-busy', '')
})
window.addEventListener('pageshow', () => $$('[data-busy]').forEach(button => button.removeAttribute('data-busy')))

/* ---------- Sales forecast (public example, Alpine CSP build) ---------- */
Alpine.data('forecast', () => ({
  price: 850, orders: 48, weekend: 90, weekly: true,
  get monthly() { return !this.weekly },
  week() { this.weekly = true },
  month() { this.weekly = false },
  get total() {
    const price = Number(this.price)
    const valid = Number.isSafeInteger(price) && price >= 1 && price <= 1000000
    const factor = valid ? price * (this.weekly ? 1 : 4) : 0
    let sum = 0
    const chart = document.querySelector('.bars')
    const room = Math.max(60, (chart?.clientHeight || 220) - 64)
    document.querySelectorAll('.bars div').forEach((node, i) => {
      const count = Number(i < 5 ? this.orders : this.weekend)
      const amount = count * factor
      sum += amount
      node.querySelector('span').style.height = (valid ? Math.round(count / 120 * room) : 0) + 'px'
      node.querySelector('output').textContent = amount.toLocaleString('en-US')
    })
    return valid ? 'PKR ' + sum.toLocaleString('en-US') : 'Enter a whole amount from 1 to 1,000,000'
  }
}))
Alpine.start()

/* ---------- Catalog field example ---------- */
const example = $('#example')
example?.addEventListener('change', () => {
  const labels = example.value.split('|')
  $$('#examples b').forEach((node, index) => { node.textContent = labels[index] })
  $$('#examples > div').forEach(node => { node.style.animation = 'none'; void node.offsetWidth; node.style.animation = '' })
  $$('[data-example-table]').forEach((table, index) => { table.hidden = index !== example.selectedIndex })
})

/* ---------- Industry directory search ---------- */
const find = $('#find')
if (find) {
  const list = $$('.industry')
  let page = 0
  const nav = document.createElement('div')
  nav.className = 'pager-row'
  nav.innerHTML = '<button type="button" class="btn soft"><i data-lucide="arrow-left"></i>Previous</button><span aria-live="polite"></span><button type="button" class="btn soft">Next<i data-lucide="arrow-right"></i></button>'
  list[0]?.parentElement.after(nav)
  const [previous, label, next] = nav.children
  const filter = () => {
    const query = find.value.trim().toLowerCase()
    const matches = list.filter(item => item.textContent.toLowerCase().includes(query))
    list.forEach(item => { item.hidden = true })
    matches.slice(page * 24, page * 24 + 24).forEach(item => { item.hidden = false })
    nav.hidden = matches.length <= 24
    previous.disabled = page === 0
    next.disabled = (page + 1) * 24 >= matches.length
    label.textContent = 'Page ' + (page + 1) + ' of ' + Math.max(1, Math.ceil(matches.length / 24))
    $('#empty').hidden = list.some(item => !item.hidden)
  }
  previous.onclick = () => { page--; filter(); find.focus() }
  next.onclick = () => { page++; filter(); find.focus() }
  find.addEventListener('input', () => { page = 0; filter() })
  filter()
}

/* ---------- Printing and page modules ---------- */
$('#print-invoice')?.addEventListener('click', () => window.print())
if ($('#invoice-form')) import('./invoice.js')
if ($('#item-modal')) import('./catalog.js')
if ($('#delivery')) import('./delivery.js')
if (document.body.hasAttribute('data-motion')) import('./motion.js')

/* ---------- Search result preview in the SEO editor ---------- */
const serp = $('[data-serp]')
if (serp) {
  const limits = {title: 60, description: 160}
  const update = () => {
    for (const field of $$('[data-serp-source]', serp)) {
      const key = field.dataset.serpSource
      const value = field.value.trim() || field.dataset.default
      $(key === 'title' ? '[data-serp-title]' : '[data-serp-description]', serp).textContent = value + (field.dataset.suffix ?? '')
      const hint = $(`[data-count-for="${key}"]`, serp)
      hint.textContent = `${value.length} / ${limits[key]}`
      hint.classList.toggle('over', value.length > limits[key])
    }
  }
  serp.addEventListener('input', update)
  update()
}

/* ---------- Support assistant (loaded on first use) ---------- */
const supportBot = $('[data-support-bot]')
if (supportBot) {
  const launch = $('[data-bot-open]', supportBot)
  const loadBot = () => import('./support-bot.js')
  launch.addEventListener('pointerenter', loadBot, {once: true})
  launch.addEventListener('click', () => loadBot().then(bot => bot.toggle()))
  for (const button of $$('[data-open-assistant]')) button.addEventListener('click', () => loadBot().then(bot => bot.open()))
  try { if (JSON.parse(sessionStorage.getItem('support-chat'))?.messages?.length) $('.bot-dot', supportBot).hidden = false } catch {}
}

const calculator = $('#stock-calculator')
if (calculator) {
  const output = calculator.querySelector('output')
  const milli = value => {
    const [whole, part = ''] = value.split('.')
    return BigInt(whole + part.padEnd(3, '0'))
  }
  calculator.addEventListener('input', () => {
    const values = $$('input', calculator).map(input => input.value)
    if (!values.every(v => /^\d{1,12}(\.\d{1,3})?$/.test(v))) {
      output.textContent = 'Enter two non-negative weights with up to three decimal places.'
      return
    }
    const remaining = milli(values[0]) - milli(values[1])
    const fraction = String(remaining % 1000n).padStart(3, '0').replace(/0+$/, '')
    output.textContent = remaining < 0n ? 'Not enough stock for this sale.' : String(remaining / 1000n) + (fraction ? '.' + fraction : '') + ' kg remaining'
  })
}
