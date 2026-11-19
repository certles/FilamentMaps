export const PRECISION = 7

export function round(value) {
    return Number(Number(value).toFixed(PRECISION))
}

/**
 * {lat, lng} with numbers in range, or null. Accepts lat/latitude and
 * lng/lon/longitude keys and Leaflet LatLng objects. Never returns 0,0 for a
 * missing value.
 */
export function normalize(value) {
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

export function samePoint(a, b) {
    return a !== null && b !== null && a.lat === b.lat && a.lng === b.lng
}
