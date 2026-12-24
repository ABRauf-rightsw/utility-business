const page = document.querySelector('.dk')
if (page) {
 const quick = page.querySelector('[data-quick]')
 const el=(form,name)=>form.elements.namedItem(name)
 const node=(form,attr)=>form.querySelector('[data-'+attr+']')
 const debounce=fn=>{let id;return (...args)=>{clearTimeout(id);id=setTimeout(()=>fn(...args),280)}}
 const lookup=async(form,side,term,source,choose)=>{
  const output=node(form,'matches')
  const token=String(Math.random())
  output.dataset.token=token
  output.textContent='Searching…'
  try{
   const params=new URLSearchParams({side,q:term})
   if(source)params.set('source',side==='customer'?'invoice':'delivery')
   const res=await fetch(form.dataset.endpoint+'?'+params,{headers:{Accept:'application/json'}})
   if(!res.ok)throw Error()
   const list=await res.json()
   if(output.dataset.token!==token)return
   output.replaceChildren()
   if(!list.length)output.textContent='No match. Create an account first if needed.'
   for(const item of list){
    const btn=document.createElement('button')
    btn.type='button';btn.textContent=[item.name,item.phone].filter(Boolean).join(' · ')
    btn.onclick=()=>{choose(item);output.replaceChildren()}
    output.append(btn)
   }
  }catch{output.textContent='Search unavailable. Please try again.'}
 }
 for(const form of page.querySelectorAll('[data-party]')){
  const input=node(form,'source')
  if(input)input.oninput=debounce(()=>lookup(form,form.dataset.side,input.value,true,a=>{
    el(form,'name').value=a.name;el(form,'phone').value=a.phone||''
  }))
 }
 const money=n=>{const a=n<0n?-n:n;return (n<0n?'-':'')+(a/100n).toLocaleString('en-PK')+'.'+String(a%100n).padStart(2,'0')}
 const preview=()=>{
   if(!quick)return
   const mode=el(quick,'kind').value
   const positive=['credit','increase','refund'].includes(mode)
   for(const group of quick.querySelectorAll('[data-kind]')){
    group.hidden=!({positive,payment:mode==='payment',adjustment:!['payment','credit'].includes(mode)})[group.dataset.kind]
    for(const field of group.querySelectorAll('input,select'))field.disabled=group.hidden
   }
   el(quick,'description').required=mode==='credit'
   el(quick,'reason').required=!['payment','credit'].includes(mode)
   const panel=node(quick,'current')
   const amount=el(quick,'amount').value
   const button=quick.querySelector('[type=submit]')
   button.disabled=true
   if(!el(quick,'account').value){panel.textContent='Choose an account first.';return}
   const start=BigInt(el(quick,'expected').value)
   if(!/^\d{1,12}(\.\d{1,2})?$/.test(amount)){panel.textContent='Current balance · '+money(start);return}
   const [whole,part='']=amount.split('.')
   const value=BigInt(whole)*100n+BigInt(part.padEnd(2,'0'))
   const end=start+(positive?value:-value)
   const over=mode==='credit'&&panel.dataset.limit!==''&&end>BigInt(panel.dataset.limit)
   const needs=over&&quick.dataset.policy==='override'
   node(quick,'override').hidden=!needs
   el(quick,'override_reason').required=needs
   panel.textContent=quick.dataset.currency+' '+money(start)+(positive?' + ':' − ')+money(value)+' = '+money(end)+(end<0n?' · Advance':'')+(over?' · Credit limit exceeded':'')
   button.disabled=!mode||value===0n||(over&&quick.dataset.policy==='block')
 }
 const choose=a=>{
   el(quick,'account').value=a.id
   el(quick,'expected').value=a.balance
   node(quick,'current').dataset.limit=a.limit??''
   node(quick,'chosen').textContent=a.name
   node(quick,'find').value=a.name
   preview()
 }
 if(quick){
  if(!el(quick,'kind').options.length)for(const b of page.querySelectorAll('[data-dialog="quick-khata"]'))b.hidden=true
  quick.addEventListener('input',preview)
  const side=node(quick,'side'),find=node(quick,'find')
  if(side){
   const search=()=>lookup(quick,side.value,find.value,false,choose)
   const reset=()=>{el(quick,'account').value='';node(quick,'chosen').textContent='';preview()}
   find.oninput=()=>{reset();later()}
   const later=debounce(search)
   find.onfocus=search
   side.onchange=()=>{
     find.value='';reset()
     for(const o of el(quick,'kind').options)o.disabled=o.hidden=!!o.dataset.for&&side.value!==o.dataset.for
     el(quick,'kind').selectedIndex=[...el(quick,'kind').options].findIndex(o=>!o.disabled)
     search()
   }
  }
 }
 for(const button of page.querySelectorAll('[data-dialog]'))button.onclick=()=>{
   const dialog=document.getElementById(button.dataset.dialog)
   if(dialog.id==='quick-khata'){
    quick.reset()
    const side=node(quick,'side')
    if(side){
     if(button.dataset.side)side.value=button.dataset.side
     side.onchange()
     if(button.dataset.partyId){choose({...button.dataset,id:button.dataset.partyId});node(quick,'matches').dataset.token='';node(quick,'matches').replaceChildren()}
    }
    if(button.dataset.mode){
     const option=[...el(quick,'kind').options].find(o=>!o.disabled&&o.value===button.dataset.mode)
     if(option)option.selected=true
    }
    preview()
   }
   dialog.showModal()
 }
 for(const button of page.querySelectorAll('[data-close]'))button.onclick=()=>button.closest('dialog').close()
 for(const form of page.querySelectorAll('.dk-whatsapp'))form.onsubmit=async event=>{
   event.preventDefault()
   if(!confirm('Open a WhatsApp draft for '+form.dataset.recipient+'? Check the recipient before sending.'))return
   const button=form.querySelector('button')
   button.disabled=true
   try{
    const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)})
    const data=await response.json()
    if(!response.ok||new URL(data.url).origin!=='https://wa.me')throw new Error(data.message||'Could not prepare reminder.')
    location.assign(data.url)
   }catch(error){alert(error.message)}
   finally{button.disabled=false}
 }
 for(const form of page.querySelectorAll('dialog form'))form.addEventListener('submit',()=>{const b=form.querySelector('button:not([type=button])');if(b){b.disabled=true;b.textContent='Saving…'}})
 for(const link of page.querySelectorAll('.dk-nav a'))if(link.pathname===location.pathname)link.setAttribute('aria-current','page')
 for(const input of page.querySelectorAll('[data-debounce]'))input.oninput=debounce(()=>input.form.requestSubmit())
 for(const date of page.querySelectorAll('[name=from],[name=to]'))date.onchange=()=>{if(date.form.elements.period)date.form.elements.period.value='custom'}
 const report=node(page,'report')
 if(report)report.onchange=()=>location.assign(location.pathname+'?view='+report.value)
 const share=node(page,'share')
 if(share && navigator.canShare){
  share.hidden=false
  share.onclick=async()=>{
   try{
    const url=new URL(location.href);url.searchParams.set('export','pdf')
    const r=await fetch(url)
    if(!r.ok||!r.headers.get('Content-Type')?.includes('application/pdf'))throw Error()
    const files=[new File([await r.blob()],'Khata.pdf',{type:'application/pdf'})]
    if(!navigator.canShare({files}))throw Error()
    await navigator.share({files})
   }catch(e){if(e.name!=='AbortError')alert('Use PDF download to share this document.')}
  }
 }
}
