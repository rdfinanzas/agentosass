<?php

namespace App\Jobs;

use App\Models\BotReply;
use App\Models\Contact;
use App\Models\WhatsAppMessageLog;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Process Bot Replies Job
 *
 * Este job se ejecuta cuando el AI Agent falla y necesita
 * usar el sistema tradicional de BotReply como fallback.
 *
 * Basado en la lógica de Source3 (WhatsAppServiceEngine.php:2644-2730)
 */
class ProcessBotRepliesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Número máximo de intentos
     */
    public $tries = 2;

    /**
     * Timeout en segundos
     */
    public $timeout = 60;

    /**
     * @var int
     */
    protected int $vendorId;

    /**
     * @var string
     */
    protected string $contactUid;

    /**
     * @var string
     */
    protected string $userMessage;

    /**
     * Create a new job instance.
     */
    public function __construct(int $vendorId, string $contactUid, string $userMessage)
    {
        $this->vendorId = $vendorId;
        $this->contactUid = $contactUid;
        $this->userMessage = $userMessage;
    }

    /**
     * Execute the job.
     */
    public function handle(WhatsAppService $whatsAppService): void
    {
        Log::info('ProcessBotRepliesJob: Starting', [
            'vendor_id' => $this->vendorId,
            'contact_uid' => $this->contactUid,
            'message' => Str::limit($this->userMessage, 50),
        ]);

        try {
            // 1. Obtener el contacto
            $contact = Contact::where('vendors__id', $this->vendorId)
                ->where('_uid', $this->contactUid)
                ->first();

            if (!$contact) {
                Log::warning('ProcessBotRepliesJob: Contact not found', [
                    'vendor_id' => $this->vendorId,
                    'contact_uid' => $this->contactUid,
                ]);
                return;
            }

            // 2. Normalizar el mensaje del usuario (lowercase, trim)
            $messageBody = strtolower(trim($this->userMessage));

            // 3. Buscar BotReply que coincida (basado en Source3:2698-2715)
            $botReply = $this->findMatchingBotReply($this->vendorId, $messageBody);

            if (!$botReply) {
                Log::info('ProcessBotRepliesJob: No matching bot reply found', [
                    'vendor_id' => $this->vendorId,
                    'message' => $messageBody,
                ]);
                return;
            }

            Log::info('ProcessBotRepliesJob: Bot reply matched', [
                'bot_id' => $botReply->_id,
                'bot_name' => $botReply->name,
            ]);

            // 4. Procesar la respuesta del bot
            $this->processBotReply($contact, $botReply);

        } catch (\Exception $e) {
            Log::error('ProcessBotRepliesJob: Error processing bot reply', [
                'vendor_id' => $this->vendorId,
                'contact_uid' => $this->contactUid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Buscar un BotReply que coincida con el mensaje
     * Basado en Source3 (WhatsAppServiceEngine.php:2698-2715)
     */
    protected function findMatchingBotReply(int $vendorId, string $messageBody): ?BotReply
    {
        // Obtener todos los bots activos del vendor
        $botReplies = BotReply::where('vendors__id', $vendorId)
            ->where('status', 1)
            ->whereNull('bot_flows__id') // Solo bots simples, no flows
            ->get();

        foreach ($botReplies as $botReply) {
            // Obtener los triggers (palabras clave)
            $replyTriggers = strtolower($botReply->reply_trigger ?? '');

            if (empty($replyTriggers)) {
                continue;
            }

            // Crear array de triggers separados por coma
            $triggers = array_filter(explode(',', $replyTriggers));

            foreach ($triggers as $trigger) {
                $trigger = trim($trigger);

                if (empty($trigger)) {
                    continue;
                }

                // Verificar si el mensaje contiene el trigger
                // Source3 usa: if (str_contains($messageBody, $replyTrigger))
                if (str_contains($messageBody, $trigger)) {
                    return $botReply;
                }
            }
        }

        return null;
    }

    /**
     * Procesar la respuesta del bot
     * Basado en Source3 (WhatsAppServiceEngine.php:2720-2730)
     */
    protected function processBotReply(Contact $contact, BotReply $botReply): void
    {
        // Obtener el mensaje de respuesta
        $replyMessage = $botReply->reply_text ?? '';

        if (empty($replyMessage)) {
            Log::warning('ProcessBotRepliesJob: Empty reply message', [
                'bot_id' => $botReply->_id,
            ]);
            return;
        }

        // Reemplazar variables dinámicas si existen
        $replyMessage = $this->replaceDynamicFields($replyMessage, $contact);

        // Crear registro de mensaje OUTGOING
        WhatsAppMessageLog::create([
            'vendors__id' => $this->vendorId,
            'contacts__id' => $contact->_id,
            'message' => $replyMessage,
            'is_incoming_message' => 0,
            'status' => 'sent',
            'message_type' => 'text',
            '_uid' => Str::uuid(),
        ]);

        // Enviar el mensaje por WhatsApp
        $whatsAppService = app(WhatsAppService::class);
        $whatsAppService->sendTextMessage(
            $contact->wa_id,
            $replyMessage,
            $this->vendorId
        );

        Log::info('ProcessBotRepliesJob: Message sent successfully', [
            'contact_id' => $contact->_id,
            'bot_id' => $botReply->_id,
        ]);
    }

    /**
     * Reemplazar campos dinámicos en el mensaje
     * Basado en Source3 (preDataForBots)
     */
    protected function replaceDynamicFields(string $message, Contact $contact): string
    {
        $replacements = [
            '{first_name}' => $contact->first_name ?? '',
            '{last_name}' => $contact->last_name ?? '',
            '{full_name}' => trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? '')),
            '{phone_number}' => $contact->wa_id ?? '',
            '{email}' => $contact->email ?? '',
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $message
        );
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Exception $e): void
    {
        Log::error('ProcessBotRepliesJob: Job failed', [
            'vendor_id' => $this->vendorId,
            'contact_uid' => $this->contactUid,
            'error' => $e->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
