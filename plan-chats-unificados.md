# Plan: Chats Unificados y Contactos Unificados

## 1. Análisis: ¿Chats separados o unificados?

### Opción A: Pantallas Separadas (Actual)
```
/vendor-console/whatsapp/contact/chat    → Solo WhatsApp
/vendor-console/instagram/contact/chat   → Solo Instagram
/vendor-console/messenger/contact/chat   → Solo Messenger
```

**Ventajas:**
- ✓ Cada canal tiene su lógica específica
- ✓ Filtro rápido por canal
- ✓ Menos complejidad inicial

**Desventajas:**
- ✗ Usuario tiene que revisar 3 pantallas distintas
- ✗ No se ve la conversación completa del cliente
- ✗ Difícil saber si el mismo cliente escribió por otro canal
- ✗ Más clics para responder

---

### Opción B: Pantalla Unificada (RECOMENDADA)
```
/vendor-console/messages → Todos los canales unificados
```

**Ventajas:**
- ✓ Vista centralizada de TODAS las conversaciones
- ✓ Filtros por canal (WhatsApp, Instagram, Messenger)
- ✓ Se ve toda la historia del cliente en un solo lugar
- ✓ Más eficiente para el operador

**Desventajas:**
- ✗ Más complejidad en la vista
- ✗ Requiere unificación de contactos previa

---

## 2. Decisión: Pantalla Unificada con Filtros

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  MENSAJES UNIFICADOS                                                         │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  [📱 Todos] [📱 WhatsApp] [📷 Instagram] [💬 Messenger]                    │
│                                                                             │
│  Filtros:  [Sin leer]  [Asignados a mí]  [Sin asignar]  [Etiquetas ▼]       │
│                                                                             │
│  ┌───────────────────────────────────────────────────────────────────────┐ │
│  │  CONTACTOS UNIFICADOS                                                │ │
│  ├───────────────────────────────────────────────────────────────────────┤ │
│  │                                                                       │ │
│  │  ┌─────────────────────────────────────────────────────────────────┐  │ │
│  │  │  👤 Juan Pérez                            📱💬  (2 canales)      │  │ │
│  │  │  Hola, quería consultar por...                                  │  │ │
│  │  │  Último: hace 5 min - WhatsApp                                 │  │ │
│  │  └─────────────────────────────────────────────────────────────────┘  │ │
│  │                                                                       │ │
│  │  ┌─────────────────────────────────────────────────────────────────┐  │ │
│  │  │  👤 María González                        📱  (1 canal)          │  │ │
│  │  │  ¿Me podés decir el precio...                                    │  │ │
│  │  │  Último: hace 1 hora - Instagram                                │  │ │
│  │  └─────────────────────────────────────────────────────────────────┘  │ │
│  │                                                                       │ │
│  └───────────────────────────────────────────────────────────────────────┘ │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Sistema de Unificación de Contactos

### 3.1. Concepto

**Contact Unificado** = Un cliente real que puede comunicarse por múltiples canales

```
Juan Pérez (Contact Unificado)
    │
    ├─ WhatsApp: +54 11 1234-5678
    ├─ Instagram: @juan_perez_88
    └─ Messenger: facebook_id_123456789
```

### 3.2. Base de Datos - Tablas

