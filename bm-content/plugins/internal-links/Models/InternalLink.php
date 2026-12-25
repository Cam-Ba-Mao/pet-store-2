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

class InternalLink extends Model
{
    public $timestamps = true;

    protected $table = 'bm_internal_link'; 
    
    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'url',
        'keywords',
        'link_title',
        'target',
        'follow',
        'notitle',
        'partly_match',
        'case_sensitive',
    ];

    protected $casts = [
        'follow' => 'boolean',
        'notitle' => 'boolean',
        'partly_match' => 'boolean',
        'case_sensitive' => 'boolean',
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
                $table->string('title');
                $table->string('url')->nullable();
                $table->text('keywords')->nullable();

                // 🔍 Matching behavior
                $table->boolean('case_sensitive')->default(false);
                $table->boolean('partly_match')->default(false);
                
                // ⚙️ Link settings
                $table->integer('priority')->default(0);
                $table->integer('num_of_links')->default(1);
                $table->string('link_title')->nullable();
                $table->boolean('notitle')->default(false);
                $table->boolean('follow')->default(true);
                $table->string('target')->nullable();
                
                // 📊 Tracking & status
                $table->integer('clicked')->default(0);
                $table->boolean('status')->default(true);
                $table->integer('menu_order')->default(0);

                // ⏱ UNIX timestamps
                $table->timestamps();

                // 👤 User reference
                $table->unsignedBigInteger('user_id')->nullable();
                $table->index('user_id');
            });
            bm_forget_table_cache($instance->table);
        }
    }
}
