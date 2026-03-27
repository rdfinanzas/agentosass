<?php
// Fix all services to remove Yantrana dependencies

$services = [
    'app/Services/BotFlowService.php',
    'app/Services/BotReplyService.php',
    'app/Services/CampaignService.php',
    'app/Services/ContactCustomFieldService.php',
    'app/Services/ContactGroupService.php',
    'app/Services/ManualSubscriptionService.php',
    'app/Services/SubscriptionService.php',
    'app/Services/TranslationService.php',
    'app/Services/VendorSettingsService.php',
    'app/Services/WhatsAppTemplateService.php',
];

foreach ($services as $service) {
    if (!file_exists($service)) {
        echo "SKIP: $service (not found)\n";
        continue;
    }

    echo "Processing $service...\n";
    $content = file_get_contents($service);
    $original = $content;

    // Fix namespace if needed
    $content = preg_replace('/namespace App\\\\Yantrana\\\\Components[^;]+;/', 'namespace App\\Services;', $content);

    // Remove BaseEngine extends and interfaces
    $content = preg_replace('/ extends \\\\?App\\\\Yantrana\\\\Base\\\\BaseEngine[^{]*{/', ' {', $content);
    $content = preg_replace('/ implements [A-Z][a-zA-Z]+Interface/', '', $content);

    // Remove Yantrana imports
    $content = preg_replace('/use App\\\\Yantrana\\\\[^;]+;\\s*/m', '', $content);

    // Remove repository properties and constructor params
    $content = preg_replace('/protected \\$[a-zA-Z]+Repository;\\s*/', '', $content);

    file_put_contents($service, $content);
    echo "Fixed: $service\n";
}

echo "\nDone!\n";