```sql
-- Tabla principal: Contactos unificados
CREATE TABLE unified_contacts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendors__id BIGINT UNSIGNED NOT NULL,
    uid VARCHAR(50) UNIQUE NOT NULL,

    -- Datos del contacto (pueden venir de cualquier canal)
    full_name VARCHAR(255),
    email VARCHAR(255),
    phone_number VARCHAR(50),
    dni VARCHAR(50),
    tax_id VARCHAR(50),

    -- Metadata
    source_channel ENUM('whatsapp', 'instagram', 'messenger', 'manual') DEFAULT 'manual',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    INDEX idx_vendor (vendors__id),
    INDEX idx_dni (dni),
    INDEX idx_phone (phone_number),
    INDEX idx_email (email),
    FOREIGN KEY (vendors__id) REFERENCES vendors(id) ON DELETE CASCADE
);

-- Canales conectados al contacto unificado
CREATE TABLE unified_contact_channels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unified_contacts__id BIGINT UNSIGNED NOT NULL,
    channel_type ENUM('whatsapp', 'instagram', 'messenger') NOT NULL,

    -- ID del contacto en el canal original
    channel_contact_id BIGINT UNSIGNED NOT NULL COMMENT 'ID en tabla whatsapp_contacts/instagram_contacts/etc',
    channel_contact_uid VARCHAR(50) COMMENT 'UID del contacto original',

    -- Datos específicos del canal
    channel_specific_id VARCHAR(255) COMMENT 'wa_id, instagram_id, messenger_id',
    channel_username VARCHAR(255) COMMENT '@username para Instagram',

    -- Estado
    is_active BOOLEAN DEFAULT TRUE,
    is_primary BOOLEAN DEFAULT FALSE COMMENT 'Canal principal del contacto',
    linked_at TIMESTAMP NULL,

    UNIQUE KEY (unified_contacts__id, channel_type, channel_contact_id),
    INDEX idx_unified_contact (unified_contacts__id),
    INDEX idx_channel_contact (channel_type, channel_contact_id),
    FOREIGN KEY (unified_contacts__id) REFERENCES unified_contacts(id) ON DELETE CASCADE
);

-- Sugerencias de vinculación (pendientes de aprobación)
CREATE TABLE contact_link_suggestions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendors__id BIGINT UNSIGNED NOT NULL,

    -- Contactos a vincular
    contact_a_id BIGINT UNSIGNED NOT NULL COMMENT 'ID en tabla whatsapp_contacts',
    contact_a_type ENUM('whatsapp', 'instagram', 'messenger') NOT NULL,

    contact_b_id BIGINT UNSIGNED NOT NULL COMMENT 'ID en tabla whatsapp_contacts/instagram/etc',
    contact_b_type ENUM('whatsapp', 'instagram', 'messenger') NOT NULL,

    -- Por qué se sugiere la vinculación
    match_reason ENUM('phone', 'email', 'dni', 'name_similarity', 'manual') NOT NULL,
    match_score DECIMAL(3,2) COMMENT '0.00 a 1.00, qué tan confiable es la match',

    -- Estado
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,

    created_at TIMESTAMP NULL,

    INDEX idx_vendor_status (vendors__id, status),
    INDEX idx_contact_a (contact_a_id, contact_a_type),
    INDEX idx_contact_b (contact_b_id, contact_b_type)
);
```

### 3.3. Servicio de Unificación

