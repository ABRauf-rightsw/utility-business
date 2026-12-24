@php
$steps=match($page->slug){
'inventory-management-software'=>[
'Choose one unit for every count'=>'If a sack contains 25 kg and you sell loose rice, use kg as the selling unit. Twelve full sacks and a half sack give you 312.5 kg. Recording 12.5 as the opening quantity would confuse sacks with kilograms.',
'Record the opening balance'=>'Go to Products, choose Add item and enter a stable code. Enter 312.5 under Stock on hand and choose kg. Leave the balance blank for a service you do not count. Enter zero only for a tracked product that is sold out.',
'Check the first sale'=>'Select the rice on a new invoice and enter 2.5 kg. After issuing, open the balance in Products. You should see 310 kg remaining and a movement of −2.5 kg linked to that invoice. A second line for the same rice is included in the combined stock check.',
'Reconcile the shelf'=>'If the shelf count is 309 kg, check the invoice quantities and any open bags before changing the balance. Enter the verified count in Edit item. Entering 1 instead of 309 would set the balance to one kilogram. The adjustment stays in the item history.',
],
'kiryana-store-software'=>[
'Separate loose and sealed stock'=>'Use one code for loose sugar sold by kg and another for sealed 1 kg bags sold by pack. Start with 40 kg loose and 12 sealed packs. The counts need to stay independent even when the shelf price is similar.',
'Handle a mixed grocery bill'=>'For 750 g of loose sugar, enter 0.75 against the kg item. Add two sealed packs as a second line. Issuing the bill leaves 39.25 kg and 10 packs. Search the two codes separately under Product sales at the end of the week.',
'Record an opened bag only once'=>'When opening a sealed pack for loose sales, verify both physical counts and adjust each product. Opening one pack in this example leaves 9 packs and 40.25 kg loose. The app does not convert packs automatically.',
],
'pharmacy-management-software'=>[
'Choose a code for each batch'=>'Use distinct codes such as ITEM-A17 and ITEM-B21 for two deliveries with different expiry dates. Enter the batch number and date in the catalog. Give each item a clear name so staff can tell the packs apart when searching.',
'Count in the unit you actually sell'=>'If one box contains ten strips and you sell by strip, three boxes and two loose strips make 32 strips. Choose strip as the selling unit and record 32 as the opening balance. Pack size is a catalog detail and does not multiply the count.',
'Check sales by code'=>'Select the correct batch before issuing a bill. A sale of four strips from A17 reduces that balance to 28. The B21 count stays unchanged. Search the code in Product sales for this month and review the stock history for invoice references. Staff must check expiry dates manually.',
],
'shop-invoicing-software'=>[
'Set up a branded invoice'=>'Open Business profile, add a trading name, phone number, address and logo, then save. The next invoice uses those details. Earlier invoices keep their original branding.',
'Check the quantity and rate'=>'For 2.5 kg of rice at PKR 320 per kg, the line total is PKR 800. Add two packets at PKR 60 each and the bill comes to PKR 920. Check the selling unit and price on both lines before issuing.',
'Keep custom items under control'=>'Choose an existing item to deduct tracked stock. A new name creates an untracked product if the employee has permission to add products. A cashier without that permission must select an existing item.',
'Print and review'=>'Use View & print to print the bill or save it as a PDF in the browser. Issuing records the sale. Payment collection and tax authority submission are separate tasks outside this workflow.',
],
'wholesale-management-software'=>[
'Convert cartons before counting'=>'For 24 cartons of 12 bottles, count 288 bottles when you also sell singles. Enter a two-carton order as 24 bottles if bottle is your chosen unit. The remaining count is 264.',
'Check the invoice rate'=>'If the carton rate is PKR 1,200 for 12 bottles, enter PKR 100 per bottle. Entering the carton rate against each bottle would charge the customer twelve times the correct amount.',
'Review the week'=>'Search the item code in Product sales. Compare units sold with dispatch notes. If a shipment left before its invoice was issued, reconcile it before entering a stock adjustment.',
],
'employee-management-software'=>[
'Set up the cashier'=>'Open Employees and select Add employee. Assign an unused email address and a private password. Select Issue invoices. The cashier can look up prices and available quantities while billing and can view and print invoices.',
'Keep changes with the owner'=>'Leave Add products, Edit products and Delete products unchecked. A cashier can still issue a sale that deducts stock but cannot type a new product into a bill or change the opening count.',
'Review access at shift changes'=>'Use Activity log to review invoice actions. Open Edit access to change permissions or disable a departing employee. Access changes take effect on the next workspace request.',
],
'restaurant-management-software'=>[
'Count finished portions separately'=>'For a prepared lunch menu, count portions ready for sale. If 35 lunch boxes are packed and 12 are invoiced, 23 remain. A menu item sale does not automatically deduct ingredients.',
'Separate service lines'=>'Leave delivery charges untracked. Use a distinct code for each portion size so that a family serving does not reduce the count of single portions.',
],
'motorcycle-showroom-software'=>[
'Identify each unit'=>'Use a unique item code for each bike. Record its engine and chassis numbers in separate text fields so leading zeros stay intact. Set the opening quantity to one.',
'Check the handover'=>'Use the item code to match the invoice to the bike before delivery. Once invoiced, its zero balance prevents a second tracked sale. Reconcile deposits and registration documents separately.',
],
'retail-pos-software'=>[
'Give each variant a code'=>'A blue shirt in medium and a blue shirt in large need separate counts. Give each a distinct code and add Size and Color fields. A cashier can then choose the correct variant from the invoice search.',
'Review the day at the counter'=>'Open Invoices and select Today. Compare issued bills with handover notes. The invoice list records sales and does not reconcile cash drawers or process card payments.',
],
'digital-khata-software'=>[
'Keep references consistent'=>'Use the same customer reference in your separate credit ledger and note each invoice number beside the sale. This makes two orders for the same amount easy to distinguish.',
'Avoid double counting'=>'For a PKR 2,000 invoice and a PKR 500 payment, the outstanding balance in your ledger is PKR 1,500. Do not create a second sales invoice for the payment. Utility Businesses records invoices but does not yet maintain a running credit ledger.',
],
default=>[]};
@endphp
<div class="guide-body">
@foreach($steps as $heading=>$text)<section data-reveal><h2>{{$heading}}</h2><p>{{$text}}</p></section>@endforeach
@if($page->slug==='inventory-management-software')
<section class="panel stack" id="stock-calculator">
<div class="actions"><span class="chip-icon" data-tone="accent"><i data-lucide="calculator"></i></span><div><span class="eyebrow">Try it</span><h2>Stock balance calculator</h2></div></div>
<p>Try a sale in kilograms. This example runs in your browser and does not change your catalog.</p>
<div class="editor-grid"><label>Starting stock (kg)<input type="number" min="0" step="0.001" value="1000" aria-label="Starting stock in kilograms"></label>
<label>Sold (kg)<input type="number" min="0" step="0.001" value="10" aria-label="Sold in kilograms"></label></div>
<output aria-live="polite">990 kg remaining</output></section>
@endif
<div class="related"><a href="/pricing"><i data-lucide="tags"></i>Compare pricing</a><a href="/industries"><i data-lucide="store"></i>More industry guides</a>
@if($page->slug!=='inventory-management-software')<a href="/business/inventory-management-software"><i data-lucide="calculator"></i>Try the stock calculator</a>@endif</div>
</div>
