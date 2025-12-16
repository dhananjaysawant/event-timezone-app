const mix = require('laravel-mix');

// Compile JavaScript with Vue 3 support
mix.js('resources/js/app.js', 'public/js')
    .vue()
    .postCss('resources/css/app.css', 'public/css', [])
    .version();