/**
 * carousel.js — v1.0.0
 *
 * Shared Foundation JS module suite (Wave 2.6). Wraps Swiper to read its
 * configuration entirely from `data-carousel-*` attributes on `.swiper`
 * nodes, so themes opt in by rendering the markup — nothing here scans the
 * whole document except the bootstrap call at the bottom of this file, which
 * only touches `.swiper` nodes.
 *
 * Public data-attribute contract (all optional, all on the `.swiper` node
 * unless noted):
 * - `data-carousel-align` / `data-align`: `"center"` (default) or any other
 *   value disables centered slides.
 * - `data-carousel-autoplay` / `data-auto`: boolean, enables autoplay.
 * - `data-carousel-autoplay-delay` / `data-delay`: integer ms, default 5000.
 * - `data-carousel-disable-on-interaction`: boolean, default true.
 * - `data-carousel-breakpoints` / `data-breakpoint`: JSON Swiper breakpoints
 *   object.
 * - `data-carousel-breakpoints-base`: `"window"` (default) or `"container"`.
 * - `data-carousel-id`: stable id; generated if absent (used to scope
 *   `data-carousel-controls="<id>"` lookups).
 * - `data-carousel-effect`: `"slide"` (default) or `"fade"`; `data-fade`
 *   boolean is a shorthand for `"fade"`.
 * - `data-carousel-drag` / `data-drag`, `data-carousel-touch` /
 *   `data-carousel-swipe`: booleans controlling pointer interaction; default
 *   is enabled unless the fade effect is active.
 * - `data-carousel-wheel` / `data-wheel`: boolean, enables mousewheel control.
 * - `data-carousel-pagination`, `data-carousel-navigation`: booleans,
 *   force-enable/disable controls even when a `.swiper-controls` node exists.
 * - `data-carousel-initial-slide`: integer index.
 * - `data-carousel-loop`, `data-carousel-rewind`: booleans.
 * - `data-carousel-rows`: integer, enables the Grid module.
 * - `data-carousel-pause-on-hover`: boolean, default true.
 * - `data-carousel-speed`: integer ms transition duration, default 300.
 * - `data-carousel-watch-overflow`: boolean, default true.
 *
 * Controls markup: a sibling/ancestor `.swiper-controls` node (or one
 * matched by `[data-carousel-controls="<carouselId>"]`) may contain
 * `.swiper-pagination` and `.swiper-button-prev` / `.swiper-button-next`.
 *
 * Custom events dispatched/consumed on the `.swiper` node:
 * `enable-carousel`, `disable-carousel` (both consumed, e.g. dispatched by
 * lightbox.js while a lightbox is open, to pause the underlying carousel).
 *
 * Visibility: an `IntersectionObserver` disables autoplay while the
 * carousel is scrolled out of view and re-enables it when visible again.
 *
 * Lifecycle: `initCarousels(root)` bootstraps every `.swiper` under `root`
 * (defaults to `document`) once on load and again after
 * `livewire:navigated`. `destroyCarousel(node)` tears down a single
 * instance; `initCarousel(node)` re-initialises it from scratch.
 */

import { Swiper } from 'swiper'
import {
    Navigation,
    Pagination,
    Autoplay,
    A11y,
    Keyboard,
    EffectFade,
    Mousewheel,
    Grid,
} from 'swiper/modules'

const carouselStore = new WeakMap()
const defaultCarouselSpeed = 300
const defaultAutoplayDelay = 5000

function readAttribute(node, names) {
    for (const name of names) {
        const value = node.getAttribute(name)

        if (value !== null && value !== '') {
            return value
        }
    }

    return null
}

function readBooleanAttribute(node, names) {
    const value = readAttribute(node, names)

    if (value === null) {
        return null
    }

    const normalizedValue = value.toLowerCase()

    if (['1', 'true', 'yes', 'on'].includes(normalizedValue)) {
        return true
    }

    if (['0', 'false', 'no', 'off'].includes(normalizedValue)) {
        return false
    }

    return null
}

function readNumberAttribute(node, names) {
    const value = readAttribute(node, names)

    if (value === null) {
        return null
    }

    const parsedValue = Number.parseInt(value, 10)

    return Number.isNaN(parsedValue) ? null : parsedValue
}

function readSlidesPerView(node) {
    const value = readAttribute(node, [
        'data-carousel-per-view',
        'data-perview',
    ])

    if (value === null) {
        return 1
    }

    if (value === 'auto') {
        return 'auto'
    }

    const parsedValue = Number.parseInt(value, 10)

    return Number.isNaN(parsedValue) ? 1 : parsedValue
}

