<?php
namespace BmAdmin\Core\Console\Commands;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReplaceDomainCommand extends Command
{
    protected $signature = 'db:replace-domain {oldDomain} {newDomain}';
    protected $description = 'Replace all occurrences of old domain with new domain in database';

    public function handle()
    {
        $old = $this->argument('oldDomain');
        $new = $this->argument('newDomain');

        $this->info("🔍 Bắt đầu replace domain: {$old} → {$new}");

        $tables = DB::select('SHOW TABLES');
        $dbName = DB::getDatabaseName();
        $keyName = "Tables_in_" . $dbName;

        foreach ($tables as $table) {
            $tableName = $table->$keyName;
            $columns = Schema::getColumnListing($tableName);

            foreach ($columns as $column) {
                // chỉ xử lý các cột text/varchar/longtext
                $type = DB::getSchemaBuilder()->getColumnType($tableName, $column);
                if (!in_array($type, ['string', 'text'])) {
                    continue;
                }

                $affected = DB::table($tableName)
                    ->where($column, 'like', '%' . $old . '%')
                    ->update([
                        $column => DB::raw("REPLACE($column, '$old', '$new')")
                    ]);

                if ($affected > 0) {
                    $this->info("✔ $tableName.$column : $affected dòng đã cập nhật");
                }
            }
        }

        $this->info("✅ Hoàn tất replace domain!");
    }
}
// php artisan db:replace-domain http://127.0.0.1:8000 https://petstore.bmdev.vn
