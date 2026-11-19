import L from 'leaflet'

const PRECISION = 7

const MARKER_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 40" width="28" height="40" aria-hidden="true">' +
    '<path d="M14 0C6.3 0 0 6.2 0 13.9 0 24.3 14 40 14 40s14-15.7 14-26.1C28 6.2 21.7 0 14 0z" fill="currentColor"/>' +
    '<circle cx="14" cy="14" r="5.5" fill="#fff"/></svg>'

function round(value) {
    return Number(Number(value).toFixed(PRECISION))
}

function normalize(value) {
    if (value === null || value === undefined || value === '') {
        return null
    }

    const lat = Number(value.lat ?? value.latitude)
    const lng = Number(value.lng ?? value.lon ?? value.longitude)

    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        return null
    }

    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        return null
    }

    return { lat: round(lat), lng: round(lng) }
}

function samePoint(a, b) {
    return a !== null && b !== null && a.lat === b.lat && a.lng === b.lng
}

/**
 * One Alpine component for the form field (mode "picker"), the infolist entry
 * ("display") and the table column ("column").
 *
 * Reliability rules:
 *  - the Leaflet map is created only once its container is visible, so maps in
 *    hidden tabs, collapsed sections, modals and slide-overs start with the
 *    right size;
 *  - every size change (tab switch, modal animation, sidebar collapse) calls
 *    invalidateSize(), and re-centres the marker if the map was never visible;
 *  - destroy() removes the map and observers, so SPA navigation (wire:navigate)
 *    and repeater item removal do not leak instances.
 */
export default function filamentMapsComponent({ state, config, options = {} }) {
    const mode = options.mode ?? 'display'
    const isPicker = mode === 'picker'
    const isEditable = isPicker && !options.disabled

    // Leaflet objects are kept outside Alpine's reactive proxy: wrapping them
    // in a Proxy breaks Leaflet's internal identity checks.
    let map = null
    let marker = null
    let resizeObserver = null
    let visibilityObserver = null
    let wasHidden = true

    return {
        state,

        latitude: '',

        longitude: '',

        init() {
            this.syncInputs()

            this.$watch('state', () => {
                this.syncInputs()
                this.renderMarker({ pan: true })
            })

            const element = this.$refs.map

            visibilityObserver = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.createMap()
                }
            }, { rootMargin: '200px 0px' })
            visibilityObserver.observe(element)

            resizeObserver = new ResizeObserver(() => this.handleResize())
            resizeObserver.observe(element)
        },

        destroy() {
            visibilityObserver?.disconnect()
            resizeObserver?.disconnect()
            visibilityObserver = null
            resizeObserver = null

            if (map) {
                map.remove()
                map = null
                marker = null
            }
        },

        point() {
            return normalize(this.state)
        },

        createMap() {
            if (map) {
                return
            }

            const element = this.$refs.map
            const point = this.point()
            const center = point ?? config.center

            map = L.map(element, {
                center: [center.lat, center.lng],
                zoom: config.zoom,
                maxZoom: config.maxZoom,
                zoomControl: mode !== 'column',
                attributionControl: true,
                dragging: mode !== 'column',
                touchZoom: mode !== 'column',
                doubleClickZoom: mode !== 'column',
                boxZoom: mode !== 'column',
                keyboard: mode !== 'column',
                // Wheel zoom only after the user clicks into the map, so
                // scrolling the page never gets stuck on the map.
                scrollWheelZoom: false,
            })

            map.attributionControl.setPrefix(false)

            L.tileLayer(config.tileUrl, {
                attribution: config.attribution,
                maxZoom: config.maxZoom,
            }).addTo(map)

            if (mode !== 'column') {
                map.on('focus', () => map?.scrollWheelZoom.enable())
                map.on('blur', () => map?.scrollWheelZoom.disable())
            }

            if (isEditable && options.clickToPlace !== false) {
                map.on('click', (event) => this.setPoint(event.latlng))
            }

            this.renderMarker({ pan: false })

            wasHidden = element.offsetWidth === 0 || element.offsetHeight === 0

            visibilityObserver?.disconnect()
            visibilityObserver = null
        },

        handleResize() {
            if (!map) {
                return
            }

            const element = this.$refs.map
            const isHidden = element.offsetWidth === 0 || element.offsetHeight === 0

            if (isHidden) {
                return
            }

            map.invalidateSize({ pan: false })

            if (wasHidden) {
                const point = this.point()
                const center = point ?? config.center

                map.setView([center.lat, center.lng], map.getZoom(), { animate: false })
            }

            wasHidden = false
        },

        renderMarker({ pan }) {
            if (!map) {
                return
            }

            const point = this.point()

            if (point === null) {
                if (marker) {
                    marker.remove()
                    marker = null
                }

                return
            }

            if (marker) {
                if (!samePoint(normalize(marker.getLatLng()), point)) {
                    marker.setLatLng([point.lat, point.lng])
                }
            } else {
                marker = L.marker([point.lat, point.lng], {
                    icon: L.divIcon({
                        className: 'fi-maps-marker',
                        html: MARKER_SVG,
                        iconSize: [28, 40],
                        iconAnchor: [14, 40],
                    }),
                    draggable: isEditable && options.draggable !== false,
                    keyboard: isEditable,
                    interactive: isEditable,
                }).addTo(map)

                marker.on('dragend', () => this.setPoint(marker.getLatLng()))
            }

            if (pan && !map.getBounds().contains([point.lat, point.lng])) {
                map.panTo([point.lat, point.lng])
            }
        },

        setPoint(latlng) {
            if (!isEditable) {
                return
            }

            const point = normalize(latlng)

            if (samePoint(point, this.point())) {
                return
            }

            this.state = point
        },

        syncInputs() {
            const point = this.point()

            this.latitude = point === null ? '' : String(point.lat)
            this.longitude = point === null ? '' : String(point.lng)
        },

        applyInputs() {
            if (!isEditable) {
                return
            }

            if (this.latitude === '' && this.longitude === '') {
                this.state = null

                return
            }

            const point = normalize({ lat: this.latitude, lng: this.longitude })

            // Keep the typed text until both numbers are valid.
            if (point === null) {
                return
            }

            if (!samePoint(point, this.point())) {
                this.state = point
            }
        },

        clear() {
            if (isEditable) {
                this.state = null
            }
        },
    }
}
