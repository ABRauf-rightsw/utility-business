<x-layout title="Business profile"><div class="page medium">
<x-page-head title="Business profile" :eyebrow="$tenant->name" description="These details and the logo appear on future invoices. Earlier invoices keep their original branding."/>
<form class="panel" id="profile" method="post" enctype="multipart/form-data">@csrf @method('PATCH')
<div class="form-section"><h2 style="font-size:var(--text-md)">Brand</h2><x-upload name="logo" label="Business logo"/></div>
<div class="form-section"><h2 style="font-size:var(--text-md)">Business and invoice details</h2>
<div class="editor-grid"><label>Trading name<input name="name" required value="{{$tenant->name}}" autocomplete="organization"></label><label>City<input name="city" required value="{{$tenant->city}}" autocomplete="address-level2"></label>
<label>Business phone<input name="phone" maxlength="32" required value="{{old('phone',$tenant->phone)}}" type="tel" autocomplete="tel"></label>
<label>Public email<input type="email" name="contact_email" maxlength="200" value="{{old('contact_email',$tenant->contact_email)}}" autocomplete="email"></label></div>
<label>Street address<input name="address" maxlength="255" value="{{old('address',$tenant->address)}}" autocomplete="street-address"></label>
<label>Invoice footer<textarea name="invoice_footer" maxlength="500" placeholder="For example: Thank you for your business">{{old('invoice_footer',$tenant->invoice_footer)}}</textarea><span class="hint">Printed at the bottom of every new invoice.</span></label>
</div>
<div class="form-actions"><button class="btn">Save changes</button></div></form>
</div></x-layout>
