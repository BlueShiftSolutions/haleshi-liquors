@php([$whole, $fraction] = explode('.', $amount))
NPR {{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole) }}.{{ $fraction }}
