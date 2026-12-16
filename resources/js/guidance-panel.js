function currentModal() {
    const dialogs = document.querySelectorAll('.fi-modal-open[aria-modal="true"]')
    return dialogs[dialogs.length - 1]
}

// Re-resolve by name after Livewire replaces a field or a repeater row.
function findTarget({target, nextRoute, advanceOn}) {
    const tab = target.startsWith('tab:') && CSS.escape(target.slice(4))
    const root = currentModal() ?? document
    const targets = root.querySelectorAll(tab
        ? 'button[data-tab-key="' + tab + '"], button[data-tab-key^="' + tab + '::"]'
        : '[data-guidance="' + CSS.escape(target) + '"]')
    return Array.from(targets).find(element =>
        element.getClientRects().length && getComputedStyle(element).visibility === 'visible'
        && !element.closest('[hidden], [inert], [aria-hidden="true"], [disabled], [aria-disabled="true"]')
        && (advanceOn !== 'valid' || fieldState(element) !== null)
        && (!nextRoute || (element.matches('a[href]:not([download])') && element.origin === location.origin
            && (!element.target || element.target === '_self')))
    )
}

// Driver accepts HTML. Guide authors supply plain text.
function asText(value) {
    const span = document.createElement('span')
    span.textContent = value
    return span.innerHTML
}