```php
// app/Services/ContactUnificationService.php

<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\UnifiedContact;
use App\Models\UnifiedContactChannel;
use App\Models\ContactLinkSuggestion;
use App\Models\WhatsAppContact;
use App\Models\InstagramContact;
use App\Models\MessengerContact;

class ContactUnificationService
{
    /**
     * Vincula dos contactos de diferentes canales
     */
    public function linkContacts(
        array $contactA,
        string $typeA,
        array $contactB,
        string $typeB,
        int $vendorId
    ): UnifiedContact {

        // Buscar si ya existe un contacto unificado
        $unifiedContact = $this->findExistingUnified($contactA, $contactB, $vendorId);

        if (!$unifiedContact) {
            // Crear nuevo contacto unificado
            $unifiedContact = $this->createUnified($contactA, $contactB, $vendorId);
        }

        // Vincular ambos canales
        $this->attachChannel($unifiedContact, $contactA, $typeA);
        $this->attachChannel($unifiedContact, $contactB, $typeB);

        return $unifiedContact;
    }

    /**
     * Busca contactos que podrían ser la misma persona
     */
    public function findPotentialMatches(
        array $contact,
        string $contactType,
        int $vendorId
    ): array {

        $matches = [];

        // 1. Buscar por teléfono
        if (!empty($contact['phone_number'])) {
            $phoneMatches = $this->findByPhone($contact['phone_number'], $vendorId);
            $matches = array_merge($matches, $phoneMatches);
        }

        // 2. Buscar por email
        if (!empty($contact['email'])) {
            $emailMatches = $this->findByEmail($contact['email'], $vendorId);
            $matches = array_merge($matches, $emailMatches);
        }

        // 3. Buscar por DNI
        if (!empty($contact['dni'])) {
            $dniMatches = $this->findByDni($contact['dni'], $vendorId);
            $matches = array_merge($matches, $dniMatches);
        }

        // 4. Buscar por similitud de nombre
        $nameMatches = $this->findByNameSimilarity(
            $contact['full_name'] ?? '',
            $vendorId
        );
        $matches = array_merge($matches, $nameMatches);

        // Eliminar duplicados y el mismo contacto
        $matches = $this->deduplicateMatches($matches, $contact['id'] ?? null);

        return $matches;
    }

    /**
     * Busca por teléfono
     */
    protected function findByPhone(string $phone, int $vendorId): array
    {
        // Normalizar teléfono (quitar +, espacios, guiones)
        $normalizedPhone = $this->normalizePhone($phone);

        $matches = [];

        // Buscar en WhatsApp
        $waContacts = WhatsAppContact::where('vendors__id', $vendorId)
            ->where('wa_id', 'LIKE', '%' . $normalizedPhone . '%')
            ->get();

        foreach ($waContacts as $contact) {
            $matches[] = [
                'id' => $contact->id,
                'type' => 'whatsapp',
                'name' => $contact->full_name,
                'match_reason' => 'phone',
                'match_score' => 0.95
            ];
        }

        // Buscar en Instagram (por si lo agregaron en bio)
        $igContacts = InstagramContact::where('vendors__id', $vendorId)
            ->where('phone_number', 'LIKE', '%' . $normalizedPhone . '%')
            ->get();

        foreach ($igContacts as $contact) {
            $matches[] = [
                'id' => $contact->id,
                'type' => 'instagram',
                'name' => $contact->full_name,
                'match_reason' => 'phone',
                'match_score' => 0.85
            ];
        }

        return $matches;
    }

    /**
     * Busca por email
     */
    protected function findByEmail(string $email, int $vendorId): array
    {
        $matches = [];
        $emailLower = strtolower($email);

        // WhatsApp
        $waContacts = WhatsAppContact::where('vendors__id', $vendorId)
            ->whereRaw('LOWER(email) = ?', [$emailLower])
            ->get();

        foreach ($waContacts as $contact) {
            $matches[] = [
                'id' => $contact->id,
                'type' => 'whatsapp',
                'name' => $contact->full_name,
                'match_reason' => 'email',
                'match_score' => 0.90
            ];
        }

        // Instagram
        $igContacts = InstagramContact::where('vendors__id', $vendorId)
            ->whereRaw('LOWER(email) = ?', [$emailLower])
            ->get();

        foreach ($igContacts as $contact) {
            $matches[] = [
                'id' => $contact->id,
                'type' => 'instagram',
                'name' => $contact->full_name,
                'match_reason' => 'email',
                'match_score' => 0.90
            ];
        }

        return $matches;
    }

    /**
     * Busca por DNI
     */
    protected function findByDni(string $dni, int $vendorId): array
    {
        $matches = [];

        // Buscar en unified_contacts primero
        $unified = UnifiedContact::where('vendors__id', $vendorId)
            ->where('dni', $dni)
            ->first();

        if ($unified) {
            // Retornar todos los canales de este contacto unificado
            foreach ($unified->channels as $channel) {
                $matches[] = [
                    'unified_contact_id' => $unified->id,
                    'type' => $channel->channel_type,
                    'channel_contact_id' => $channel->channel_contact_id,
                    'match_reason' => 'dni',
                    'match_score' => 1.00
                ];
            }
        }

        return $matches;
    }

    /**
     * Busca por similitud de nombre (fuzzy matching)
     */
    protected function findByNameSimilarity(string $name, int $vendorId): array
    {
        $matches = [];
        $nameParts = $this->getNameParts($name);

        if (count($nameParts) < 2) {
            return $matches; // Necesitamos al menos nombre y apellido
        }

        // Buscar contactos con partes similares del nombre
        $firstName = $nameParts[0];
        $lastName = $nameParts[count($nameParts) - 1];

        // WhatsApp
        $waContacts = WhatsAppContact::where('vendors__id', $vendorId)
            ->where('full_name', 'LIKE', '%' . $firstName . '%')
            ->where('full_name', 'LIKE', '%' . $lastName . '%')
            ->get();

        foreach ($waContacts as $contact) {
            $similarity = $this->calculateNameSimilarity($name, $contact->full_name);

            if ($similarity > 0.70) {
                $matches[] = [
                    'id' => $contact->id,
                    'type' => 'whatsapp',
                    'name' => $contact->full_name,
                    'match_reason' => 'name_similarity',
                    'match_score' => $similarity
                ];
            }
        }

        return $matches;
    }

    /**
     * Calcula similitud entre dos nombres (algoritmo de Levenshtein)
     */
    protected function calculateNameSimilarity(string $name1, string $name2): float
    {
        $name1 = strtolower(trim($name1));
        $name2 = strtolower(trim($name2));

        $distance = levenshtein($name1, $name2);
        $maxLength = max(strlen($name1), strlen($name2));

        if ($maxLength === 0) {
            return 1.0;
        }

        return 1.0 - ($distance / $maxLength);
    }

    /**
     * Crea una sugerencia de vinculación
     */
    public function createLinkSuggestion(
        int $contactAId,
        string $typeA,
        int $contactBId,
        string $typeB,
        string $reason,
        float $score,
        int $vendorId
    ): ContactLinkSuggestion {

        // Verificar que no exista ya
        $existing = ContactLinkSuggestion::where('contact_a_id', $contactAId)
            ->where('contact_a_type', $typeA)
            ->where('contact_b_id', $contactBId)
            ->where('contact_b_type', $typeB)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return $existing;
        }

        return ContactLinkSuggestion::create([
            'vendors__id' => $vendorId,
            'contact_a_id' => $contactAId,
            'contact_a_type' => $typeA,
            'contact_b_id' => $contactBId,
            'contact_b_type' => $typeB,
            'match_reason' => $reason,
            'match_score' => $score,
            'status' => 'pending'
        ]);
    }

    /**
     * Normaliza número de teléfono
     */
    protected function normalizePhone(string $phone): string
    {
        // Quitar todo excepto números
        return preg_replace('/[^0-9]/', '', $phone);
    }

    /**
     * Separa nombre en partes
     */
    protected function getNameParts(string $name): array
    {
        return array_filter(explode(' ', trim($name)));
    }

    /**
     * Elimina duplicados de los matches
     */
    protected function deduplicateMatches(array $matches, $excludeId = null): array
    {
        $seen = [];
        $unique = [];

        foreach ($matches as $match) {
            $key = $match['type'] . '-' . $match['id'];

            if (isset($seen[$key])) {
                continue;
            }

            if ($excludeId && $match['id'] == $excludeId) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $match;
        }

        return $unique;
    }

    /**
     * Crea un nuevo contacto unificado
     */
    protected function createUnified(array $contactA, array $contactB, int $vendorId): UnifiedContact
    {
        // Usar datos más completos
        $name = $contactA['full_name'] ?? $contactB['full_name'] ?? '';
        $email = $contactA['email'] ?? $contactB['email'] ?? null;
        $phone = $contactA['phone_number'] ?? $contactB['phone_number'] ?? null;

        return UnifiedContact::create([
            'vendors__id' => $vendorId,
            'uid' => uniqid('uc_'),
            'full_name' => $name,
            'email' => $email,
            'phone_number' => $phone,
            'source_channel' => 'manual'
        ]);
    }

    /**
     * Vincula un canal a un contacto unificado
     */
    protected function attachChannel(
        UnifiedContact $unified,
        array $contact,
        string $type
    ): void {

        // Verificar que no esté ya vinculado
        $existing = UnifiedContactChannel::where('unified_contacts__id', $unified->id)
            ->where('channel_type', $type)
            ->where('channel_contact_id', $contact['id'])
            ->first();

        if ($existing) {
            return;
        }

        UnifiedContactChannel::create([
            'unified_contacts__id' => $unified->id,
            'channel_type' => $type,
            'channel_contact_id' => $contact['id'],
            'channel_contact_uid' => $contact['uid'] ?? null,
            'channel_specific_id' => $contact['channel_id'] ?? null,
            'channel_username' => $contact['username'] ?? null,
            'is_primary' => false // Primer canal se marca como primary en createUnified
        ]);
    }

    /**
     * Busca contacto unificado existente
     */
    protected function findExistingUnified(array $contactA, array $contactB, int $vendorId): ?UnifiedContact
    {
        // Buscar por DNI
        if (!empty($contactA['dni'])) {
            $unified = UnifiedContact::where('vendors__id', $vendorId)
                ->where('dni', $contactA['dni'])
                ->first();

            if ($unified) {
                return $unified;
            }
        }

        if (!empty($contactB['dni'])) {
            $unified = UnifiedContact::where('vendors__id', $vendorId)
                ->where('dni', $contactB['dni'])
                ->first();

            if ($unified) {
                return $unified;
            }
        }

        return null;
    }
}
```