function parseBreakpoints(node) {
    const breakpointValue = readAttribute(node, [
        'data-carousel-breakpoints',
        'data-breakpoint',
    ])

    if (breakpointValue === null) {
        return null
    }

    try {
        return JSON.parse(breakpointValue)
    } catch (error) {
        console.error('Invalid JSON in carousel breakpoints:', error)

        return null
    }
}

function readBreakpointsBase(node) {
    const value = readAttribute(node, ['data-carousel-breakpoints-base'])

    return value === 'container' ? 'container' : 'window'
}

function resolveCarouselId(swiperNode) {
    const existingCarouselId = readAttribute(swiperNode, ['data-carousel-id'])

    if (existingCarouselId !== null) {
        return existingCarouselId
    }

    const generatedCarouselId = `carousel-${Math.random().toString(36).slice(2, 10)}`

    swiperNode.setAttribute('data-carousel-id', generatedCarouselId)

    return generatedCarouselId
}

function readCarouselLabel(swiperNode, name) {
    const attributeName = `data-carousel-label-${name}`

    return (
        readAttribute(swiperNode, [attributeName]) ??
        swiperNode.ownerDocument.documentElement?.getAttribute(attributeName) ??
        ''
    )
}

function resolveCarouselLabels(swiperNode) {
    return {
        carousel: readCarouselLabel(swiperNode, 'carousel'),
        goToSlide: readCarouselLabel(swiperNode, 'go-to-slide'),
        nextSlide: readCarouselLabel(swiperNode, 'next-slide'),
        pause: readCarouselLabel(swiperNode, 'pause'),
        play: readCarouselLabel(swiperNode, 'play'),
        previousSlide: readCarouselLabel(swiperNode, 'previous-slide'),
        slide: readCarouselLabel(swiperNode, 'slide'),
    }
}

function prefersReducedMotion() {
    return (
        window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
    )
}

export function parseCarouselOptions(swiperNode) {
    const effect =
        readAttribute(swiperNode, ['data-carousel-effect']) ??
        (readBooleanAttribute(swiperNode, ['data-fade']) ? 'fade' : 'slide')

    const fadeEnabled =
        effect === 'fade' ||
        readBooleanAttribute(swiperNode, ['data-carousel-fade']) === true
    const slideCount = swiperNode.querySelectorAll(
        '.swiper-wrapper > .swiper-slide',
    ).length
    const loop =
        readBooleanAttribute(swiperNode, ['data-carousel-loop', 'data-loop']) ??
        false
    const autoplayRequested =
        readBooleanAttribute(swiperNode, [
            'data-carousel-autoplay',
            'data-auto',
        ]) ?? false
    const dragOverride = readBooleanAttribute(swiperNode, [
        'data-carousel-drag',
        'data-drag',
    ])
    const touchOverride = readBooleanAttribute(swiperNode, [
        'data-carousel-touch',
        'data-carousel-swipe',
    ])
    const wheelOverride = readBooleanAttribute(swiperNode, [
        'data-carousel-wheel',
        'data-wheel',
    ])
    const paginationOverride = readBooleanAttribute(swiperNode, [
        'data-carousel-pagination',
    ])
    const navigationOverride = readBooleanAttribute(swiperNode, [
        'data-carousel-navigation',
    ])
    const effectIsFade = fadeEnabled || effect === 'fade'
    const interactionEnabled = dragOverride ?? touchOverride ?? !effectIsFade

    return {
        align:
            readAttribute(swiperNode, ['data-carousel-align', 'data-align']) ??
            'center',
        autoplayDelay:
            readNumberAttribute(swiperNode, [
                'data-carousel-autoplay-delay',
                'data-delay',
            ]) ?? defaultAutoplayDelay,
        autoplayDisableOnInteraction:
            readBooleanAttribute(swiperNode, [
                'data-carousel-disable-on-interaction',
            ]) ?? true,
        autoplayEnabled: autoplayRequested && !prefersReducedMotion(),
        autoplayRequested,
        breakpoints: parseBreakpoints(swiperNode),
        breakpointsBase: readBreakpointsBase(swiperNode),
        carouselId: resolveCarouselId(swiperNode),
        labels: resolveCarouselLabels(swiperNode),
        effect: effectIsFade ? 'fade' : effect,
        fadeEnabled: effectIsFade,
        grabCursor: interactionEnabled,
        initialSlide:
            readNumberAttribute(swiperNode, ['data-carousel-initial-slide']) ??
            0,
        interactionEnabled,
        loop,
        navigationEnabled: navigationOverride,
        paginationEnabled: paginationOverride,
        pauseOnMouseEnter:
            readBooleanAttribute(swiperNode, [
                'data-carousel-pause-on-hover',
            ]) ?? true,
        perView: readSlidesPerView(swiperNode),
        rewind:
            readBooleanAttribute(swiperNode, ['data-carousel-rewind']) ?? false,
        rows: readNumberAttribute(swiperNode, ['data-carousel-rows']) ?? 1,
        slideCount,
        speed:
            readNumberAttribute(swiperNode, ['data-carousel-speed']) ??
            defaultCarouselSpeed,
        watchOverflow:
            readBooleanAttribute(swiperNode, [
                'data-carousel-watch-overflow',
            ]) ?? true,
        wheelEnabled: wheelOverride ?? false,
    }
}

