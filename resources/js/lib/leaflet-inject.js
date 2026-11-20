// Injected by esbuild into every bundled file: Leaflet plugins that expect a
// global `L` (leaflet-geoman) get this import instead, so the package never
// sets or overwrites window.L on the host page.
import L from 'leaflet'

export { L }
