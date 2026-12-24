// Lightweight motion engine for the public site. No dependencies.
// Everything animates transform/opacity through CSS variables, scroll work is batched
// into one requestAnimationFrame, and observers detach once they are no longer needed.
const root = document.documentElement
const reduce = matchMedia('(prefers-reduced-motion: reduce)')
const finePointer = matchMedia('(hover: hover) and (pointer: fine)')
const connection = navigator.connection || {}
const lite = connection.saveData || (navigator.hardwareConcurrency || 8) <= 4 || (navigator.deviceMemory || 8) <= 4
if (lite) root.classList.add('lite')
root.classList.add('motion-ready')

/* ---------- Header state ---------- */
const header = document.querySelector('[data-header]')
const darkSections = new Set()
if (header) {
  const darkObserver = new IntersectionObserver(entries => {
    for (const entry of entries) entry.isIntersecting ? darkSections.add(entry.target) : darkSections.delete(entry.target)
    header.classList.toggle('is-dark', darkSections.size > 0)
  }, {rootMargin: '-36px 0px -94% 0px'})
  document.querySelectorAll('[data-dark]').forEach(section => darkObserver.observe(section))
}

/* ---------- Reveal on scroll ---------- */
document.querySelectorAll('[data-stagger]').forEach(group => {
  Array.from(group.querySelectorAll(':scope > [data-reveal]')).forEach((item, index) => item.style.setProperty('--d', index))
})
const counters = new WeakSet()
const revealer = new IntersectionObserver(entries => {
  for (const entry of entries) {
    if (!entry.isIntersecting) continue
    entry.target.classList.add('in')
    entry.target.querySelectorAll('[data-count-to]').forEach(count)
    revealer.unobserve(entry.target)
  }
}, {rootMargin: '0px 0px -8% 0px', threshold: .08})
document.querySelectorAll('[data-reveal]').forEach(node => revealer.observe(node))

/* ---------- Animated numbers ---------- */
function count(node) {
  if (counters.has(node)) return
  counters.add(node)
  const from = Number(node.dataset.countFrom || 0)
  const to = Number(node.dataset.countTo)
  const decimals = Number(node.dataset.decimals || 0)
  const format = value => value.toLocaleString('en-US', {minimumFractionDigits: decimals, maximumFractionDigits: decimals})
  if (reduce.matches) { node.textContent = format(to); return }
  const start = performance.now() + Number(node.dataset.delay || 0)
  const duration = 1400
  const tick = now => {
    const t = Math.min(1, Math.max(0, (now - start) / duration))
    const eased = 1 - Math.pow(1 - t, 4)
    node.textContent = format(from + (to - from) * eased)
    if (t < 1) requestAnimationFrame(tick)
  }
  requestAnimationFrame(tick)
}
const standalone = new IntersectionObserver(entries => {
  for (const entry of entries) if (entry.isIntersecting) { count(entry.target); standalone.unobserve(entry.target) }
}, {threshold: .5})
document.querySelectorAll('[data-count-to]').forEach(node => { if (!node.closest('[data-reveal]')) standalone.observe(node) })

/* ---------- Scroll-linked variables ---------- */
const tracked = new Set()
const scrollers = document.querySelectorAll('[data-scroll], [data-scroll-in]')
const visibility = new IntersectionObserver(entries => {
  for (const entry of entries) entry.isIntersecting ? tracked.add(entry.target) : tracked.delete(entry.target)
  schedule()
}, {rootMargin: '10% 0px'})
scrollers.forEach(node => visibility.observe(node))
const progress = document.querySelector('[data-read-progress]')
const article = document.querySelector('[data-read-body]')

