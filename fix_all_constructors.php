<?php
// Empty constructors for all services

$services = glob('app/Services/*.php');

foreach ($services as $service) {
    $content = file_get_contents($service);
    $original = $content;

    // Remove all repository and engine properties
    $content = preg_replace('/    \/\*\*\s*\* @var [^\n]+\n    protected \$[a-zA-Z]+(?:Repository|Engine);\s*/', '', $content);

    // Empty any constructor - remove params and body
    $content = preg_replace('/public function __construct\([^)]*\)\s*\{[^}]*\}/s', 'public function __construct()
{
    // Constructor simplified
}', $content);

    if ($content !== $original) {
        file_put_contents($service, $content);
        echo "Fixed: " . basename($service) . "\n";
    }
}

echo "\nDone! Verifying syntax...\n";
foreach ($services as $service) {
    exec("php -l " . escapeshellarg($service) . " 2>&1", $output, $returnCode);
    if ($returnCode !== 0) {
        echo "ERROR in $service\n";
    }
}
echo "All services checked!\n";
