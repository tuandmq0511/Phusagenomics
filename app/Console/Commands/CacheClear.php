<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Helpers\CacheHelper;

class CacheClear extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:cache-clear {--all : Clear all application cache}
                                            {--homepage : Clear homepage cache}
                                            {--menu : Clear menu cache}
                                            {--category : Clear category cache}
                                            {--system : Clear system config cache}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear application cache selectively';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('all')) {
            $this->info('Clearing all application cache...');
            CacheHelper::clearAllCache();
            $this->info('✓ All cache cleared!');
            return 0;
        }

        if ($this->option('homepage')) {
            $this->info('Clearing homepage cache...');
            CacheHelper::clearHomepageCache();
            $this->info('✓ Homepage cache cleared!');
        }

        if ($this->option('menu')) {
            $this->info('Clearing menu cache...');
            CacheHelper::clearMenuCache();
            $this->info('✓ Menu cache cleared!');
        }

        if ($this->option('category')) {
            $this->info('Clearing category cache...');
            CacheHelper::clearCategoryCache();
            $this->info('✓ Category cache cleared!');
        }

        if ($this->option('system')) {
            $this->info('Clearing system config cache...');
            CacheHelper::clearSystemCache();
            $this->info('✓ System config cache cleared!');
        }

        if (!$this->option('all') && !$this->option('homepage') && !$this->option('menu') 
            && !$this->option('category') && !$this->option('system')) {
            $this->info('No cache option specified. Use --all or specific options.');
            $this->info('Examples:');
            $this->info('  php artisan app:cache-clear --all');
            $this->info('  php artisan app:cache-clear --homepage');
            $this->info('  php artisan app:cache-clear --menu --category');
        }

        return 0;
    }
}