export function resolveCarouselControls(
    swiperNode,
    options = parseCarouselOptions(swiperNode),
) {
    const scopedControlsSelector = `[data-carousel-controls="${options.carouselId}"]`
    const controls =
        swiperNode.querySelector('.swiper-controls') ??
        swiperNode.parentElement?.querySelector(scopedControlsSelector) ??
        swiperNode.parentElement?.querySelector('.swiper-controls') ??
        swiperNode
            .closest('[data-carousel-scope]')
            ?.querySelector(scopedControlsSelector) ??
        swiperNode.ownerDocument.querySelector(scopedControlsSelector)

    return {
        controls,
        dotsNode: controls?.querySelector('.swiper-pagination') ?? null,
        nextBtn: controls?.querySelector('.swiper-button-next') ?? null,
        prevBtn: controls?.querySelector('.swiper-button-prev') ?? null,
    }
}

function formatSlideNumberLabel(template, index) {
    return template
        .replace(':number', String(index + 1))
        .replace('{{index}}', String(index + 1))
}

function escapeAttribute(value) {
    return value.replace(/[&<>"']/g, (character) => {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[character]
    })
}

function buildPaginationRenderer(labels) {
    return function renderBullet(index, className) {
        const ariaLabel = escapeAttribute(
            formatSlideNumberLabel(labels.goToSlide, index),
        )

        return `<button type="button" class="${className}" data-carousel-bullet-index="${index}" aria-label="${ariaLabel}"></button>`
    }
}

function updateActiveSlides(swiperNode, swiperInstance) {
    const realIndex = swiperInstance.realIndex ?? swiperInstance.activeIndex
    const originalSlides = swiperNode.querySelectorAll(
        '.swiper-wrapper > .swiper-slide:not(.swiper-slide-duplicate)',
    )

    originalSlides.forEach((slide, index) => {
        slide.classList.toggle('swiper-slide-selected', index === realIndex)
    })
}

function bindPaginationBullets(swiperInstance, controls, options, signal) {
    if (!controls.dotsNode) {
        return
    }

    const bullets = controls.dotsNode.querySelectorAll(
        '.swiper-pagination-bullet',
    )

    bullets.forEach((bullet, index) => {
        if (bullet.dataset.carouselPaginationBound === options.carouselId) {
            return
        }

        bullet.dataset.carouselPaginationBound = options.carouselId
        bullet.addEventListener(
            'click',
            (event) => {
                event.preventDefault()

                if (swiperInstance.destroyed) {
                    return
                }

                const parsedBulletIndex = Number.parseInt(
                    bullet.dataset.carouselBulletIndex ?? '',
                    10,
                )
                const targetIndex = Number.isNaN(parsedBulletIndex)
                    ? index
                    : parsedBulletIndex

                if (
                    options.loop &&
                    typeof swiperInstance.getSlideIndexByData === 'function'
                ) {
                    swiperInstance.slideTo(
                        swiperInstance.getSlideIndexByData(targetIndex),
                    )

                    return
                }

                swiperInstance.slideTo(targetIndex)
            },
            { signal },
        )
    })
}

function toggleCarousel(swiperNode, swiperInstance, enabled) {
    swiperNode.classList.toggle('swiper-disabled', !enabled)

    if (!swiperInstance.autoplay) {
        return
    }

    if (enabled && swiperNode.dataset.carouselAutoplayPaused !== 'true') {
        swiperInstance.autoplay.start()

        return
    }

    swiperInstance.autoplay.stop()
}

