(() => {
    const runtime = window[Symbol.for('moonshine.yandex.v2')]
    const clone = value => JSON.parse(JSON.stringify(value))
    const record = value => value !== null && typeof value === 'object' && !Array.isArray(value)
    const group = value => record(value) || (Array.isArray(value) && value.length === 0)
    const numeric = (v, min, max) => (typeof v === 'number' || typeof v === 'string' && v.trim()) &&
        Number.isFinite(+v) && +v >= min && +v <= max
    const color = v => typeof v === 'string' && /^#[a-f0-9]{6}$/i.test(v)
    const validStyle = style => group(style) &&
        ['fillColor','strokeColor'].every(k => !(k in style) || color(style[k])) &&
        ['fillOpacity','strokeOpacity','strokeWidth'].every(k => !(k in style) || numeric(style[k], 0, k === 'strokeWidth' ? 10 : 1))

    function validRing(ring) {
        return Array.isArray(ring) && ring.every(p => Array.isArray(p) && p.length === 2 &&
            numeric(p[0], -180, 180) && numeric(p[1], -90, 90)) &&
            new Set(ring.map(p => p.map(Number).join(','))).size >= 3
    }

    function validFigure(figure) {
        return record(figure) && (!('type' in figure) || figure.type === 'Polygon') &&
            Array.isArray(figure.coordinates) && figure.coordinates.length && figure.coordinates.every(validRing) &&
            (!('style' in figure) || validStyle(figure.style)) && (!('data' in figure) || group(figure.data))
    }

    runtime.register('ymPolygons', function () {
        return runtime.component(JSON.parse(this.$el.dataset.options), local => {
            const {options} = local
            let shapes = [], draft, existing = 0, disposed = false
            const convert = rings => rings.map(ring => ring.map(point => local.vertex(point.map(Number))))
            function stop(shape) {
                if (shape?.editor) shape.editor.stopEditing()
            }

            return {
                figures: [], selected: null, drawing: false, ready: false, style: {...options.defaults},
                center() { return local.vertex(options.center) },
                restore() {
                    try {
                        const figures = options.figures ?? JSON.parse(this.$refs.geometry.value || '[]')
                        if (!Array.isArray(figures) || !figures.every(validFigure)) {
                            this.message = 'Проверьте контуры и настройки полигонов.'
                            return
                        }
                        this.figures = figures
                        existing = this.figures.length
                        this.selected = null
                        this.redraw(true)
                    } catch { this.message = 'Не удалось прочитать полигоны.' }
                },
                writable(index) { return options.editable && (options.editExisting || index >= existing) },
                canAdd(count = 1) { return options.editable && (options.multiple || this.figures.length + count <= 1) },
                mount() { this.ready = true; this.redraw(true) },
                sync() {
                    if (!options.editable || !this.$refs.geometry) return
                    this.$refs.geometry.value = JSON.stringify(this.figures)
                    local.notify(this.$refs.geometry)
                    this.message = ''
                },
                focus(bounds) {
                    if (bounds) local.map.setBounds(bounds, {checkZoomRange: true, zoomMargin: 24})
                },
                redraw(fit = false) {
                    if (!local.map) return
                    shapes.forEach(stop)
                    local.map.geoObjects.removeAll()
                    shapes = this.figures.map((figure, i) => {
                        const style = {...options.defaults, ...figure.style}
                        const polygon = new ymaps.Polygon(convert(figure.coordinates), {
                            hintContent: local.escape(figure.data?.name),
                        }, { fillColor: style.fillColor, fillOpacity: +style.fillOpacity,
                            strokeWidth: +style.strokeWidth, strokeColor: style.strokeColor, strokeOpacity: +(style.strokeOpacity ?? 0.8) })
                        local.map.geoObjects.add(polygon)
                        polygon.events.add('click', () => this.select(i))
                        polygon.geometry.events.add('change', () => {
                            if (this.selected !== i || !this.writable(i) || disposed) return
                            const rings = convert(polygon.geometry.getCoordinates())
                            if (rings.length && rings.every(validRing)) {
                                figure.coordinates = rings
                                this.sync()
                            } else this.message = 'В каждом контуре должно остаться три разные вершины.'
                        })
                        return polygon
                    })
                    if (fit && shapes.length) this.focus(local.map.geoObjects.getBounds())
                },
                select(index, focus = false) {
                    if (this.drawing) return
                    stop(shapes[this.selected])
                    this.selected = index
                    if (index === null) return
                    const shape = shapes[index]
                    this.style = {...options.defaults, ...this.figures[index].style}
                    if (!shape) return
                    if (focus) this.focus(shape.geometry.getBounds())
                    if (this.writable(index)) shape.editor.startEditing()
                },
                begin() {
                    if (!this.ready || this.drawing || !this.canAdd()) return
                    this.select(null)
                    this.drawing = true
                    this.message = 'Отметьте на карте минимум три вершины.'
                    draft = new ymaps.Polygon([], {}, {...this.style})
                    local.map.geoObjects.add(draft)
                    draft.editor.startDrawing()
                },
                cancel() {
                    if (!draft) return
                    draft.editor.stopDrawing()
                    stop(draft)
                    local.map.geoObjects.remove(draft)
                    draft = null
                    this.drawing = false
                    this.message = ''
                },
                finish() {
                    if (!draft || !this.canAdd()) return
                    const coordinates = convert(draft.geometry.getCoordinates())
                    if (!coordinates.length || !coordinates.every(validRing)) {
                        this.message = 'Добавьте минимум три разные вершины.'
                        return
                    }
                    this.cancel()
                    this.figures.push({coordinates, style: {...this.style}, data: {name: 'Полигон ' + (this.figures.length + 1)}})
                    this.sync()
                    this.redraw()
                    this.select(this.figures.length - 1)
                },
                paint(key, value) {
                    if (!options.editable || this.selected !== null && !this.writable(this.selected)) return
                    const changed = {...this.style, [key]: value}
                    if (!validStyle(changed)) return
                    this.style = changed
                    draft?.options.set(key, value)
                    if (this.selected === null) return
                    const figure = this.figures[this.selected]
                    figure.style = {...figure.style, [key]: value}
                    shapes[this.selected]?.options.set(key, value)
                    this.sync()
                },
                template(index) {
                    if (this.selected === null || !this.writable(this.selected)) return
                    const figure = this.figures[this.selected]
                    figure.data = {...figure.data, ...options.templates[index]}
                    shapes[this.selected]?.properties.set('hintContent', local.escape(figure.data.name))
                    this.sync()
                },
                duplicateFigure(index) {
                    if (this.drawing || !this.canAdd()) return
                    const copy = clone(this.figures[index])
                    copy.data = {...copy.data, name: (copy.data?.name ?? 'Полигон') + ' (копия)'}
                    this.figures.push(copy)
                    this.sync()
                    this.redraw()
                    this.select(this.figures.length - 1)
                },
                removeFigure(index) {
                    if (this.drawing || !this.writable(index)) return
                    this.select(null)
                    this.figures.splice(index, 1)
                    this.sync()
                    this.redraw()
                },
                clearAll() {
                    if (this.drawing || !options.editable || this.figures.some((_, i) => !this.writable(i))) return
                    this.select(null)
                    this.figures = []
                    this.sync()
                    this.redraw()
                },
                async readImport(event) {
                    const file = event.target.files[0]
                    event.target.value = ''
                    if (!file || !options.exchange || !options.editable) return
                    try { this.importJSON(JSON.parse(await file.text())) }
                    catch { this.message = 'Не удалось прочитать файл JSON.' }
                },
                importJSON(data) {
                    if (disposed || this.drawing || !options.exchange || !options.editable) return
                    const full = data?.type === 'PolygonsExport'
                    const figures = full ? data.polygons : Array.isArray(data) ? data : [data]
                    const style = {...this.style}
                    if (full) {
                        if (data.version !== '1.1' || !record(data.settings)) {
                            this.message = 'Нужен экспорт PolygonsExport версии 1.1.'
                            return
                        }
                        for (const [source, target] of Object.entries({defaultColor:'fillColor',defaultOpacity:'fillOpacity',
                            defaultStrokeColor:'strokeColor',defaultStrokeWidth:'strokeWidth'})) {
                            if (source in data.settings) style[target] = data.settings[source]
                        }
                    }
                    if (!Array.isArray(figures) || !figures.length || !figures.every(validFigure) || !validStyle(style)) {
                        this.message = 'Проверьте контуры и настройки в файле.'
                        return
                    }
                    if (!this.canAdd(figures.length)) {
                        this.message = 'Превышено допустимое число полигонов.'
                        return
                    }
                    this.select(null)
                    this.style = style
                    this.figures = this.figures.concat(figures.map(figure => figure.style ? figure : {...figure, style: {...style}}))
                    this.sync()
                    this.redraw(true)
                },
                download() {
                    if (!options.exchange || !options.editable || this.drawing) return
                    const data = {type:'PolygonsExport', version:'1.1', exported:new Date().toISOString(),
                        settings:{defaultColor:this.style.fillColor,defaultOpacity:this.style.fillOpacity,
                            defaultStrokeColor:this.style.strokeColor,defaultStrokeWidth:this.style.strokeWidth},
                        polygons:this.figures}
                    const link = document.createElement('a')
                    link.href = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], {type:'application/json'}))
                    link.download = 'polygons.json'
                    link.click()
                    URL.revokeObjectURL(link.href)
                },
                dispose() { disposed = true; this.cancel(); shapes.forEach(stop); shapes = [] },
            }
        })
    })
})()
