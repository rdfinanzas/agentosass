<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;

// New Laravel Standard Controllers
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\Vendor\VendorController;
use App\Http\Controllers\Admin\AiAgentPromptController;
use App\Http\Controllers\Admin\AiAgentInstructionController;
use App\Http\Controllers\Admin\SystemAiConfigController;
use App\Http\Controllers\Vendor\VendorSettingsController;
use App\Http\Controllers\Vendor\VendorBusinessController;
use App\Http\Controllers\Vendor\AiAgentController;
use App\Http\Controllers\Vendor\AgentSimulatorController;
use App\Http\Controllers\Vendor\ToolTemplateController;
use App\Http\Controllers\Vendor\ThirdPartyIntegrationController;
use App\Http\Controllers\Contact\ContactController;
use App\Http\Controllers\Contact\ContactGroupController;
use App\Http\Controllers\Contact\ContactCustomFieldController;
use App\Http\Controllers\Campaign\CampaignController;
use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Media\MediaController;
use App\Http\Controllers\Page\PageController;
use App\Http\Controllers\Subscription\SubscriptionController;
use App\Http\Controllers\Subscription\ManualSubscriptionController;
use App\Http\Controllers\Subscription\StripeWebhookController;
use App\Http\Controllers\BotReply\BotReplyController;
use App\Http\Controllers\BotReply\BotFlowController;
use App\Http\Controllers\WhatsAppService\WhatsAppServiceController;
use App\Http\Controllers\WhatsAppService\WhatsAppTemplateController;
use App\Http\Controllers\Translation\TranslationController;
use App\Http\Controllers\Configuration\ConfigurationController;
use App\Http\Controllers\Dashboard\SimulatorController;
use App\Http\Controllers\Vendor\UnifiedChatController;
use App\Http\Controllers\Webhook\MetaWebhookController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get("/", [HomeController::class, "homePageView"])->name("landing_page");

// Test email route using Brevo API (remove in production)
Route::get('/test-email', function () {
    try {
        $brevo = app(\App\Services\BrevoService::class);
        $result = $brevo->sendEmail(
            'ruizdiazhectorf@gmail.com',
            '✅ Prueba de email - Agento',
            '<h1>¡Funciona!</h1><p>Este es un email de prueba desde Agento usando la API de Brevo.</p><p>Fecha: ' . now()->format('d/m/Y H:i:s') . '</p>',
            'Este es un email de prueba desde Agento usando la API de Brevo. Fecha: ' . now()->format('d/m/Y H:i:s')
        );

        if ($result['success']) {
            return '✅ Email enviado correctamente. Revisa tu bandeja de entrada (y spam).<br>Message ID: ' . $result['message_id'];
        } else {
            return '❌ Error: ' . $result['error'];
        }
    } catch (\Exception $e) {
        return '❌ Error al enviar email: ' . $e->getMessage();
    }
})->name('test.email');

// user console
Route::get("/console", function () {
    if (!Auth::check()) {
        return Redirect::route("auth.login");
    }
    return hasCentralAccess()
        ? Redirect::route("central.console")
        : Redirect::route("vendor.console");
})->name("home");

