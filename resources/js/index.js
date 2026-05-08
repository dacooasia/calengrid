function minutesToTime(minutes) {
    const hours = Math.floor(minutes / 60)
    const remainder = minutes % 60

    return `${String(hours).padStart(2, '0')}:${String(remainder).padStart(2, '0')}:00`
}

function dateTimeForTarget(target) {
    const date = target?.dataset?.date

    if (!date) {
        return null
    }

    const offset = Number(target.dataset.timeOffset ?? 0)

    return `${date} ${minutesToTime(offset)}`
}

window.Calengrid = {
    widget({ wire }) {
        return {
            dragging: null,
            resizing: null,
            editable: false,

            init() {
                this.editable = this.$el.dataset.calendarEditable === 'true'

                this.$el.addEventListener('pointerdown', (event) => {
                    if (! this.editable) {
                        return
                    }

                    const resizeHandle = event.target.closest('[data-calendar-event-resize]')

                    if (resizeHandle) {
                        this.startResize(event, resizeHandle.closest('[data-calendar-event]'))

                        return
                    }

                    const calendarEvent = event.target.closest('[data-calendar-event]')

                    if (calendarEvent) {
                        this.startDrag(event, calendarEvent)
                    }
                })

                window.addEventListener('pointermove', (event) => this.trackPointer(event))
                window.addEventListener('pointerup', (event) => this.releasePointer(event))
                window.addEventListener('calengrid:refresh', () => {
                    this.dragging = null
                    this.resizing = null
                })
            },

            startDrag(event, element) {
                if (!element.dataset.eventId) {
                    return
                }

                this.dragging = {
                    element,
                    id: element.dataset.eventId,
                    startX: event.clientX,
                    startY: event.clientY,
                    originalStart: element.dataset.eventStart,
                    originalEnd: element.dataset.eventEnd,
                }

                element.classList.add('opacity-50')
                element.setPointerCapture?.(event.pointerId)
            },

            startResize(event, element) {
                if (!element?.dataset?.eventId) {
                    return
                }

                event.preventDefault()
                event.stopPropagation()

                this.resizing = {
                    element,
                    id: element.dataset.eventId,
                    startY: event.clientY,
                    originalEnd: element.dataset.eventEnd,
                }

                element.setPointerCapture?.(event.pointerId)
            },

            trackPointer(event) {
                if (this.dragging) {
                    const x = event.clientX - this.dragging.startX
                    const y = event.clientY - this.dragging.startY

                    this.dragging.element.style.transform = `translate(${x}px, ${y}px)`
                }
            },

            async releasePointer(event) {
                if (this.dragging) {
                    const { element, id, originalStart, originalEnd } = this.dragging
                    const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-date]')
                    const newStart = dateTimeForTarget(target)

                    element.classList.remove('opacity-50')
                    element.style.transform = ''
                    this.dragging = null

                    if (newStart) {
                        await wire.moveEvent(id, newStart, originalEnd || null, originalStart || null)
                    }
                }

                if (this.resizing) {
                    const { id, originalEnd } = this.resizing
                    const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-date]')
                    const newEnd = dateTimeForTarget(target)

                    this.resizing = null

                    if (newEnd) {
                        await wire.resizeEvent(id, newEnd, originalEnd || null)
                    }
                }
            },
        }
    },
}
