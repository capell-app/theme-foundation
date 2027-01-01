<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    />
    <meta
        name="robots"
        content="noindex, nofollow"
    />
    <meta
        name="referrer"
        content="no-referrer"
    />
    <title>@yield('visitor_title')</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; font: 1.0625rem/1.55 ui-sans-serif, system-ui, sans-serif; }
        .capell-visitor-page { padding: 2.25rem 1.25rem; }
        .capell-visitor-page :is(input:not([type='checkbox'], [type='radio'], [type='hidden']), select, textarea, button) { box-sizing: border-box; min-height: 2.75rem; width: 100%; font: inherit; padding: 0.5rem 0.75rem; }
        .capell-visitor-page button { width: auto; }
        @media(prefers-color-scheme: dark)
        { main.capell-visitor-page { --visitor-error: rgb(252 165 165); } }
    </style>
    @include('capell::visitor-page.styles')
    @stack('styles')
</head>
<body>
    <main class="capell-visitor-page">
        @yield('visitor_content')
    </main>
    @stack('scripts')
</body>
</html>
