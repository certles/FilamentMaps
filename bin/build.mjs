// Builds the prebuilt assets shipped with the package (resources/dist), so that
// consumers never need Node, Vite or a build step: `php artisan filament:assets`
// publishes these files. Each component is loaded only on pages that use it.
import * as esbuild from 'esbuild'

const watch = process.argv.includes('--watch')

const jsOptions = {
    entryPoints: {
        'components/map': 'resources/js/components/map.js',
        'components/location-picker': 'resources/js/components/location-picker.js',
        'components/geojson-map': 'resources/js/components/geojson-map.js',
    },
    outdir: 'resources/dist',
    bundle: true,
    format: 'esm',
    platform: 'browser',
    target: ['es2020'],
    minify: !watch,
    sourcemap: watch ? 'inline' : false,
    legalComments: 'none',
    // One Leaflet copy per bundle; leaflet-geoman's global `L` is replaced by
    // that import, so the package never relies on window.L.
    alias: { leaflet: './node_modules/leaflet/dist/leaflet-src.js' },
    inject: ['resources/js/lib/leaflet-inject.js'],
    logLevel: 'info',
}

const cssOptions = {
    entryPoints: ['resources/css/filament-maps.css'],
    outfile: 'resources/dist/filament-maps.css',
    bundle: true,
    minify: !watch,
    // Leaflet's CSS references marker images; the package uses an inline SVG
    // marker instead, so the images are inlined only to keep the bundle valid.
    loader: { '.png': 'dataurl', '.svg': 'dataurl' },
    logLevel: 'info',
}

if (watch) {
    const js = await esbuild.context(jsOptions)
    const css = await esbuild.context(cssOptions)
    await Promise.all([js.watch(), css.watch()])
} else {
    await Promise.all([esbuild.build(jsOptions), esbuild.build(cssOptions)])
}
