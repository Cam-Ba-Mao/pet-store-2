<?php
namespace BmContent\Plugins\BMForms\Console\Commands;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Console\Command;
use Carbon\Carbon;

//php artisan bmforms:cleanup-tmp
class CleanupTmpUploads extends Command
{
    protected $signature = 'bmforms:cleanup-tmp';
    protected $description = 'Cleanup tmp upload files for BMForms';

    public function handle()
    {
        $rootPath = app()->environment('local')
            ? public_path()
            : base_path('../public_html');

        $tmpRoot = $rootPath . '/uploads/bmforms/tmp';

        if (!is_dir($tmpRoot)) {
            $this->warn('Tmp folder not found.');
            return;
        }

        $expireMinutes = 1;
        $now = now();

        foreach (glob($tmpRoot . '/*') as $dir) {
            if (!is_dir($dir)) continue;

            $this->line('----');
            $this->line('DIR: ' . $dir);

            $latestTime = 0;

            foreach (glob($dir . '/*') as $file) {
                if (!is_file($file)) continue;

                $mtime = filemtime($file);
                $this->line('FILE: ' . basename($file));
                $this->line('  mtime: ' . date('Y-m-d H:i:s', $mtime));

                $latestTime = max($latestTime, $mtime);
            }

            if ($latestTime === 0) {
                $latestTime = filemtime($dir);
                $this->line('EMPTY DIR mtime: ' . date('Y-m-d H:i:s', $latestTime));
            }

            $diffMinutes = floor((time() - $latestTime) / 60);

            $this->line('DIFF MINUTES: ' . $diffMinutes);

            if ($diffMinutes >= $expireMinutes) {
                foreach (glob($dir . '/*') as $file) {
                    @unlink($file);
                }

                @rmdir($dir);

                $this->info('Deleted: ' . basename($dir));
            }
        }

        $this->info('BMForms tmp cleanup done.');
    }
}