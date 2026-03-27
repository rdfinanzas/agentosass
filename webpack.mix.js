const mix = require('laravel-mix');

// LogicFlow Assets
mix.js('resources/js/logicflow/logicflow-init.js', 'public/static-assets/logicflow/logicflow-bundle.js')
    .css('resources/css/logicflow/logicflow-styles.css', 'public/static-assets/logicflow/logicflow-styles.css')
    .sourceMaps()
    .version();

// Disable notifications
mix.disableSuccessNotifications();
