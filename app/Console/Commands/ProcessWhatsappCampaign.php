<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\WhatsAppServiceService;

class ProcessWhatsappCampaign extends Command
{
    protected $signature = 'whatsapp:campaign:process';
    protected $description = 'Process WhatsApp campaign messages from scheduler';

    public function handle(): int
    {
        emptyFlashCache(); // Clear flash cache before processing
        // Call the service method
        app()->make(WhatsAppServiceService::class)->processCampaignSchedule();
        return self::SUCCESS;
    }
}
