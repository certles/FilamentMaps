import L from 'leaflet'

/**
 * Creates a Leaflet map only once its element is visible, and keeps it sized.
 *
 *  - IntersectionObserver: maps in hidden tabs, collapsed sections, modals and
 *    below the fold are created when they appear (200px in advance);
 *  - ResizeObserver: every size change calls invalidateSize(); the first time a
 *    map created while hidden gets a size, initialView() is applied again so
 *    the marker or shapes end up in the centre;
 *  - destroy(): removes observers and the map (SPA navigation, removed
 *    repeater items).
 *
 * @param {HTMLElement} element
 * @param {{
 *   config: {tileUrl: string, attribution: string, maxZoom: number},
 *   interactive?: boolean,
 *   initialView: (map: L.Map) => void,
 *   onCreate?: (map: L.Map) => void,
 * }} options
 */
export function createLazyMap(element, { config, interactive = true, initialView, onCreate }) {
    let map = null
    let wasHidden = true

    const isHidden = () => element.offsetWidth === 0 || element.offsetHeight === 0

    let visibilityObserver = null

    const create = () => {
        if (map) {
            return
        }

        map = L.map(element, {
            maxZoom: config.maxZoom,
            zoomControl: interactive,
            attributionControl: true,
            dragging: interactive,
            touchZoom: interactive,
            doubleClickZoom: interactive,
            boxZoom: interactive,
            keyboard: interactive,
            // Wheel zoom only after the user clicks into the map, so scrolling
            // the page never gets stuck on it.
            scrollWheelZoom: false,
        })

        map.attributionControl.setPrefix(false)

        L.tileLayer(config.tileUrl, {
            attribution: config.attribution,
            maxZoom: config.maxZoom,
        }).addTo(map)

        if (interactive) {
            map.on('focus', () => map?.scrollWheelZoom.enable())
            map.on('blur', () => map?.scrollWheelZoom.disable())
        }

        initialView(map)
        onCreate?.(map)

        wasHidden = isHidden()

        visibilityObserver?.disconnect()
        visibilityObserver = null
    }

    visibilityObserver = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                create()
            }
        },
        { rootMargin: '200px 0px' },
    )
    visibilityObserver.observe(element)

    let resizeObserver = new ResizeObserver(() => {
        if (!map || isHidden()) {
            return
        }

        map.invalidateSize({ pan: false })

        if (wasHidden) {
            initialView(map)
        }

        wasHidden = false
    })
    resizeObserver.observe(element)

    return {
        get map() {
            return map
        },

        destroy() {
            visibilityObserver?.disconnect()
            resizeObserver?.disconnect()
            visibilityObserver = null
            resizeObserver = null

            if (map) {
                map.remove()
                map = null
            }
        },
    }
}
