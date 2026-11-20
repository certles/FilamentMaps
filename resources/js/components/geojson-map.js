import L from 'leaflet'
import '@geoman-io/leaflet-geoman-free'
import { round } from '../lib/coordinates.js'
import { createLazyMap } from '../lib/lazy-map.js'
import { markerIcon } from '../lib/marker.js'
import { resultBounds, searchMixin } from '../lib/search.js'

const SHAPE_CLASS = 'fi-maps-shape'

/** GeoJSON with coordinates rounded to 7 decimals and empty properties. */
function cleanCollection(layers) {
    const features = []

    layers.eachLayer((layer) => {
        const feature = layer.toGeoJSON(8)

        features.push({
            type: 'Feature',
            properties: {},
            geometry: roundGeometry(feature.geometry),
        })
    })

    return features.length ? { type: 'FeatureCollection', features } : null
}

function roundGeometry(geometry) {
    const deep = (value) => (Array.isArray(value) && typeof value[0] === 'number' ? value.map(round) : value.map(deep))

    return { type: geometry.type, coordinates: deep(geometry.coordinates) }
}

function hasFeatures(state) {
    return Boolean(state && Array.isArray(state.features) && state.features.length)
}

/**
 * Shapes on a map: mode "picker" (draw, edit, drag, remove with leaflet-geoman)
 * or "display" (read-only). Uses the same lazy creation and resize handling as
 * the free fields.
 */
export default function geoJsonMapComponent({ state, config, options = {} }) {
    const mode = options.mode ?? 'display'
    const isEditable = mode === 'picker' && !options.disabled
    const shapes = options.shapes ?? ['marker', 'polyline', 'polygon', 'rectangle']
    const maxShapes = options.maxShapes ?? null

    let handle = null
    let group = null
    let lastSynced = null

    return {
        state,

        ...(isEditable ? searchMixin() : {}),

        init() {
            this.$watch('state', (value) => {
                // Our own sync echoing back: nothing to redraw.
                if (JSON.stringify(value ?? null) === lastSynced) {
                    return
                }

                this.renderShapes()
                this.fitShapes()
            })

            handle = createLazyMap(this.$refs.map, {
                config,
                interactive: true,
                initialView: (map) => this.fitShapes(map),
                onCreate: (map) => this.setUp(map),
            })
        },

        destroy() {
            handle?.destroy()
            handle = null
            group = null
        },

        leafletMap() {
            return handle?.map ?? null
        },

        fitShapes(map = this.leafletMap()) {
            if (!map) {
                return
            }

            const bounds = hasFeatures(this.state) ? L.geoJSON(this.state).getBounds() : null

            if (bounds && bounds.isValid()) {
                map.fitBounds(bounds, { padding: [24, 24], maxZoom: 17, animate: false })
            } else {
                map.setView([config.center.lat, config.center.lng], map.getZoom() ?? config.zoom, { animate: false })
            }
        },

        setUp(map) {
            group = L.featureGroup().addTo(map)
            this.renderShapes()

            if (!isEditable) {
                return
            }

            map.pm.setGlobalOptions({
                layerGroup: group,
                markerStyle: { icon: markerIcon() },
                pathOptions: { className: SHAPE_CLASS },
                snappable: true,
                continueDrawing: false,
            })

            map.pm.addControls({
                position: 'topleft',
                drawMarker: shapes.includes('marker'),
                drawPolyline: shapes.includes('polyline'),
                drawPolygon: shapes.includes('polygon'),
                drawRectangle: shapes.includes('rectangle'),
                drawCircle: false,
                drawCircleMarker: false,
                drawText: false,
                cutPolygon: false,
                rotateMode: false,
                editMode: true,
                dragMode: true,
                removalMode: true,
            })

            map.on('pm:create', (event) => {
                this.watchLayer(event.layer)
                this.enforceLimit(event.layer)
                this.sync()
            })

            map.on('pm:remove', () => this.sync())
        },

        watchLayer(layer) {
            layer.on('pm:edit pm:dragend pm:cut', () => this.sync())
        },

        // With a limit, the newest shapes win (limit 1 = "replace the shape").
        enforceLimit(newLayer) {
            if (!maxShapes) {
                return
            }

            const layers = group.getLayers()

            for (const layer of layers) {
                if (group.getLayers().length <= maxShapes) {
                    break
                }

                if (layer !== newLayer) {
                    group.removeLayer(layer)
                }
            }
        },

        renderShapes() {
            if (!group) {
                return
            }

            group.clearLayers()

            if (!hasFeatures(this.state)) {
                return
            }

            L.geoJSON(this.state, {
                pointToLayer: (feature, latlng) => L.marker(latlng, { icon: markerIcon(), interactive: isEditable }),
                style: () => ({ className: SHAPE_CLASS, interactive: isEditable }),
            }).eachLayer((layer) => {
                if (!isEditable) {
                    layer.options.pmIgnore = true
                }

                group.addLayer(layer)

                if (isEditable) {
                    this.watchLayer(layer)
                }
            })
        },

        sync() {
            if (!isEditable || !group) {
                return
            }

            const collection = cleanCollection(group)

            lastSynced = JSON.stringify(collection)
            this.state = collection
        },

        clearShapes() {
            if (!isEditable || !group) {
                return
            }

            group.clearLayers()
            this.sync()
        },

        onSearchResult(result) {
            const map = this.leafletMap()
            const bounds = resultBounds(result)

            if (!map) {
                return
            }

            if (bounds) {
                map.fitBounds(bounds, { maxZoom: 17, animate: false })
            } else {
                map.setView([result.lat, result.lng], 16, { animate: false })
            }
        },
    }
}