// authentication routes
require __DIR__ . "/auth.php";
// Authenticated Routes
Route::middleware([App\Http\Middleware\Authenticate::class])->group(
    function () {
        /*
    Media Component Routes Start from here
    ------------------------------------------------------------------- */
        Route::group(
            [
                "prefix" => "media",
            ],
            function () {
                // Temp Upload
                Route::post("/upload-temp-media/{uploadItem?}", [
                    MediaController::class,
                    "uploadTempMedia",
                ])->name("media.upload_temp_media");
            },
        );

        // User consoles
        Route::prefix("user-console")->group(function () {
            // profile form
            Route::get("profile-update", [
                UserController::class,
                "profileEditForm",
            ])->name("user.profile.edit");
            // profile update request
            Route::post("profile-update", [
                UserController::class,
                "updateProfile",
            ])->name("user.profile.update");
        });
        // SuperAdmin Routes
        Route::middleware([App\Http\Middleware\CentralAccessCheckpost::class])
            ->prefix("central-console")
            ->group(function () {
            Route::get("/", [
                DashboardController::class,
                "dashboardView",
            ])->name("central.console");
            // Upload Logo
            Route::post("/upload-logo", [
                MediaController::class,
                "uploadLogo",
            ])->name("media.upload_logo");
            // Upload Dark Theme Logo
            Route::post("/upload-dark-theme-logo", [
                MediaController::class,
                "uploadDarkThemeLogo",
            ])->name("media.dark.theme.upload_logo");
            // Upload Small Logo
            Route::post("/upload-small-logo", [
                MediaController::class,
                "uploadSmallLogo",
            ])->name("media.upload_small_logo");
            // Upload Dark Theme Small Logo
            Route::post("/upload-dark-theme-small-logo", [
                MediaController::class,
                "uploadDarkThemeSmallLogo",
            ])->name("media.dark.theme.upload_small_logo");
            // Upload  Favicon
            Route::post("/upload-favicon", [
                MediaController::class,
                "uploadFavicon",
            ])->name("media.upload_favicon");
            // Upload  Dark Theme Favicon
            Route::post("/upload-dark-theme-favicon", [
                MediaController::class,
                "uploadDarkThemeFavicon",
            ])->name("media.dark.theme.upload_favicon");

            Route::get("/subscription-plans", [
                ConfigurationController::class,
                "subscriptionPlans",
            ])->name("manage.configuration.subscription-plans");

            Route::post("/subscription-plans/add", [
                ConfigurationController::class,
                "addSubscriptionPlan",
            ])->name("central.subscription.plans.add");

            Route::get("/subscription-plans/delete/{planId}", [
                ConfigurationController::class,
                "deleteSubscriptionPlan",
            ])->name("central.subscription.plans.delete");

            Route::post("/create-stripe-webhook", [
                ConfigurationController::class,
                "createStripeWebhook",
            ])->name("manage.configuration.create_stripe_webhook");

Route::get("/vendors", function () {
                return view("central.vendors.list");
            })->name("central.vendors");

            Route::get("/{vendorIdOrUid}/details", [
                vendorController::class,
                "vendorDetails",
            ])->name("central.vendor.details");

            // login as team member
            Route::post("/{vendorUid}/login-as-vendor-admin", [
                VendorController::class,
                "loginAsVendorAdmin",
            ])->name("central.vendors.user.write.login_as");

            Route::post("/dashboard-stats-filter-data/{vendorUid}", [
                DashboardController::class,
                "dashboardStatsDataFilter",
            ])->name("central.read.stat_data_filter");

            Route::get("/subscriptions", function () {
                return view("subscription.list");
            })->name("central.subscriptions");

            /*
        |--------------------------------------------------------------------------
        | Billing & Credits Routes
        |--------------------------------------------------------------------------
        */
            Route::prefix("billing")->group(function () {
                // Credit Pricing
                Route::get("/credit-pricing", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "creditPricing",
                ])->name("central.billing.credit-pricing");

                Route::post("/credit-pricing/save", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "saveCreditPricing",
                ])->name("central.billing.credit-pricing.save");

                // Payment Gateways
                Route::get("/payment-gateways", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "paymentGateways",
                ])->name("central.billing.payment-gateways");

                Route::post("/payment-gateways/save", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "savePaymentGateways",
                ])->name("central.billing.payment-gateways.save");

                // Credit Tracking
                Route::get("/credit-tracking", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "creditTracking",
                ])->name("central.billing.credit-tracking");

                Route::get("/credit-tracking/{vendorId}", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "vendorCreditDetails",
                ])->name("central.billing.credit-tracking.details");

                Route::post("/credit-tracking/{vendorId}/add-credit", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "addCreditManual",
                ])->name("central.billing.credit-tracking.add-credit");

                // Storage Plans
                Route::get("/storage-plans", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "storagePlans",
                ])->name("central.billing.storage-plans");

                Route::post("/storage-plans/save", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "saveStoragePlans",
                ])->name("central.billing.storage-plans.save");

                // Profit Reports
                Route::get("/profit-reports", [
                    \App\Http\Controllers\Central\BillingController::class,
                    "profitReports",
                ])->name("central.billing.profit-reports");

                // AI Models Management
                Route::resource("ai-models", \App\Http\Controllers\Central\AiModelController::class)
                    ->names([
                        'index' => 'central.billing.ai-models.index',
                        'create' => 'central.billing.ai-models.create',
                        'store' => 'central.billing.ai-models.store',
                        'edit' => 'central.billing.ai-models.edit',
                        'update' => 'central.billing.ai-models.update',
                        'destroy' => 'central.billing.ai-models.destroy',
                    ]);

                Route::post("ai-models/{aiModel}/toggle-active", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "toggleActive",
                ])->name("central.billing.ai-models.toggle-active");

                Route::get("ai-models/{aiModel}/assignments", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "assignments",
                ])->name("central.billing.ai-models.assignments");

                Route::post("ai-models/{aiModel}/assignments", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "storeAssignment",
                ])->name("central.billing.ai-models.assignments.store");

                Route::delete("ai-models/{aiModel}/assignments/{assignment}", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "destroyAssignment",
                ])->name("central.billing.ai-models.assignments.destroy");

                Route::put("ai-models/{aiModel}/update-type", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "updateType",
                ])->name("central.billing.ai-models.update-type");

                Route::post("ai-models/{aiModel}/set-default", [
                    \App\Http\Controllers\Central\AiModelController::class,
                    "setDefault",
                ])->name("central.billing.ai-models.set-default");
            });

            /*
        AI Simulator Routes
        ------------------------------------------------------------------- */
            Route::prefix("simulator")->group(function () {
                // Simulator main view
                Route::get("/", [
                    SimulatorController::class,
                    "index",
                ])->name("central.simulator");

                // API endpoints
                Route::get("/vendors", [
                    SimulatorController::class,
                    "getVendors",
                ])->name("central.simulator.vendors");
                Route::post("/session/create", [
                    SimulatorController::class,
                    "createSession",
                ])->name("central.simulator.session.create");
                Route::post("/send", [
                    SimulatorController::class,
                    "sendMessage",
                ])->name("central.simulator.send");
                Route::get("/history", [
                    SimulatorController::class,
                    "getSessionHistory",
                ])->name("central.simulator.history");
                Route::get("/poll", [
                    SimulatorController::class,
                    "pollMessages",
                ])->name("central.simulator.poll");
                Route::post("/clear", [
                    SimulatorController::class,
                    "clearSession",
                ])->name("central.simulator.clear");
                Route::post("/end", [
                    SimulatorController::class,
                    "endSession",
                ])->name("central.simulator.end");
            });

            // ManualSubscription Routes Group Start
            Route::prefix("/manual-subscriptions")->group(function () {
                // ManualSubscription list view
                Route::get("/", [
                    ManualSubscriptionController::class,
                    "showManualSubscriptionView",
                ])->name(
                        "central.subscription.manual_subscription.read.list_view",
                    );
                // selected plan details
                Route::post("/selected-plan-details", [
                    ManualSubscriptionController::class,
                    "getSelectedPlanDetails",
                ])->name(
                        "central.subscription.manual_subscription.read.selected_plan_details",
                    );
                // ManualSubscription list request
                Route::get("/list-data/{vendorUid?}", [
                    ManualSubscriptionController::class,
                    "prepareManualSubscriptionList",
                ])->name(
                        "central.subscription.manual_subscription.read.list",
                    );

                // ManualSubscription delete process
                Route::post("/{manualSubscriptionIdOrUid}/delete-process", [
                    ManualSubscriptionController::class,
                    "processManualSubscriptionDelete",
                ])->name(
                        "central.subscription.manual_subscription.write.delete",
                    );

                // ManualSubscription create process
                Route::post("/add-process", [
                    ManualSubscriptionController::class,
                    "processManualSubscriptionCreate",
                ])->name(
                        "central.subscription.manual_subscription.write.create",
                    );

                // ManualSubscription get the data
                Route::get("/{manualSubscriptionIdOrUid}/get-update-data", [
                    ManualSubscriptionController::class,
                    "updateManualSubscriptionData",
                ])->name(
                        "central.subscription.manual_subscription.read.update.data",
                    );

                // ManualSubscription update process
                Route::post("/update-process", [
                    ManualSubscriptionController::class,
                    "processManualSubscriptionUpdate",
                ])->name(
                        "central.subscription.manual_subscription.write.update",
                    );

                // cancel subscription
                Route::post("/cancel-and-discard/{vendorUid}", [
                    SubscriptionController::class,
                    "cancelAndDiscard",
                ])->name("central.subscription.write.cancel");
            });
            // ManualSubscription Routes Group End
    
            Route::post("/add", [
                VendorController::class,
                "addVendor",
            ])->name("central.vendors.write.add");

            Route::get("/fetch-list", [
                VendorController::class,
                "vendorDataTableList",
            ])->name("central.vendors.read.list");
            /*
        Manage Translations
        ------------------------------------------------------------------- */
            Route::group(
                [
                    "namespace" => "Translation\Controllers",
                    "prefix" => "translations",
                ],
                function () {
                    Route::get("/", [
                        TranslationController::class,
                        "languages",
                    ])->name("manage.translations.languages");

                    // Store New Language
                    Route::post("/process-language-store", [
                        TranslationController::class,
                        "storeLanguage",
                    ])->name("manage.translations.write.language_create");

                    // Update Language
                    Route::post("/process-language-update", [
                        TranslationController::class,
                        "updateLanguage",
                    ])->name("manage.translations.write.language_update");
                    // Delete Language
                    Route::post("/{languageId}/process-language-delete", [
                        TranslationController::class,
                        "deleteLanguage",
                    ])->name("manage.translations.write.language_delete");

                    Route::get("language/{languageId}/{languageType?}", [
                        TranslationController::class,
                        "lists",
                    ])->name("manage.translations.lists");

                    Route::get("/scan/{languageId}/{preventReload?}", [
                        TranslationController::class,
                        "scan",
                    ])->name("manage.translations.scan");

                    Route::post("/update/{languageType?}", [
                        TranslationController::class,
                        "update",
                    ])->name("manage.translations.update");

                    Route::get("/export/{languageId}", [
                        TranslationController::class,
                        "export",
                    ])->name("manage.translations.export");

                    Route::post("/import/{languageId}", [
                        TranslationController::class,
                        "import",
                    ])->name("manage.translations.import");

                    Route::post(
                        "/auto-translate/{serviceId}/{languageId}",
                        [TranslationController::class, "translatePoFile"],
                    )->name("manage.translations.auto_translate");

                    Route::post("/auto-translate-all/{serviceId}", [
                        TranslationController::class,
                        "translatePoFiles",
                    ])->name("manage.translations.auto_translate_all");
                },
            );
            /*
        Configuration Component Routes Start from here
        ------------------------------------------------------------------- */
            Route::group(
                [
                    "namespace" => "Configuration\Controllers",
                    "prefix" => "configuration",
                ],
                function () {
                    // operations
                    Route::post("/operations/optimize", [
                        ConfigurationController::class,
                        "optimizeApp",
                    ])->name("manage.operations.optimize.write");
                    // optimize clear
                    Route::post("/operations/optimize-clear", [
                        ConfigurationController::class,
                        "clearOptimize",
                    ])->name("manage.operations.clear_optimize.write");

                    // View Configuration View
                    Route::get("/{pageType}", [
                        ConfigurationController::class,
                        "getConfiguration",
                    ])->name("manage.configuration.read");
                    // Process Configuration Data
                    Route::post("/{pageType}/process-configuration-store", [
                        ConfigurationController::class,
                        "processStoreConfiguration",
                    ])->name("manage.configuration.write");
                },
            );
            // manage-vendor Routes Group start
            Route::prefix("/vendors")->group(function () {
                Route::post("/list-data/{vendorIdOrUid}", [
                    vendorController::class,
                    "prepareVendorDelete",
                ])->name("vendor.delete");
                //Vendor permanant delete
                Route::post("/vendor-delete/{vendorIdOrUid}", [
                    vendorController::class,
                    "prepareVendorPermanentDelete",
                ])->name("vendor.permanant.delete");

                // Vendor get the data
                Route::get("/get-update-data/{vendorIdOrUid}", [
                    vendorController::class,
                    "prepareUpdateVendorData",
                ])->name("vendor.read.update.data");
                // Vendor get the data
                Route::post("/update-vendor-data", [
                    vendorController::class,
                    "updateVendorData",
                ])->name("vendor.write.update");
                // route for change password button on author side .
                Route::get("/{vendorIdOrUid}/get-change-password-vendor", [
                    vendorController::class,
                    "changePasswordVendorData",
                ])->name("vendor.change.password.data");

                // route for change password button on super-admin side .
                Route::post("/change-password-vendor", [
                    vendorController::class,
                    "changePasswordVendor",
                ])->name("auth.vendor.change.password");

                // Vendor-dashboard
                Route::get("/{vendorIdOrUid}/dashboard", [
                    vendorController::class,
                    "vendorDashboard",
                ])->name("vendor.dashboard");
            });
            // manage-vendor Routes Group End
            // manage-pages Routes Group start
            Route::prefix("/pages")->group(function () {
                Route::get("/", [
                    PageController::class,
                    "showPageView",
                ])->name("page.list");
                Route::get("/list-data", [
                    PageController::class,
                    "preparePageList",
                ])->name("page.read.list");
                // Page delete process
                Route::post("/{pageIdOrUid}/delete-process", [
                    PageController::class,
                    "processPageDelete",
                ])->name("page.write.delete");

                // Page create process
                Route::post("/add-process", [
                    PageController::class,
                    "processPageCreate",
                ])->name("page.write.create");

                // Page get the data
                Route::get("/{pageIdOrUid}/get-update-data", [
                    PageController::class,
                    "updatePageData",
                ])->name("page.read.update.data");

                // Page update process
                Route::post("/update-process", [
                    PageController::class,
                    "processPageUpdate",
                ])->name("page.write.update");
            });
            // manage-pages Routes Group End
            Route::prefix("/subscription-list")->group(function () {
                Route::get("/", [
                    SubscriptionController::class,
                    "subscriptionList",
                ])->name("central.subscription.read.list");

                Route::post("/delete-subscription-entries", [
                    SubscriptionController::class,
                    "deleteSubscriptionEntries",
                ])->name("central.subscription.write.delete_all_entries");

                Route::post("/change-plan", [
                    SubscriptionController::class,
                    "changeVendorPlan",
                ])->name("central.subscription.write.change_plan");
            });
            // Mobile App
            Route::prefix("/mobile-app")->group(function () {
                Route::get("/", [
                    ConfigurationController::class,
                    "showMobileAppConfiguration",
                ])->name("central.mobile.app.configuration");
            });

            // AI Prompts Management (NUEVO)
            Route::prefix("/ai-prompts")->group(function () {
                Route::get("/", [
                    AiAgentPromptController::class,
                    "index",
                ])->name("admin.ai-prompts.index");

                Route::get("/{aiPrompt}", [
                    AiAgentPromptController::class,
                    "show",
                ])->name("admin.ai-prompts.show");

                Route::get("/{aiPrompt}/edit", [
                    AiAgentPromptController::class,
                    "edit",
                ])->name("admin.ai-prompts.edit");

                Route::put("/{aiPrompt}", [
                    AiAgentPromptController::class,
                    "update",
                ])->name("admin.ai-prompts.update");

                Route::post("/{aiPrompt}/reset", [
                    AiAgentPromptController::class,
                    "reset",
                ])->name("admin.ai-prompts.reset");

                Route::post("/clear-cache", [
                    AiAgentPromptController::class,
                    "clearCache",
                ])->name("admin.ai-prompts.clear-cache");

                Route::post("/preview", [
                    AiAgentPromptController::class,
                    "preview",
                ])->name("admin.ai-prompts.preview");

                Route::post("/failures/resolve", [
                    AiAgentPromptController::class,
                    "resolveFailures",
                ])->name("admin.ai-prompts.failures.resolve");
            });

            // Industries Management Routes (Panel separado)
            Route::prefix("/industries")->group(function () {
                Route::get("/", [
                    SystemAiConfigController::class,
                    "industriesIndex",
                ])->name("admin.industries.index");

                Route::get("/list", [
                    SystemAiConfigController::class,
                    "listIndustries",
                ])->name("admin.industries.list");

                Route::post("/create", [
                    SystemAiConfigController::class,
                    "createIndustry",
                ])->name("admin.industries.create");

                Route::put("/{industry}", [
                    SystemAiConfigController::class,
                    "updateIndustry",
                ])->name("admin.industries.update");

                Route::delete("/{industry}", [
                    SystemAiConfigController::class,
                    "deleteIndustry",
                ])->name("admin.industries.delete");

                Route::post("/{industry}/toggle", [
                    SystemAiConfigController::class,
                    "toggleIndustry",
                ])->name("admin.industries.toggle");
            });

            // System AI Configuration Routes
            Route::prefix("/ai-config")->group(function () {
                Route::get("/", [
                    SystemAiConfigController::class,
                    "index",
                ])->name("admin.ai-config.index");

                Route::get("/config", [
                    SystemAiConfigController::class,
                    "getConfig",
                ])->name("admin.ai-config.get");

                Route::post("/roles", [
                    SystemAiConfigController::class,
                    "updateRoles",
                ])->name("admin.ai-config.roles.update");

                Route::post("/roles/{role}/toggle", [
                    SystemAiConfigController::class,
                    "toggleRole",
                ])->name("admin.ai-config.roles.toggle");

                Route::post("/roles/create", [
                    SystemAiConfigController::class,
                    "createRole",
                ])->name("admin.ai-config.roles.create");

                Route::put("/roles/{key}", [
                    SystemAiConfigController::class,
                    "updateRole",
                ])->name("admin.ai-config.roles.update.single");

                Route::delete("/roles/{key}", [
                    SystemAiConfigController::class,
                    "deleteRole",
                ])->name("admin.ai-config.roles.delete");

                Route::post("/industries", [
                    SystemAiConfigController::class,
                    "updateIndustries",
                ])->name("admin.ai-config.industries.update");

                Route::post("/industries/{industry}/toggle", [
                    SystemAiConfigController::class,
                    "toggleIndustry",
                ])->name("admin.ai-config.industries.toggle");

                Route::post("/industries/create", [
                    SystemAiConfigController::class,
                    "createIndustry",
                ])->name("admin.ai-config.industries.create");

                Route::put("/industries/{industry}", [
                    SystemAiConfigController::class,
                    "updateIndustry",
                ])->name("admin.ai-config.industries.update.single");

                Route::delete("/industries/{industry}", [
                    SystemAiConfigController::class,
                    "deleteIndustry",
                ])->name("admin.ai-config.industries.delete");

                Route::post("/features", [
                    SystemAiConfigController::class,
                    "updateFeatures",
                ])->name("admin.ai-config.features.update");

                Route::post("/features/{feature}/toggle", [
                    SystemAiConfigController::class,
                    "toggleFeature",
                ])->name("admin.ai-config.features.toggle");

                Route::post("/plans", [
                    SystemAiConfigController::class,
                    "updatePlans",
                ])->name("admin.ai-config.plans.update");

                Route::post("/clear-cache", [
                    SystemAiConfigController::class,
                    "clearCache",
                ])->name("admin.ai-config.clear-cache");
            });
        });
        // Vendor Routes
        Route::middleware([App\Http\Middleware\VendorAccessCheckpost::class])
            ->prefix("vendor-console")
            ->group(function () {
            Route::get("/", [
                DashboardController::class,
                "vendorDashboardView",
            ])->name("vendor.console");
            Route::post("/dashboard-stats-filter-data", [
                DashboardController::class,
                "dashboardStatsDataFilter",
            ])->name("vendor.read.stat_data_filter");
            Route::post("/demo-numbers-register-update", [
                HomeController::class,
                "registerNumberForDemo",
            ])->name("vendor.demo_number_register.write");

            // User Routes Group Start
            // User list view
            Route::prefix("/users")->group(function () {
                Route::get("/", [
                    UserController::class,
                    "showUserView",
                ])->name("vendor.user.read.list_view");
                // User list request
                Route::get("/list-data", [
                    UserController::class,
                    "prepareUserList",
                ])->name("vendor.user.read.list");

                // User delete process
                Route::post("/{userIdOrUid}/delete-process", [
                    UserController::class,
                    "processUserDelete",
                ])->name("vendor.user.write.delete");

                // User create process
                Route::post("/add-process", [
                    UserController::class,
                    "processUserCreate",
                ])->name("vendor.user.write.create");

                // User get the data
                Route::get("/{userIdOrUid}/get-update-data", [
                    UserController::class,
                    "updateUserData",
                ])->name("vendor.user.read.update.data");

                // User update process
                Route::post("/update-process", [
                    UserController::class,
                    "processUserUpdate",
                ])->name("vendor.user.write.update");
                // login as team member
                Route::post("/{userIdOrUid}/login-as", [
                    UserController::class,
                    "loginAsUser",
                ])->name("vendor.user.write.login_as");

                Route::post("/logout-as", [
                    UserController::class,
                    "logoutAsUser",
                ])->name("vendor.user.write.logout_as");

                // logged out as vendor admin
                Route::post("/logout-as-vendor-admin", [
                    VendorController::class,
                    "logoutAsVendorAdmin",
                ])->name("central.vendors.user.write.logout_as");
            });
            // User Routes Group End
    
            Route::prefix("/whatsapp")->group(function () {
                Route::post("/health-status", [
                    WhatsAppServiceController::class,
                    "getHealthStatus",
                ])->name("vendor.whatsapp.health.status");

                Route::post("/sync-phone-numbers", [
                    WhatsAppServiceController::class,
                    "syncPhoneNumbers",
                ])->name("vendor.whatsapp.sync_phone_numbers");

                Route::post("/process-template-change", [
                    WhatsAppServiceController::class,
                    "changeTemplate",
                ])->name("vendor.request.template.view");
                // contact template message view
                Route::get("/contact/send-template-message/{contactUid}", [
                    WhatsAppServiceController::class,
                    "sendTemplateMessageView",
                ])->name("vendor.template_message.contact.view");
                // process template message send
                Route::post("/contact/send-template-message/{contactUid}", [
                    WhatsAppServiceController::class,
                    "sendTemplateMessageProcess",
                ])->name("vendor.template_message.contact.process");
                //whatsapp message log list view
                Route::get("/message-log", [
                    WhatsAppServiceController::class,
                    "showMessageLogView",
                ])->name("vendor.whatsapp.message.log.view");
                Route::get(
                    "/message-log-list/{isIncomingMsg?}/{channel?}/{msgStartDate?}/{msgEndDate?}",
                    [
                        WhatsAppServiceController::class,
                        "prepareMessageLogList",
                    ],
                )->name("vendor.whatsapp.message.log.list");
                //message get the data
                Route::get("/{messageIdOrUid}/get-message-data", [
                    WhatsAppServiceController::class,
                    "updateMessageData",
                ])->name("vendor.read.message.data");

                Route::prefix("/campaign")->group(function () {
                    Route::get("/new", [
                        WhatsAppServiceController::class,
                        "createNewCampaign",
                    ])->name("vendor.campaign.new.view");
                    // campaign schedule
                    Route::post("/schedule", [
                        WhatsAppServiceController::class,
                        "scheduleCampaign",
                    ])->name("vendor.campaign.schedule.process");

                    Route::get("/status/{campaignUid}/view/{pageType?}", [
                        CampaignController::class,
                        "campaignStatusView",
                    ])->name("vendor.campaign.status.view");
                    //campaign queue log list view
                    Route::get("/queue/{campaignUid}", [
                        CampaignController::class,
                        "campaignQueueLogListView",
                    ])->name("vendor.campaign.queue.log.list.view");

                    Route::post("/requeue/{campaignUid}", [
                        WhatsAppServiceController::class,
                        "requeueCampaignFailedMessages",
                    ])->name("vendor.campaign.requeue.log.write.failed");

                    //campaign executed log list view
                    Route::get("/executed/{campaignUid}", [
                        CampaignController::class,
                        "campaignExecutedLogListView",
                    ])->name("vendor.campaign.executed.log.list.view");

                    //campaign expired queue log list view
                    Route::get("/expired/{campaignUid}", [
                        CampaignController::class,
                        "campaignExpiredLogListView",
                    ])->name("vendor.campaign.expired.log.list.view");

                    Route::get("/status/{campaignUid}/data", [
                        CampaignController::class,
                        "campaignStatusData",
                    ])->name("vendor.campaign.status.data");

                    // Campaign list view
                    Route::get("/", [
                        CampaignController::class,
                        "showCampaignView",
                    ])->name("vendor.campaign.read.list_view");
                    // Campaign list request
                    Route::get("/{status}/list-data", [
                        CampaignController::class,
                        "prepareCampaignList",
                    ])->name("vendor.campaign.read.list");

                    // Campaign delete process
                    Route::post("/{campaignIdOrUid}/delete-process", [
                        CampaignController::class,
                        "processCampaignDelete",
                    ])->name("vendor.campaign.write.delete");

                    // Campaign archive process
                    Route::post("/{campaignIdOrUid}/archive-process", [
                        CampaignController::class,
                        "processCampaignArchive",
                    ])->name("vendor.campaign.write.archive");
                    // Campaign unarchive process
                    Route::post("/{campaignIdOrUid}/unarchive-process", [
                        CampaignController::class,
                        "processCampaignUnarchive",
                    ])->name("vendor.campaign.write.unarchive");
                    // Campaign executed report generate
                    Route::get("/campaign-report/{campaignUid}", [
                        CampaignController::class,
                        "processCampaignExecutedReportGenerate",
                    ])->name("vendor.campaign.executed.report.write");
                    // Campaign quelog report generate
                    Route::get("/campaign-queue-log-report/{campaignUid}", [
                        CampaignController::class,
                        "processCampaignQueueLogReportGenerate",
                    ])->name("vendor.campaign.queue.log.report.write");
                    // Campaign expired report generate
                    Route::get(
                        "/campaign-expired-log-report/{campaignUid}",
                        [
                            CampaignController::class,
                            "processCampaignExpiredLogReportGenerate",
                        ],
                    )->name("vendor.campaign.expired.log.report.write");
                });

                // contact chat view
                Route::get("/contact/chat/{contactUid?}", [
                    WhatsAppServiceController::class,
                    "chatView",
                ])->name("vendor.chat_message.contact.view");

                Route::get("/chat/unread-count", [
                    WhatsAppServiceController::class,
                    "unreadCount",
                ])->name("vendor.chat_message.read.unread_count");

                Route::post("/contact/chat/send", [
                    WhatsAppServiceController::class,
                    "sendChatMessage",
                ])->name("vendor.chat_message.send.process");

                Route::post("/contact/chat/assign-user", [
                    ContactController::class,
                    "assignChatUser",
                ])->name("vendor.chat.assign_user.process");

                // Team member list
                Route::get("{contactIdOrUid}/team-member-list", [
                    ContactController::class,
                    "prepareTeamMemberList",
                ])->name("vendor.team_member.read.list");

                Route::post("/contact/chat/assign-labels", [
                    ContactController::class,
                    "assignContactLabels",
                ])->name("vendor.chat.assign_labels.process");

                Route::post("/contact/chat/update-notes", [
                    ContactController::class,
                    "updateNotes",
                ])->name("vendor.chat.update_notes.process");

                Route::get("/contact/labels/{contactUid}", [
                    ContactController::class,
                    "getLabels",
                ])->name("vendor.chat.contact_labels.read");

                Route::post("/contact/create-label", [
                    ContactController::class,
                    "createLabel",
                ])->name("vendor.chat.label.create.write");

                Route::post("/contact/chat/edit-label", [
                    ContactController::class,
                    "updateLabel",
                ])->name("vendor.chat.label.update.write");

                Route::post("/contact/chat/delete-label/{labelUid}", [
                    ContactController::class,
                    "deleteLabelProcess",
                ])->name("vendor.chat.label.delete.write");

                Route::get(
                    "/contact/chat/prepare-send-media/{mediaType?}",
                    [
                        WhatsAppServiceController::class,
                        "prepareSendMediaUploader",
                    ],
                )->name("vendor.chat_message_media.upload.prepare");

                Route::post("/contact/chat/send-media", [
                    WhatsAppServiceController::class,
                    "sendChatMessageMedia",
                ])->name("vendor.chat_message_media.send.process");

                Route::get("/contact/chat-data/{contactUid}/{way?}", [
                    WhatsAppServiceController::class,
                    "getContactChatData",
                ])->name("vendor.chat_message.data.read");

                Route::get("/contact/contacts-data/{contactUid?}", [
                    WhatsAppServiceController::class,
                    "getContactsData",
                ])->name("vendor.contacts.data.read");

                Route::post("/contact/chat/clear-history/{contactUid}", [
                    WhatsAppServiceController::class,
                    "clearChatHistory",
                ])->name("vendor.chat_message.delete.process");

                // AI Simulator Conversations
                Route::get("/simulator-conversations", [
                    WhatsAppServiceController::class,
                    "simulatorConversations",
                ])->name("vendor.simulator.conversations");

                Route::prefix("/templates")->group(function () {
                    // WhatsAppService list view
                    Route::get("/", [
                        WhatsAppTemplateController::class,
                        "showTemplatesView",
                    ])->name(
                            "vendor.whatsapp_service.templates.read.list_view",
                        );
                    // WhatsAppService list request
                    Route::get("/list-data", [
                        WhatsAppTemplateController::class,
                        "prepareTemplatesList",
                    ])->name("vendor.whatsapp_service.templates.read.list");

                    Route::post("/sync", [
                        WhatsAppTemplateController::class,
                        "syncTemplates",
                    ])->name(
                            "vendor.whatsapp_service.templates.write.sync",
                        );

                    Route::post("/delete/{whatsappTemplateUid}", [
                        WhatsAppTemplateController::class,
                        "deleteTemplate",
                    ])->name(
                            "vendor.whatsapp_service.templates.write.delete",
                        );

                    Route::get("/create", [
                        WhatsAppTemplateController::class,
                        "createNewTemplate",
                    ])->name(
                            "vendor.whatsapp_service.templates.read.new_view",
                        );

                    Route::post("/create-process", [
                        WhatsAppTemplateController::class,
                        "createNewTemplateProcess",
                    ])->name(
                            "vendor.whatsapp_service.templates.write.create",
                        );
                    // update template
                    Route::get("/update/{templateUid}", [
                        WhatsAppTemplateController::class,
                        "updateTemplate",
                    ])->name(
                            "vendor.whatsapp_service.templates.read.update_view",
                        );

                    Route::post("/update-process", [
                        WhatsAppTemplateController::class,
                        "updateTemplateProcess",
                    ])->name(
                            "vendor.whatsapp_service.templates.write.update",
                        );
                });
            });

            // BotReply Routes Group Start
            Route::prefix("/bot-replies")->group(function () {
                // BotReply list view
                Route::get("/", [
                    BotReplyController::class,
                    "showBotReplyView",
                ])->name("vendor.bot_reply.read.list_view");
                // BotReply list request
                Route::get("/list-data", [
                    BotReplyController::class,
                    "prepareBotReplyList",
                ])->name("vendor.bot_reply.read.list");

                // BotReply delete process
                Route::post("/{botReplyIdOrUid}/delete-process", [
                    BotReplyController::class,
                    "processBotReplyDelete",
                ])->name("vendor.bot_reply.write.delete");

                // BotDuplicate process
                Route::post("/{botReplyIdOrUid}/duplicate-process", [
                    BotReplyController::class,
                    "processBotReplyDuplicate",
                ])->name("vendor.bot_reply.write.duplicate");

                // BotReply create process
                Route::post("/add-process", [
                    BotReplyController::class,
                    "processBotReplyCreate",
                ])->name("vendor.bot_reply.write.create");

                // BotReply get the data
                Route::get("/{botReplyIdOrUid}/get-update-data", [
                    BotReplyController::class,
                    "updateBotReplyData",
                ])->name("vendor.bot_reply.read.update.data");

                // BotReply update process
                Route::post("/update-process", [
                    BotReplyController::class,
                    "processBotReplyUpdate",
                ])->name("vendor.bot_reply.write.update");

                // All Active Bots
                Route::get("{contactIdOrUid}/all-active-bots", [
                    BotReplyController::class,
                    "getAllActiveBots",
                ])->name("vendor.bot_reply.read.all.active.bots");

                // Get bot preview
                Route::get("{botIdOrUid}/{contactIdOrUid}/bot-preview", [
                    BotReplyController::class,
                    "getBotPreview",
                ])->name("vendor.bot_reply.read.bot_preview");

                // BotReply update process
                Route::post("/quick-reply-process", [
                    BotReplyController::class,
                    "processBotQuickReply",
                ])->name("vendor.bot_reply.write.quick-reply");

                // BotFlow Routes Group Start
                Route::prefix("/bot-flows")->group(function () {
                    // BotFlow list view
                    Route::get("/", [
                        BotFlowController::class,
                        "showBotFlowView",
                    ])->name("vendor.bot_reply.bot_flow.read.list_view");
                    // BotFlow list request
                    Route::get("/list-data", [
                        BotFlowController::class,
                        "prepareBotFlowList",
                    ])->name("vendor.bot_reply.bot_flow.read.list");

                    // BotFlow delete process
                    Route::post("/{botFlowIdOrUid}/delete-process", [
                        BotFlowController::class,
                        "processBotFlowDelete",
                    ])->name("vendor.bot_reply.bot_flow.write.delete");

                    // BotFlow create process
                    Route::post("/add-process", [
                        BotFlowController::class,
                        "processBotFlowCreate",
                    ])->name("vendor.bot_reply.bot_flow.write.create");

                    // BotFlow get the data
                    Route::get("/{botFlowIdOrUid}/get-update-data", [
                        BotFlowController::class,
                        "updateBotFlowData",
                    ])->name("vendor.bot_reply.bot_flow.read.update.data");

                    // BotFlow update process
                    Route::post("/update-process", [
                        BotFlowController::class,
                        "processBotFlowUpdate",
                    ])->name("vendor.bot_reply.bot_flow.write.update");
                    // builder
                    Route::prefix("/builder")->group(function () {
                        // flow builder
                        Route::get("/flow/{botFlowIdOrUid}", [
                            BotFlowController::class,
                            "flowBuilderView",
                        ])->name(
                                "vendor.bot_reply.bot_flow.builder.read.view",
                            );

                        Route::post("/update-flow-data-process", [
                            BotFlowController::class,
                            "botFlowDataUpdate",
                        ])->name(
                                "vendor.bot_reply.bot_flow_data.write.update",
                            );
                    });
                });
                // BotFlow Routes Group End
            });
            // BotReply Routes Group End
    
            // Upload
            Route::post("/upload/{uploadItem}", [
                MediaController::class,
                "vendorUpload",
            ])->name("vendor.media.upload");
            //disable message sound notification
            Route::get("/disable-sound-notifications-for-message", [
                VendorSettingsController::class,
                "disableSoundForMessageNotification",
            ])->name(
                    "vendor.disable.sound_message_sound_notification.write",
                );

            // AI Agent Setup (ruta independiente)
            Route::get("/ai-agent-setup", [AiAgentController::class, "index"])->name("vendor.ai-agent.setup");

            // 📝 AI Agent CREACIÓN (con drafts)
            Route::get("/ai-agent/create", [AiAgentController::class, "create"])->name("vendor.ai-agent.create");

            // ✏️ AI Agent EDICIÓN (sin drafts)
            Route::get("/ai-agent/{id}/edit", [AiAgentController::class, "edit"])->name("vendor.ai-agent.edit");

            // AI Agent Analytics (vista independiente)
            Route::get("/ai-agent/{id}/analytics", [AiAgentController::class, "analytics"])->name("vendor.ai-agent.analytics");

            // AI Agent Channels (vista independiente)
            Route::get("/ai-agent/{id}/channels", [AiAgentController::class, "channels"])->name("vendor.ai-agent.channels.page");

            // Settings - rutas específicas que realmente existen
            Route::get("/settings/general", [VendorSettingsController::class, "general"])->name("vendor.settings.general");
            Route::get("/settings/business", [VendorBusinessController::class, "index"])->name("vendor.settings.business");
            Route::post("/settings/business", [VendorBusinessController::class, "update"])->name("vendor.settings.business.update");
            Route::get("/settings/whatsapp", [VendorSettingsController::class, "whatsapp"])->name("vendor.settings.whatsapp");
            Route::get("/settings/ai-chat-bot", [VendorSettingsController::class, "aiChatBot"])->name("vendor.settings.ai-chat-bot");
            Route::get("/settings/api-access", [VendorSettingsController::class, "apiAccess"])->name("vendor.settings.api-access");
            Route::get("/settings/meta-integration", [VendorSettingsController::class, "metaIntegration"])->name("vendor.settings.meta-integration");

            // Vendor Settings update
            Route::post("/settings", [VendorSettingsController::class, "update",])->name("vendor.settings.write.update");
            Route::post("/settings/meta", [VendorSettingsController::class, "saveMetaConfiguration",])->name("vendor.settings.saveMeta");

            Route::post("/settings-basic", [VendorSettingsController::class, "updateBasicSettings",])->name("vendor.settings_basic.write.update");

            // AI Agent API Test Connection
            Route::post("/api/test-connection", [
                VendorSettingsController::class,
                "testApiConnection",
            ])->name("vendor.api.test-connection");

            // AI Agents Management
            Route::prefix("ai-agents")->group(function () {
                Route::get("/", [
                    AiAgentController::class,
                    "getAgents",
                ])->name("vendor.ai-agents.list");

                // Industry types
                Route::get("/industry-types", [
                    AiAgentController::class,
                    "getIndustryTypes",
                ])->name("vendor.ai-agents.industry-types");

                // Role types
                Route::get("/role-types", [
                    AiAgentController::class,
                    "getRoleTypes",
                ])->name("vendor.ai-agents.role-types");

                // Draft Autosave - MUST be before /{id} route
                Route::post("/draft/save", [
                    AiAgentController::class,
                    "saveDraft",
                ])->name("vendor.ai-agents.draft.save");
                Route::get("/draft", [
                    AiAgentController::class,
                    "getDraft",
                ])->name("vendor.ai-agents.draft.get");
                Route::delete("/draft", [
                    AiAgentController::class,
                    "deleteDraft",
                ])->name("vendor.ai-agents.draft.delete");
                Route::delete("/draft/{draftId}", [
                    AiAgentController::class,
                    "deleteDraftById",
                ])->name("vendor.ai-agents.draft.delete.byId");

                // Excel Local Management - MUST be before /{id} route
                Route::prefix("excel")->group(function () {
                    Route::post("/upload", [
                        AiAgentController::class,
                        "uploadExcel",
                    ])->name("vendor.ai-agents.excel.upload");
                    Route::get("/", [
                        AiAgentController::class,
                        "getExcelFiles",
                    ])->name("vendor.ai-agents.excel.list");
                    Route::get("/{uid}", [
                        AiAgentController::class,
                        "getExcelFile",
                    ])->name("vendor.ai-agents.excel.show");
                    Route::put("/{uid}", [
                        AiAgentController::class,
                        "updateExcel",
                    ])->name("vendor.ai-agents.excel.update");
                    Route::delete("/{uid}", [
                        AiAgentController::class,
                        "deleteExcel",
                    ])->name("vendor.ai-agents.excel.delete");
                    Route::post("/{uid}/search", [
                        AiAgentController::class,
                        "searchExcel",
                    ])->name("vendor.ai-agents.excel.search");
                });

                // Native Tools Management - Herramientas Nativas del Agente
                Route::prefix("tools")->group(function () {
                    // Tools Panel - Panel de Herramientas
                    Route::get("/", [
                        \App\Http\Controllers\Vendor\NativeToolsController::class,
                        "index",
                    ])->name("vendor.ai-agent.tools.index");
                    Route::get("/stats", [
                        \App\Http\Controllers\Vendor\NativeToolsController::class,
                        "getStats",
                    ])->name("vendor.ai-agent.tools.stats");

                    // Productos (Lista de Precios y Stock)
                    Route::get("/products", [
                        AiAgentController::class,
                        "productsIndex",
                    ])->name("vendor.ai-agent.products");
                    Route::get("/products/list", [
                        AiAgentController::class,
                        "productsList",
                    ])->name("vendor.ai-agent.products.list");
                    Route::post("/products", [
                        AiAgentController::class,
                        "productsStore",
                    ])->name("vendor.ai-agent.products.store");
                    Route::put("/products/{id}", [
                        AiAgentController::class,
                        "productsUpdate",
                    ])->name("vendor.ai-agent.products.update");
                    Route::delete("/products/{id}", [
                        AiAgentController::class,
                        "productsDestroy",
                    ])->name("vendor.ai-agent.products.destroy");
                    
                    // Importar Productos
                    Route::post("/import-products", [
                        AiAgentController::class,
                        "importProductsExcel",
                    ])->name("vendor.ai-agent.products.import-excel");
                    Route::post("/import-products-sheets", [
                        AiAgentController::class,
                        "importProductsSheets",
                    ])->name("vendor.ai-agent.products.import-sheets");

                    // Citas (Agenda)
                    Route::get("/appointments", [
                        AiAgentController::class,
                        "appointmentsIndex",
                    ])->name("vendor.ai-agent.appointments");
                    Route::get("/appointments/list", [
                        AiAgentController::class,
                        "appointmentsList",
                    ])->name("vendor.ai-agent.appointments.list");
                    Route::post("/appointments", [
                        AiAgentController::class,
                        "appointmentsStore",
                    ])->name("vendor.ai-agent.appointments.store");
                    Route::put("/appointments/{id}", [
                        AiAgentController::class,
                        "appointmentsUpdate",
                    ])->name("vendor.ai-agent.appointments.update");
                    Route::delete("/appointments/{id}", [
                        AiAgentController::class,
                        "appointmentsDestroy",
                    ])->name("vendor.ai-agent.appointments.destroy");

                    // Pedidos
                    Route::get("/orders", [
                        AiAgentController::class,
                        "ordersIndex",
                    ])->name("vendor.ai-agent.orders");
                    Route::get("/orders/list", [
                        AiAgentController::class,
                        "ordersList",
                    ])->name("vendor.ai-agent.orders.list");
                    Route::post("/orders", [
                        AiAgentController::class,
                        "ordersStore",
                    ])->name("vendor.ai-agent.orders.store");
                    Route::get("/orders/{id}", [
                        AiAgentController::class,
                        "ordersShow",
                    ])->name("vendor.ai-agent.orders.show");
                    Route::put("/orders/{id}/status", [
                        AiAgentController::class,
                        "ordersUpdateStatus",
                    ])->name("vendor.ai-agent.orders.update-status");
                });

                Route::get("/{id}", [
                    AiAgentController::class,
                    "getAgent",
                ])->name("vendor.ai-agents.show");
                Route::post("/", [AiAgentController::class, "store"])->name(
                    "vendor.ai-agents.store",
                );
                Route::put("/{id}", [
                    AiAgentController::class,
                    "update",
                ])->name("vendor.ai-agents.update");
                Route::delete("/{id}", [
                    AiAgentController::class,
                    "destroy",
                ])->name("vendor.ai-agents.destroy");
                Route::post("/{id}/toggle", [
                    AiAgentController::class,
                    "toggleActive",
                ])->name("vendor.ai-agents.toggle");
                Route::get("/tools/{industryType}", [
                    AiAgentController::class,
                    "getIndustryTools",
                ])->name("vendor.ai-agents.tools");
                Route::post("/test-connection", [
                    AiAgentController::class,
                    "testApiConnection",
                ])->name("vendor.ai-agents.test-connection");
                Route::post("/detect-sheets", [
                    AiAgentController::class,
                    "detectSheets",
                ])->name("vendor.ai-agents.detect-sheets");
                Route::post("/test-gs-access", [
                    AiAgentController::class,
                    "testGsAccess",
                ])->name("vendor.ai-agents.test-gs-access");

                // Import/Export
                Route::post("/validate-import", [
                    AiAgentController::class,
                    "validateImport",
                ])->name("vendor.ai-agents.validate-import");
                Route::post("/import", [
                    AiAgentController::class,
                    "import",
                ])->name("vendor.ai-agents.import");
                Route::get("/{id}/export", [
                    AiAgentController::class,
                    "export",
                ])->name("vendor.ai-agents.export");
                Route::get("/{id}/versions", [
                    AiAgentController::class,
                    "getVersions",
                ])->name("vendor.ai-agents.versions");
                Route::post("/{id}/restore/{version}", [
                    AiAgentController::class,
                    "restoreVersion",
                ])->name("vendor.ai-agents.restore-version");

                // Channels
                Route::get("/{id}/channels", [
                    AiAgentController::class,
                    "getChannels",
                ])->name("vendor.ai-agents.channels");
                Route::post("/{id}/channels", [
                    AiAgentController::class,
                    "connectChannel",
                ])->name("vendor.ai-agents.channels.connect");
                Route::delete("/{id}/channels/{channel}", [
                    AiAgentController::class,
                    "disconnectChannel",
                ])->name("vendor.ai-agents.channels.disconnect");
                Route::post("/{id}/channels/{channel}/test", [
                    AiAgentController::class,
                    "testChannel",
                ])->name("vendor.ai-agents.channels.test");

                // Analytics
                Route::get("/{id}/analytics", [
                    AiAgentController::class,
                    "getAnalytics",
                ])->name("vendor.ai-agents.analytics");

                // Tools
                Route::get("/{agentId}/tools", [
                    AiAgentController::class,
                    "getAgentTools",
                ])->name("vendor.ai-agents.tools.list");
                Route::put("/tools/{toolId}/description", [
                    AiAgentController::class,
                    "updateToolDescription",
                ])->name("vendor.ai-agents.tools.description.update");
                Route::get("/tools/suggestions/{industryType}", [
                    AiAgentController::class,
                    "getSuggestedDescriptions",
                ])->name("vendor.ai-agents.tools.suggestions");
                Route::post("/tools/validate-data-source", [
                    AiAgentController::class,
                    "validateDataSource",
                ])->name("vendor.ai-agents.tools.validate-data-source");

                // Custom Tools Management
                Route::post("/{agentId}/custom-tools", [
                    AiAgentController::class,
                    "createCustomTool",
                ])->name("vendor.ai-agents.custom-tools.create");
                Route::put("/custom-tools/{toolId}", [
                    AiAgentController::class,
                    "updateCustomTool",
                ])->name("vendor.ai-agents.custom-tools.update");
                Route::delete("/custom-tools/{toolId}", [
                    AiAgentController::class,
                    "deleteCustomTool",
                ])->name("vendor.ai-agents.custom-tools.delete");

                // Tool Templates & Third Party Integrations (NUEVO)
                Route::get("/tools/available", [
                    AiAgentController::class,
                    "getAvailableTools",
                ])->name("vendor.ai-agents.tools.available");
                Route::post("/tools/from-template", [
                    AiAgentController::class,
                    "addToolFromTemplate",
                ])->name("vendor.ai-agents.tools.from-template");
                Route::get("/tools/catalog", [
                    AiAgentController::class,
                    "getToolsCatalog",
                ])->name("vendor.ai-agents.tools.catalog");
                Route::get("/tools/templates/by-provider", [
                    AiAgentController::class,
                    "getToolTemplatesByProvider",
                ])->name("vendor.ai-agents.tools.templates.by-provider");

                // 🎯 RUTAS PARA AGENTES ESPECIALIZADOS (NUEVO)
                Route::post("/{id}/optimize-instructions", [
                    AiAgentController::class,
                    "optimizeInstructions",
                ])->name("vendor.ai-agents.optimize-instructions");
                Route::post("/{id}/apply-optimized", [
                    AiAgentController::class,
                    "applyOptimizedInstructions",
                ])->name("vendor.ai-agents.apply-optimized");
                Route::get("/{id}/role-config", [
                    AiAgentController::class,
                    "getRoleConfig",
                ])->name("vendor.ai-agents.role-config");
                Route::put("/{id}/role-config", [
                    AiAgentController::class,
                    "updateRoleConfig",
                ])->name("vendor.ai-agents.role-config.update");
                Route::get("/role-tools/{roleType}", [
                    AiAgentController::class,
                    "getRoleTools",
                ])->name("vendor.ai-agents.role-tools");
                Route::post("/{id}/optimization-preview", [
                    AiAgentController::class,
                    "getOptimizationPreview",
                ])->name("vendor.ai-agents.optimization-preview");

                // Generar prompt mejorado con DeepSeek
                Route::post("/generate-flow", [
                    AiAgentController::class,
                    "generateFlow",
                ])->name("vendor.ai-agents.generate-flow");
            });

            // AI Agent Instructions Optimization (NUEVO - Servicio completo)
            Route::prefix("agent-instructions")->group(function () {
                Route::get("/{agentUid}/edit", [
                    \App\Http\Controllers\Admin\AiAgentInstructionController::class,
                    "edit",
                ])->name("vendor.ai-agent-instructions.edit");

                Route::post("/{agentUid}/optimize", [
                    \App\Http\Controllers\Admin\AiAgentInstructionController::class,
                    "optimize",
                ])->name("vendor.ai-agent-instructions.optimize");

                Route::post("/{agentUid}/save", [
                    \App\Http\Controllers\Admin\AiAgentInstructionController::class,
                    "save",
                ])->name("vendor.ai-agent-instructions.save");

                Route::get("/{agentUid}", [
                    \App\Http\Controllers\Admin\AiAgentInstructionController::class,
                    "show",
                ])->name("vendor.ai-agent-instructions.show");

                Route::post("/{agentUid}/discard", [
                    \App\Http\Controllers\Admin\AiAgentInstructionController::class,
                    "discard",
                ])->name("vendor.ai-agent-instructions.discard");
            });

            // Tool Templates Management (NUEVO)
            Route::prefix("tool-templates")->group(function () {
                Route::get("/", [
                    ToolTemplateController::class,
                    "index",
                ])->name("vendor.tool-templates.index");
                Route::post("/", [
                    ToolTemplateController::class,
                    "store",
                ])->name("vendor.tool-templates.store");
                Route::get("/{id}", [
                    ToolTemplateController::class,
                    "show",
                ])->name("vendor.tool-templates.show");
                Route::put("/{id}", [
                    ToolTemplateController::class,
                    "update",
                ])->name("vendor.tool-templates.update");
                Route::delete("/{id}", [
                    ToolTemplateController::class,
                    "destroy",
                ])->name("vendor.tool-templates.destroy");
                Route::post("/{id}/clone", [
                    ToolTemplateController::class,
                    "clone",
                ])->name("vendor.tool-templates.clone");
                Route::get("/catalog/providers", [
                    ToolTemplateController::class,
                    "getProvidersCatalog",
                ])->name("vendor.tool-templates.catalog.providers");
                Route::get("/search", [
                    ToolTemplateController::class,
                    "search",
                ])->name("vendor.tool-templates.search");
                Route::post("/create-tool", [
                    ToolTemplateController::class,
                    "createToolFromTemplate",
                ])->name("vendor.tool-templates.create-tool");
                Route::post("/validate-schema", [
                    ToolTemplateController::class,
                    "validateSchema",
                ])->name("vendor.tool-templates.validate-schema");
            });

            // Third Party Integrations Management (NUEVO)
            Route::prefix("integrations")->group(function () {
                Route::get("/", [
                    ThirdPartyIntegrationController::class,
                    "index",
                ])->name("vendor.integrations.index");
                Route::post("/connect", [
                    ThirdPartyIntegrationController::class,
                    "connect",
                ])->name("vendor.integrations.connect");
                Route::post("/test-connection", [
                    ThirdPartyIntegrationController::class,
                    "testConnection",
                ])->name("vendor.integrations.test-connection");
                Route::get("/{id}", [
                    ThirdPartyIntegrationController::class,
                    "show",
                ])->name("vendor.integrations.show");
                Route::put("/{id}", [
                    ThirdPartyIntegrationController::class,
                    "update",
                ])->name("vendor.integrations.update");
                Route::post("/{id}/verify", [
                    ThirdPartyIntegrationController::class,
                    "verify",
                ])->name("vendor.integrations.verify");
                Route::delete("/{id}", [
                    ThirdPartyIntegrationController::class,
                    "disconnect",
                ])->name("vendor.integrations.disconnect");
                Route::get("/providers", [
                    ThirdPartyIntegrationController::class,
                    "getProviders",
                ])->name("vendor.integrations.providers");
                Route::get("/providers/{provider}/config", [
                    ThirdPartyIntegrationController::class,
                    "getProviderConfig",
                ])->name("vendor.integrations.providers.config");
                Route::get("/{id}/stats", [
                    ThirdPartyIntegrationController::class,
                    "getStats",
                ])->name("vendor.integrations.stats");
                Route::post("/{id}/execute", [
                    ThirdPartyIntegrationController::class,
                    "executeRequest",
                ])->name("vendor.integrations.execute");
            });

            // AI Agent Simulator (NUEVO)
            Route::prefix("ai-agent-simulator")->group(function () {
                Route::get("/", [
                    AgentSimulatorController::class,
                    "index",
                ])->name("vendor.ai-agent-simulator.index");
                Route::post("/session", [
                    AgentSimulatorController::class,
                    "createSession",
                ])->name("vendor.ai-agent-simulator.create-session");
                Route::post("/send", [
                    AgentSimulatorController::class,
                    "sendMessage",
                ])->name("vendor.ai-agent-simulator.send");
                Route::get("/history/{sessionId}", [
                    AgentSimulatorController::class,
                    "getHistory",
                ])->name("vendor.ai-agent-simulator.history");
                Route::delete("/session/{sessionId}", [
                    AgentSimulatorController::class,
                    "deleteSession",
                ])->name("vendor.ai-agent-simulator.delete-session");
                Route::post("/session/{sessionId}/complete", [
                    AgentSimulatorController::class,
                    "completeSession",
                ])->name("vendor.ai-agent-simulator.complete-session");
                Route::get("/credits-info", [
                    AgentSimulatorController::class,
                    "getCreditsInfo",
                ])->name("vendor.ai-agent-simulator.credits-info");
            });

            Route::post("/disconnect-webhook", [
                WhatsAppServiceController::class,
                "disconnectWebhook",
            ])->name("vendor.webhook.disconnect.write");

            Route::post("/disconnect-account", [
                WhatsAppServiceController::class,
                "disconnectAccount",
            ])->name("vendor.account.disconnect.write");

            Route::post("/connect-webhook", [
                WhatsAppServiceController::class,
                "connectWebhook",
            ])->name("vendor.webhook.connect.write");

            Route::get("/business-profile/{phoneNumberId}", [
                WhatsAppServiceController::class,
                "getBusinessProfile",
            ])->name("vendor.whatsapp.business_profile.read");

            Route::post("/business-profile/update", [
                WhatsAppServiceController::class,
                "updateBusinessProfile",
            ])->name("vendor.whatsapp.business_profile.write");

            Route::get("/display-name/{phoneNumberId}", [
                WhatsAppServiceController::class,
                "getDisplayName",
            ])->name("vendor.whatsapp.display_name.read");

            Route::post("/display-name/update", [
                WhatsAppServiceController::class,
                "updateDisplayName",
            ])->name("vendor.whatsapp.display_name.write");

            Route::post("/two-step-verification/update", [
                WhatsAppServiceController::class,
                "updateTwoStepVerification",
            ])->name("vendor.whatsapp.two_step_verification.write");

            Route::post("/embedded-signup-process", [
                WhatsAppServiceController::class,
                "embeddedSignUpProcess",
            ])->name("vendor.whatsapp_setup.embedded_signup.write");

            // subscriptions - REDIRECTED TO NEW CREDIT SYSTEM
            Route::prefix("/subscription")->group(function () {
                // Redirect old subscription page to new credit system
                Route::get("/", function () {
                    return redirect()->route("vendor.credit.show");
                })->name("subscription.read.show");
                // cancel subscription
                Route::get("/cancel", [
                    SubscriptionController::class,
                    "cancel",
                ])->name("subscription.write.cancel");
                // resume subscription
                Route::get("/resume", [
                    SubscriptionController::class,
                    "resume",
                ])->name("subscription.write.resume");
                // billing portal
                Route::get("/billing-portal", [
                    SubscriptionController::class,
                    "billingPortal",
                ])->name("subscription.read.billing_portal");
                // Invoice list
                Route::get("/download-invoice/{invoice}", [
                    SubscriptionController::class,
                    "downloadInvoice",
                ])->name("subscription.read.download_invoice");
                // subscribe to plan
                Route::post("/create", [
                    SubscriptionController::class,
                    "create",
                ])->name("subscription.write.create");

                Route::post("/change-plan", [
                    SubscriptionController::class,
                    "changePlan",
                ])->name("subscription.write.change");

                // Offline
                Route::post("/proceed-to-pay", [
                    ManualSubscriptionController::class,
                    "prepareManualPay",
                ])->name("vendor.subscription_manual_pay");

                Route::post("/manual-pay/delete-request", [
                    ManualSubscriptionController::class,
                    "deleteRequest",
                ])->name("vendor.subscription_manual_pay.delete_request");

                Route::post("/manual-pay/enter-payment-details", [
                    ManualSubscriptionController::class,
                    "sendPaymentDetails",
                ])->name(
                        "vendor.subscription_manual_pay.send_payment_details",
                    );

                Route::get("/manual-pay/upi-payment-request-qr", [
                    HomeController::class,
                    "generateUpiPaymentUrl",
                ])->name("vendor.generate.upi_payment_request");
            });

            // MercadoPago Routes
            Route::prefix('/mercadopago')->group(function () {
                Route::post('/create-preference', [
                    \App\Http\Controllers\Subscription\MercadoPagoController::class,
                    'createPreference',
                ])->name('mercadopago.create_preference');

                Route::get('/success/{vendorUid}', [
                    \App\Http\Controllers\Subscription\MercadoPagoController::class,
                    'success',
                ])->name('mercadopago.success');

                Route::get('/pending/{vendorUid}', [
                    \App\Http\Controllers\Subscription\MercadoPagoController::class,
                    'pending',
                ])->name('mercadopago.pending');

                Route::get('/failure/{vendorUid}', [
                    \App\Http\Controllers\Subscription\MercadoPagoController::class,
                    'failure',
                ])->name('mercadopago.failure');
            });

            // MercadoPago Webhook (public, no auth required)
            Route::post('/mercadopago/webhook', [
                \App\Http\Controllers\Subscription\MercadoPagoController::class,
                'webhook',
            ])->name('mercadopago.webhook')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

            //paypal order capture
            Route::post("/paypal/capture-paypal-order", [
                ManualSubscriptionController::class,
                "capturePaypalOrder",
            ])->name("capture.paypal.checkout");

            //razorpay order checkout
            Route::post("/razorpay/checkout", [
                ManualSubscriptionController::class,
                "checkoutRazorpay",
            ])->name("write.razorpay.checkout");
            //paystack order checkout
            Route::post("/paystack-verify/{reference}", [
                ManualSubscriptionController::class,
                "verifyPaystack",
            ])->name("verify.paystack.payment");
            //yoomoney order checkout
            Route::get("/yoomoney/checkout/{manualSubscriptionUid}", [
                ManualSubscriptionController::class,
                "yoomoneyCheckout",
            ])->name("yoomoney.checkout.payment");
            //yoomoney order checkout
            Route::get(
                "/yoomoney/capture-payment/{manualSubscriptionUid}",
                [
                    ManualSubscriptionController::class,
                    "yoomoneyCapturePayment",
                ],
            )->name("yoomoney.capture.payment");

            //payment success page
            Route::get("/{txnId}/payment-success", [
                ManualSubscriptionController::class,
                "paymentSuccess",
            ])->name("payment.success.page");

            // Page Routes Group Start
            // Route::prefix('/pages')->group(function () {
    
            //     // Page list view
            //     Route::get('/', [
            //         PageController::class,
            //         'showPageView',
            //     ])->name('page.read.list_view');
            //     // Page list request
            //     Route::get('/list-data', [
            //         PageController::class,
            //         'preparePageList',
            //     ])->name('page.read.list');
    
            //     // Page delete process
            //     Route::post('/{pageIdOrUid}/delete-process', [
            //         PageController::class,
            //         'processPageDelete',
            //     ])->name('page.write.delete');
    
            //     // Page create process
            //     Route::post('/add-process', [
            //         PageController::class,
            //         'processPageCreate',
            //     ])->name('page.write.create');
    
            //     // Page get the data
            //     Route::get('/{pageIdOrUid}/get-update-data', [
            //         PageController::class,
            //         'updatePageData',
            //     ])->name('page.read.update.data');
    
            //     // Page update process
            //     Route::post('/update-process', [
            //         PageController::class,
            //         'processPageUpdate',
            //     ])->name('page.write.update');
            // });
            // Page Routes Group End
    
            // Contact Routes Group Start
    
            Route::prefix("/contacts")->group(function () {
                // Contact list view
                Route::get("/list/{groupUid?}", [
                    ContactController::class,
                    "showContactView",
                ])->name("vendor.contact.read.list_view");
                // Contact list request
                Route::get("/list-data/{groupUid?}", [
                    ContactController::class,
                    "prepareContactList",
                ])->name("vendor.contact.read.list");

                // Contact delete process
                Route::post("/{contactIdOrUid}/delete-process", [
                    ContactController::class,
                    "processContactDelete",
                ])->name("vendor.contact.write.delete");
                // Contact remove from group process
                Route::post("/{contactIdOrUid}/{groupUid}/remove-process", [
                    ContactController::class,
                    "processContactRemoveFromGroup",
                ])->name("vendor.contact.write.remove");
                // delete selected contacts
                Route::post("/delete-selected-process", [
                    ContactController::class,
                    "selectedContactsDelete",
                ])->name("vendor.contacts.selected.write.delete");
                // Delete All Contact
                Route::post("/process-delete-all", [
                    ContactController::class,
                    "deleteAllContact",
                ])->name("vendor.contacts.all.write.delete");
                // assign group to selected contacts
                Route::post("/assign-groups-selected-process", [
                    ContactController::class,
                    "assignGroupsToSelectedContacts",
                ])->name("vendor.contacts.selected.write.assign_groups");

                // Contact create process
                Route::post("/add-process", [
                    ContactController::class,
                    "processContactCreate",
                ])->name("vendor.contact.write.create");

                // Contact get the data
                Route::get("/{contactIdOrUid}/get-update-data", [
                    ContactController::class,
                    "updateContactData",
                ])->name("vendor.contact.read.update.data");

                // Contact update process
                Route::post("/update-process", [
                    ContactController::class,
                    "processContactUpdate",
                ])->name("vendor.contact.write.update");

                Route::post("/{contactIdOrUid}/toggle-ai-bot", [
                    ContactController::class,
                    "toggleAiBot",
                ])->name("vendor.contact.write.toggle_ai_bot");

                Route::get("/export/{exportType?}/{fileType?}", [
                    ContactController::class,
                    "exportContacts",
                ])->name("vendor.contact.write.export");

                Route::post("/import", [
                    ContactController::class,
                    "importContacts",
                ])->name("vendor.contact.write.import");

                Route::post("/abort-import", [
                    ContactController::class,
                    "abortImportContacts",
                ])->name("vendor.contact.write.abort_import");

                Route::post("/{contactIdOrUid}/block-process", [
                    ContactController::class,
                    "processContactBlock",
                ])->name("vendor.contact.write.block");

                Route::post("/{contactIdOrUid}/unblock-process", [
                    ContactController::class,
                    "processContactUnblock",
                ])->name("vendor.contact.write.unblock");

                // ContactCustomField Routes Group Start
                Route::prefix("/custom-fields")->group(function () {
                    // ContactCustomField list view
                    Route::get("/", [
                        ContactCustomFieldController::class,
                        "showCustomFieldView",
                    ])->name("vendor.contact.custom_field.read.list_view");
                    // ContactCustomField list request
                    Route::get("/list-data", [
                        ContactCustomFieldController::class,
                        "prepareCustomFieldList",
                    ])->name("vendor.contact.custom_field.read.list");

                    // ContactCustomField delete process
                    Route::post(
                        "/{contactCustomFieldIdOrUid}/delete-process",
                        [
                            ContactCustomFieldController::class,
                            "processCustomFieldDelete",
                        ],
                    )->name("vendor.contact.custom_field.write.delete");

                    // ContactCustomField create process
                    Route::post("/add-process", [
                        ContactCustomFieldController::class,
                        "processCustomFieldCreate",
                    ])->name("vendor.contact.custom_field.write.create");

                    // ContactCustomField get the data
                    Route::get(
                        "/{contactCustomFieldIdOrUid}/get-update-data",
                        [
                            ContactCustomFieldController::class,
                            "updateCustomFieldData",
                        ],
                    )->name("vendor.contact.custom_field.read.update.data");

                    // ContactCustomField update process
                    Route::post("/update-process", [
                        ContactCustomFieldController::class,
                        "processCustomFieldUpdate",
                    ])->name("vendor.contact.custom_field.write.update");
                });
                // ContactCustomField Routes Group End
    
                // ContactGroup Routes Group Start
                Route::prefix("/groups")->group(function () {
                    // ContactGroup list view
                    Route::get("/", [
                        ContactGroupController::class,
                        "showGroupView",
                    ])->name("vendor.contact.group.read.list_view");
                    // ContactGroup list request
                    Route::get("/{status?}/list-data", [
                        ContactGroupController::class,
                        "prepareGroupList",
                    ])->name("vendor.contact.group.read.list");

                    // ContactGroup delete process
                    Route::post("/{contactGroupIdOrUid}/delete-process", [
                        ContactGroupController::class,
                        "processGroupDelete",
                    ])->name("vendor.contact.group.write.delete");
                    // delete selected group
                    Route::post("/delete-selected-process", [
                        ContactGroupController::class,
                        "selectedContactGroupsDelete",
                    ])->name("vendor.contact.group.selected.write.delete");
                    // archive selected group
                    Route::post("/archive-selected-process", [
                        ContactGroupController::class,
                        "selectedContactGroupsArchive",
                    ])->name("vendor.contact.group.selected.write.archive");
                    // unarchive selected group
                    Route::post("/unarchive-selected-process", [
                        ContactGroupController::class,
                        "selectedContactGroupsUnarchive",
                    ])->name(
                            "vendor.contact.group.selected.write.unarchive",
                        );
                    // ContactGroup archive process
                    Route::post("/{contactGroupIdOrUid}/archive-process", [
                        ContactGroupController::class,
                        "processGroupArchive",
                    ])->name("vendor.contact.group.write.archive");
                    // ContactGroup archive process
                    Route::post(
                        "/{contactGroupIdOrUid}/unarchive-process",
                        [
                            ContactGroupController::class,
                            "processGroupUnarchive",
                        ],
                    )->name("vendor.contact.group.write.unarchive");

                    // ContactGroup create process
                    Route::post("/add-process", [
                        ContactGroupController::class,
                        "processGroupCreate",
                    ])->name("vendor.contact.group.write.create");

                    // ContactGroup get the data
                    Route::get("/{contactGroupIdOrUid}/get-update-data", [
                        ContactGroupController::class,
                        "updateGroupData",
                    ])->name("vendor.contact.group.read.update.data");

                    // ContactGroup update process
                    Route::post("/update-process", [
                        ContactGroupController::class,
                        "processGroupUpdate",
                    ])->name("vendor.contact.group.write.update");
                });
                // ContactGroup Routes Group End
            });
            // Contact Routes Group End
        });
    },
);
// subscription payment webhook for stripe
Route::post("/stripe/webhook", [
    StripeWebhookController::class,
    "handleWebhook",
])->name("cashier.webhook");

