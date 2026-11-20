import filamentMapsComponent from './map.js'
import { normalize, samePoint } from '../lib/coordinates.js'
import { resultBounds, searchMixin } from '../lib/search.js'

/**
 * The free map picker plus address search, reverse geocoding into a sibling
 * address field and "use my location".
 */
export default function locationPickerComponent({ state, config, options = {} }) {
    const base = filamentMapsComponent({ state, config, options })
    const search = searchMixin()
    let reverseRequestId = 0

    return {
        ...base,
        ...search,

        // '' | locating | denied | unavailable
        locateStatus: '',

        onSearchResult(result) {
            const point = normalize(result)

            if (point === null) {
                return
            }

            reverseRequestId++
            this.state = point
            this.focusOn(point, { zoom: 17, bounds: resultBounds(result) })
            this.fillAddress(result.address ?? result.label)
        },

        // Called by the base component after a click, drag or typed coordinates.
        onPointPicked(point) {
            if (!options.addressField) {
                return
            }

            this.reverse(point)
        },

        async reverse(point) {
            const id = ++reverseRequestId
            let response = null

            try {
                response = await this.$callSchemaComponentMethod('reverseGeocode', { lat: point.lat, lng: point.lng })
            } catch (error) {
                return
            }

            // The point moved again while the request was running.
            if (id !== reverseRequestId || !samePoint(normalize(this.state), point)) {
                return
            }

            const result = response?.results?.[0]

            if (result) {
                this.fillAddress(result.address ?? result.label)
            }
        },

        fillAddress(address) {
            if (options.addressField && address) {
                this.$set(options.addressField, address)
            }
        },

        locate() {
            if (!navigator.geolocation) {
                this.locateStatus = 'unavailable'

                return
            }

            this.locateStatus = 'locating'

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.locateStatus = ''

                    const point = normalize({ lat: position.coords.latitude, lng: position.coords.longitude })

                    this.setPoint(point)
                    this.focusOn(point, { zoom: 17 })
                },
                (error) => {
                    this.locateStatus = error.code === error.PERMISSION_DENIED ? 'denied' : 'unavailable'
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
            )
        },
    }
}