---

## 4. Vista Unificada de Chats

### 4.1. Nueva Ruta

```php
// routes/web.php

Route::prefix('vendor-console')->middleware(['auth', 'vendor'])->group(function () {
    // Vista unificada de mensajes
    Route::get('/messages/{channel?}/{contactUid?}', [UnifiedChatController::class, 'index'])
        ->name('vendor.chat.unified');

    // Data API para la vista unificada
    Route::get('/api/messages/contacts', [UnifiedChatController::class, 'getContacts'])
        ->name('vendor.api.messages.contacts');

    Route::get('/api/messages/conversation/{unifiedContactUid}', [UnifiedChatController::class, 'getConversation'])
        ->name('vendor.api.messages.conversation');
});
```

### 4.2. Vista Unificada

```blade
<!-- resources/views/vendor/chat/unified.blade.php -->

@extends('layouts.app', ['title' => __tr('Messages')])

@section('content')
<div class="container-fluid" id="lwUnifiedChatContainer">
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">{{ __tr('Messages') }}</h5>
                    <p class="text-muted mb-0 small">{{ __tr('All your conversations in one place') }}</p>
                </div>
                <div class="btn-group" role="group" id="channelFilters">
                    <button type="button" class="btn btn-outline-primary active"
                            data-channel="all">
                        <i class="fas fa-comments"></i>
                        {{ __tr('All') }}
                    </button>
                    <button type="button" class="btn btn-outline-success"
                            data-channel="whatsapp">
                        <i class="fab fa-whatsapp"></i>
                        WhatsApp
                        <span class="badge badge-success ml-1 channel-unread" data-channel="whatsapp">0</span>
                    </button>
                    <button type="button" class="btn btn-outline-warning"
                            data-channel="instagram">
                        <i class="fab fa-instagram"></i>
                        Instagram
                        <span class="badge badge-warning ml-1 channel-unread" data-channel="instagram">0</span>
                    </button>
                    <button type="button" class="btn btn-outline-primary"
                            data-channel="messenger">
                        <i class="fab fa-facebook-messenger"></i>
                        Messenger
                        <span class="badge badge-primary ml-1 channel-unread" data-channel="messenger">0</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="row g-0">
                <!-- Lista de Contactos -->
                <div class="col-md-4 col-lg-3 border-end">
                    <div class="p-3 border-bottom bg-light">
                        <!-- Filtros adicionales -->
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           id="unreadOnlyFilter">
                                    <label class="form-check-label small" for="unreadOnlyFilter">
                                        {{ __tr('Unread only') }}
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           id="assignedToMeFilter">
                                    <label class="form-check-label small" for="assignedToMeFilter">
                                        {{ __tr('Assigned to me') }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Buscador -->
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control"
                                   id="contactSearchInput"
                                   placeholder="{{ __tr('Search contacts...') }}">
                            <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                    </div>

                    <!-- Lista de contactos -->
                    <div class="contact-list" id="unifiedContactList" style="height: calc(100vh - 300px); overflow-y: auto;">
                        <!-- Contacts will be rendered here -->
                    </div>
                </div>

                <!-- Chat Window -->
                <div class="col-md-5 col-lg-6">
                    <div id="chatWindowContainer">
                        @if($unifiedContact)
                            @include('vendor.chat.partials.chat-window')
                        @else
                            <div class="h-100 d-flex align-items-center justify-content-center bg-light">
                                <div class="text-center text-muted">
                                    <i class="fas fa-comments fa-3x mb-3"></i>
                                    <p>{{ __tr('Select a conversation to start chatting') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Info del Contacto -->
                <div class="col-md-3 col-lg-3 border-start">
                    @if($unifiedContact)
                        @include('vendor.chat.partials.contact-info')
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Vinculación de Contactos -->
<div class="modal fade" id="linkContactsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __tr('Link Contacts') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="linkContactsForm">
                    <input type="hidden" id="linkContactAId">
                    <input type="hidden" id="linkContactAType">
                    <input type="hidden" id="linkContactBId">
                    <input type="hidden" id="linkContactBType">

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        {{ __tr('These contacts appear to be the same person. Do you want to link them?') }}
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <h6>{{ __tr('Contact A') }}</h6>
                            <dl>
                                <dt>{{ __tr('Name') }}</dt>
                                <dd id="linkContactAName"></dd>
                                <dt>{{ __tr('Channel') }}</dt>
                                <dd id="linkContactAChannel"></dd>
                            </dl>
                        </div>
                        <div class="col-6">
                            <h6>{{ __tr('Contact B') }}</h6>
                            <dl>
                                <dt>{{ __tr('Name') }}</dt>
                                <dd id="linkContactBName"></dd>
                                <dt>{{ __tr('Channel') }}</dt>
                                <dd id="linkContactBChannel"></dd>
                            </dl>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>{{ __tr('Linking reason') }}</label>
                        <select class="form-control" id="linkReason">
                            <option value="phone">{{ __tr('Same phone number') }}</option>
                            <option value="email">{{ __tr('Same email') }}</option>
                            <option value="dni">{{ __tr('Same DNI/tax ID') }}</option>
                            <option value="name">{{ __tr('Same name') }}</option>
                            <option value="manual">{{ __tr('Manual linking') }}</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    {{ __tr('Cancel') }}
                </button>
                <button type="button" class="btn btn-primary" id="confirmLinkBtn">
                    <i class="fas fa-link"></i>
                    {{ __tr('Link Contacts') }}
                </button>
            </div>
        </div>
    </div>
</div>
```