Route::get("/change-language/{localeID}", [
    UserController::class,
    "changeLocale",
])->name("locale.change");

Route::get("/change-theme/{themeID}", [
    UserController::class,
    "changeAppTheme",
])->name("change.app.theme");
//contact page view
Route::get("/contact", [HomeController::class, "contactForm"])->name(
    "user.contact.form",
);
// page preview
Route::get("/page/{pageUId}/{slug}", [
    HomeController::class,
    "previewPage",
])->name("page.preview");
// Contact process
Route::post("/contact-process", [
    HomeController::class,
    "contactProcess",
])->name("user.contact.process");

// compiled js code serverside to make translations ready strings etc
Route::get("/server-compiled.js", [
    HomeController::class,
    "serverCompiledJs",
])->name("vendor.load_server_compiled_js");

Route::get("/terms-and-policies/{contentName?}", [
    HomeController::class,
    "viewTermsAndPolicies",
])->name("app.terms_and_policies");

// Google Sheets documentation
Route::get("/docs/google-sheets-guide", [
    HomeController::class,
    "googleSheetsGuide",
])->name("docs.google_sheets_guide");

// whatsapp qr code
Route::get("/whatsapp-qr/{vendorUid}/{phoneNumber}", [
    HomeController::class,
    "generateWhatsAppQR",
])->name("vendor.whatsapp_qr");