function keepCarouselAutoplayRunning(swiperNode, swiperInstance, options) {
    if (
        !options.autoplayEnabled ||
        swiperInstance.destroyed ||
        swiperNode.classList.contains('swiper-disabled') ||
        swiperNode.dataset.carouselAutoplayPaused === 'true' ||
        !swiperInstance.autoplay
    ) {
        return
    }

    window.setTimeout(() => {
        if (
            swiperInstance.destroyed ||
            swiperNode.classList.contains('swiper-disabled') ||
            swiperNode.dataset.carouselAutoplayPaused === 'true'
        ) {
            return
        }

        swiperInstance.autoplay.start()
    }, 0)
}

function updateAutoplayControl(toggle, labels, paused) {
    toggle.setAttribute('aria-pressed', paused ? 'true' : 'false')
    toggle.setAttribute('aria-label', paused ? labels.play : labels.pause)
    toggle.textContent = paused ? labels.play : labels.pause
}

function bindAutoplayControl(
    swiperNode,
    swiperInstance,
    controls,
    options,
    signal,
) {
    if (!options.autoplayEnabled || !swiperInstance.autoplay) {
        return
    }

    const host = controls.controls ?? swiperNode.parentElement ?? swiperNode
    const toggleSelector = `[data-carousel-autoplay-toggle="${options.carouselId}"]`
    const toggle =
        host.querySelector(toggleSelector) ??
        swiperNode.ownerDocument.createElement('button')

    if (!toggle.isConnected) {
        toggle.className = 'swiper-autoplay-toggle'
        toggle.setAttribute('data-carousel-autoplay-toggle', options.carouselId)
        toggle.setAttribute('type', 'button')
        host.append(toggle)
    }

    const paused = swiperNode.dataset.carouselAutoplayPaused === 'true'

    updateAutoplayControl(toggle, options.labels, paused)

    if (paused) {
        swiperInstance.autoplay.stop()
    }

    toggle.addEventListener(
        'click',
        () => {
            const paused = swiperNode.dataset.carouselAutoplayPaused !== 'true'

            swiperNode.dataset.carouselAutoplayPaused = paused
                ? 'true'
                : 'false'
            updateAutoplayControl(toggle, options.labels, paused)

            if (paused) {
                swiperInstance.autoplay.stop()

                return
            }

            if (!swiperNode.classList.contains('swiper-disabled')) {
                swiperInstance.autoplay.start()
            }
        },
        { signal },
    )
}

function createVisibilityObserver(swiperNode, swiperInstance) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            toggleCarousel(swiperNode, swiperInstance, entry.isIntersecting)
        })
    })

    observer.observe(swiperNode)

    return observer
}

function bindImageRefresh(swiperNode, swiperInstance, signal) {
    const images = swiperNode.querySelectorAll('img')

    images.forEach((imageNode) => {
        imageNode.addEventListener(
            'load',
            () => {
                swiperInstance.update()
                toggleCarousel(swiperNode, swiperInstance, true)
            },
            { signal },
        )
    })
}

