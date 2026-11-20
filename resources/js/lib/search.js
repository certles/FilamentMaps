/**
 * Address search state for an Alpine component that also provides
 * leafletMap() and onSearchResult(result). Calls the field's #[Exposed]
 * searchAddress() method on the server.
 */
export function searchMixin({ minLength = 3, debounce = 350 } = {}) {
    let timer = null
    let requestId = 0

    return {
        query: '',

        results: [],

        // idle | loading | done | rate_limited | unavailable
        searchStatus: 'idle',

        activeIndex: -1,

        isSearchOpen: false,

        onQueryInput() {
            clearTimeout(timer)

            const query = this.query.trim()

            if (query.length < minLength) {
                requestId++
                this.results = []
                this.searchStatus = 'idle'
                this.isSearchOpen = false

                return
            }

            timer = setTimeout(() => this.runSearch(query), debounce)
        },

        async runSearch(query) {
            const id = ++requestId
            const center = this.leafletMap()?.getCenter()

            this.searchStatus = 'loading'
            this.isSearchOpen = true

            let response = null

            try {
                response = await this.$callSchemaComponentMethod('searchAddress', {
                    query,
                    lat: center?.lat ?? null,
                    lng: center?.lng ?? null,
                })
            } catch (error) {
                response = { results: [], error: 'unavailable' }
            }

            // A newer search started meanwhile.
            if (id !== requestId) {
                return
            }

            this.results = Array.isArray(response?.results) ? response.results : []
            this.searchStatus = response?.error ?? 'done'
            this.activeIndex = this.results.length ? 0 : -1
        },

        moveActive(step) {
            if (!this.results.length) {
                return
            }

            this.isSearchOpen = true
            this.activeIndex = (this.activeIndex + step + this.results.length) % this.results.length
        },

        chooseActive() {
            if (this.activeIndex >= 0 && this.results[this.activeIndex]) {
                this.chooseResult(this.results[this.activeIndex])
            }
        },

        chooseResult(result) {
            this.isSearchOpen = false
            this.query = result.label
            this.onSearchResult(result)
        },

        closeSearch() {
            this.isSearchOpen = false
        },
    }
}

/** Leaflet bounds from a result's {south, west, north, east}, or null. */
export function resultBounds(result) {
    const b = result?.bounds

    if (!b || [b.south, b.west, b.north, b.east].some((value) => typeof value !== 'number')) {
        return null
    }

    return [
        [b.south, b.west],
        [b.north, b.east],
    ]
}
