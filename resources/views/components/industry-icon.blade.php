@props(['name'])
@php
$n=Str::lower($name);
$icon=collect([
 'pill'=>['pharma','medical','clinic','chemist','drug'],
 'cake-slice'=>['bakery','sweet','cake','confection'],
 'utensils'=>['restaurant','food','cater','cafe','tea','dhaba','kitchen','hotel'],
 'bike'=>['bike','bicycle','motorcycle','cycle'],
 'car'=>['car','auto','vehicle','tyre','tire'],
 'shirt'=>['cloth','bridal','fabric','tailor','garment','boutique','textile','uniform'],
 'smartphone'=>['phone','mobile'],
 'laptop'=>['computer','laptop','electronic','it '],
 'wrench'=>['repair','workshop','service','hardware','plumb','electric','ac '],
 'scissors'=>['salon','barber','beauty'],
 'sparkles'=>['cosmetic','perfume','clean'],
 'armchair'=>['furniture','carpent','interior','wood'],
 'book-open'=>['book','stationer','school','print'],
 'shopping-bag'=>['grocery','kiryana','general','mart','store','bag'],
 'sprout'=>['agri','farm','seed','feed','nursery','plant','fertil'],
 'apple'=>['fruit','vegetable','produce','dairy','meat','fish'],
 'truck'=>['wholesale','courier','deliver','distribut','logistic','transport','building'],
 'gem'=>['jewel','gold','watch'],
 'footprints'=>['shoe','foot'],
 'key-round'=>['rent','rental','property'],
 'factory'=>['factory','manufact','industr'],
 'briefcase'=>['consult','agency','office','event'],
])->search(fn($words)=>Str::contains($n,$words))?:'store';
@endphp
<i data-lucide="{{$icon}}" {{$attributes}}></i>
