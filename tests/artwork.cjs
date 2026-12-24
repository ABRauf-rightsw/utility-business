// Generate local artwork from the fictional shops and their item names.
// PNG data travels directly to the CLI fixture loader through stdout.
const {Resvg}=require('@resvg/resvg-js')
const icons=require('lucide')
const shops=[1,2,3].flatMap(n=>require('./Fixtures/market-'+n+'.json'))
const palettes=[
 ['#12395d','#137c99','#b2f1ea'],['#47339e','#8660de','#ede1ff'],
 ['#932d42','#df624a','#ffddad'],['#004948','#0d907d','#b9f3d7'],
 ['#283475','#446dda','#c4e5ff'],['#773669','#c3558a','#fbd5ee'],
 ['#693823','#c37831','#fff0bf'],['#273b41','#557b72','#cdf6bd']
]
const groups=[
 [/thermometer/,'Thermometer'],[/gauze|bandage|dressing/,'Bandage'],[/saline|pharmacy/,'Pill'],
 [/tea |chai|coffee|doodh|cup|mug/,'Coffee'],[/ice cream|kulfi|scoop/,'IceCreamCone'],[/juice|shake|lemonade/,'CupSoda'],
 [/pizza/,'Pizza'],[/burger/,'Hamburger'],[/bread|naan|croissant|tandoor/,'Croissant'],[/cake|bakery/,'CakeSlice'],
 [/rice|flour|seed|wheat|atta|pulao|biryani/,'Wheat'],[/milk|dairy|yogurt/,'Milk'],[/egg/,'Egg'],
 [/onion|chilli|vegetable|tomato|potato|carrot/,'Carrot'],[/apple|fruit|mango/,'Apple'],[/fish|prawn/,'Fish'],
 [/chicken|meat|beef|mutton/,'Drumstick'],[/restaurant|food|kitchen|cater|sweet/,'Utensils'],
 [/grocery|market|retail|kiryana|spice/,'ShoppingBasket'],[/bike|cycle|scooter/,'Bike'],[/car |auto|van|suv|sedan|hatchback|tyre/,'Car'],
 [/laptop|computer|system setup/,'Laptop'],[/keyboard/,'Keyboard'],[/monitor|television/,'Monitor'],[/cable|charger|plug/,'Plug'],
 [/mobile|phone|handset/,'Smartphone'],[/fan|cooler/,'Fan'],[/battery/,'BatteryCharging'],[/light|lamp|bulb|electric|solar/,'Lightbulb'],
 [/print|photocopy|lamination/,'Printer'],[/camera|photo/,'Camera'],[/desk|table|cupboard|furniture|chair|sofa/,'Armchair'],
 [/cloth|shirt|kurta|suit|blazer|bridal|uniform|fabric|stitch|trouser|hosiery|laundry/,'Shirt'],
 [/shoe|khussa|footwear|chappal/,'Footprints'],[/bag|luggage|pouch/,'Briefcase'],[/ring|jewel|bangle|pendant/,'Gem'],
 [/watch|clock/,'Watch'],[/beauty|salon|trim|barber|tailor|hair/,'Scissors'],[/plant|flower|rose|jasmine/,'Flower2'],
 [/water|tap|plumb/,'Droplets'],[/paint|decor|design/,'Palette'],[/delivery|courier|transport|distribution/,'Truck'],
 [/wrench|repair|service|fitting|workshop|hardware|carpentry/,'Wrench'],[/pen|pencil/,'Pencil'],[/book|dictionary|academy|education/,'BookOpen'],
 [/cricket|football|ball|sport|gym/,'Trophy'],[/gift|toy/,'Gift'],[/farm|agricult|nursery/,'Sprout'],
 [/online|digital|internet/,'Globe'],[/hostel|guest house|room/,'BedDouble'],[/travel/,'Plane']
]
const escape=s=>s.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;')
function icon(name,x,y,size,color){
 const paths=(icons[name]||icons.Package).map(([tag,attrs])=>'<'+tag+' '+Object.entries(attrs).map(([key,value])=>key+'="'+value+'"').join(' ')+'/>').join('')
 return '<g transform="translate('+x+' '+y+') scale('+size/24+')" fill="none" stroke="'+color+'" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'+paths+'</g>'
}
function art(w,h,[a,b,c],body){
 const svg='<svg xmlns="http://www.w3.org/2000/svg" width="'+w+'" height="'+h+'"><defs><linearGradient id="g" x2="1" y2="1"><stop stop-color="'+a+'"/><stop offset="1" stop-color="'+b+'"/></linearGradient></defs><rect width="100%" height="100%" fill="url(#g)"/><circle cx="'+w+'" cy="0" r="'+h*.58+'" fill="'+c+'" opacity=".13"/><circle cx="0" cy="'+h+'" r="'+h*.43+'" fill="none" stroke="'+c+'" stroke-width="'+h*.12+'" opacity=".18"/>'+body+'</svg>'
 const png=new Resvg(svg,{font:{loadSystemFonts:false,fontFiles:['C:/Windows/Fonts/segoeuib.ttf'],defaultFontFamily:'Segoe UI'}}).render().asPng()
 process.stdout.write(png.toString('base64')+'\n')
}
function label(x,y,size,text,color='white'){
 return '<text x="'+x+'" y="'+y+'" font-family="Segoe UI" font-weight="700" font-size="'+size+'" fill="'+color+'" text-anchor="middle">'+escape(text)+'</text>'
}
shops.forEach(({shop,products,industry},i)=>{
 const palette=palettes[i%8]
 const initials=shop.split(' ').slice(0,2).map(w=>w[0]).join('')
 const mark=groups.find(([p])=>p.test(industry.toLowerCase()))?.[1]||'Store'
 art(400,400,palette,'<rect x="23" y="23" width="354" height="354" rx="90" stroke="white" stroke-opacity=".4" stroke-width="5" fill="none"/>'+icon(mark,146,54,108,palette[2])+label(200,303,151,initials))
 products.forEach(([name],j)=>{
  const p=palettes[(i+j)%8]
  const glyph=groups.find(([pattern])=>pattern.test(name.toLowerCase()))?.[1]||mark
  art(480,480,p,'<circle cx="240" cy="197" r="139" fill="'+p[2]+'"/>'+icon(glyph,151,108,178,p[0])+label(240,408,Math.min(40,675/name.length),name))
 })
})
for(const [i,glyph,title] of [[1,'ClipboardList','Catalog essentials'],[3,'Columns3','Custom fields'],[4,'Camera','Product photography']]){
 art(1100,540,palettes[i],icon(glyph,456,92,188,palettes[i][2])+label(550,399,63,title))
}
