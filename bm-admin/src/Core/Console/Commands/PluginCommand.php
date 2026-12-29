<?php
namespace BmAdmin\Core\Console\Commands;

use BmAdmin\Core\Services\RecoveryMode;
use Illuminate\Console\Command;

/** Dùng khi plugin lỗi làm không vào được trang quản trị. Lệnh bm:plugin không nạp plugin nào, nên luôn chạy được */
class PluginCommand extends Command
{
    protected $signature = 'bm:plugin {task=list : list, off hoặc recovery} {slug?}';

    protected $description = 'Xem plugin (list), tắt plugin lỗi (off <tên thư mục>), hoặc tạo liên kết khôi phục (recovery)';

    public function handle()
    {
        $plugins = get_active_plugins();
        $slug = (string) $this->argument('slug');

        switch ($this->argument('task')) {
            case 'list':
                $this->table(['Plugin', 'Trạng thái', 'Lỗi gần nhất'], array_map(fn ($name) => [
                    $name, !empty($plugins[$name]) ? 'Đang bật' : 'Tắt', RecoveryMode::errors()[$name]['message'] ?? '',
                ], array_map('basename', glob(plugin_path() . '/*', GLOB_ONLYDIR))));
                return Command::SUCCESS;

            case 'off':
                if (empty($plugins[$slug])) {
                    $this->error("Plugin {$slug} không có hoặc đang tắt sẵn.");
                    return Command::FAILURE;
                }
                $plugins[$slug] = false;
                update_option('active_plugins', $plugins, 'yes');
                RecoveryMode::forget($slug);
                $this->info("Đã tắt plugin {$slug}.");
                return Command::SUCCESS;

            case 'recovery':
                $this->line(RecoveryMode::link());
                return Command::SUCCESS;
        }

        $this->error('Chỉ có list, off và recovery.');

        return Command::FAILURE;
    }
}
