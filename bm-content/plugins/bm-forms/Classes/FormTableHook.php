<?php
namespace BmContent\Plugins\BMForms\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class FormTableHook
{   
    public static function init() {
        // add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 2),
            [
                'shortcode' => 'Shortcode',
                'fields' => 'Fields',
                'created_at' => 'Ngày tạo',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['created_at'] = 'created_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        echo '<div class="actions bulkfilters">';

            echo '<select class="bm-form-control" name="new_role" id="new_role" label="Đổi thành…">';
            echo '<option value="0">Đổi thành…</option>';
            echo '<option value="administrator">Quản lý</option>';
            echo '<option value="editor">Biên tập viên</option>';
            echo '<option value="author">Tác giả</option>';
            echo '<option value="contributor">Cộng tác viên</option>';
            echo '<option value="subscriber">Thành viên đăng ký</option>';
            echo '</select>';

            echo '<input class="bm-btn" type="submit" value="Thay đổi">';
        echo '</div>';
    }

    public static function manage_custom_column($column, $form_id, $form)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $form->id . '">';
                break;

            case 'title':
                $editUrl = admin_url(TAXONOMY, 'edit', $form->id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo  e($form->title ?? '');
                echo '</a>';
                break;

            case 'shortcode':
                echo e($form->shortcode);
                break;

            case 'fields':
                if(is_array($form->fields)) {
                    echo '<ul>';
                    if (!empty($form->fields)) {
                        foreach ($form->fields as $field) {
                            $label = $field['label'] ?? ($field['name'] ?? 'Unnamed');
                            echo '<li>' . htmlspecialchars($label) . '</li>';
                        }
                    }
                    echo '</ul>';
                }
                break;

            case 'created_at':
                echo e($form->created_at);
                break;
            
            case 'action':
                $linkEdit = admin_url(TAXONOMY, 'edit', $form->id);

                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit bg-blue" 
                            href="' . $linkEdit . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $form->id . ')) {
                                    document.getElementById(\'delete-form-' . $form->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        // $column = 'old_url';
        return $column;
    }

    public static function post_index_row_actions($actions, $form_id, $form)
    {            
        $editUrl = admin_url(TAXONOMY, 'edit', $form->id);
        $viewUrl = admin_url(TAXONOMY, 'entries', $form->id);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $form->id);
        
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
            if (do_delete(' . $form->id . ')) {
                document.getElementById(\'delete-form-' . $form->id . '\').submit();
            }">Xóa</a></li>';

        $actions['view'] = '<li><a class="row-action row-action-view" href="' . $viewUrl . '" target="_blank">Xem Entries</a></li>';
        
        return $actions;
    }
}
