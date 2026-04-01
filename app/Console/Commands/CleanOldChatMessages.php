<?php

namespace App\Console\Commands;

use App\Services\ChatService;
use Illuminate\Console\Command;

class CleanOldChatMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chat:clean {--days=180 : Number of days to keep messages}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean old chat messages older than specified days';

    /**
     * Execute the console command.
     */
    public function handle(ChatService $chatService)
    {
        $days = $this->option('days');
        
        $this->info("Cleaning chat messages older than {$days} days...");
        
        $deletedCount = $chatService->cleanOldMessages();
        
        $this->info("Successfully deleted {$deletedCount} old chat messages.");
        
        return Command::SUCCESS;
    }
}
