<?php
/**
 * Fix app-helpers.php - Remove Yantrana dependencies
 */

$filePath = 'app/Helpers/app-helpers.php';
$content = file_get_contents($filePath);
$original = $content;

// 1. Update namespace imports
$replacements = [
    // Remove Yantrana imports
    'use App\Yantrana\Components\Vendor\Models\VendorUserModel;' => '',
    'use App\Yantrana\Components\Page\Repositories\PageRepository;' => '',
    'use App\Yantrana\Support\Country\Repositories\CountryRepository;' => '',
    'use App\Yantrana\Components\Vendor\Repositories\VendorRepository;' => '',
    'use App\Yantrana\Components\User\Repositories\ActivityLogRepository;' => '',
    'use App\Yantrana\Components\Subscription\Models\ManualSubscriptionModel;' => '',
    'use App\Yantrana\Components\Subscription\Support\SubscriptionPlanDetails;' => '',
    'use App\Yantrana\Components\Contact\Repositories\ContactCustomFieldRepository;' => '',
    'use App\Yantrana\Components\Subscription\Repositories\ManualSubscriptionRepository;' => '',
    'use App\Yantrana\Components\WhatsAppService\Repositories\WhatsAppMessageLogRepository;' => '',

    // Add migrated imports
    'use App\Events\VendorChannelBroadcast;' => "use App\Events\VendorChannelBroadcast;\nuse App\Support\SubscriptionPlanDetails;\nuse App\Models\VendorUser;\nuse App\Models\ManualSubscription;\nuse App\Models\Country;\nuse App\Models\Page;\nuse App\Models\ActivityLog;\nuse App\Models\ContactCustomField;\nuse App\Models\ManualSubscription as ManualSubscriptionModelAlias;\nuse App\Models\WhatsAppMessageLog;",

    // Replace class names with migrated ones
    'VendorUserModel::' => 'VendorUser::',
    'ManualSubscriptionModel::' => 'ManualSubscription::',
    'new SubscriptionPlanDetails(' => 'new \App\Support\SubscriptionPlanDetails(',

    // Replace VendorRepository with Eloquent
    'new VendorRepository();' => '',
    '$vendorRepo = new' => '// Removed: $vendorRepo =',
    '$vendorRepo->fetchIt(' => '\App\Models\Vendor::where("_uid", ',

    // Replace CountryRepository with Eloquent
    'new CountryRepository();' => '',
    '$countryRepository = new' => '// Removed: $countryRepository =',
    '$countryRepository->fetchAll()->toArray()' => '\App\Models\Country::all()->toArray()',

    // Replace ActivityLogRepository with Eloquent
    'new ActivityLogRepository();' => '',
    '$activityRepo = new' => '// Removed: $activityRepo =',
    '$activityRepo->activityLog(' => '\App\Models\ActivityLog::create(',

    // Replace ContactCustomFieldRepository with Eloquent
    'new ContactCustomFieldRepository();' => '',
    '$contactCustomFieldRepository = new' => '// Removed: $contactCustomFieldRepository =',
    '$contactCustomFieldRepository->storeCustomFields' => '\App\Services\ContactCustomFieldService::storeCustomFields',

    // Replace ManualSubscriptionRepository with Eloquent
    'new ManualSubscriptionRepository();' => '',
    '$manualSubscriptionRepository = new' => '// Removed: $manualSubscriptionRepository =',
    '$manualSubscriptionRepository->fetchIt' => '\App\Models\ManualSubscription::where',

    // Replace PageRepository with Eloquent
    'new PageRepository();' => '',
    '$pageRepo = new' => '// Removed: $pageRepo =',
    '$pageRepo->fetchIt' => '\App\Models\Page::where',

    // Replace WhatsAppMessageLogRepository with Eloquent
    'new WhatsAppMessageLogRepository();' => '',
    '$whatsAppMessageLogRepository = new' => '// Removed: $whatsAppMessageLogRepository =',
    '$whatsAppMessageLogRepository->storeLog' => '\App\Models\WhatsAppMessageLog::create',
];

foreach ($replacements as $search => $replace) {
    $content = str_replace($search, $replace, $content);
}

// Fix fetchIt patterns
$content = preg_replace('/\\App\\Models\\Vendor::where\("_uid", (\$[^)]+)\)->first\(\)/', '\App\Models\Vendor::where("_uid", $1)->first()', $content);
$content = preg_replace('/\\App\\Models\\Vendor::where\("_uid", (\$[^)]+)\)/', '\App\Models\Vendor::where("_uid", $1)->first()', $content);

if ($content !== $original) {
    file_put_contents($filePath, $content);
    echo "✅ app-helpers.php updated successfully\n";
    echo "Replaced Yantrana dependencies with Eloquent\n";
} else {
    echo "⚠️ No changes needed\n";
}

echo "\nVerifying syntax...\n";
exec("php -l $filePath 2>&1", $output, $returnCode);
if ($returnCode === 0) {
    echo "✅ Syntax is valid\n";
} else {
    echo "❌ Syntax errors found:\n";
    echo implode("\n", $output) . "\n";
}
