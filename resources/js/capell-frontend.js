const optionalFrontendModules = [
    {
        key: 'auth-menu-refresh',
        selector:
            '[data-auth-menu-placeholder][data-deferred-fragment-refresh="pageshow"]',
        load: () => import('./widgets/widget/auth-menu-refresh'),
    },
    {
        key: 'disclosure-menu',
        selector: '[data-disclosure-menu]',
        load: () => import('./widgets/widget/disclosure-menu'),
    },
    {
        key: 'opening-hours',
        selector: '[data-opening-hours]',
        load: () => import('./widgets/widget/opening-hours'),
    },
    {
        key: 'lightbox',
        selector: '[data-lightbox], .lightbox, [x-data="lightbox"]',
        load: () => import('./utilities/lightbox'),
    },
    {
        key: 'carousel',
        selector: '.swiper',
        load: () => import('./widgets/widget/carousel'),
    },
    {
        key: 'faq-search',
        selector: '[data-faq-search-discovery]',
        load: () => import('./widgets/widget/faq-search'),
    },
    {
        key: 'form-hints',
        selector: '[data-form-encouraging]',
        load: () => import('./widgets/widget/form-hints'),
    },
    {
        key: 'pricing-spectrum',
        selector: '[data-pricing-spectrum]',
        load: () => import('./widgets/widget/pricing-spectrum'),
    },
    {
        key: 'tabs',
        selector: '[role="tablist"]',
        load: () => import('./widgets/widget/tabs'),
    },
    {
        key: 'count-up',
        selector: '[data-count-up]',
        load: () => import('./widgets/widget/count-up'),
    },
    {
        key: 'scroll-spy',
        selector: '[data-scroll-spy]',
        load: () => import('./widgets/widget/scroll-spy'),
    },
    {
        key: 'compare-slider',
        selector: '[data-compare-slider]',
        load: () => import('./widgets/widget/compare-slider'),
    },
    {
        key: 'accordion-toggle',
        selector: '[data-accordion]',
        load: () => import('./widgets/widget/accordion-toggle'),
    },
    {
        key: 'hover-video-poster',
        selector: '[data-hover-video-poster]',
        load: () => import('./widgets/widget/hover-video-poster'),
    },
    {
        key: 'consent-embed',
        selector: '[data-capell-consent-embed]',
        load: () => import('./widgets/widget/consent-embed'),
    },
]

const optionalModuleLoads = new Map()

const containsSelector = (root, selector) =>
    (typeof root?.matches === 'function' && root.matches(selector)) ||
    (typeof root?.querySelector === 'function' && root.querySelector(selector))

const loadOptionalModules = (root = document) => {
    optionalFrontendModules.forEach(({ key, load, selector }) => {
        if (!containsSelector(root, selector) || optionalModuleLoads.has(key)) {
            return
        }

        const pendingLoad = load().catch((error) => {
            optionalModuleLoads.delete(key)
            console.error(`Unable to load Foundation's ${key} module.`, error)
        })

        optionalModuleLoads.set(key, pendingLoad)
    })
}

const setFaqTabState = (tab, isActive) => {
    tab.setAttribute('aria-pressed', String(isActive))
}

const filterFaqCategory = (button) => {
    const category = button.dataset.category
    const section = button.closest('.capell-modern-faq-section') ?? document

    section.querySelectorAll('[data-faq-category-tab]').forEach((tab) => {
        setFaqTabState(tab, tab.dataset.category === category)
    })

    section.querySelectorAll('.faq-item').forEach((item) => {
        const matches = category === 'all' || item.dataset.category === category

        item.hidden = !matches
        item.classList.toggle('is-visible', matches)
    })
}

const updatePricingPlan = (plan, billing) => {
    const priceWidget = plan.querySelector('.plan-price')
    const periodWidget = plan.querySelector('.billing-period')
    const price =
        billing === 'annual'
            ? plan.dataset.priceAnnual
            : plan.dataset.priceMonthly

    if (!priceWidget || !price) {
        return
    }

    priceWidget.textContent = priceWidget.textContent.replace(
        billing === 'annual'
            ? plan.dataset.priceMonthly
            : plan.dataset.priceAnnual,
        price,
    )

    if (periodWidget && price !== 'Custom') {
        // The page carries both words in its own language. A site's own copy of the view may be older and carry none.
        const { periodAnnual = '/year', periodMonthly = '/month' } =
            plan.closest('.pricing-grid')?.dataset ?? {}
        periodWidget.textContent =
            billing === 'annual' ? periodAnnual : periodMonthly
    }
}

const toggleBillingCycle = (button) => {
    const section = button.closest('.capell-modern-pricing-table') ?? document
    const grid = section.querySelector('.pricing-grid')

    if (!grid) {
        return
    }

    const billing = grid.dataset.billing === 'monthly' ? 'annual' : 'monthly'

    grid.dataset.billing = billing
    button.classList.toggle('is-annual', billing === 'annual')
    grid.querySelectorAll('.pricing-plan').forEach((plan) =>
        updatePricingPlan(plan, billing),
    )
}

