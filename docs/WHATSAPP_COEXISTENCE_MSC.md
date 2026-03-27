# WhatsApp Coexistence (MSC) - Multi-Solution Conversations

## Table of Contents
1. [Overview](#overview)
2. [What is MSC?](#what-is-msc)
3. [Meta Requirements](#meta-requirements)
4. [Implementation in WhatsJet SaaS](#implementation-in-whatsjet-saas)
5. [Configuration Guide - Admin](#configuration-guide---admin)
6. [Configuration Guide - Vendor](#configuration-guide---vendor)
7. [Technical Flow](#technical-flow)
8. [API Reference](#api-reference)
9. [Troubleshooting](#troubleshooting)
10. [Limitations & Considerations](#limitations--considerations)

---

## Overview

**WhatsApp Coexistence**, también conocido como **MSC (Multi-Solution Conversations)**, es una feature de Meta que permite a las empresas usar el **mismo número de WhatsApp** con múltiples partners/soluciones simultáneamente.

**Key Benefits:**
- Same phone number with up to 5 different partners
- No need to migrate existing WABA
- Keep using WhatsApp Business App while adding API capabilities
- Shared conversation visibility across all partners

**Use Cases:**
- Business already using WhatsApp Business App wants to add CRM integration
- Multiple CRMs/tools need to access the same WhatsApp number
- Gradual migration from one solution to another
- Specialized tools for different purposes (support, sales, marketing)

---

## What is MSC?

### Traditional WhatsApp API vs MSC

**Traditional (Single Solution):**
```
WhatsApp Number → Single Partner API → Your Application
```

**MSC (Multi-Solution):**
```
WhatsApp Number → Partner 1 API → CRM System
                 → Partner 2 API → Support System
                 → Partner 3 API → Marketing Tool
                 → Partner 4 API → Analytics Platform
                 → Partner 5 API → Custom Application
```

### How MSC Works

1. **Single Source of Truth:** The WhatsApp Business App remains the primary source
2. **Webhook Broadcasting:** All partners receive webhook events for all conversations
3. **No Routing:** Meta does NOT route conversations to specific partners
4. **Shared Access:** All partners can send/receive messages on the same number

**Important:** MSC does NOT provide conversation routing. All partners receive ALL message events. Application-level logic is needed to avoid conflicts.

---

## Meta Requirements

### Business Requirements

| Requirement | Details | How to Verify |
|------------|---------|---------------|
| **Verified Business** | Business must be verified with Meta | Meta Business Suite → Business Settings → Business Verification |
| **Message Volume** | 1,000+ messages in 24 hours | WhatsApp Business App → Statistics |
| **Active WABA** | Existing WhatsApp Business Account | Business Manager → WhatsApp Manager |
| **Phone Number** | Number already connected to WhatsApp Business App | WhatsApp Business App Settings |

### Technical Requirements

| Requirement | Value |
|------------|-------|
| **WhatsApp Business App Version** | Latest (with API support) |
| **Embedded Signup Config** | Required for MSC flow |
| **Feature Type** | `whatsapp_business_app_onboarding` |
| **API Version** | v18.0+ |

### Limitations

- **Maximum Partners:** 5 simultaneous connections
- **Conversation Routing:** Not provided by Meta
- **MM Lite:** Not compatible with MSC
- **Message History:** Existing messages NOT synced to new partners (only contacts)

---

## Implementation in WhatsJet SaaS

### Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                     ADMIN PANEL                              │
│  /admin-console/configuration/whatsapp-onboarding           │
│  - Enable Embedded Signup                                   │
│  - Enable Coexistence (WhatsApp Business App Onboarding)    │
└─────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────┐
│                    VENDOR PANEL                              │
│  /vendor-console/settings/whatsapp                          │
│  - Embedded Signup Flow                                     │
│  - Detect Coexistence eligibility                           │
│  - Handle MSC-specific events                               │
└─────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────┐
│                      META API                                │
│  - Embedded Signup with featureType parameter               │
│  - MSC eligibility verification                             │
│  - WABA connection                                          │
└─────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────┐
│                    DATABASE                                  │
│  vendor_settings:                                           │
│  - enable_embedded_signup                                   │
│  - enable_business_app_onboarding                           │
│  - embedded_signup_app_id                                   │
│  - embedded_signup_config_id                                │
│  - embedded_setup_done_at                                   │
│  - whatsapp_onboarding_raw_data (is_app_onboarded)          │
└─────────────────────────────────────────────────────────────┘
```

### Key Files

| File | Purpose |
|------|---------|
| `resources/views/configuration/whatsapp-onboarding.blade.php` | Admin configuration for MSC |
| `resources/views/vendors/settings/whatsapp-cloud-api-setup.blade.php` | Vendor MSC onboarding flow |
| `app/Http/Controllers/Vendor/VendorSettingsController.php` | Settings controller |
| `app/Services/MetaPlatformService.php` | Meta API interactions |

---

## Configuration Guide - Admin

### Step 1: Enable Embedded Signup

1. Navigate to: **Admin Console** → **Configuration** → **WhatsApp Onboarding**
2. Enable **Embedded Signup Onboarding**
3. Configure credentials:
   - **App ID**: Your Meta App ID
   - **App Secret**: Your Meta App Secret
   - **Config ID**: Embedded Signup Configuration ID

### Step 2: Enable Coexistence

In the same configuration page:

```
☑ Enable WhatsApp Business App Onboarding (aka Coexistence) using Embedded Signup
```

**Important Warning Displayed:**
> Please note once connected existing saved contacts on WhatsApp Business Mobile app will be synced but messages will not.

### Step 3: Verify Configuration

Ensure these settings in database:

```php
// App Settings (admin)
enable_embedded_signup = 1
enable_business_app_onboarding = 1
embedded_signup_app_id = "your-app-id"
embedded_signup_app_secret = "your-app-secret"
embedded_signup_config_id = "your-config-id"
```

### Technical Reference

**Database Table:** `__app_settings`

| Key | Value | Description |
|-----|-------|-------------|
| `enable_embedded_signup` | `0` or `1` | Master switch for Embedded Signup |
| `enable_business_app_onboarding` | `0` or `1` | Enables MSC flow |
| `embedded_signup_app_id` | string | Meta App ID |
| `embedded_signup_app_secret` | string | Meta App Secret |
| `embedded_signup_config_id` | string | Embedded Signup Config ID |

---

## Configuration Guide - Vendor

### Prerequisites

Before attempting Coexistence onboarding, ensure:

1. ✅ Admin has enabled Coexistence
2. ✅ Business has 1,000+ messages in 24h (verified by Meta)
3. ✅ WhatsApp Business App is installed and configured
4. ✅ Phone number is already connected to WhatsApp Business App

### Onboarding Flow

#### Step 1: Access WhatsApp Settings

Navigate to: **Vendor Console** → **Settings** → **WhatsApp**

#### Step 2: Choose Connection Method

Two options available:

```
┌────────────────────────────────────────────────────────────┐
│  Connection Methods                                         │
├────────────────────────────────────────────────────────────┤
│  ○ Manual Setup (Phone Number ID + Access Token)           │
│  ● Automatic (Connect with Facebook - Embedded Signup)     │
└────────────────────────────────────────────────────────────┘
```

#### Step 3: Click "Connect with Facebook"

**What Happens:**

1. Facebook Login dialog opens
2. Meta checks eligibility:
   - ✅ If eligible: Shows Coexistence flow
   - ❌ If not eligible: Shows regular Embedded Signup

#### Step 4: Complete Meta Flow

**If Eligible for Coexistence:**

```
Meta Screen:
┌────────────────────────────────────────────────────────────┐
│  WhatsApp Business App Onboarding                          │
│                                                             │
│  Select your WhatsApp Business Account:                     │
│  • [Your Business Account]                                 │
│                                                             │
│  Select Phone Number:                                       │
│  • +54 9 11 1234-5678 (Already in use)                     │
│                                                             │
│  [Continue]                                                 │
└────────────────────────────────────────────────────────────┘
```

**If NOT Eligible:**

```
Meta Screen:
┌────────────────────────────────────────────────────────────┐
│  WhatsApp Cloud API Setup                                  │
│                                                             │
│  Create or select your WhatsApp Business Account:           │
│  • [Create New WABA]                                       │
│  • [Existing WABA]                                         │
│                                                             │
│  [Continue]                                                 │
└────────────────────────────────────────────────────────────┘
```

#### Step 5: Completion

After successful connection:

**Regular Embedded Signup:**
```
✓ WhatsApp API conectado via Facebook el 28/01/2026
```

**Coexistence Mode:**
```
✓ WhatsApp Business App conectado via Facebook el 28/01/2026
```

### Database State After Successful Onboarding

```php
// Vendor Settings
embedded_setup_done_at = "2026-01-28 10:30:00"

// Raw Data (whatsapp_onboarding_raw_data)
[
    "waba_id" => "123456789012345",
    "phone_number_id" => "987654321098765",
    "phone_number" => "+5491112345678",
    "is_app_onboarded" => "YES",  // This indicates Coexistence
    "connected_at" => "2026-01-28T10:30:00Z"
]
```

---

## Technical Flow

### 1. Frontend Initialization

**File:** `resources/views/vendors/settings/whatsapp-cloud-api-setup.blade.php`

**Lines 1-30:** PHP Initialization
```php
<?php
$embeddedSignupDoneAt = getVendorSettings('embedded_setup_done_at');
$isOnboardedViaEmbeddedSignup = (isWhatsAppBusinessAccountReady() and $embeddedSignupDoneAt);
$isWhatsAppBusinessMobileAppOnboarded = getVendorSettings('whatsapp_onboarding_raw_data', 'is_app_onboarded');
?>
```

### 2. Embedded Signup JavaScript

**Lines 1262-1358:** FB.login with MSC Support

```javascript
// Check if Coexistence is enabled
const enableBusinessAppOnboarding = {{ getAppSettings('enable_business_app_onboarding') ? 'true' : 'false' }};

// Configure login parameters
const loginConfig = {
    config_id: '{{ getAppSettings('embedded_signup_config_id') }}',
    response_type: 'code',
    override_default_response_type: true,
    extras: {
        setup: {},
        featureType: enableBusinessAppOnboarding ? 'whatsapp_business_app_onboarding' : '',
        sessionInfoVersion: '3'
    }
};

// Execute login
FB.login(function (response) {
    if (response.authResponse) {
        // Handle successful authentication
        const code = response.authResponse.code;
        // Send to backend for token exchange
    }
}, loginConfig);
```

**Critical Parameter:**
- `featureType: 'whatsapp_business_app_onboarding'` - This activates MSC flow
- Empty `featureType` - Regular Embedded Signup flow

### 3. Event Handling

**Lines 1330-1341:** MSC Event Detection

```javascript
// Subscribe to events
FB.Event.subscribe('getStartedResult', function(data) {
    if (data.type === 'WA_EMBEDDED_SIGNUP') {
        // Two possible events:
        // 1. FINISH - Regular Embedded Signup
        // 2. FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING - Coexistence

        if (data.event === 'FINISH') {
            // Regular flow
            isAppOnboarding = 'NO';
        }

        if (data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') {
            // Coexistence flow
            isAppOnboarding = 'YES';
        }

        // Extract data
        const { phone_number_id, waba_id } = data.data;
    }
});
```

### 4. Backend Processing

**Controller:** `app/Http/Controllers/Vendor/VendorSettingsController.php`

**Process Flow:**
```php
public function handleEmbeddedSignupCallback(Request $request)
{
    $vendorId = getVendorId();

    // Exchange code for access token
    $accessToken = $this->exchangeCodeForToken($request->code);

    // Get WABA details
    $wabaDetails = $this->getWabaDetails($accessToken);

    // Determine onboarding type
    $isAppOnboarded = $request->input('is_app_onboarding') === 'YES';

    // Save vendor settings
    setVendorSettings([
        'whatsapp_access_token' => $accessToken,
        'waba_id' => $wabaDetails['id'],
        'phone_number_id' => $wabaDetails['phone_number_id'],
        'embedded_setup_done_at' => now(),
        'whatsapp_onboarding_raw_data' => [
            'is_app_onboarded' => $isAppOnboarded ? 'YES' : 'NO',
            'waba_id' => $wabaDetails['id'],
            'phone_number_id' => $wabaDetails['phone_number_id'],
            'connected_at' => now()->toISOString()
        ]
    ]);

    return response()->json(['success' => true]);
}
```

### 5. Display Logic

**Lines 423-429:** Differentiated UI Messages

```php
@if ($isWhatsAppBusinessMobileAppOnboarded)
    {{-- Coexistence Mode --}}
    <div class="alert alert-success">
        <i class="fab fa-whatsapp"></i>
        <strong>{{ __tr('WhatsApp Business App conectado via Facebook el __date__', ['__date__' => formatDateTime($embeddedSignupDoneAt)]) }}</strong>
    </div>
@else
    {{-- Regular Mode --}}
    <div class="alert alert-success">
        <i class="fab fa-whatsapp"></i>
        <strong>{{ __tr('WhatsApp API conectado via Facebook el __date__', ['__date__' => formatDateTime($embeddedSignupDoneAt)]) }}</strong>
    </div>
@endif
```

---

## API Reference

### Embedded Signup Endpoints

#### 1. Start Embedded Signup

**Endpoint:** `POST /vendor/console/settings/whatsapp/embedded-signup/start`

**Request:**
```json
{
    "vendor_uid": "vendor_xxx"
}
```

**Response:**
```json
{
    "success": true,
    "config_id": "config_xxx",
    "feature_type": "whatsapp_business_app_onboarding"
}
```

#### 2. Handle Callback

**Endpoint:** `POST /vendor/console/settings/whatsapp/embedded-signup/callback`

**Request:**
```json
{
    "code": "oauth_code_from_meta",
    "is_app_onboarding": "YES|NO"
}
```

**Response:**
```json
{
    "success": true,
    "waba_id": "123456789",
    "phone_number_id": "987654321"
}
```

### MSC-Specific Queries

#### Check Vendor MSC Status

```php
$vendorId = getVendorId();
$isMSC = getVendorSettings('whatsapp_onboarding_raw_data', 'is_app_onboarded') === 'YES';

if ($isMSC) {
    // Vendor is using Coexistence mode
    $wabaId = getVendorSettings('waba_id');
    $phoneNumberId = getVendorSettings('phone_number_id');
}
```

#### Get Connected Partners (Meta API)

```php
$metaService = new MetaPlatformService($accessToken);
$partners = $metaService->getWabaPartners($wabaId);

// Returns array of connected partners
// Note: Up to 5 partners allowed
```

---

## Troubleshooting

### Issue 1: Coexistence Option Not Showing

**Symptoms:**
- Vendor completes Embedded Signup
- Always gets regular flow (not Coexistence)
- `is_app_onboarded` is never "YES"

**Possible Causes:**

| Cause | Check | Solution |
|-------|-------|----------|
| Admin not enabled | Check `enable_business_app_onboarding` | Enable in admin configuration |
| Meta requirements not met | Check message volume | Business needs 1,000+ msgs/24h |
| No existing WABA | Check WhatsApp Business App | Must have existing connected number |
| Wrong config_id | Verify in Meta App Dashboard | Use correct Embedded Signup config |

**Debug Steps:**
```php
// Check admin settings
dd(getAppSettings('enable_business_app_onboarding'));

// Check vendor onboarding data
dd(getVendorSettings('whatsapp_onboarding_raw_data'));

// Check JavaScript console for featureType value
// Should be: 'whatsapp_business_app_onboarding'
```

### Issue 2: Messages Not Syncing

**Symptoms:**
- Contacts sync correctly
- Historical messages don't appear

**Explanation:**
This is **expected behavior** with MSC. Meta does NOT sync existing messages to new partners.

**Solutions:**
1. Only new messages after connection will appear
2. Consider manual export if historical data needed
3. Implement custom sync if both parties agree

### Issue 3: Conflicting Messages from Multiple Partners

**Symptoms:**
- Same message sent multiple times
- Responses from different partners

**Root Cause:**
MSC does NOT provide conversation routing. All partners receive ALL webhook events.

**Solutions:**
```php
// Implement deduplication at application level
public function handleIncomingMessage($messageId, $vendorId)
{
    // Check if already processed
    $exists = WhatsAppMessageLog::where('message_id', $messageId)
        ->where('vendors__id', $vendorId)
        ->exists();

    if ($exists) {
        return; // Skip duplicate
    }

    // Process message
    // ...
}
```

### Issue 4: Webhook Verification Fails

**Symptoms:**
- Webhook setup fails in Meta Dashboard
- Error: "Challenge verification failed"

**Solution:**
```php
// Verify webhook route is accessible
Route::get('/webhooks/instagram', [WebhookController::class, 'verify']);

// Ensure verify token matches
public function verify(Request $request)
{
    $mode = $request->input('hub_mode');
    $token = $request->input('hub_verify_token');
    $challenge = $request->input('hub_challenge');

    if ($mode === 'subscribe' && $token === config('meta.webhook_verify_token')) {
        return response($challenge, 200);
    }

    return response()->json(['error' => 'Invalid verification'], 403);
}
```

### Issue 5: Access Token Expired

**Symptoms:**
- Messages failing to send
- API errors: "Invalid OAuth token"

**Solution:**
```php
// Implement token refresh
public function refreshAccessToken($vendorId)
{
    $currentToken = getVendorSettings('whatsapp_access_token');
    $refreshToken = getVendorSettings('whatsapp_refresh_token');

    // Exchange refresh token for new access token
    $newToken = $this->exchangeRefreshToken($refreshToken);

    setVendorSettings('whatsapp_access_token', $newToken);

    return $newToken;
}
```

---

## Limitations & Considerations

### MSC Limitations

| Limitation | Impact | Mitigation |
|------------|--------|------------|
| **5 Partner Maximum** | Can't connect more than 5 solutions | Use partners wisely, implement feature multiplexing |
| **No Conversation Routing** | All partners receive all events | Application-level filtering needed |
| **No Message History Sync** | Only new messages sync | Implement manual export if needed |
| **Not Compatible with MM Lite** | Must use full Business API | Upgrade to Business API |
| **Shared Rate Limits** | All partners share same quota | Coordinate usage between partners |

### Best Practices

#### 1. Application-Level Filtering
```php
// Filter messages by intent/category
public function shouldProcessMessage($message)
{
    // Only process if message contains specific keywords
    return str_contains(strtolower($message), 'support');
}
```

#### 2. Deduplication
```php
// Always check for duplicates before processing
$hash = md5($messageId . $vendorId);
if (Cache::has("msg_{$hash}")) {
    return;
}
Cache::put("msg_{$hash}", true, now()->addHours(24));
```

#### 3. Graceful Degradation
```php
// Handle partner failures
try {
    $this->sendToPartner1($message);
} catch (Exception $e) {
    Log::error('Partner 1 failed', ['error' => $e->getMessage()]);
    // Continue with other partners
}
```

#### 4. Monitoring
```php
// Track MSC-specific metrics
Metrics::increment('whatsapp.msc.messages_received');
Metrics::increment('whatsapp.msc.duplicates_detected');
Metrics::timing('whatsapp.msc.processing_time', $duration);
```

### When NOT to Use MSC

❌ **Avoid MSC when:**
- You need complete message history sync
- You need conversation routing
- You have high message volume (>100K/day) and need dedicated quota
- You need real-time coordination between partners

✅ **Use MSC when:**
- Adding API capabilities to existing WhatsApp Business App
- Multiple independent tools need access
- Gradual migration from one solution to another
- Specialized tools for different purposes

---

## Migration Guide

### From Single Solution to MSC

**Scenario:** Vendor currently using traditional WhatsApp API, wants to add second solution.

#### Step 1: Verify Current Setup
```php
$currentWabaId = getVendorSettings('waba_id');
$currentPhoneId = getVendorSettings('phone_number_id');
```

#### Step 2: Enable MSC in Admin
```php
setAppSettings('enable_business_app_onboarding', 1);
```

#### Step 3: Vendor Re-onboards
- Vendor uses Embedded Signup with MSC
- Existing WABA is detected and reused
- `is_app_onboarded` = "YES"

#### Step 4: Verify Connection
```php
$partners = $metaService->getWabaPartners($wabaId);
// Should see 2+ partners
```

### From MSC to Single Solution

**Scenario:** Vendor wants to migrate to dedicated solution.

#### Step 1: Remove from Existing Partner
- Disconnect in Meta App Dashboard
- Or disable application

#### Step 2: Setup New Connection
- Use traditional Embedded Signup
- Or manual setup with Phone Number ID

#### Step 3: Update Configuration
```php
setVendorSettings('whatsapp_onboarding_raw_data', [
    'is_app_onboarded' => 'NO'
]);
```

---

## Additional Resources

### Meta Documentation

- [Embedded Signup Overview](https://developers.facebook.com/docs/whatsapp/embedded-signup/)
- [MSC Getting Started](https://developers.facebook.com/docs/whatsapp/cloud-api/multi-solution-conversations/)
- [Tech Provider Requirements](https://developers.facebook.com/docs/whatsapp/solution-providers/get-started-for-tech-providers)

### WhatsJet Internal Documentation

- [Meta API Integration](./meta-api-integration.md) - Basic setup guide
- [AI Agent Flow](./AI_AGENT_FLOW.md) - How agents interact with WhatsApp
- [Architecture](../README.md) - System architecture overview

---

## Changelog

| Date | Version | Changes |
|------|---------|---------|
| 2026-01-28 | 1.0 | Initial documentation of MSC implementation |

---

**Document Version:** 1.0
**Last Updated:** 2026-01-28
**Author:** WhatsJet Development Team
