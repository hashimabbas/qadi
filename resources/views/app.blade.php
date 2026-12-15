<!DOCTYPE html>
{{-- QADI ships a single, unified dark brand theme; the `dark` class is
     always present so inherited `dark:` utilities resolve consistently. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Paint the brand background before CSS loads, to avoid a white flash. --}}
        <style>
            html {
                background-color: #050d34;
            }
        </style>

        {{-- The house's own mark, drawn from the same paths the header
             uses (`components/brand/qadi-mark.tsx`), so the tab and the
             page cannot show two different logos. The SVG is what a
             modern browser takes; the .ico is for the ones that still
             ask for it by name. --}}
        {{-- The `?v=` is not decoration: a browser that has seen the old
             icon keeps it until the URL changes. `Brand::VERSION` is the
             one place it is raised. --}}
        <link rel="icon" href="{{ \App\Support\Brand::icon() }}" type="image/svg+xml">
        <link rel="icon" href="{{ \App\Support\Brand::legacyIcon() }}" sizes="48x48">
        <link rel="apple-touch-icon" href="{{ \App\Support\Brand::appleTouchIcon() }}">
        <link rel="manifest" href="{{ \App\Support\Brand::manifest() }}">
        <meta name="theme-color" content="#050d34">

        {{-- What a search result and a shared link show. Without these a
             link to the shop renders as a bare URL with whatever text the
             crawler scrapes, which on an Inertia page is very little. --}}
        <meta name="description" content="{{ __('storefront.meta.description') }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ config('app.name') }}">
        <meta property="og:description" content="{{ __('storefront.meta.description') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_EG' : 'en_US' }}">
        <meta property="og:image" content="{{ \App\Support\Brand::card() }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ __('storefront.meta.image_alt') }}">
        <meta name="twitter:card" content="summary_large_image">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'QADI') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
