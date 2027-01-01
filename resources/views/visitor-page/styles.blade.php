{{-- Only the order of things on the page. Colours, fonts, fields and buttons are the theme's. --}}
<style>
    .capell-visitor-page { --visitor-error: rgb(185 28 28); }
    .dark .capell-visitor-page { --visitor-error: rgb(252 165 165); }
    .capell-visitor-page > * { max-width: 46rem; margin-inline: auto; }
    .capell-visitor-page > * + * { margin-block-start: 1.25rem; }
    .capell-visitor-page > :first-child { margin-block-start: 0; }
    .capell-visitor-page form { display: grid; gap: 1.25rem; justify-items: start; }
    .capell-visitor-page form > * { margin-block: 0; width: 100%; }
    .capell-visitor-page form > button { width: auto; }
    .capell-visitor-page :is(input[type='hidden'], [hidden]) { display: none; }
    .capell-visitor-page__fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); gap: 1.25rem; }
    .capell-visitor-page__fields > * { margin-block: 0; min-width: 0; }
    .capell-visitor-page__field { display: grid; gap: 0.375rem; }
    .capell-visitor-page__field > * { margin-block: 0; }
    .capell-visitor-page__scroll { max-height: 60vh; overflow: auto; }
    .capell-visitor-page__actions { display: flex; flex-wrap: wrap; gap: 0.75rem; }
    .capell-visitor-page__actions > * { margin: 0; }
    .capell-visitor-page label { font-weight: 600; }
    .capell-visitor-page label:has(> :is(input:not([type='checkbox'], [type='radio'], [type='hidden']), select, textarea)) { align-content: start; display: grid; gap: 0.375rem; }
    .capell-visitor-page textarea { max-width: none; }
    .capell-visitor-page fieldset { border: 0; min-width: 0; padding: 0; }
    .capell-visitor-page label > input[type='checkbox'], .capell-visitor-page label > input[type='radio'] { width: 1.125rem; height: 1.125rem; vertical-align: -0.15em; }
    .capell-visitor-page .capell-visitor-page__choice { font-weight: 400; min-height: 2.75rem; padding-block: 0.5rem; }
    .capell-visitor-page__error { color: var(--visitor-error); font-weight: 600; }
    .capell-visitor-page__box { border: 1px solid var(--guest-line, currentColor); border-radius: var(--foundation-radius, 0.5rem); padding: 1rem 1.25rem; }
    .capell-visitor-page__box.capell-visitor-page__error { border-color: currentColor; font-weight: 400; }
    .capell-visitor-page [aria-invalid='true'] { border: 2px solid var(--visitor-error); }
    .dark .capell-visitor-page { color-scheme: dark; }
    .capell-visitor-page .capell-visitor-page__quiet { background: transparent; color: var(--guest-accent, inherit); }
</style>