const updateCarouselDots = (carousel, activeIndex) => {
    carousel.querySelectorAll('.carousel-dot').forEach((dot, index) => {
        const isActive = index === activeIndex

        dot.classList.toggle('is-active', isActive)
    })
}

const goToCarouselSlide = (carousel, slideIndex) => {
    const container = carousel.querySelector('.carousel-container')

    if (!container) {
        return
    }

    container.style.transform = `translateX(${-slideIndex * 100}%)`
    updateCarouselDots(carousel, slideIndex)
}

const slideCarousel = (button) => {
    const carousel = button.closest('.layout-builder-testimonials-carousel')
    const container = carousel?.querySelector('.carousel-container')
    const slides = carousel?.querySelectorAll('.carousel-slide') ?? []

    if (!carousel || !container || slides.length === 0) {
        return
    }

    const currentOffset =
        parseInt(
            container.style.transform?.replace('translateX(', '') ?? '0',
        ) || 0
    const currentIndex = Math.round(-currentOffset / 100)
    const direction = Number(button.dataset.carouselDirection ?? 0)
    const nextIndex = (currentIndex + direction + slides.length) % slides.length

    goToCarouselSlide(carousel, nextIndex)
}

const setSpotlightPanel = (spotlight, activeIndex) => {
    spotlight.querySelectorAll('[data-spotlight-tab]').forEach((tab) => {
        const isActive = Number(tab.dataset.spotlightIndex ?? 0) === activeIndex

        tab.dataset.active = isActive ? 'true' : 'false'
        tab.setAttribute('aria-selected', isActive ? 'true' : 'false')
        tab.tabIndex = isActive ? 0 : -1
    })

    spotlight.querySelectorAll('[data-spotlight-panel]').forEach((panel) => {
        panel.hidden = Number(panel.dataset.spotlightIndex ?? 0) !== activeIndex
    })
}

const activateSpotlightTab = (tab) => {
    const spotlight = tab.closest('[data-theme-spotlight]')

    if (!spotlight) {
        return
    }

    setSpotlightPanel(spotlight, Number(tab.dataset.spotlightIndex ?? 0))
}

const moveSpotlightTabFocus = (tab, direction) => {
    const spotlight = tab.closest('[data-theme-spotlight]')
    const tabs = Array.from(
        spotlight?.querySelectorAll('[data-spotlight-tab]') ?? [],
    )

    if (tabs.length === 0) {
        return
    }

    const currentIndex = tabs.indexOf(tab)
    const nextIndex = (currentIndex + direction + tabs.length) % tabs.length
    const nextTab = tabs[nextIndex]

    nextTab.focus()
    activateSpotlightTab(nextTab)
}

const initialisedThemeCarousels = new WeakSet()

const themeCarouselScrollStep = (track) =>
    Math.max(230, Math.floor(track.clientWidth * 0.82))

// Only a title that is cut off needs to unfold on hover and keyboard focus.
const markThemeCarouselTitles = (track) => {
    track.querySelectorAll('[data-carousel-title]').forEach((title) => {
        title
            .closest('li')
            ?.toggleAttribute(
                'data-title-fits',
                title.scrollWidth <= title.clientWidth,
            )
    })
}

// Escape folds an open title away until the pointer or focus moves on.
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document
            .querySelectorAll('[data-carousel-fixed-controls]')
            .forEach((carousel) =>
                carousel.setAttribute('data-titles-dismissed', ''),
            )
    }
})

const updateThemeCarouselButtons = (carousel) => {
    const track = carousel.querySelector('[data-carousel-track]')
    const prev = carousel.querySelector('[data-carousel-prev]')
    const next = carousel.querySelector('[data-carousel-next]')

    if (!track || !prev || !next) {
        return
    }

    // A right-to-left track counts its scroll position down from zero.
    const position = Math.abs(track.scrollLeft)
    const canScroll = track.scrollWidth > track.clientWidth + 1
    const atStart = !canScroll || position <= 2
    const atEnd =
        !canScroll || position >= track.scrollWidth - track.clientWidth - 2

    // Buttons that stay in place keep keyboard focus at either end of the list.
    if (carousel.hasAttribute('data-carousel-fixed-controls')) {
        carousel.dataset.carouselScrollable = canScroll ? 'true' : 'false'
        prev.setAttribute('aria-disabled', atStart ? 'true' : 'false')
        next.setAttribute('aria-disabled', atEnd ? 'true' : 'false')
        markThemeCarouselTitles(track)

        return
    }

    prev.classList.toggle('hidden', atStart)
    next.classList.toggle('hidden', atEnd)
}