// The host owns navigation. Only a normal click on a same-tab link can carry a tour.
const continuation = 'suitemod.guidance.next'
function followLink(scope, route) {
    return (element, step, {signal}) => {
        element?.addEventListener('click', event => {
            if (!event.isTrusted || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return
            const url = new URL(element.href)
            if (url.origin !== location.origin || url.href === location.href) return
            try {
                sessionStorage.setItem(continuation, JSON.stringify({
                    scope, route, path: url.pathname + url.search, expires: Date.now() + 30000,
                }))
            } catch { /* Storage may be disabled. The link still works. */ }
        }, {capture: true, signal})
    }
}

function shouldContinue(scope, route) {
    try {
        const value = sessionStorage.getItem(continuation)
        if (!value) return false
        sessionStorage.removeItem(continuation)
        const next = JSON.parse(value)
        return next.scope === scope && next.route === route && next.expires > Date.now()
            && next.path === location.pathname + location.search
    } catch {
        return false
    }
}

// Inspect the current field only. Reading validity does not trigger form validation or submit.
function fieldState(field) {
    const controls = Array.from(field.querySelectorAll('input, select, textarea'))
        .filter(control => control.willValidate && control.getClientRects().length
            && !control.matches('[type="submit"], [type="image"], input[role="combobox"]'))
    if (!controls.length) return null
    if (field.matches('[aria-invalid="true"]') || controls.some(control =>
        control.validity.badInput || control.matches('[aria-invalid="true"]')
    )) return 'invalid'

    const filled = controls.every(control => control.matches('[type="radio"], [type="checkbox"]'))
        ? controls.some(control => control.checked)
        : controls.every(control => control.value.trim() !== '')
    if (!filled) return 'empty'
    return controls.every(control => control.validity.valid) ? 'ready' : 'invalid'
}

function describe(step, hint) {
    return asText(step.description) + '<span class="smh-step-hint" role="status">' + asText(hint) + '</span>'
}

// Driver marks highlighted elements as dialog triggers, including plain Filament wrappers.
function correctWrapperAria(element) {
    if (element?.matches('[aria-controls="driver-popover-content"]:is(div, section, span, th, td):not([role])')) {
        element.removeAttribute('aria-expanded')
    }
}

function requiredInput(step, hints) {
    function watch(field, _, {driver, signal}) {
        if (!field) return
        correctWrapperAria(field)
        let previous
        const sync = () => {
            if (signal.aborted || !field.isConnected) return
            const state = fieldState(field)
            if (state === previous) return
            previous = state
            driver.updatePopover({
                disableButtons: state === 'ready' ? [] : ['next'],
                description: describe(step, hints[state ?? 'invalid']),
            })
        }
        field.addEventListener('input', sync, {signal})
        field.addEventListener('change', sync, {signal})
        // Livewire may replace a control or report a validation error without a change event.
        const observer = new MutationObserver(sync)
        observer.observe(field, {subtree: true, childList: true, attributes: true, attributeFilter: [
            'aria-invalid', 'disabled', 'readonly', 'required', 'min', 'max', 'step', 'pattern', 'value', 'checked', 'selected',
        ]})
        signal.addEventListener('abort', () => observer.disconnect(), {once: true})
        sync()
    }

    return {
        onHighlighted: watch,
        onElementReplaced: watch,
        popover: {
            title: asText(step.title),
            description: describe(step, hints.empty),
            disableButtons: ['next'],
            onNextClick: (field, _, {driver}) => {
                if (field?.isConnected && fieldState(field) === 'ready') driver.moveNext()
            },
        },
    }
}

function tourStep(step, scope, highlightOnly, hints) {
    const mode = highlightOnly ? 'view' : (step.nextRoute ? 'click' : step.advanceOn ?? 'view')
    const base = {
        element: () => findTarget(step),
        disableActiveInteraction: mode === 'view',
        focus: mode === 'click' || mode === 'valid' ? 'element' : 'popover',
        waitForElement: step.deferred ? 4000 : 0,
        skipMissingElement: !step.deferred,
    }
    if (mode === 'valid') return {...base, ...requiredInput(step, hints)}
    const title = asText(step.title)
    if (mode === 'click') {
        const follow = step.nextRoute ? followLink(scope, step.nextRoute) : undefined
        return {
            ...base,
            advanceOn: step.nextRoute ? false : 'click',
            onHighlightStarted: follow,
            onElementReplaced: follow ?? correctWrapperAria,
            popover: {title, description: asText(step.description), instruction: asText(hints.click), showButtons: ['previous', 'close']},
        }
    }
    return {
        ...base,
        advanceOn: mode === 'change' ? 'change' : false,
        popover: {title, description: describe(step, hints[mode])},
    }
}

// Resolve the stopped control against fresh permissions and the current form.
function resumeIndex(steps, target) {
    const index = steps.findIndex(step => step.target === target)
    if (index < 0 || !findTarget(steps[index])) return -1
    for (let i = 0; i < index; i++) {
        if (steps[i].advanceOn !== 'valid') continue
        const field = findTarget(steps[i])
        if (field && fieldState(field) !== 'ready') return i
    }
    return index
}

export default function guidancePanel(source, {hints, highlight, ...labels}, scope, route) {
    const desktop = matchMedia('(min-width: 72rem)')
    let driver
    let resize
    let generation = 0
    let paused

    function clearPause() {
        paused?.remove()
        paused = null
    }

    return {
        collapsed: false,
        steps: [],
        requiresInput: false,
        failed: false,
        init() {
            resize = () => {
                if (this.$refs.panel.open) {
                    this.$refs.panel.close()
                    this.expand()
                }
            }
            desktop.addEventListener('change', resize)
            if (shouldContinue(scope, route)) this.$nextTick(() => this.$wire.open(null, true))
        },
        destroy() {
            desktop.removeEventListener('change', resize)
            clearPause()
            generation++
            driver?.destroy()
        },
        endTour(event) {
            if (!driver) return
            // Filament also listens for Escape and could discard a pending modal form.
            event.preventDefault()
            event.stopPropagation()
            driver.destroy()
        },
        preventImplicitSubmit(event) {
            if (!event.isComposing && driver?.getActiveElement()?.contains(event.target)
                && event.target.matches('input:not([role="combobox"])')) event.preventDefault()
        },
        linkGuides(article, helpUrl) {
            // Query-only Markdown links are relative to Help, even inside a form drawer.
            for (const link of article.querySelectorAll('a[href^="?guide="]')) {
                link.href = new URL(link.getAttribute('href'), helpUrl).href
                link.target = '_blank'
                link.rel = 'noopener'
            }
        },
        expand() {
            this.collapsed = false
            const panel = this.$refs.panel
            if (!panel.open) {
                desktop.matches ? panel.show() : panel.showModal()
            }
            panel.querySelector('button')?.focus({preventScroll: true})
        },
        async backToHelp(target, scrollTop) {
            // Refresh access before restoring the reader's place in the drawer.
            await this.$wire.open()
            await this.$nextTick()
            const panel = this.$refs.panel
            if (!panel?.open) return
            const button = panel.querySelector('[data-highlight="' + CSS.escape(target) + '"]')
            if (!button) return
            button.focus({preventScroll: true})
            panel.querySelector('.smh-panel-body').scrollTop = scrollTop
        },
        dismiss() {
            generation++
            clearPause()
            driver?.destroy()
            this.collapsed = false
            this.$refs.panel.close()
        },
        minimize() {
            this.dismiss()
            this.collapsed = true
            this.$nextTick(() => this.$root.querySelector('.smh-restore')?.focus({preventScroll: true}))
        },
        pause(steps, index) {
            const target = steps[index].target
            const modal = currentModal()
            const widget = this.$refs.resume.content.firstElementChild.cloneNode(true)
            const button = widget.querySelector('.smh-continue')
            const dismiss = widget.querySelector('.smh-dismiss')
            // Inside Filament's focus trap, a live field can redraw the wizard's children.
            const host = modal?.querySelector('.fi-modal-window') ?? document.body
            const observer = modal && new MutationObserver(() => {
                if (host.isConnected && !widget.isConnected) host.append(widget)
            })
            host.append(widget)
            observer?.observe(host, {childList: true})
            modal?.addEventListener('modal-closed', clearPause)
            paused = {
                target,
                // The original tab and opener are outside an open wizard's focus trap.
                previous: steps.slice(0, index).map(step => step.target),
                remove() {
                    observer?.disconnect()
                    modal?.removeEventListener('modal-closed', clearPause)
                    widget.remove()
                },
            }
            widget.querySelector('small').textContent = hints.position
                .replace('{{current}}', index + 1).replace('{{total}}', steps.length)
            // Only the steps before the current one count towards the ring.
            widget.querySelector('circle:last-child').setAttribute('stroke-dasharray', (index / steps.length * 100) + ' 100')
            button.onclick = async () => {
                button.disabled = dismiss.disabled = true
                try {
                    await this.$wire.open(target, true)
                } finally {
                    button.disabled = dismiss.disabled = false
                }
            }
            dismiss.onclick = () => {
                clearPause()
                const focus = modal?.querySelector('button:not(:disabled)') ?? this.$root.querySelector('.smh-trigger')
                focus?.focus({preventScroll: true})
            }
            this.$nextTick(() => button.focus())
        },
        async showGuide({steps, target, tour}) {
            const request = ++generation
            await this.$nextTick()
            if (request !== generation) return
            // A modal may have closed while the resume request was in flight.
            if (tour && target && paused?.target !== target) return
            this.failed = false
            const resume = tour && target ? paused : null
            clearPause()
            const visible = steps.filter(findTarget)
            this.steps = visible
            const available = steps.filter(step => step.deferred || visible.includes(step))
            this.requiresInput = available.some(step => step.advanceOn === 'valid')
            if (!tour && !target) {
                this.expand()
                return
            }
            let selected = available
            if (!tour) selected = visible.filter(step => target === step.target)
            if (resume) selected = steps.filter(step => available.includes(step) || resume.previous.includes(step.target))
            const start = resume ? resumeIndex(selected, resume.target) : 0
            if (!selected.length || start < 0) {
                this.failed = steps.length > 0
                this.expand()
                return
            }

            try {
                const library = await import(source)
                if (request !== generation) return
                const panel = this.$refs.panel
                const scrollTop = tour ? 0 : panel.querySelector('.smh-panel-body').scrollTop
                if (panel.open) {
                    // Some browsers remove closed dialogs from the top layer immediately.
                    if (CSS.supports('overlay: auto')) panel.close()
                    else panel.classList.add('smh-leaving')
                    const slide = panel.getAnimations().find(animation => animation.transitionProperty === 'translate')
                    if (slide) await Promise.allSettled([slide.finished])
                    if (panel.open && request === generation) panel.close()
                    panel.classList.remove('smh-leaving')
                    if (request !== generation) return
                }

                // Back never undoes a wizard action or leaves the current modal.
                const canGoBack = index => index > 0 && !!findTarget(selected[index - 1])
                let canPause = tour && selected.length > 1
                driver = library.driver({
                    ...(tour ? labels : highlight),
                    animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
                    showProgress: selected.length > 1,
                    onHighlighted: correctWrapperAria,
                    onElementReplaced: correctWrapperAria,
                    waitForRemovedElement: 1000,
                    onPopoverRender: ({previousButton}, {index}) => {
                        previousButton.hidden = !canGoBack(index)
                    },
                    onPrevClick: (element, step, {driver, index}) => {
                        if (canGoBack(index)) driver.movePrevious()
                    },
                    onElementMissing: (element, step, {driver}) => {
                        canPause = false
                        driver.destroy()
                    },
                    popoverClass: 'smh-tour',
                    steps: selected.map(step => tourStep(step, scope, !tour, hints)),
                    onDestroyed: (element, step, {reason, index}) => {
                        driver = null
                        if (request !== generation) return
                        if (!tour && reason === 'done') {
                            this.backToHelp(target, scrollTop)
                            return
                        }
                        if (reason !== 'done' && canPause && selected[index] && findTarget(selected[index])) {
                            this.pause(selected, index)
                            return
                        }
                        this.collapsed = tour && reason !== 'done'
                        const trigger = this.collapsed ? '.smh-restore' : '.smh-trigger'
                        if (!currentModal()) this.$nextTick(() => this.$root.querySelector(trigger)?.focus({preventScroll: true}))
                    },
                })
                this.collapsed = false
                driver.drive(start)
            } catch {
                this.failed = true
                this.expand()
            }
        },
    }
}
