import L from 'leaflet'
import { normalize, samePoint } from '../lib/coordinates.js'
import { createLazyMap } from '../lib/lazy-map.js'
import { markerIcon } from '../lib/marker.js'

/**
 * One Alpine component for the form field (mode "picker"), the infolist entry
 * ("display") and the table column ("column"). Lifecycle and sizing rules live
 * in createLazyMap().
 *
 * Extension points (used by add-ons that spread this object into their own
 * component): onPointPicked(point) is called after the user sets a point;
 * leafletMap() returns the map or null; focusOn(point, {zoom, bounds}) moves
 * the view.
 */
export default function filamentMapsComponent({ state, config, options = {} }) {
    const mode = options.mode ?? 'display'
    const isEditable = mode === 'picker' && !options.disabled

    // Leaflet objects stay outside Alpine's reactive proxy: wrapping them in a
    // Proxy breaks Leaflet's internal identity checks.
    let handle = null
    let marker = null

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

            handle = createLazyMap(this.$refs.map, {
                config,
                interactive: mode !== 'column',
                initialView: (map) => {
                    const center = this.point() ?? config.center

                    map.setView([center.lat, center.lng], map.getZoom() ?? config.zoom, { animate: false })
                },
                onCreate: (map) => {
                    if (isEditable && options.clickToPlace !== false) {
                        map.on('click', (event) => this.setPoint(event.latlng))
                    }

                    this.renderMarker({ pan: false })
                },
            })
        },

        destroy() {
            handle?.destroy()
            handle = null
            marker = null
        },

        leafletMap() {
            return handle?.map ?? null
        },

        point() {
            return normalize(this.state)
        },

        renderMarker({ pan }) {
            const map = this.leafletMap()

            if (!map) {
                return
            }

            const point = this.point()

            if (point === null) {
                marker?.remove()
                marker = null

                return
            }

            if (marker) {
                if (!samePoint(normalize(marker.getLatLng()), point)) {
                    marker.setLatLng([point.lat, point.lng])
                }
            } else {
                marker = L.marker([point.lat, point.lng], {
                    icon: markerIcon(),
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

        focusOn(point, { zoom = null, bounds = null } = {}) {
            const map = this.leafletMap()

            if (!map) {
                return
            }

            if (bounds) {
                map.fitBounds(bounds, { maxZoom: 18, animate: false })
            } else if (point) {
                map.setView([point.lat, point.lng], zoom ?? Math.max(map.getZoom(), 16), { animate: false })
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

            if (point !== null) {
                this.onPointPicked?.(point)
            }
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

            this.setPoint(point)
        },

        clear() {
            if (isEditable) {
                this.state = null
            }
        },
    }
}