export function buildSwiperSettings(swiperNode, options, controls, signal) {
    const modules = [A11y, Keyboard]
    const settings = {
        a11y: {
            containerMessage: options.labels.carousel,
            containerRole: 'region',
            containerRoleDescriptionMessage: options.labels.carousel,
            enabled: true,
            nextSlideMessage: options.labels.nextSlide,
            prevSlideMessage: options.labels.previousSlide,
            slideLabelMessage: options.labels.slide,
        },
        allowTouchMove: options.interactionEnabled,
        centeredSlides: options.align === 'center',
        grabCursor: options.grabCursor,
        initialSlide: options.initialSlide,
        keyboard: {
            enabled: true,
            onlyInViewport: true,
            pageUpDown: false,
        },
        loop: options.rows > 1 ? false : options.loop,
        observeParents: true,
        observer: true,
        // A drag that starts on a link moves the slides; it does not open the link.
        preventClicks: options.interactionEnabled,
        preventClicksPropagation: false,
        rewind: options.loop ? false : options.rewind,
        slidesPerView: options.fadeEnabled ? 1 : options.perView,
        spaceBetween: 0,
        speed: options.speed,
        watchOverflow: options.watchOverflow,
        watchSlidesProgress: true,
    }

    if (options.breakpoints) {
        settings.breakpoints = options.breakpoints
        settings.breakpointsBase = options.breakpointsBase
    }

    if (options.rows > 1) {
        modules.push(Grid)
        settings.grid = {
            fill: 'row',
            rows: options.rows,
        }
    }

    if (
        (options.navigationEnabled ??
            Boolean(controls.prevBtn || controls.nextBtn)) &&
        (controls.prevBtn || controls.nextBtn)
    ) {
        modules.push(Navigation)
        settings.navigation = {
            disabledClass: 'swiper-button-disabled',
            nextEl: controls.nextBtn,
            prevEl: controls.prevBtn,
        }
    }

    if (
        (options.paginationEnabled ?? Boolean(controls.dotsNode)) &&
        controls.dotsNode
    ) {
        modules.push(Pagination)
        settings.pagination = {
            bulletActiveClass: 'swiper-pagination-bullet-active',
            bulletClass: 'swiper-pagination-bullet',
            clickable: false,
            el: controls.dotsNode,
            renderBullet: buildPaginationRenderer(options.labels),
        }
    }

    if (options.autoplayEnabled) {
        modules.push(Autoplay)
        settings.autoplay = {
            delay: options.autoplayDelay,
            disableOnInteraction: options.autoplayDisableOnInteraction,
            pauseOnMouseEnter: options.pauseOnMouseEnter,
            stopOnLastSlide: false,
        }
    }

    if (options.fadeEnabled) {
        modules.push(EffectFade)
        settings.centeredSlides = true
        settings.effect = 'fade'
        settings.fadeEffect = {
            crossFade: true,
        }
    }

    if (options.wheelEnabled) {
        modules.push(Mousewheel)
        settings.mousewheel = {
            forceToAxis: true,
            releaseOnEdges: true,
        }
    }

    settings.modules = modules
    settings.on = {
        init() {
            swiperNode.classList.add('swiper-ready')
            updateActiveSlides(swiperNode, this)
            bindPaginationBullets(this, controls, options, signal)
            bindAutoplayControl(swiperNode, this, controls, options, signal)
            keepCarouselAutoplayRunning(swiperNode, this, options)
        },
        autoplayStop() {
            keepCarouselAutoplayRunning(swiperNode, this, options)
        },
        paginationRender() {
            bindPaginationBullets(this, controls, options, signal)
        },
        paginationUpdate() {
            bindPaginationBullets(this, controls, options, signal)
        },
        resize() {
            this.update()
        },
        slideChange() {
            updateActiveSlides(swiperNode, this)
            bindPaginationBullets(this, controls, options, signal)
            keepCarouselAutoplayRunning(swiperNode, this, options)
        },
        slideChangeTransitionEnd() {
            keepCarouselAutoplayRunning(swiperNode, this, options)
        },
    }

    return settings
}

export function destroyCarousel(swiperNode) {
    const carousel = carouselStore.get(swiperNode)

    if (!carousel) {
        return
    }

    carousel.abortController.abort()
    carousel.observer?.disconnect()

    if (carousel.swiper && !carousel.swiper.destroyed) {
        carousel.swiper.destroy(true, true)
    }

    delete swiperNode.swiper
    delete swiperNode.dataset.initialized
    swiperNode.classList.remove('swiper-disabled', 'swiper-ready')
    carouselStore.delete(swiperNode)
}

export function initCarousel(swiperNode) {
    if (
        !(swiperNode instanceof HTMLElement) ||
        !swiperNode.querySelector('.swiper-wrapper')
    ) {
        return null
    }

    destroyCarousel(swiperNode)

    const options = parseCarouselOptions(swiperNode)
    const controls = resolveCarouselControls(swiperNode, options)
    const abortController = new AbortController()
    const settings = buildSwiperSettings(
        swiperNode,
        options,
        controls,
        abortController.signal,
    )
    const swiper = new Swiper(swiperNode, settings)

    bindImageRefresh(swiperNode, swiper, abortController.signal)

    swiperNode.addEventListener(
        'enable-carousel',
        () => toggleCarousel(swiperNode, swiper, true),
        { signal: abortController.signal },
    )

    swiperNode.addEventListener(
        'disable-carousel',
        () => toggleCarousel(swiperNode, swiper, false),
        { signal: abortController.signal },
    )

    const observer = createVisibilityObserver(swiperNode, swiper)

    carouselStore.set(swiperNode, {
        abortController,
        observer,
        options,
        swiper,
    })

    swiperNode.dataset.initialized = 'true'
    swiperNode.swiper = swiper

    return swiper
}

export function initCarousels(root = document) {
    const carousels = root.querySelectorAll('.swiper')

    carousels.forEach((carouselNode) => {
        if (!carouselNode.dataset.initialized) {
            initCarousel(carouselNode)
        }
    })
}

if (typeof document !== 'undefined') {
    initCarousels()

    document.addEventListener('livewire:navigated', () => {
        initCarousels()
    })
}
