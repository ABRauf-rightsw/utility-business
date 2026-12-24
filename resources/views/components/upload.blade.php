@props(['name','label'])
<label class="upload"><span class="upload-head"><span class="chip-icon"><i data-lucide="image-down"></i></span><b>{{$label}}</b></span><input name="{{$name}}" type="file" accept="image/png,image/jpeg,image/webp"><span>JPG, PNG or WebP · Up to 8 MB and 16 MP · Compressed automatically</span></label>
