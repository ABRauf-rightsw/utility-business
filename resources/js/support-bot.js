// Support assistant. Loaded on demand from app.js. All text is inserted with textContent.
const STORE = 'support-chat'
const root = document.querySelector('[data-support-bot]')
const launcher = root.querySelector('[data-bot-open]')
const panel = root.querySelector('#support-panel')
const dot = root.querySelector('.bot-dot')
const token = document.querySelector('meta[name=csrf-token]')?.content ?? ''
let config = null
let state = load()
let busy = false
let els = {}

function load() {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORE))
    if (saved && Array.isArray(saved.messages)) return saved
  } catch {}
  return {messages: []}
}

function save() {
  state.messages = state.messages.slice(-40)
  try { sessionStorage.setItem(STORE, JSON.stringify(state)) } catch {}
}

function el(tag, props = {}, children = []) {
  const node = document.createElement(tag)
  for (const [key, value] of Object.entries(props)) {
    if (key === 'text') node.textContent = value
    else if (key === 'class') node.className = value
    else if (key.startsWith('on')) node.addEventListener(key.slice(2), value)
    else if (value !== false && value != null) node.setAttribute(key, value === true ? '' : value)
  }
  for (const child of [].concat(children)) if (child) node.append(child)
  return node
}

const icon = name => el('i', {'data-lucide': name, 'aria-hidden': 'true'})
const clock = time => new Date(time).toLocaleTimeString([], {hour: 'numeric', minute: '2-digit'})

function build() {
  const name = config.name
  els.log = el('div', {class: 'bot-log', role: 'log', 'aria-live': 'polite', 'aria-relevant': 'additions', tabindex: '0', 'aria-label': 'Conversation'})
  els.input = el('input', {type: 'text', name: 'q', maxlength: '300', autocomplete: 'off', placeholder: 'Type your question…', 'aria-label': 'Your question', enterkeyhint: 'send'})
  els.send = el('button', {type: 'submit', class: 'bot-send', 'aria-label': 'Send question'}, icon('send'))
  els.form = el('form', {class: 'bot-form', onsubmit: event => { event.preventDefault(); ask({q: els.input.value}) }}, [els.input, els.send])
  panel.replaceChildren(
    el('header', {class: 'bot-head'}, [
      el('span', {class: 'bot-avatar', 'aria-hidden': 'true'}, icon('life-buoy')),
      el('div', {class: 'bot-title'}, [el('b', {text: name}), el('span', {text: 'Answers from our Help Center'})]),
      el('button', {type: 'button', class: 'bot-tool', 'aria-label': 'Start a new conversation', title: 'New conversation', onclick: reset}, icon('rotate-ccw')),
      el('button', {type: 'button', class: 'bot-tool', 'aria-label': 'Minimize chat', title: 'Minimize', onclick: () => close(false)}, icon('minus')),
      el('button', {type: 'button', class: 'bot-tool', 'aria-label': 'Close chat and clear conversation', title: 'Close', onclick: () => close(true)}, icon('x')),
    ]),
    els.log,
    el('footer', {class: 'bot-foot'}, [
      els.form,
      el('div', {class: 'bot-links'}, [
        el('a', {class: 'bot-wa', href: config.whatsapp, target: '_blank', rel: 'noopener nofollow'}, [icon('message-circle'), el('span', {text: 'WhatsApp support'})]),
        el('a', {href: config.help}, [icon('book-open'), el('span', {text: 'Help Center'})]),
      ]),
      el('p', {class: 'bot-note', text: 'Please do not share passwords, payment details or customer records here.'}),
    ]),
  )
}

function chips(items, label = 'Suggested questions') {
  if (!items?.length) return null
  return el('div', {class: 'bot-chips', role: 'group', 'aria-label': label}, items.map(item => el('button', {
    type: 'button',
    class: 'bot-chip',
    text: item.title,
    onclick: () => item.topic ? topic(item.topic) : item.browse ? browse() : ask({id: item.id}, item.title),
  })))
}

function whatsappButton(href) {
  return el('a', {class: 'btn bot-wa-btn', href, target: '_blank', rel: 'noopener nofollow'}, [icon('message-circle'), el('span', {text: 'Chat on WhatsApp'})])
}

function render(message) {
  const mine = message.from === 'user'
  const bubble = el('div', {class: 'bot-bubble'})
  if (message.title) bubble.append(el('b', {class: 'bot-answer-title', text: message.title}))
  bubble.append(el('p', {text: message.text}))
  if (message.url) bubble.append(el('a', {class: 'bot-more', href: message.url}, [el('span', {text: 'Read the full guide'}), icon('arrow-right')]))
  if (message.whatsapp) bubble.append(whatsappButton(message.whatsapp))
  const row = el('div', {class: 'bot-msg ' + (mine ? 'from-user' : 'from-bot')}, [
    el('span', {class: 'sr-only', text: mine ? 'You said:' : config.name + ' said:'}),
    bubble,
    el('time', {datetime: new Date(message.time).toISOString(), text: clock(message.time)}),
  ])
  els.log.append(row)
  if (message.related?.length) els.log.append(el('div', {class: 'bot-related'}, [el('span', {text: message.answered === false ? 'You could also try:' : 'Related questions'}), chips(message.related, 'Related questions')]))
  if (message.chips?.length) els.log.append(chips(message.chips))
}

