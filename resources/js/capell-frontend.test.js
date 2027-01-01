import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'

const markup = (fixed = true) => `
    <div data-carousel ${fixed ? 'data-carousel-fixed-controls' : ''}>
        <button data-carousel-prev></button>
        <button data-carousel-next></button>
        <ul data-carousel-track>
            <li><a data-carousel-title>Short</a></li>
            <li><a data-carousel-title>A title that is cut off</a></li>
        </ul>
    </div>`

const size = (element, scrollWidth, clientWidth) => {
    Object.defineProperty(element, 'scrollWidth', { value: scrollWidth })
    Object.defineProperty(element, 'clientWidth', { value: clientWidth })
}

let reducedMotion = false

const mount = ({ fixed = true, scrollWidth = 600 } = {}) => {
    document.body.innerHTML = markup(fixed)
    const track = document.querySelector('[data-carousel-track]')
    const [short, long] = document.querySelectorAll('[data-carousel-title]')

    size(track, scrollWidth, 300)
    size(short, 100, 200)
    size(long, 400, 200)
    track.scrollBy = vi.fn(({ left }) => {
        track.scrollLeft = Math.max(0, Math.min(300, track.scrollLeft + left))
        track.dispatchEvent(new Event('scroll'))
    })
    document.dispatchEvent(new Event('livewire:navigated'))

    return {
        carousel: document.querySelector('[data-carousel]'),
        next: document.querySelector('[data-carousel-next]'),
        prev: document.querySelector('[data-carousel-prev]'),
        track,
    }
}

beforeAll(async () => {
    window.matchMedia = (query) => ({
        matches: reducedMotion && query.includes('reduce'),
        addEventListener: () => {},
    })
    await import('./capell-frontend.js')
})

beforeEach(() => {
    reducedMotion = false
})

describe('carousel with fixed controls', () => {
    it('keeps the buttons in place and marks the one that cannot move', () => {
        const { carousel, next, prev } = mount()

        expect(carousel.dataset.carouselScrollable).toBe('true')
        expect(prev.getAttribute('aria-disabled')).toBe('true')
        expect(next.getAttribute('aria-disabled')).toBe('false')

        next.click()
        next.click()

        expect(prev.getAttribute('aria-disabled')).toBe('false')
        expect(next.getAttribute('aria-disabled')).toBe('true')
        expect(next.classList.contains('hidden')).toBe(false)
    })

    it('reports a list that fits as not scrollable', () => {
        expect(
            mount({ scrollWidth: 300 }).carousel.dataset.carouselScrollable,
        ).toBe('false')
    })

    it('moves at once when reduced motion is asked for', () => {
        const { next, track } = mount()
        next.click()
        expect(track.scrollBy.mock.lastCall[0].behavior).toBe('smooth')

        reducedMotion = true
        next.click()
        expect(track.scrollBy.mock.lastCall[0].behavior).toBe('auto')
    })

    it('unfolds only a cut-off title, until Escape folds it away', () => {
        const { carousel } = mount()
        const [short, long] = carousel.querySelectorAll('li')

        expect(short.hasAttribute('data-title-fits')).toBe(true)
        expect(long.hasAttribute('data-title-fits')).toBe(false)

        document.body.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
        )
        expect(carousel.hasAttribute('data-titles-dismissed')).toBe(true)

        long.dispatchEvent(new Event('pointerover', { bubbles: true }))
        expect(carousel.hasAttribute('data-titles-dismissed')).toBe(false)
    })

    it('works again on markup restored from the navigation history', () => {
        const restored = mount().carousel.outerHTML
        document.body.innerHTML = restored
        const track = document.querySelector('[data-carousel-track]')
        size(track, 600, 300)
        track.scrollBy = vi.fn()
        document.dispatchEvent(new Event('livewire:navigated'))

        document.querySelector('[data-carousel-next]').click()

        expect(track.scrollBy).toHaveBeenCalledOnce()
    })
})

