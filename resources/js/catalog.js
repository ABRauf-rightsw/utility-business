const editor = document.querySelector('#item-modal')
const fields = document.querySelector('#field-modal')
const removal = document.querySelector('#delete-modal')
const list = editor.dataset.list
const onEdit = location.pathname.endsWith('/edit')

function show(target) {
  if (!target.open) target.showModal()
}
if (editor.querySelector('form') && (editor.hasAttribute('data-open') || location.hash === '#new')) show(editor)
if (fields && location.hash === '#fields') show(fields)
editor.onclose = () => {
  if (onEdit) location.replace(list)
  else history.replaceState(null, '', list)
}
if (fields) fields.onclose = () => {
  if (!editor.open) history.replaceState(null, '', list)
}

document.addEventListener('click', event => {
  const control = event.target.closest('a,button')
  if (!control) return
  if (control.hasAttribute('data-close')) control.closest('dialog').close()
  if (control.hasAttribute('data-remove')) {
    removal.querySelector('form').action = control.dataset.remove
    removal.querySelector('span').textContent = control.dataset.label
    show(removal)
  }
  if (fields && (control.hasAttribute('data-fields') || control.hash === '#fields')) {
    event.preventDefault()
    show(fields)
  }
  if (control.hash === '#new' && control.pathname === location.pathname) {
    event.preventDefault()
    show(editor)
  }
})

// Only replace the editor after carrying over live inputs by stable field key.
// Move the original file input to retain the locally selected photo.
function refresh(doc) {
  const current = editor.querySelector('form')
  const updated = doc.querySelector('#new')
  if (!updated || updated.getAttribute('action') !== current.getAttribute('action')) throw Error('Could not refresh this item. Your draft is still open.')
  const draft = new FormData(current)
  for (const input of updated.elements) {
    if (!input.name || input.type === 'file' || ['version','_token'].includes(input.name)) continue
    if (input.hasAttribute('data-count')) input.value = current.querySelector('[data-count]').value
    else if (draft.has(input.name)) input.value = draft.get(input.name)
  }
  const file = current.querySelector('input[type=file]')
  if (file) updated.querySelector('input[type=file]')?.replaceWith(file)
  current.replaceWith(updated)
  document.querySelector('#catalog-table').replaceWith(doc.querySelector('#catalog-table'))
  fields.querySelector('#fields').replaceWith(doc.querySelector('#fields'))
}

let fieldPage = 0
function paginateFields() {
  if (!fields) return
  const rows = fields.querySelectorAll('[data-field-row]')
  const pager = fields.querySelector('#field-pages')
  const pages = Math.ceil(rows.length / 8)
  fieldPage = Math.max(0, Math.min(fieldPage, pages - 1))
  rows.forEach((row, i) => row.hidden = Math.floor(i / 8) !== fieldPage)
  pager.hidden = pages <= 1
  pager.querySelector('small').textContent = 'Page ' + (fieldPage + 1) + ' of ' + pages
  pager.firstElementChild.disabled = fieldPage === 0
  pager.lastElementChild.disabled = fieldPage >= pages - 1
  pager.firstElementChild.onclick = () => {fieldPage--; paginateFields()}
  pager.lastElementChild.onclick = () => {fieldPage++; paginateFields()}
}
paginateFields()

let pending = false
fields?.addEventListener('cancel', event => { if (pending) event.preventDefault() })
fields?.addEventListener('submit', async event => {
  event.preventDefault()
  if (pending) return
  pending = true
  const form = event.target
  const body = new FormData(form, event.submitter)
  fields.querySelectorAll('button').forEach(b => b.disabled = true)
  try {
    const saved = await fetch(form.getAttribute('action'), {method:'POST', body, headers:{Accept:'application/json'}})
    const data = await saved.json()
    if (!saved.ok || !data.saved) throw Error(data.message || 'Could not save changes.')
    const page = await fetch(location.href, {cache:'no-store'})
    if (!page.ok) throw Error('Fields saved. Could not refresh the editor.')
    refresh(new DOMParser().parseFromString(await page.text(), 'text/html'))
    if (editor.open) {
      fields.close()
      editor.querySelector('#new input:not([type=hidden])')?.focus()
    } else {
      fields.scrollTop = 0
      fields.querySelector('#field-message').textContent = 'Catalog updated.'
    }
  } catch (error) {
    fields.querySelector('#field-message').textContent = error.message
    fields.scrollTop = 0
  } finally {
    pending = false
    fields.querySelectorAll('button').forEach(b => b.disabled = false)
    paginateFields()
  }
})
