{{--
    The order confirmation. Rendered in the locale the order was placed
    in, and laid out plainly: it is read on a phone, often on a slow
    connection, and it must survive a mail client that strips styling.
--}}
<x-mail::message>
# {{ __('orders.mail.greeting', ['name' => $order->customer_name]) }}

{{ __('orders.mail.intro', ['phone' => $order->customer_phone]) }}

**{{ $order->number }}**

@if ($order->payment_method->needsReview())
{{ __('orders.mail.transfer', ['total' => App\Support\Money::format($order->total)]) }}
@else
{{ __('orders.mail.cod', ['total' => App\Support\Money::format($order->total)]) }}
@endif

## {{ __('orders.mail.items') }}

<x-mail::table>
| | |
| :--- | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} — {{ $item->sizeLabel() }}@if ($item->with_box) ({{ __('catalog.with_box') }})@endif × {{ $item->quantity }} | {{ App\Support\Money::format($item->line_total) }} |
@endforeach
| {{ __('orders.mail.subtotal') }} | {{ App\Support\Money::format($order->subtotal) }} |
| {{ __('orders.mail.shipping') }} | {{ App\Support\Money::format($order->shipping_fee) }} |
| **{{ __('orders.mail.total') }}** | **{{ App\Support\Money::format($order->total) }}** |
</x-mail::table>

## {{ __('orders.mail.delivery') }}

{{ $order->customer_name }}
{{ $order->street }}, {{ $order->city }}
{{ $order->governorate->name }} — {{ $order->governorate->deliveryWindow() }}

<x-mail::button :url="App\Support\Locale::route('orders.show', ['order' => $order->number, 't' => $order->token], $order->locale)">
{{ $order->number }}
</x-mail::button>

{{ __('orders.mail.footer') }}
</x-mail::message>
