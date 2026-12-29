<?php
namespace BmAdmin\Core\Console\Commands;

use BmAdmin\Core\Services\DatabaseUpgrade;
use Illuminate\Console\Command;

class UpgradeDatabaseCommand extends Command
{
    protected $signature = 'bm:upgrade-db';

    protected $description = 'Nâng cấp cấu trúc database lên phiên bản BmAdmin hiện tại';

    public function handle()
    {
        DatabaseUpgrade::run();
        $this->info('Đã nâng cấp database lên phiên bản ' . DatabaseUpgrade::VERSION . '.');

        return Command::SUCCESS;
    }
}
