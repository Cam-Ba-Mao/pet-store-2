<?php
namespace BmAdmin\Core\Console\Commands;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReplaceDomainSerialized extends Command
{
    protected $signature = 'db:replace-serialized {old} {new}';
    protected $description = 'Replace domain inside serialized fields';

    public function handle()
    {
        $old = $this->argument('old');
        $new = $this->argument('new');

        $rows = DB::table('bm_fields')->get();

        foreach ($rows as $row) {
            $data = @unserialize($row->field_data);

            if ($data === false && $row->field_data !== 'b:0;') {
                $this->warn("⚠️ object_id={$row->object_id} không phải serialized hợp lệ");
                continue;
            }

            // Đệ quy thay domain
            $newData = $this->replaceRecursive($data, $old, $new);

            // Serialize lại
            $serialized = serialize($newData);

            DB::table('bm_fields')
                ->where('field_id', $row->field_id)
                ->update([
                    'field_data' => $serialized,
                    'updated_at' => now(),
                ]);

            $this->info("✔ Updated field_id={$row->field_id}");
        }

        $this->info("✅ Done replace serialized data!");
    }

    protected function replaceRecursive($data, $old, $new)
    {
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $data[$k] = $this->replaceRecursive($v, $old, $new);
            }
        } elseif (is_string($data)) {
            $data = str_replace($old, $new, $data);
        }
        return $data;
    }
}
// php artisan db:replace-serialized http://127.0.0.1:8000 https://petstore.bmdev.vn
