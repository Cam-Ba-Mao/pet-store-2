<?php
namespace BmContent\Plugins\BMForms\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class EntriesTableHook
{   
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function manage_columns($columns) {
        return [
            'checkbox'   => '<input type="checkbox" name="checkall">',
            'entry_data' => 'Dữ liệu',
            'ip_address' => 'Địa chỉ IP',
            'user_agent' => 'Người dùng',
            'created_at' => 'Ngày gửi',
            'action'     => 'Tác vụ'
        ];
    }

    public static function manage_sortable_columns($columns) {
        $columns['created_at'] = 'created_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        return [
            'delete' => 'Xóa',
        ];
    }

    public static function manage_custom_column($column, $entry_id, $entry)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $entry->id . '">';
                break;

            case 'entry_data':
                if (!empty($entry->data) && is_array($entry->data)) {
                    echo '<ul>';
                    foreach ($entry->data as $key => $field) {
                        $type  = $field['type']  ?? 'text';
                        $label = $field['label'] ?? $key;
                        $value = $field['value'] ?? '';

                        echo '<li><strong>' . e($label) . ':</strong> ';

                        if ($type === 'signature' && $value) {
                            echo '<br><img src="' . e($value) . '" style="max-width:150px;border:1px solid #ddd;margin-top:5px;">';
                        } elseif (in_array($type, ['file', 'upload-file', 'file-upload']) && $value) {
                            if (is_array($value)) {
                                echo '<ul>';
                                foreach ($value as $file) {
                                    echo '<li><a href="' . e($file) . '" target="_blank">' . e(basename($file)) . '</a></li>';
                                }
                                echo '</ul>';
                            } else {
                                echo '<a href="' . e($value) . '" target="_blank">' . e(basename($value)) . '</a>';
                            }
                        } elseif (is_array($value)) {
                            echo e(implode(', ', $value));
                        } else {
                            echo e($value);
                        }

                        echo '</li>';
                    }
                    echo '</ul>';
                }
                break;

            case 'ip_address':
                echo e($entry->ip_address ?? '-');
                break;

            case 'user_agent':
                if (empty($entry->user_agent)) {
                    echo '<small class="text-muted">Không xác định</small>';
                    break;
                }

                // 1. Nếu là BOT / Script
                if (function_exists('is_bot') && is_bot($entry->user_agent)) {
                    $agent = get_agent($entry->user_agent);
                    $botName = $agent ? ($agent->robot() ?: 'Bot / Script') : 'Bot / Script';
                    
                    echo '<span class="bm-badge bg-red" tooltip="' . e($entry->user_agent) . '" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 5px;">';
                    echo '<i class="fa-solid fa-robot"></i> ' . e($botName);
                    echo '</span>';
                    break;
                }

                // 2. Nếu là Người dùng thật
                $browser = function_exists('get_browser_full') ? get_browser_full($entry->user_agent) : 'Browser';
                $osDevice = function_exists('get_os_device_full') ? get_os_device_full($entry->user_agent) : 'Device';

                echo '<div tooltip="' . e($entry->user_agent) . '" style="white-space: nowrap; display: inline-block;">';
                echo '<strong><i class="fa-solid fa-globe"></i> ' . e($browser) . '</strong><br>';
                echo '<small style="color: #666;"><i class="fa-solid fa-laptop"></i> ' . e($osDevice) . '</small>';
                echo '</div>';
                break;

            case 'created_at':
                echo e($entry->created_at);
                break;
            
            case 'action':
                $linkEdit = admin_url(TAXONOMY, 'entries/edit/' . $entry->id);

                echo '<div class="row_action">';
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit bg-blue" href="' . $linkEdit . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $entry->id . ')) {
                                    document.getElementById(\'delete-form-' . $entry->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }

    public static function post_index_row_actions($actions, $entry_id, $entry)
    {            
        $editUrl   = admin_url(TAXONOMY, 'entries/edit/' . $entry->id);
        $deleteUrl = admin_url(TAXONOMY, 'entries/delete/' . $entry->id);
        
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
            if (do_delete(' . $entry->id . ')) {
                document.getElementById(\'delete-form-' . $entry->id . '\').submit();
            }">Xóa</a></li>';
        
        return $actions;
    }
}