### 4.3. Render de Item de Contacto Unificado

```javascript
// JavaScript para renderizar contacto unificado

function renderUnifiedContact(contact) {
    const channels = contact.channels || [];
    const channelIcons = {
        whatsapp: '<i class="fab fa-whatsapp text-success"></i>',
        instagram: '<i class="fab fa-instagram text-warning"></i>',
        messenger: '<i class="fab fa-facebook-messenger text-primary"></i>'
    };

    // Iconos de canales donde tiene actividad
    const activeChannels = channels.map(ch => channelIcons[ch.channel_type] || '').join(' ');

    // Badge de unread total
    const totalUnread = channels.reduce((sum, ch) => sum + (ch.unread_count || 0), 0);
    const unreadBadge = totalUnread > 0
        ? `<span class="badge badge-danger rounded-pill">${totalUnread}</span>`
        : '';

    // Canal del último mensaje
    const lastChannel = contact.last_message?.channel
        ? (channelIcons[contact.last_message.channel] || '')
        : '';

    const html = `
<div class="contact-item p-3 border-bottom cursor-pointer"
     data-unified-contact-uid="${contact.uid}"
     onclick="loadUnifiedChat('${contact.uid}')">
    <div class="d-flex align-items-start">
        <div class="contact-avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
             style="width: 48px; height: 48px; font-size: 18px;">
            ${contact.name_initials || '?'}
        </div>
        <div class="ml-3 flex-grow-1">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="mb-0">${contact.full_name || 'Unknown'}</h6>
                <small class="text-muted">${contact.last_message?.time_ago || ''}</small>
            </div>
            <div class="d-flex align-items-center mt-1">
                <div class="mr-2">
                    ${activeChannels}
                </div>
                <span class="text-muted small truncated">
                    ${contact.last_message?.preview || ''}
                </span>
            </div>
            <div class="mt-1">
                ${lastChannel}
                ${unreadBadge}
            </div>
        </div>
    </div>
