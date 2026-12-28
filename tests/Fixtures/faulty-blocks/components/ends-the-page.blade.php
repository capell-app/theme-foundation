{{-- A block of a site's own that ends the page on purpose, from a view inside its view. --}}
@if (config('testing.page_ends_in_a_nested_view'))
    @include('faulty-block::components.ends-the-page-nested')
@else
    @php(config('testing.page_ends_with')())
@endif
