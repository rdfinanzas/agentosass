<?php

namespace App\Services;

use App\Models\UnifiedContact;
use App\Models\UnifiedContactChannel;
use App\Models\ContactLinkSuggestion;
use App\Models\WhatsAppContact;
use App\Models\InstagramContact;
use App\Models\MessengerContact;
use Illuminate\Support\Str;

class ContactUnificationService
{
    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/[^0-9]/', '', $phone);
    }

    protected function getNameParts(string $name): array
    {
        return array_filter(explode(' ', trim($name)));
    }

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

    protected function createUnified(array $contactA, array $contactB, int $vendorId): UnifiedContact
    {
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

    protected function attachChannel(
        UnifiedContact $unified,
        array $contact,
        string $type
    ): void {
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
            'is_primary' => false,
        ]);
    }

    protected function findExistingUnified(array $contactA, array $contactB, int $vendorId): ?UnifiedContact
    {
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

    protected function findByPhone(string $phone, int $vendorId): array
    {
        $normalizedPhone = $this->normalizePhone($phone);
        $matches = [];

        $waContacts = WhatsAppContact::where('vendors__id', $vendorId)
            ->where('phone_number', 'LIKE', '%' . $normalizedPhone . '%')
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

        return $this->deduplicateMatches($matches);
    }

    protected function findByEmail(string $email, int $vendorId): array
    {
        $matches = [];
        $emailLower = strtolower($email);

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

        return $this->deduplicateMatches($matches);
    }

    protected function findByDni(string $dni, int $vendorId): array
    {
        $matches = [];

        $unified = UnifiedContact::where('vendors__id', $vendorId)
            ->where('dni', $dni)
            ->first();

        if ($unified) {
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

        return $this->deduplicateMatches($matches);
    }

    protected function findByNameSimilarity(string $name, int $vendorId): array
    {
        $matches = [];
        $nameParts = $this->getNameParts($name);

        if (count($nameParts) < 2) {
            return $matches;
        }

        $firstName = $nameParts[0];
        $lastName = $nameParts[count($nameParts) - 1];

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

        return $this->deduplicateMatches($matches);
    }

    public function linkContacts(
        array $contactA,
        string $typeA,
        array $contactB,
        string $typeB,
        int $vendorId
    ): UnifiedContact {
        $unifiedContact = $this->findExistingUnified($contactA, $contactB, $vendorId);

        if (!$unifiedContact) {
            $unifiedContact = $this->createUnified($contactA, $contactB, $vendorId);
        }

        $this->attachChannel($unifiedContact, $contactA, $typeA);
        $this->attachChannel($unifiedContact, $contactB, $typeB);

        return $unifiedContact;
    }

    public function findPotentialMatches(
        array $contact,
        string $contactType,
        int $vendorId
    ): array {
        $matches = [];

        if (!empty($contact['phone_number'])) {
            $phoneMatches = $this->findByPhone($contact['phone_number'], $vendorId);
            $matches = array_merge($matches, $phoneMatches);
        }

        if (!empty($contact['email'])) {
            $emailMatches = $this->findByEmail($contact['email'], $vendorId);
            $matches = array_merge($matches, $emailMatches);
        }

        if (!empty($contact['dni'])) {
            $dniMatches = $this->findByDni($contact['dni'], $vendorId);
            $matches = array_merge($matches, $dniMatches);
        }

        if (!empty($contact['full_name'])) {
            $nameMatches = $this->findByNameSimilarity($contact['full_name'], $vendorId);
            $matches = array_merge($matches, $nameMatches);
        }

        $matches = $this->deduplicateMatches($matches, $contact['id'] ?? null);

        return $matches;
    }

    public function createLinkSuggestion(
        int $contactAId,
        string $typeA,
        int $contactBId,
        string $typeB,
        string $reason,
        float $score,
        int $vendorId
    ): ContactLinkSuggestion {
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
}
