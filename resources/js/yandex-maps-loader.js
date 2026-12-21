(() => {
    const id = Symbol.for('moonshine.yandex.v2')
    if (window[id]) return

    let pending, warned = false
    const components = new Set()

    function load(key) {
        if (pending) return pending
        pending = new Promise((resolve, reject) => {
            let script = document.querySelector('script[src*="api-maps.yandex.ru/2.1"]:not([data-ym-failed])')
            let done = false
            const timer = setTimeout(() => fail('Истекло время ожидания Яндекс Карт.'), 15000)
            function finish() {
                done = true
                clearTimeout(timer)
                script?.removeEventListener('load', ready)
                script?.removeEventListener('error', network)
            }
            function fail(message) {
                if (done) return
                finish()
                if (script) script.dataset.ymFailed = '1'
                reject(new Error(message))
            }
            function network() { fail('Не удалось загрузить Яндекс Карты. Проверьте соединение.') }
            function ready() {
                if (!window.ymaps?.ready) return network()
                window.ymaps.ready(() => {
                    if (done) return
                    finish()
                    resolve(window.ymaps)
                }, network)
            }
            if (window.ymaps?.ready) return ready()
            if (!script && !key) return fail('Ключ Яндекс Карт не настроен.')
            if (!script) {
                script = document.createElement('script')
                script.src = 'https://api-maps.yandex.ru/2.1/?' + new URLSearchParams({
                    apikey: key, lang: 'ru_RU', coordorder: 'latlong',
                })
                script.async = true
            }
            script.addEventListener('load', ready, { once: true })
            script.addEventListener('error', network, { once: true })
            if (!script.isConnected) document.head.append(script)
        }).catch(error => {
            pending = null
            if (!warned) console.warn('Yandex Maps: API unavailable')
            warned = true
            throw error
        })
        return pending
    }

    function register(name, factory) {
        if (components.has(name)) return
        components.add(name)
        const setup = () => Alpine.data(name, factory)
        if (window.Alpine) setup()
        else document.addEventListener('alpine:init', setup, { once: true })
    }

    function component(options, controller) {
        let map, observer, validator, removed = false, loading = false
        const local = {
            options,
            get map() { return map },
            point(pair) { return window.ymaps.meta?.coordinatesOrder === 'longlat' ? [...pair].reverse() : [...pair] },
            vertex(pair) { return this.point(pair).reverse() },
            notify(input) {
                for (const type of ['input', 'change']) input.dispatchEvent(new Event(type, { bubbles: true }))
            },
            escape(value) {
                const text = document.createElement('span')
                text.textContent = value == null ? '' : typeof value === 'object' ? JSON.stringify(value) : String(value)
                return text.innerHTML.replaceAll('\n', '<br>')
            },
        }
        const editor = controller(local)
        return {
            ...editor,
            failure: '', message: '',
            init() {
                this.$nextTick(() => {
                    if (removed) return
                    const control = this.$el.querySelector('[data-coordinate=lat], [data-polygons]')
                    if (control) {
                        let initial = true
                        const refresh = () => {
                            const name = control.hasAttribute('data-polygons') ? control.name : control.name.replace(/\[[^\]]+\]$/, '')
                            if (this.$refs.validation) this.$refs.validation.dataset.validationField = name
                            if (!initial || name.includes('$') || !this.$refs.errors) return
                            initial = false
                            this.$refs.errors.textContent = JSON.parse(this.$refs.errors.dataset.errors)[name] || ''
                        }
                        validator = new MutationObserver(refresh)
                        validator.observe(control, {attributes:true, attributeFilter:['name']})
                        refresh()
                    }
                    this.restore()
                    const canvas = this.$refs.canvas
                    if (!canvas) return
                    observer = new ResizeObserver(() => {
                        if (removed || !canvas.offsetWidth || !canvas.offsetHeight) return
                        if (map) map.container.fitToViewport()
                        else if (!this.failure) this.start()
                    })
                    observer.observe(canvas)
                })
            },
            async start() {
                if (removed || map || loading) return
                loading = true
                this.failure = ''
                try {
                    const sdk = await load(options.key)
                    if (removed || !this.$refs.canvas?.isConnected) return
                    const center = this.center()
                    map = new sdk.Map(this.$refs.canvas, {center, zoom: options.zoom, controls: ['zoomControl']})
                    this.mount(sdk)
                } catch (error) {
                    if (removed) return
                    if (map) {
                        map.destroy()
                        map = null
                        console.error('Yandex Maps: editor initialization failed')
                    }
                    this.failure = /^(Ключ |Не удалось загрузить |Истекло время )/.test(error.message) ?
                        error.message : 'Не удалось открыть карту.'
                } finally {
                    loading = false
                }
            },
            destroy() {
                removed = true
                observer?.disconnect()
                validator?.disconnect()
                this.dispose?.()
                map?.destroy()
                map = null
            },
        }
    }

    window[id] = { register, component }
})()
