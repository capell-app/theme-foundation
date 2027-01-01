{{--
    The page around what an extension shows a visitor at an address of its own. An extension names it only by its view:

        @extendsFirst(['capell::visitor-page', 'your-package::layouts.plain'])
        @section('visitor_title', $title)
        @section('visitor_content') ... @endsection

    Plain headings, fields, lists and buttons get the colours and fonts of the theme in use.
--}}
@isset($visitorPageFrame)
    {!! $visitorPageFrame->draw(html_entity_decode(trim($__env->yieldContent('visitor_title')), ENT_QUOTES | ENT_HTML5)) !!}
@else
    {{-- Theme Foundation is on the disk but not switched on. --}}
    @include('capell::visitor-page.plain')
@endisset
