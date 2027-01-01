{{--
    Keeps a header on one line. Print this straight after a header whose row carries `data-header-row`.

    The row is measured with every part in it. When they do not fit, `data-header-folded` puts the menu behind its
    button (`resources/css/theme/header-row.css`), and the other parts follow into the menu one at a time, the last one
    first, until the rest fits. Styles alone cannot do this: they cannot know how long the words of an owner are.

    - `data-header-part` marks a part that may move into the menu; give it the value `copied` when the menu shows it too.
    - `data-header-parts` marks the place of the layout containers an owner adds to the header.
    - `data-header-menu` marks the panel that the menu button opens.
    - `data-menu-search` marks a search box that belongs at the top of that panel.
--}}
<script>
    (() => {
        const keepOnOneLine = (row) => {
            const menu = row.querySelector('[data-header-menu]');

            if (!menu) return;

            // The search box stands first in the menu, for the eye and for the keyboard.
            const search = row.querySelector('[data-menu-search]');
            if (search) menu.prepend(search);

            const parts = [...row.querySelectorAll('[data-header-part], [data-header-parts] .layout-container')];
            const places = parts.map((part) => {
                const place = document.createComment('');
                part.before(place);

                return place;
            });
            const folded = document.createElement('div');
            folded.className = 'capell-header-folded-parts';

            const isOpen = () => menu.closest('details')?.open || document.body.classList.contains('menu-open');
            const fits = () => {
                const room = row.clientWidth;
                row.setAttribute('data-header-measuring', '');
                const needed = row.offsetWidth;
                row.removeAttribute('data-header-measuring');

                return needed <= room + 1;
            };
            const fit = () => {
                if (!row.isConnected || isOpen()) return;

                // Nothing may slide or fade while the parts are tried out: the closed menu would pass over the page.
                row.setAttribute('data-header-fitting', '');

                const focused = document.activeElement;
                parts.forEach((part, index) => {
                    part.removeAttribute('data-header-hidden');
                    if (part.previousSibling !== places[index]) places[index].after(part);
                });
                folded.remove();
                row.removeAttribute('data-header-folded');

                // Below a width of its own the menu always stands behind its button.
                const button = row.querySelector('.capell-product-menu-toggle');

                if (button?.offsetWidth > 0 || !fits()) {
                    row.setAttribute('data-header-folded', '');

                    for (const part of [...parts].reverse()) {
                        if (fits()) break;
                        if (part.offsetWidth === 0) continue;

                        if (part.dataset.headerPart === 'copied') {
                            part.setAttribute('data-header-hidden', '');
                            continue;
                        }

                        folded.prepend(part);
                        menu.append(folded);
                    }
                }

                void row.offsetWidth;
                row.removeAttribute('data-header-fitting');

                if (focused !== document.activeElement && row.contains(focused)) focused.focus({ preventScroll: true });
            };

            let waiting = 0;
            const fitSoon = () => {
                cancelAnimationFrame(waiting);
                waiting = requestAnimationFrame(fit);
            };

            fit();

            const sizes = new ResizeObserver(fitSoon);
            // The picture of a logo can turn out wider than the place kept for it.
            [row.parentElement, row.firstElementChild, ...parts].forEach((element) => sizes.observe(element));
            document.fonts?.addEventListener('loadingdone', fitSoon);
            menu.closest('details')?.addEventListener('toggle', fitSoon);
            window.addEventListener('capell-navigation-menu-open-changed', fitSoon);
        };

        document.querySelectorAll('[data-header-row]:not([data-header-row="fitted"])').forEach((row) => {
            row.dataset.headerRow = 'fitted';
            keepOnOneLine(row);
        });
    })();
</script>
