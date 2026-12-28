@props(['item'])

{{-- The owner's own words, with their links, lists and paragraphs. They take the size and colour of the place they stand in. --}}
<x-capell::content
    class="capell-item-text"
    :compact="true"
    :content="$item->content"
    :content-type="$item->contentStructure"
/>
