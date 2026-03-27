<?php
// Empty all constructors that have repository dependencies

$services = glob('app/Services/*.php');

foreach ($services as $service) {
    $content = file_get_contents($service);

    // Find and empty constructors that still have code
    if (preg_match('/public function __construct\(\)\s*\{([^}]+)\}/s', $content, $matches)) {
        if (!empty(trim($matches[1]))) {
            $content = preg_replace('/public function __construct\(\)\s*\{[^}]*\}/s', 'public function __construct()
{
    // Constructor - dependencies removed
}', $content);
            file_put_contents($service, $content);
            echo "Emptied: " . basename($service) . "\n";
        }
    }
}

echo "\nDone!\n";
