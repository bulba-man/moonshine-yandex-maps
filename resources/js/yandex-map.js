(() => {
    const runtime = window[Symbol.for('moonshine.yandex.v2')]
    runtime.register('ymAddress', () => ({
        status: '',
        async copyAddress(text) {
            try {
                await navigator.clipboard.writeText(text)
                this.status = 'Скопировано'
            } catch {
                const input = document.createElement('textarea')
                const previous = document.activeElement
                input.value = text
                input.style.cssText = 'position:fixed;opacity:0'
                document.body.append(input)
                input.select()
                try {
                    this.status = document.execCommand('copy') ? 'Скопировано' : 'Не удалось скопировать адрес'
                } catch { this.status = 'Не удалось скопировать адрес' }
                finally { input.remove(); previous?.focus() }
            }
        },
    }))
    runtime.register('ymMarker', function () {
        const root = this.$el
        return runtime.component(JSON.parse(root.dataset.options), local => {
            const {options, escape} = local
            let marker, search, filesObserver, previewFile, disposed = false, selection = 0

            function imageURL(path) {
                if (typeof path !== 'string' || !path || /["'()<>\\\s]/.test(path)) return null
                try {
                    const url = new URL(path, location.origin)
                    return ['http:', 'https:'].includes(url.protocol) ? url.href : null
                } catch { return null }
            }

            function readSettings(root) {
                const state = Object.fromEntries(['balloon_data','placemark_options','placemark_properties']
                    .map(group => [group, {...options[group]}]))
                root.querySelectorAll('[data-group][data-key]').forEach(wrapper => {
                    const {group, key} = wrapper.dataset
                    const input = wrapper.querySelector('select,textarea,input:not([type=hidden])')
                    if (!input || !state[group]) return
                    if (input.type === 'file') {
                        if (key !== 'iconImageHref') return
                        if (previewFile) URL.revokeObjectURL(previewFile)
                        previewFile = input.files[0]?.type.startsWith('image/') ? URL.createObjectURL(input.files[0]) : null
                        if (!wrapper.querySelector('input[type=hidden][name]')) delete state[group][key]
                    } else if (input.type === 'checkbox') state[group][key] = input.checked
                    else if (input.multiple && input.selectedOptions) state[group][key] = Array.from(input.selectedOptions, o => o.value)
                    else state[group][key] = input.value
                })
                return state
            }

            return {
                pair: null,
                restore() {
                    const lat = root.querySelector('[data-coordinate=lat]')?.value
                    const lng = root.querySelector('[data-coordinate=lng]')?.value
                    const valid = lat && lng && Math.abs(Number(lat)) <= 90 && Math.abs(Number(lng)) <= 180
                    this.pair = lat === undefined ? options.pair : valid ? [Number(lat),Number(lng)] : null
                    if ((lat || lng) && !valid) this.message = 'Задайте точку на карте заново.'
                    this.draw()
                },
                center() { return local.point(this.pair || options.center) },
                mount(sdk) {
                    if (options.editable) {
                        const settings = root.querySelector('.ym-fields')
                        if (settings) {
                            filesObserver = new MutationObserver(() => this.draw())
                            filesObserver.observe(settings, {childList:true, subtree:true})
                        }
                        local.map.events.add('click', event => this.setPoint(local.point(event.get('coords'))))
                        search = new sdk.control.SearchControl({options: {noPlacemark: true, noPopup: true, noSuggestPanel: true}})
                        local.map.controls.add(search)
                        search.events.add('error', () => {
                            if (!disposed) this.message = 'Поиск недоступен. Установите метку кликом по карте.'
                        })
                        search.events.add('load', event => {
                            if (!disposed) this.message = event.get('count') === 0 ? 'Ничего не найдено.' : ''
                        })
                        search.events.add('resultselect', event => {
                            const current = ++selection
                            search.getResult(event.get('index')).then(result => {
                                if (!disposed && current === selection) this.setPoint(local.point(result.geometry.getCoordinates()))
                            }, () => { if (!disposed) this.message = 'Не удалось получить результат поиска.' })
                        })
                    }
                    this.draw()
                },
                setPoint(pair, dragged = false) {
                    if (!options.editable) return
                    this.message = ''
                    selection++
                    this.pair = pair
                    for (const [i, role] of ['lat','lng'].entries()) {
                        const input = root.querySelector('[data-coordinate=' + role + ']')
                        input.value = pair?.[i] ?? ''
                        local.notify(input)
                    }
                    if (!dragged) this.draw()
                },
                settingsChanged(event) {
                    if (options.editable && event.target.closest('.ym-fields')) this.draw()
                },
                draw() {
                    if (!local.map) return
                    const open = marker?.balloon?.isOpen()
                    if (marker) local.map.geoObjects.remove(marker)
                    marker = null
                    if (!this.pair) return
                    const {balloon_data: data, placemark_properties: props, placemark_options: style} = readSettings(root)
                    const properties = {
                        balloonContentHeader: data.title ?? data.name,
                        balloonContentBody: data.description ?? data.map_description,
                        balloonContentFooter: [data.address, data.phone].filter(v => v != null).join('\n'),
                        ...props,
                    }
                    const safe = Object.fromEntries(Object.entries(properties).map(([k,v]) => [k,escape(v)]))
                    const href = previewFile || imageURL(style.iconImageHref)
                    const settings = {draggable: options.editable && style.draggable !== false && style.draggable !== '0'}
                    if (href) {
                        Object.assign(settings, {iconLayout: 'default#image', iconImageHref: href,
                            iconImageSize: style.iconImageSize ?? [40,40], iconImageOffset: style.iconImageOffset ?? [-20,-40]})
                    } else {
                        settings.preset = style.preset || 'islands#blueHomeIcon'
                        if (/^#[0-9a-f]{6}$/i.test(style.iconColor)) settings.iconColor = style.iconColor
                    }
                    marker = new ymaps.Placemark(local.point(this.pair), safe, settings)
                    if (settings.draggable) marker.events.add('dragend', () => this.setPoint(local.point(marker.geometry.getCoordinates()), true))
                    local.map.geoObjects.add(marker)
                    if (open) marker.balloon.open()
                },
                dispose() {
                    disposed = true
                    filesObserver?.disconnect()
                    if (previewFile) URL.revokeObjectURL(previewFile)
                },
            }
        })
    })
})()
