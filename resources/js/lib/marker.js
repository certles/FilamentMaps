import L from 'leaflet'

const MARKER_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 40" width="28" height="40" aria-hidden="true">' +
    '<path d="M14 0C6.3 0 0 6.2 0 13.9 0 24.3 14 40 14 40s14-15.7 14-26.1C28 6.2 21.7 0 14 0z" fill="currentColor"/>' +
    '<circle cx="14" cy="14" r="5.5" fill="#fff"/></svg>'

/** Inline SVG pin coloured with the panel's primary colour (no image files). */
export function markerIcon() {
    return L.divIcon({
        className: 'fi-maps-marker',
        html: MARKER_SVG,
        iconSize: [28, 40],
        iconAnchor: [14, 40],
    })
}