it('still hides the buttons of other carousels at either end', () => {
    const { next, prev } = mount({ fixed: false })

    expect(prev.classList.contains('hidden')).toBe(true)
    expect(next.classList.contains('hidden')).toBe(false)
})

it('changes the words beside a price to those the page carries', () => {
    document.body.innerHTML = `
        <div class="capell-modern-pricing-table">
            <button data-billing-toggle></button>
            <div class="pricing-grid" data-billing="monthly" data-period-monthly="/Monat" data-period-annual="/Jahr">
                <div class="pricing-plan" data-price-monthly="49" data-price-annual="490">
                    <span class="plan-price">€49</span><span class="billing-period">/Monat</span>
                </div>
            </div>
        </div>`
    const toggle = document.querySelector('[data-billing-toggle]')
    const words = () =>
        document.querySelector('.pricing-plan').textContent.trim()

    toggle.click()
    expect(words()).toBe('€490/Jahr')

    toggle.click()
    expect(words()).toBe('€49/Monat')
})

it('keeps the words beside a price when an older copy of the view carries none', () => {
    document.body.innerHTML = `
        <div class="capell-modern-pricing-table">
            <button data-billing-toggle></button>
            <div class="pricing-grid" data-billing="monthly">
                <div class="pricing-plan" data-price-monthly="49" data-price-annual="490">
                    <span class="plan-price">€49</span><span class="billing-period">/month</span>
                </div>
            </div>
        </div>`
    const toggle = document.querySelector('[data-billing-toggle]')
    const words = () =>
        document.querySelector('.pricing-plan').textContent.trim()

    toggle.click()
    expect(words()).toBe('€490/year')

    toggle.click()
    expect(words()).toBe('€49/month')
})

it('shows only the questions of the chosen category, and all of them again', () => {
    document.body.innerHTML = `
        <section class="capell-modern-faq-section">
            <button data-faq-category-tab data-category="all" aria-pressed="true"></button>
            <button data-faq-category-tab data-category="Delivery" aria-pressed="false"></button>
            <div class="faq-item" data-category="Delivery">When do you deliver?</div>
            <div class="faq-item" data-category="Payment">How can I pay?</div>
        </section>`
    const [all, delivery] = document.querySelectorAll('[data-faq-category-tab]')
    const shown = () =>
        [...document.querySelectorAll('.faq-item')]
            .filter((item) => !item.hidden)
            .map((item) => item.textContent)

    delivery.click()
    expect(shown()).toEqual(['When do you deliver?'])
    expect(delivery.getAttribute('aria-pressed')).toBe('true')
    expect(all.getAttribute('aria-pressed')).toBe('false')

    all.click()
    expect(shown()).toEqual(['When do you deliver?', 'How can I pay?'])
})

it('moves the testimonials by arrow and dot, and round from the last to the first', () => {
    document.body.innerHTML = `
        <div class="layout-builder-testimonials-carousel">
            <div class="carousel-container">
                <div class="carousel-slide"></div>
                <div class="carousel-slide"></div>
                <div class="carousel-slide"></div>
            </div>
            <button data-carousel-direction="-1"></button>
            <button data-carousel-direction="1"></button>
            <button class="carousel-dot is-active" data-carousel-slide="0"></button>
            <button class="carousel-dot" data-carousel-slide="1"></button>
            <button class="carousel-dot" data-carousel-slide="2"></button>
        </div>`
    const next = document.querySelector('[data-carousel-direction="1"]')
    const dots = [...document.querySelectorAll('.carousel-dot')]
    const active = () =>
        dots.findIndex((dot) => dot.classList.contains('is-active'))
    const offset = () =>
        document.querySelector('.carousel-container').style.transform

    next.click()
    expect(active()).toBe(1)
    expect(offset()).toBe('translateX(-100%)')

    dots[2].click()
    expect(active()).toBe(2)

    next.click()
    expect(active()).toBe(0)
    expect(offset()).toMatch(/^translateX\(-?0%\)$/)
})
