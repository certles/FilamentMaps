// Builds the prebuilt assets shipped with the package (resources/dist), so that
// consumers never need Node, Vite or a build step: `php artisan filament:assets`
// publishes these files.
import * as esbuild from 'esbuild'

const watch = process.argv.includes('--watch')

const jsOptions = {
    entryPoints: ['resources/js/components/map.js'],
    outfile: 'resources/dist/components/map.js',
    bundle: true,
    format: 'esm',
    platform: 'browser',
    target: ['es2020'],
    minify: !watch,
    sourcemap: watch ? 'inline' : false,
    legalComments: 'none',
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