function renderAll() {
  els.log.replaceChildren()
  for (const message of state.messages) render(message)
  scroll()
}

function scroll() {
  requestAnimationFrame(() => { els.log.scrollTop = els.log.scrollHeight })
}

function push(message) {
  // Chips belong to the latest message only.
  for (const old of state.messages) delete old.chips
  els.log.querySelectorAll(':scope > .bot-chips').forEach(node => node.remove())
  message.time = Date.now()
  state.messages.push(message)
  save()
  render(message)
  scroll()
}

function welcome() {
  const suggested = config.suggested.map(({id, title}) => ({id, title}))
  push({from: 'bot', text: config.welcome, chips: [...suggested, {title: 'Browse all topics', browse: true}]})
}

function browse() {
  push({from: 'user', text: 'Browse all topics'})
  push({from: 'bot', text: 'Choose a topic to see common questions.', chips: config.topics.map(t => ({title: t.name, topic: t.name}))})
}

function topic(name) {
  const found = config.topics.find(t => t.name === name)
  if (!found) return
  push({from: 'user', text: name})
  push({from: 'bot', text: 'Here are common questions about ' + name.toLowerCase() + '.', chips: [...found.questions, {title: 'Back to all topics', browse: true}]})
}

function typing(show) {
  els.typing?.remove()
  els.typing = null
  if (!show) return
  els.typing = el('div', {class: 'bot-msg from-bot bot-typing', 'aria-label': config.name + ' is typing'}, el('div', {class: 'bot-bubble'}, [el('i'), el('i'), el('i')]))
  els.log.append(els.typing)
  scroll()
}

async function ask(body, label) {
  const text = (label ?? body.q ?? '').trim()
  if (busy || !text) return
  busy = true
  els.send.disabled = true
  els.input.value = ''
  push({from: 'user', text})
  typing(true)
  const started = performance.now()
  let reply
  try {
    const response = await fetch('/support/ask', {
      method: 'POST',
      headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest'},
      credentials: 'same-origin',
      body: JSON.stringify(body.id ? {id: body.id} : {q: text}),
    })
    const data = await response.json().catch(() => null)
    if (response.ok && data) {
      reply = data.answered
        ? {from: 'bot', title: data.title, text: data.answer, url: data.url, related: data.related}
        : {from: 'bot', text: data.answer, whatsapp: data.whatsapp, related: data.related, answered: false}
    } else if (response.status === 429) {
      reply = {from: 'bot', text: 'You are sending questions quickly. Please wait a minute and try again, or contact our support team on WhatsApp.', whatsapp: config.whatsapp}
    } else if (response.status === 419) {
      reply = {from: 'bot', text: 'This page has been open for a while. Refresh the page and ask again.'}
    } else if (response.status === 422) {
      reply = {from: 'bot', text: 'Please keep your question under 300 characters.'}
    } else {
      throw new Error('Request failed')
    }
  } catch {
    reply = {from: 'bot', text: 'The assistant could not connect. Check your internet connection, or contact our support team on WhatsApp.', whatsapp: config.whatsapp}
  }
  // A short pause keeps the typing indicator readable.
  await new Promise(resolve => setTimeout(resolve, Math.max(0, 450 - (performance.now() - started))))
  typing(false)
  push(reply)
  busy = false
  els.send.disabled = false
  if (document.activeElement !== els.input && !matchMedia('(pointer: coarse)').matches) els.input.focus({preventScroll: true})
}

function reset() {
  state = {messages: []}
  save()
  els.log.replaceChildren()
  welcome()
  els.input.focus()
}

function close(clear) {
  panel.hidden = true
  root.classList.remove('is-open')
  launcher.setAttribute('aria-expanded', 'false')
  if (clear) {
    state = {messages: []}
    try { sessionStorage.removeItem(STORE) } catch {}
    els.log.replaceChildren()
  }
  dot.hidden = clear || !state.messages.length
  launcher.focus()
}

async function loadConfig() {
  const response = await fetch('/support/bot', {headers: {Accept: 'application/json'}, credentials: 'same-origin'})
  if (!response.ok) throw new Error('Unavailable')
  return response.json()
}

export async function open() {
  if (!config) {
    launcher.classList.add('is-loading')
    try {
      config = await loadConfig()
    } catch {
      launcher.classList.remove('is-loading')
      window.location.href = '/help'
      return
    }
    launcher.classList.remove('is-loading')
    build()
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !panel.hidden) close(false)
    })
  }
  panel.hidden = false
  root.classList.add('is-open')
  launcher.setAttribute('aria-expanded', 'true')
  dot.hidden = true
  if (!state.messages.length) welcome()
  else if (!els.log.childElementCount) renderAll()
  scroll()
  if (!matchMedia('(pointer: coarse)').matches) els.input.focus({preventScroll: true})
}

export function toggle() {
  if (panel.hidden) open()
  else close(false)
}