// Vendor specific styles like store colors etc
Route::get("/custom-styles.css", [HomeController::class, "customStyles"])->name(
    "app.load_custom_style",
);

// whatsapp webhook (Meta format - sin vendorUid en la URL)
// Meta envía todos los webhooks a la misma URL
// El vendor se determina por phone_number_id del payload
Route::any("webhooks/whatsapp", [WhatsAppServiceController::class, "webhook"])
    ->withoutMiddleware([\App\Http\Middleware\Authenticate::class])
    ->name("vendor.whatsapp_webhook");

// Evolution API webhook
Route::any("webhooks/evolution/{instance}", [\App\Services\WhatsApp\Webhook\EvolutionWebhookController::class, "handle"])
    ->withoutMiddleware([\App\Http\Middleware\Authenticate::class])
    ->name("vendor.evolution_webhook");

// for cron job to run schedule
Route::get("/run-cron-schedule/{token?}", [
    WhatsAppServiceController::class,
    "runCampaignSchedule",
])->name("campaign.run_schedule.process");

// RazorPay Webhook
Route::post("/razorpay/order-payment-razorpay-webhook", [
    ManualSubscriptionController::class,
    "handleOrderPaymentRazorpayWebhook",
])->name("razorpay-webhook");

// Paystack Webhook
Route::post("paystack/paystack-webhook-order-payment", [
    ManualSubscriptionController::class,
    "handleOrderPaymentPaystackWebhook",
])->name("paystack-webhook");