</div>`;

    return html;
}
```

---

## 5. Flujo de Vinculación Manual

```
Usuario abre un contacto
       │
       ▼
Vista muestra: "Este contacto tiene posibles coincidencias"
       │
       ├─ Juan Pérez (WhatsApp) - 95% match (mismo teléfono)
       ├─ Juan P. (Instagram) - 80% match (nombre similar)
       └─ Juan Pérez (Messenger) - 100% match (mismo email)
       │
       ▼
Usuario clic en "Vincular"
       │
       ▼
Modal de confirmación:
┌─────────────────────────────────────┐
│  ¿Vincular contactos?                │
│                                     │
│  Juan Pérez (WhatsApp)              │
│  +                                   │
│  Juan Pérez (Messenger)             │
│                                     │
│  Razón: Mismo email                 │
│                                     │
│  [Cancelar]  [Vincular]             │
└─────────────────────────────────────┘
       │
       ▼
Confirmado → Se crea unified_contact
       │
       ├─ whatsapp_contact_id → unified_contact
       └─ messenger_contact_id → unified_contact
       │
       ▼
Ahora en la lista unificada aparece:
┌─────────────────────────────────────┐
│  👤 Juan Pérez        📱💬         │
│  Último: hace 5 min - WhatsApp     │
└─────────────────────────────────────┘
```

---

## 6. Controlador Unificado

