@props([
    'content',
    'widget',
])

{{-- The words under a widget's title, with their links, lists and paragraphs. They take the size and colour of the place they stand in. --}}
<div {{ $attributes->class(['capell-widget-intro']) }}>
    <x-capell::content
        class="capell-item-text"
        :compact="true"
        :content="$content"
        :content-type="$widget->blueprint?->content_structure ?? \Capell\Core\Enums\ContentStructure::Html"
        :block-media-owner="$widget"
    />
</div>
