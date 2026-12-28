/**
 * disclosure-menu.js
 *
 * A menu built on `<details data-disclosure-menu>` already opens by mouse, touch and keyboard without a script. This
 * module adds what a menu needs besides: Escape closes it and returns to its button, choosing a link closes it (a link
 * to a section of the same page does not load a new page), and so does a press or a move of focus outside it.
 */

const openMenus = (root = document) =>
    Array.from(root.querySelectorAll('details[data-disclosure-menu][open]'))

const isInnermost = (menu, _, menus) =>
    !menus.some((other) => other !== menu && menu.contains(other))

function onKeydown(event) {
    if (event.key !== 'Escape') {
        return
    }

    const menus = openMenus()
    const menu =
        menus.filter((item) => item.contains(event.target)).find(isInnermost) ??
        menus[menus.length - 1]

    if (!menu) {
        return
    }

    menu.open = false
    menu.querySelector(':scope > summary')?.focus()
}

function onClick(event) {
    openMenus().forEach((menu) => {
        const chosen = event.target.closest?.('a[href]')

        if (!menu.contains(event.target) || (chosen && menu.contains(chosen))) {
            menu.open = false
        }
    })
}

function onFocusin(event) {
    openMenus().forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.open = false
        }
    })
}

let abortController = null

export function initDisclosureMenus() {
    destroyDisclosureMenus()
    abortController = new AbortController()

    const { signal } = abortController

    document.addEventListener('keydown', onKeydown, { signal })
    document.addEventListener('click', onClick, { signal })
    document.addEventListener('focusin', onFocusin, { signal })
}

export function destroyDisclosureMenus() {
    abortController?.abort()
    abortController = null
}

initDisclosureMenus()