const scrollThemeCarousel = (track, direction) => {
    const towardsEnd = getComputedStyle(track).direction === 'rtl' ? -1 : 1
    const reducedMotion =
        window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false

    track.scrollBy({
        left: direction * towardsEnd * themeCarouselScrollStep(track),
        behavior: reducedMotion ? 'auto' : 'smooth',
    })
}

const initThemeCarousels = (root = document) => {
    root.querySelectorAll('[data-carousel]').forEach((carousel) => {
        // Kept outside the markup: a page restored from Livewire's navigation
        // history brings its attributes back, but not its listeners.
        if (initialisedThemeCarousels.has(carousel)) {
            updateThemeCarouselButtons(carousel)

            return
        }

        const track = carousel.querySelector('[data-carousel-track]')
        const prev = carousel.querySelector('[data-carousel-prev]')
        const next = carousel.querySelector('[data-carousel-next]')

        if (!track || !prev || !next) {
            return
        }

        prev.addEventListener('click', () => scrollThemeCarousel(track, -1))
        next.addEventListener('click', () => scrollThemeCarousel(track, 1))
        track.addEventListener(
            'scroll',
            () => updateThemeCarouselButtons(carousel),
            { passive: true },
        )
        window.addEventListener('resize', () =>
            updateThemeCarouselButtons(carousel),
        )

        ;['focusin', 'pointerover'].forEach((type) =>
            carousel.addEventListener(type, () =>
                carousel.removeAttribute('data-titles-dismissed'),
            ),
        )

        initialisedThemeCarousels.add(carousel)
        updateThemeCarouselButtons(carousel)
    })
}

const setPathwayPanel = (pathways, activePanel) => {
    pathways.querySelectorAll('[data-pathway-panel]').forEach((panel) => {
        const isActive = panel === activePanel

        if (!isActive && panel.open) {
            panel.open = false
        }

        panel.dataset.active = isActive && panel.open ? 'true' : 'false'
    })
}

const initPathways = (root = document) => {
    root.querySelectorAll('[data-theme-pathways]').forEach((pathways) => {
        if (pathways.dataset.initialized === 'true') {
            return
        }

        const panels = Array.from(
            pathways.querySelectorAll('[data-pathway-panel]'),
        )
        const openPanel = panels.find((panel) => panel.open) ?? panels[0]

        if (openPanel) {
            openPanel.open = true
            setPathwayPanel(pathways, openPanel)
        }

        panels.forEach((panel) => {
            panel.addEventListener('toggle', () => {
                if (panel.open) {
                    setPathwayPanel(pathways, panel)
                } else {
                    panel.dataset.active = 'false'
                }
            })
        })

        pathways.dataset.initialized = 'true'
    })
}

const initSpotlights = (root = document) => {
    root.querySelectorAll('[data-theme-spotlight]').forEach((spotlight) => {
        if (spotlight.dataset.initialized === 'true') {
            return
        }

        const activeTab =
            spotlight.querySelector(
                '[data-spotlight-tab][aria-selected="true"]',
            ) ?? spotlight.querySelector('[data-spotlight-tab]')

        if (activeTab) {
            setSpotlightPanel(
                spotlight,
                Number(activeTab.dataset.spotlightIndex ?? 0),
            )
        }

        spotlight.dataset.initialized = 'true'
    })
}

document.addEventListener('click', (event) => {
    const faqButton = event.target.closest('[data-faq-category-tab]')

    if (faqButton) {
        filterFaqCategory(faqButton)

        return
    }

    const billingButton = event.target.closest('[data-billing-toggle]')

    if (billingButton) {
        toggleBillingCycle(billingButton)

        return
    }

    const carouselButton = event.target.closest('[data-carousel-direction]')

    if (carouselButton) {
        slideCarousel(carouselButton)

        return
    }

    const carouselDot = event.target.closest('[data-carousel-slide]')

    if (carouselDot) {
        const carousel = carouselDot.closest(
            '.layout-builder-testimonials-carousel',
        )

        if (carousel) {
            goToCarouselSlide(
                carousel,
                Number(carouselDot.dataset.carouselSlide ?? 0),
            )
        }

        return
    }

    const spotlightTab = event.target.closest('[data-spotlight-tab]')

    if (spotlightTab) {
        activateSpotlightTab(spotlightTab)
    }
})

document.addEventListener('keydown', (event) => {
    const spotlightTab = event.target.closest('[data-spotlight-tab]')

    if (
        !spotlightTab ||
        !['ArrowDown', 'ArrowRight', 'ArrowUp', 'ArrowLeft'].includes(event.key)
    ) {
        return
    }

    event.preventDefault()
    moveSpotlightTabFocus(
        spotlightTab,
        ['ArrowDown', 'ArrowRight'].includes(event.key) ? 1 : -1,
    )
})

if (typeof document !== 'undefined') {
    loadOptionalModules()
    initThemeCarousels()
    initPathways()
    initSpotlights()

    document.addEventListener('livewire:navigated', () => {
        loadOptionalModules()
        initThemeCarousels()
        initPathways()
        initSpotlights()
    })
}