let queued = false
function schedule() {
  if (queued) return
  queued = true
  requestAnimationFrame(update)
}
function update() {
  queued = false
  const vh = innerHeight
  header?.classList.toggle('scrolled', scrollY > 16)
  if (reduce.matches) return
  for (const node of tracked) {
    const rect = node.getBoundingClientRect()
    if (node.hasAttribute('data-scroll')) {
      // 0 while the section top sits at the viewport top, 1 once it has scrolled out.
      node.style.setProperty('--p', Math.min(1, Math.max(0, -rect.top / Math.max(1, rect.height))).toFixed(3))
    } else {
      // 1 below the fold, easing to 0 as the element settles into view.
      node.style.setProperty('--p-in', Math.min(1, Math.max(0, (rect.top - vh * .2) / (vh * .7))).toFixed(3))
    }
  }
  if (progress && article) {
    const rect = article.getBoundingClientRect()
    progress.style.setProperty('--read', Math.min(1, Math.max(0, (vh - rect.top) / (rect.height + vh * .2))).toFixed(3))
  }
}
addEventListener('scroll', schedule, {passive: true})
addEventListener('resize', schedule, {passive: true})
update()

/* ---------- Hero: pointer parallax + pause when off-screen ---------- */
const hero = document.querySelector('.hero')
const scene = hero?.querySelector('.scene')
if (hero) {
  new IntersectionObserver(([entry]) => hero.classList.toggle('offscreen', !entry.isIntersecting)).observe(hero)
}
if (hero && scene && finePointer.matches && !lite && !reduce.matches) {
  let frame = 0, px = 0, py = 0
  hero.addEventListener('pointermove', event => {
    const rect = hero.getBoundingClientRect()
    px = (event.clientX - rect.left) / rect.width
    py = (event.clientY - rect.top) / rect.height
    if (frame) return
    frame = requestAnimationFrame(() => {
      frame = 0
      scene.style.setProperty('--rx', ((px - .5) * 14).toFixed(2) + 'deg')
      scene.style.setProperty('--ry', ((.5 - py) * 10).toFixed(2) + 'deg')
      hero.style.setProperty('--mx', (px * 100).toFixed(1) + '%')
      hero.style.setProperty('--my', (py * 100).toFixed(1) + '%')
    })
  })
  hero.addEventListener('pointerleave', () => {
    scene.style.setProperty('--rx', '0deg')
    scene.style.setProperty('--ry', '0deg')
  })
}

/* ---------- Card tilt ---------- */
if (finePointer.matches && !lite && !reduce.matches) {
  document.querySelectorAll('[data-tilt]').forEach(card => {
    let frame = 0
    card.addEventListener('pointermove', event => {
      if (frame) return
      frame = requestAnimationFrame(() => {
        frame = 0
        const rect = card.getBoundingClientRect()
        const x = (event.clientX - rect.left) / rect.width - .5
        const y = (event.clientY - rect.top) / rect.height - .5
        card.style.setProperty('--tx', (x * 7).toFixed(2) + 'deg')
        card.style.setProperty('--ty', (-y * 7).toFixed(2) + 'deg')
      })
    })
    card.addEventListener('pointerleave', () => {
      card.style.setProperty('--tx', '0deg')
      card.style.setProperty('--ty', '0deg')
    })
  })
}

/* ---------- Scroll story ---------- */
const story = document.querySelector('[data-story]')
if (story) {
  const steps = Array.from(story.querySelectorAll('.story-step'))
  const screens = Array.from(story.querySelectorAll('.story-screen'))
  const activate = index => {
    steps.forEach((step, i) => step.classList.toggle('active', i === index))
    screens.forEach((screen, i) => {
      screen.classList.toggle('active', i === index)
      screen.classList.toggle('past', i < index)
      if (i === index) screen.querySelectorAll('[data-count-to]').forEach(count)
    })
  }
  activate(0)
  const observer = new IntersectionObserver(entries => {
    for (const entry of entries) if (entry.isIntersecting) activate(steps.indexOf(entry.target))
  }, {rootMargin: '-45% 0px -45% 0px'})
  steps.forEach(step => observer.observe(step))
}
