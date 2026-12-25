<section @class(['visit', 'contact-visit' => request()->routeIs('contact')]) id="visit" aria-labelledby="visit-title">
    <div class="shell visit-inner">
        <div>
            <h2 id="visit-title">Plan your store visit</h2>
            <p>{{ $store?->description ?: 'Check the store information before heading out.' }}</p>
        </div>
        <div>@include('partials.store-details')</div>
    </div>
</section>
