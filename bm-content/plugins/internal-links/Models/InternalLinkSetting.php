<?php

namespace BmContent\Plugins\InternalLinks\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;

use BmAdmin\Modules\User\Models\BmUser;

class InternalLinkSetting extends Model
{
    public $timestamps = false;

    protected $table = 'bm_internal_link_setting'; 

    protected $primaryKey = 'id';

    protected $fillable = [
        'whitelist',
        'blacklist',
        'posttypes',
        'exclude_tags',
        'post_max_links',
        'bold_links',
        'exclude_links',
        'disable_admin_tracking',
    ];

    protected $casts = [
        'bold_links' => 'boolean',
        'exclude_links' => 'boolean',
        'disable_admin_tracking' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (! $model->user_id) {
                $user = bm_get_current_user();
                $model->user_id = $user->id ?? 0;
            }
            $model->created_at = now();
            $model->updated_at = now();
        });

        static::updating(function ($model) {
            $user = bm_get_current_user();
            if ($user) {
                $model->user_id = $user->id;
            }

            $model->updated_at = now();
        });
    }

    public function author()
    {
        return $this->belongsTo(BmUser::class, 'user_id');
    }

    public function createTable()
    {
        $instance = new self();

        if (! bm_has_table($instance->table)) {
            Schema::create($instance->table, function (Blueprint $table) {
                
                // 🆔 Primary key
                $table->id();
                
                // 🧾 Basic info
                $table->text('whitelist')->nullable();
                $table->text('blacklist')->nullable();
                $table->text('posttypes')->nullable();
                $table->text('exclude_tags')->nullable();
                
                // 🔍 Matching behavior
                $table->boolean('bold_links')->default(false);
                $table->boolean('exclude_links')->default(false);
                $table->boolean('disable_admin_tracking')->default(false);
                
                // ⚙️ Link settings
                $table->integer('post_max_links')->default(1);

                // ⏱ UNIX timestamps
                $table->timestamps();

                // 👤 User reference
                $table->index('post_max_links');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->index('user_id');
            });
            bm_forget_table_cache($instance->table);
        }
    }
}
