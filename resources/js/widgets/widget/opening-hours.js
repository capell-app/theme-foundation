/**
 * opening-hours.js
 *
 * A page can be stored and shown again hours later, so "open now" is worked out once more in the browser, by the
 * hours and the time zone the owner entered.
 *
 * Expected markup contract:
 * - Container `[data-opening-hours]` with JSON: `zone`, `spans` (start and length in minutes from Monday 0:00),
 *   `closedDates` (`2026-12-25`) and `words`. The container's `data-availability-state` becomes `open` or `closed`.
 * - The container gets `data-opening-ready` once the sums are done. The theme hides it until then, because the words
 *   in a stored page may be hours old.
 * - Inside it `[data-opening-state]` and, optionally, `[data-opening-text]`.
 *
 * The sums are those of the theme that printed the markup (`Capell\ThemeBusiness\Support\OpeningHours`).
 */

const DAY = 1440
const WEEK = 7 * DAY
const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']

const clock = (minutes) =>
    `${Math.floor((minutes % DAY) / 60)}:${String(minutes % 60).padStart(2, '0')}`

/** The minute of the week, from Monday 0:00, and the date, as a clock in the zone shows them. */
export function localTime(moment, zone) {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-GB', {
            timeZone: zone,
            weekday: 'short',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(moment)
            .map(({ type, value }) => [type, value]),
    )

    return {
        now:
            weekdays.indexOf(parts.weekday) * DAY +
            Number(parts.hour) * 60 +
            Number(parts.minute),
        date: `${parts.year}-${parts.month}-${parts.day}`,
    }
}

const dateAfter = (date, days) =>
    new Date(Date.parse(`${date}T00:00:00Z`) + days * DAY * 60_000)
        .toISOString()
        .slice(0, 10)

export function openingAt({ spans, closedDates = [], words, zone }, moment) {
    const { now, date } = localTime(moment, zone)
    const day = (minutes) => Math.floor(minutes / DAY)
    const isClosedDate = (days) => closedDates.includes(dateAfter(date, days))
    const span = spans.find(([start, length]) => {
        const since = (now - start + WEEK) % WEEK

        // Open for longer than today has lasted means it opened yesterday.
        return since < length && !isClosedDate(since > now % DAY ? -1 : 0)
    })

    if (span) {
        const [start, length] = span
        const line = day(start) === day(now) ? words.today : words.until

        return {
            open: true,
            state: words.open,
            text:
                length >= DAY
                    ? words.allDay
                    : line
                          .replace(':from', clock(start))
                          .replace(':to', clock(start + length)),
        }
    }

    return {
        open: false,
        state: isClosedDate(0) ? words.closedToday : words.closed,
        text: words.closedText || nextOpening(),
    }

    function nextOpening() {
        const openings = spans
            .map(([start]) => now + ((start - now + WEEK) % WEEK))
            .filter((opens) => !isClosedDate(day(opens) - day(now)))

        // So far off that a weekday would not name it.
        if (!openings.length) {
            return ''
        }

        const opens = Math.min(...openings)
        const line =
            [words.opensToday, words.opensTomorrow][day(opens) - day(now)] ??
            words.opensDay.replace(':day', words.days[day(opens) % 7])

        return line.replace(':time', clock(opens))
    }
}

function write(element, text) {
    if (element && element.textContent.trim() !== text) {
        element.textContent = text
    }
}

export function refreshOpeningHours(root = document, moment = new Date()) {
    root.querySelectorAll('[data-opening-hours]').forEach((container) => {
        const hours = JSON.parse(container.dataset.openingHours)

        if (!hours.spans?.length) {
            return
        }

        const { open, state, text } = openingAt(hours, moment)

        container.dataset.availabilityState = open ? 'open' : 'closed'
        write(container.querySelector('[data-opening-state]'), state)
        write(container.querySelector('[data-opening-text]'), text)
        container.dataset.openingReady = ''
    })
}

if (typeof document !== 'undefined') {
    refreshOpeningHours()
    setInterval(refreshOpeningHours, 60_000)
    document.addEventListener('livewire:navigated', () => refreshOpeningHours())
}
