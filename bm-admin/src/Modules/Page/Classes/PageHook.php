<?php
namespace BmAdmin\Modules\Page\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\View;

class PageHook {
    public static function init() {
        if(TAXONOMY == 'page') {
            self::initFields();
        }
    }

    public static function initFields() {
        $fields_right = ['attributes'];

        $folderUpload = get_folder_upload(TAXONOMY);

        foreach($fields_right as $field) {
            add_action(SCREEN_ID . '_metabox_right', function($object = null, $allPages = []) use ($field, $folderUpload) {
                if (empty($object) || !is_object($object)) {
                    $object = new \stdClass();
                    $object->title = '';
                    $object->slug = '';
                    $object->content = '';
                    $object->excerpt = '';
                    $object->user_id = session('user_id') ?? 0;
                    $object->status = 'draft';
                    $object->post_password = '';
                    $object->parent_id = null;
                    $object->template = 'default';
                    $object->menu_order = 0;
                }

                // Đảm bảo gọi đúng namespace 'page::metabox.attributes'
                if (View::exists("page::metabox.$field")) {
                    $users = \BmAdmin\Core\Services\PostPolicy::authors(TAXONOMY, $object->user_id ?? null);
                    $templates = function_exists('bm_get_available_templates') ? bm_get_available_templates() : [];

                    echo View::make("page::metabox.$field", [
                        'object'       => $object,
                        'page'         => $object,
                        'users'        => $users,
                        'allPages'     => $allPages,
                        'templates'    => $templates,
                        'folderUpload' => $folderUpload,
                    ])->render();
                }
            }, 9, 2);
        } 
    }
}