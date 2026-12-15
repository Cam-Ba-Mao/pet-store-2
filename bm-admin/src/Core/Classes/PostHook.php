<?php 
namespace BmAdmin\Core\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use BmAdmin\Core\Services\BmAuth;

class PostHook {
    public static function init() {            
        self::initFields();
    }

    public static function initFields() {
        $fields_left = ['title', 'slug', 'content', 'excerpt'];
        $fields_right = ['thumbnail'];

        // Lấy folder upload dựa theo TAXONOMY hoặc PAGENOW hiện tại
        $folderUpload = get_folder_upload(TAXONOMY);

        if (defined('SCREEN_ID')) {
            foreach($fields_left as $field) {
                add_action(SCREEN_ID . '_metabox_left', function($object) use ($field, $folderUpload) {
                    if (empty($object) || !is_object($object)) {
                        $object = new \stdClass();
                        $object->title = '';
                        $object->slug = '';
                        $object->content = '';
                        $object->excerpt = '';
                    }

                    if (View::exists("admin::components.$field")) {
                        echo View::make("admin::components.$field", [
                            'object'       => $object,
                            'folderUpload' => $folderUpload, // 👈 Truyền thiếu biến này
                        ])->render();
                    }
                });
            } 

            foreach($fields_right as $field) {
                add_action(SCREEN_ID . '_metabox_right', function($object) use ($field, $folderUpload) {
                    if (empty($object) || !is_object($object)) {
                        $object = new \stdClass();
                        $object->title = '';
                        $object->slug = '';
                        $object->content = '';
                        $object->excerpt = '';
                    }

                    // Xóa dòng dd($object) nếu không còn dùng để debug nữa
                    // dd($object);

                    if (View::exists("admin::components.$field")) {
                        echo View::make("admin::components.$field", [
                            'object'       => $object,
                            'folderUpload' => $folderUpload, // 👈 Truyền thiếu biến này
                        ])->render();
                    }
                });
            } 
        }
    }
}