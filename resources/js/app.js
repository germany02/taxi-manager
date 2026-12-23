const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
const running = new WeakMap()

function grouped(value) {
    const rounded = Math.round(value)
    const sign = rounded < 0 ? '-' : ''
    const digits = Math.abs(rounded).toString()

    return sign + digits.replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
}

function formatValue(value, format) {
    if (format === 'money') {
        return `${grouped(value)} FCFA`
    }

    if (format === 'percent') {
        return `${Math.round(value)} %`
    }

    return grouped(value)
}

function animateNumber(element) {
    const target = Number(element.dataset.value)

    if (!Number.isFinite(target)) {
        return
    }

    const format = element.dataset.format || 'count'
    const previous = Number(element.dataset.current)
    const start = Number.isFinite(previous) ? previous : 0

    if (reduceMotion || start === target) {
        element.textContent = formatValue(target, format)
        element.dataset.current = String(target)

        return
    }

    const existing = running.get(element)

    if (existing) {
        cancelAnimationFrame(existing)
    }

    const duration = 700
    const startedAt = performance.now()

    const tick = (now) => {
        const progress = Math.min((now - startedAt) / duration, 1)
        const eased = 1 - (1 - progress) ** 3
        const value = start + (target - start) * eased

        element.textContent = formatValue(value, format)

        if (progress < 1) {
            running.set(element, requestAnimationFrame(tick))

            return
        }

        element.textContent = formatValue(target, format)
        element.dataset.current = String(target)
        running.delete(element)
    }

    running.set(element, requestAnimationFrame(tick))
}

function animateNumbers() {
    document.querySelectorAll('[data-count-up]').forEach((element) => {
        if (Number(element.dataset.current) === Number(element.dataset.value)) {
            return
        }

        animateNumber(element)
    })
}

function animateBars() {
    document.querySelectorAll('[data-bar]').forEach((bar) => {
        const width = `${bar.dataset.width}%`

        if (bar.dataset.currentWidth === bar.dataset.width) {
            return
        }

        if (reduceMotion) {
            bar.style.width = width
            bar.dataset.currentWidth = bar.dataset.width

            return
        }

        bar.style.transition = 'none'
        bar.style.width = '0%'

        requestAnimationFrame(() => {
            bar.style.transition = 'width 700ms cubic-bezier(0.22, 1, 0.36, 1)'
            bar.style.width = width
            bar.dataset.currentWidth = bar.dataset.width
        })
    })
}

function refreshDashboard() {
    animateNumbers()
    animateBars()
}

function startClock() {
    const time = document.querySelector('[data-clock-time]')
    const date = document.querySelector('[data-clock-date]')

    if (!time || !time.dataset.serverTime) {
        return
    }

    const offset = Date.parse(time.dataset.serverTime) - Date.now()
    const zone = time.dataset.timezone || 'UTC'

    const render = () => {
        const current = new Date(Date.now() + offset)
        const clock = new Intl.DateTimeFormat('fr-FR', {
            timeZone: zone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(current)
        const part = (type) => clock.find((item) => item.type === type)?.value ?? '00'

        time.textContent = `${part('hour')}:${part('minute')}:${part('second')}`

        if (date) {
            const formatted = new Intl.DateTimeFormat('fr-FR', {
                timeZone: zone,
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            }).format(current)

            date.textContent = formatted.charAt(0).toUpperCase() + formatted.slice(1)
        }
    }

    render()
    window.setInterval(render, 1000)
}

function closeSidebar() {
    const sidebar = document.querySelector('#sidebar')

    if (sidebar) {
        sidebar.checked = false
    }
}

function bindShell() {
    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('aside a')) {
            closeSidebar()
        }

        document.querySelectorAll('details[data-user-menu][open]').forEach((menu) => {
            if (event.target instanceof Node && !menu.contains(event.target)) {
                menu.open = false
            }
        })
    })

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return
        }

        closeSidebar()

        document.querySelectorAll('details[open]').forEach((menu) => {
            menu.open = false
        })
    })
}

let livewireBound = false

function bindLivewire() {
    if (livewireBound || !window.Livewire) {
        return
    }

    livewireBound = true

    let frame = 0

    window.Livewire.hook('morph.updated', () => {
        cancelAnimationFrame(frame)
        frame = requestAnimationFrame(refreshDashboard)
    })
}

document.addEventListener('livewire:initialized', bindLivewire)

refreshDashboard()
startClock()
bindShell()
bindLivewire()