// yoomoney Webhook
Route::post("yoomoney/yoomoney-webhook-order-payment", [
    ManualSubscriptionController::class,
    "handleOrderPaymentYoomoneyWebhook",
])->name("yoomoney-webhook");

// Unified Chat Routes
Route::prefix("vendor-console")->middleware(["auth", "vendor.authenticate"])->group(function () {
    Route::get("/messages/{channel?}/{contactUid?}", [UnifiedChatController::class, "index",])->name("vendor.chat.unified");
    Route::get("/api/messages/contacts", [
        UnifiedChatController::class,
        "getContacts",
    ])->name("vendor.api.messages.contacts");
    Route::get("/api/messages/conversation/{unifiedContactUid}", [
        UnifiedChatController::class,
        "getConversation",
    ])->name("vendor.api.messages.conversation");
    Route::post("/api/messages/link-contacts", [
        UnifiedChatController::class,
        "linkContacts",
    ])->name("vendor.api.messages.link-contacts");

    // Send messages via Meta channels
    Route::post("/api/messages/send-instagram", [
        UnifiedChatController::class,
        "sendInstagramMessage",
    ])->name("vendor.api.messages.send-instagram");
    Route::post("/api/messages/send-messenger", [
        UnifiedChatController::class,
        "sendMessengerMessage",
    ])->name("vendor.api.messages.send-messenger");

    // Contact link suggestions
    Route::get("/api/messages/suggestions", [
        UnifiedChatController::class,
        "getSuggestions",
    ])->name("vendor.api.messages.suggestions");
    Route::post("/api/messages/suggestions/approve", [
        UnifiedChatController::class,
        "approveSuggestion",
    ])->name("vendor.api.messages.suggestions.approve");
    Route::post("/api/messages/suggestions/reject", [
        UnifiedChatController::class,
        "rejectSuggestion",
    ])->name("vendor.api.messages.suggestions.reject");

    /*
    |--------------------------------------------------------------------------
    | Vendor Business Config Routes
    |--------------------------------------------------------------------------
    | Rutas para la configuración del negocio a nivel de vendor
    */
    Route::prefix("business")->group(function () {
        Route::get("/", [
            \App\Http\Controllers\Vendor\VendorBusinessController::class,
            "show",
        ])->name("vendor.console.business.show");

        Route::put("/", [
            \App\Http\Controllers\Vendor\VendorBusinessController::class,
            "update",
        ])->name("vendor.console.business.update");
    });

    /*
    |--------------------------------------------------------------------------
    | AI Simulator Routes
    |--------------------------------------------------------------------------|
    | Rutas para el simulador de AI Agent con verificación de límites del plan
    */
    Route::prefix("simulator")->group(function () {
        // Simulator main view
        Route::get("/", [
            SimulatorController::class,
            "index",
        ])->name("vendor.simulator");

        // API endpoints
        Route::get("/credits-info", [
            SimulatorController::class,
            "getCreditsInfo",
        ])->name("vendor.simulator.credits");
        Route::get("/vendors", [
            SimulatorController::class,
            "getVendors",
        ])->name("vendor.simulator.vendors");
        Route::post("/session/create", [
            SimulatorController::class,
            "createSession",
        ])->name("vendor.simulator.session.create");
        Route::post("/send", [
            SimulatorController::class,
            "sendMessage",
        ])->name("vendor.simulator.send");
        Route::get("/history", [
            SimulatorController::class,
            "getSessionHistory",
        ])->name("vendor.simulator.history");
        Route::get("/poll", [
            SimulatorController::class,
            "pollMessages",
        ])->name("vendor.simulator.poll");
        Route::post("/clear", [
            SimulatorController::class,
            "clearSession",
        ])->name("vendor.simulator.clear");
    });

    /*
    |--------------------------------------------------------------------------
    | Agent Test Routes (Direct AI Chat - No Meta Simulation)
    |--------------------------------------------------------------------------|
    | Simulador directo para testing rápido del bot antes de producción.
    | Chatea directamente con la IA sin simular webhooks de Meta.
    */
    Route::prefix("agent-test")->group(function () {
        Route::get("/", [
            \App\Http\Controllers\Dashboard\AgentTestController::class,
            "index",
        ])->name("vendor.agent.test");

        Route::get("/credits-info", [
            \App\Http\Controllers\Dashboard\AgentTestController::class,
            "getCreditsInfo",
        ])->name("vendor.agent.test.credits");

        Route::post("/send", [
            \App\Http\Controllers\Dashboard\AgentTestController::class,
            "sendMessage",
        ])->name("vendor.agent.test.send");

        Route::post("/clear", [
            \App\Http\Controllers\Dashboard\AgentTestController::class,
            "clearSession",
        ])->name("vendor.agent.test.clear");
    });

    /*
    |--------------------------------------------------------------------------
    | Credit & Storage Routes
    |--------------------------------------------------------------------------
    | Rutas para gestión de crédito prepago y almacenamiento
    */
    Route::prefix("credit")->group(function () {
        Route::get("/", [
            \App\Http\Controllers\Vendor\CreditController::class,
            "show",
        ])->name("vendor.credit.show");

        Route::get("/add", [
            \App\Http\Controllers\Vendor\CreditController::class,
            "showAddCredit",
        ])->name("vendor.credit.add");

        Route::post("/add", [
            \App\Http\Controllers\Vendor\CreditController::class,
            "addCredit",
        ])->name("vendor.credit.add.process");

        Route::get("/history", [
            \App\Http\Controllers\Vendor\CreditController::class,
            "history",
        ])->name("vendor.credit.history");
    });

    Route::prefix("storage")->group(function () {
        Route::get("/", [
            \App\Http\Controllers\Vendor\StorageController::class,
            "show",
        ])->name("vendor.storage.show");

        Route::get("/subscribe/{plan}", [
            \App\Http\Controllers\Vendor\StorageController::class,
            "showSubscribe",
        ])->name("vendor.storage.subscribe.show");

        Route::post("/subscribe", [
            \App\Http\Controllers\Vendor\StorageController::class,
            "subscribe",
        ])->name("vendor.storage.subscribe");

        Route::post("/cancel", [
            \App\Http\Controllers\Vendor\StorageController::class,
            "cancel",
        ])->name("vendor.storage.cancel");

        Route::get("/history", [
            \App\Http\Controllers\Vendor\StorageController::class,
            "history",
        ])->name("vendor.storage.history");
    });
});

// Meta webhooks (no auth, validated by token)
Route::prefix("webhooks")->group(function () {
    Route::get("/instagram", [MetaWebhookController::class, "instagram"]);
    Route::post("/instagram", [MetaWebhookController::class, "instagram"]);

    Route::get("/messenger", [MetaWebhookController::class, "messenger"]);
    Route::post("/messenger", [MetaWebhookController::class, "messenger"]);

    // whatsapp webhook (Meta format - sin vendorUid en la URL)
    // Meta envía todos los webhooks a la misma URL
    // El vendor se determina por phone_number_id del payload
    Route::any("/whatsapp", [WhatsAppServiceController::class, "webhook"])
        ->withoutMiddleware([\App\Http\Middleware\Authenticate::class])
        ->name("vendor.whatsapp_webhook");
});
