<div id="preview" class="stage" x-data="forecast" data-scroll-in>
<div class="screen">
<div class="topline"><div class="actions"><img src="/mark.svg" width="24" height="24" alt="">Sales overview</div><small>Interactive example</small></div>
<div class="chartgrid">
<div><div class="between" style="align-items:flex-start"><div><p>Projected sales</p><strong x-text="total" aria-live="polite"></strong></div>
<div class="switch" role="group" aria-label="Projection period"><button type="button" :aria-pressed="weekly" @click="week">7 days</button><button type="button" :aria-pressed="monthly" @click="month">28 days</button></div></div>
<div class="bars" aria-hidden="true">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $index=>$day)<div><output></output><span></span>{{$day}}</div>@endforeach</div>
</div>
<div class="params"><h3><i data-lucide="sliders-horizontal"></i> Sales calculator</h3>
<label>Average order · PKR<input type="number" min="1" max="1000000" x-model="price" inputmode="numeric"></label>
<label>Weekday orders <b x-text="orders"></b><input type="range" min="1" max="120" x-model="orders"></label>
<label>Weekend orders <b x-text="weekend"></b><input type="range" min="1" max="120" x-model="weekend"></label>
<p>Adjust the assumptions to compare daily totals. This example stores nothing.</p></div></div>
</div></div>