```php
// app/Http/Controllers/Vendor/UnifiedChatController.php

<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\ContactUnificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnifiedChatController extends Controller
{
    protected $unificationService;

    public function __construct(ContactUnificationService $unificationService)
    {
        $this->unificationService = $unificationService;
    }

    public function index(Request $request, $channel = null, $contactUid = null)
    {
        $vendorId = getVendorId();

        // Si se seleccionó un contacto
        $unifiedContact = null;
        $conversation = [];
        $suggestions = [];

        if ($contactUid) {
            $unifiedContact = UnifiedContact::where('vendors__id', $vendorId)
                ->where('uid', $contactUid)
                ->with(['channels', 'suggestions'])
                ->first();

            if ($unifiedContact) {
                $conversation = $this->getConversationData($unifiedContact);
                $suggestions = $this->getLinkSuggestions($unifiedContact);
            }
        }

        return view('vendor.chat.unified', compact(
            'unifiedContact',
            'conversation',
            'suggestions',
            'channel'
        ));
    }

    public function getContacts(Request $request)
    {
        $vendorId = getVendorId();
        $channel = $request->get('channel', 'all');
        $search = $request->get('search', '');
        $unreadOnly = $request->get('unread_only', false);
        $assignedToMe = $request->get('assigned_to_me', false);

        // Query principal
        $query = UnifiedContact::where('vendors__id', $vendorId)
            ->with(['channels' => function($q) use ($channel) {
                if ($channel !== 'all') {
                    $q->where('channel_type', $channel);
                }
            }]);

        // Aplicar filtros
        if ($search) {
            $query->where('full_name', 'LIKE', '%' . $search . '%');
        }

        // Obtener contactos
        $contacts = $query->paginate(50);

        // Para cada contacto, obtener último mensaje
        foreach ($contacts as $contact) {
            $contact->last_message = $this->getLastMessage($contact);
            $contact->unread_count = $this->getTotalUnread($contact);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'contacts' => $contacts,
                'unread_counts' => $this->getUnreadCountsByChannel($vendorId)
            ]
        ]);
    }

    public function linkContacts(Request $request)
    {
        $validated = $request->validate([
            'contact_a_id' => 'required|integer',
            'contact_a_type' => 'required|in:whatsapp,instagram,messenger',
            'contact_b_id' => 'required|integer',
            'contact_b_type' => 'required|in:whatsapp,instagram,messenger',
            'reason' => 'required|in:phone,email,dni,name,manual'
        ]);

        $vendorId = getVendorId();

        // Obtener datos de ambos contactos
        $contactA = $this->getContactData(
            $validated['contact_a_id'],
            $validated['contact_a_type']
        );

        $contactB = $this->getContactData(
            $validated['contact_b_id'],
            $validated['contact_b_type']
        );

        // Vincular
        $unified = $this->unificationService->linkContacts(
            $contactA,
            $validated['contact_a_type'],
            $contactB,
            $validated['contact_b_type'],
            $vendorId
        );

        return response()->json([
            'success' => true,
            'message' => __tr('Contacts linked successfully'),
            'data' => [
                'unified_contact_uid' => $unified->uid
            ]
        ]);
    }

    protected function getLastMessage(UnifiedContact $contact): ?array
    {
        // Buscar último mensaje entre todos los canales
        // ...
    }

    protected function getTotalUnread(UnifiedContact $contact): int
    {
        // Sumar unread de todos los canales
        // ...
    }

    protected function getUnreadCountsByChannel(int $vendorId): array
    {
        // Retornar array con unread por canal
        // ['whatsapp' => 5, 'instagram' => 2, 'messenger' => 0]
        // ...
    }

    protected function getConversationData(UnifiedContact $contact): array
    {
        // Obtener todas las conversaciones de todos los canales
        // ordenadas por fecha
        // ...
    }

    protected function getLinkSuggestions(UnifiedContact $contact): array
    {
        // Buscar posibles coincidencias para vincular
        // ...
    }

    protected function getContactData(int $id, string $type): array
    {
        // Retornar datos del contacto según el tipo
        // ...
    }
}
```

---

## 7. Resumen de Cambios

| Archivo | Acción |
|---------|--------|
| **Base de datos** | Crear tablas `unified_contacts`, `unified_contact_channels`, `contact_link_suggestions` |
| **ContactUnificationService.php** | CREAR - Servicio de unificación |
| **UnifiedChatController.php** | CREAR - Controlador de chats unificados |
| **unified.blade.php** | CREAR - Vista unificada |
| **routes/web.php** | AGREGAR - Rutas de vista unificada |

---

**Fin del Plan**
