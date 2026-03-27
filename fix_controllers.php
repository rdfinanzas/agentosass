<?php
// Fix all controllers to use correct namespaces and imports

$controllers = glob('app/Http/Controllers/**/*.php', GLOB_BRACE);

foreach ($controllers as $controller) {
    $content = file_get_contents($controller);
    $original = $content;

    // Fix namespace - should NOT be Yantrana namespace
    $content = preg_replace(
        '/namespace App\\\\Yantrana\\\\Components[^;]+;/',
        'namespace App\\Http\\Controllers\\' . getNamespaceFromPath($controller) . ';',
        $content
    );

    // Remove old BaseController import
    $content = preg_replace(
        '/use App\\\\Yantrana\\\\Base\\\\BaseController;?\s*/',
        '',
        $content
    );

    // Remove old BaseRequest imports
    $content = preg_replace(
        '/use App\\\\Yantrana\\\\Base\\\\BaseRequest;?\s*/',
        '',
        $content
    );
    $content = preg_replace(
        '/use App\\\\Yantrana\\\\Base\\\\BaseRequestTwo;?\s*/',
        '',
        $content
    );

    // Fix Service imports
    $content = preg_replace_callback(
        '/use App\\\\Yantrana\\\\Components\\\\([^;]+)\\\\([^;]+)Service;/',
        function($matches) {
            return 'use App\\Services\\' . $matches[1] . 'Service;';
        },
        $content
    );

    // Add Controller import if not present
    if (!str_contains($content, 'use App\Http\Controllers\Controller')) {
        $content = preg_replace(
            '/namespace .+;/',
            '$0' . "\n\nuse App\Http\Controllers\Controller;",
            $content,
            1
        );
    }

    // Fix extends Controller
    $content = preg_replace(
        '/extends \\\\?App\\\\Http\\\\Controllers\\\\Controller/',
        'extends Controller',
        $content
    );

    if ($content !== $original) {
        file_put_contents($controller, $content);
        echo "Fixed: $controller\n";
    }
}

function getNamespaceFromPath($path) {
    preg_match('#app/Http/Controllers/(.+)/.+#', $path, $matches);
    return str_replace('/', '\\', $matches[1] ?? '');
}

echo "\nDone!\n";
