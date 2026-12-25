@foreach (['home' => 'Home', 'catalogue' => 'Catalogue', 'about' => 'About', 'website-reviews.index' => 'Reviews', 'contact' => 'Visit us'] as $name => $label)
    <a href="{{ route($name) }}"
        @if(request()->routeIs($name) || ($name === 'catalogue' && request()->routeIs('products.show', 'categories.show'))) aria-current="page" @endif>{{ $label }}</a>
@endforeach
