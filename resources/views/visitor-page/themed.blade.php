@component($layoutView, $shell)
    {{-- Plain text: the head of the page escapes it. --}}
    @section('meta_title', $title)
    @section('meta')
        <meta
            name="robots"
            content="noindex, nofollow"
        />
        <meta
            name="referrer"
            content="no-referrer"
        />
    @endsection

    @push('styles')
        @include('capell::visitor-page.styles')
    @endpush

    <x-capell::layout>
        <div class="capell-visitor-page layout-widget-guest">
            @yield('visitor_content')
        </div>
    </x-capell::layout>
@endcomponent
