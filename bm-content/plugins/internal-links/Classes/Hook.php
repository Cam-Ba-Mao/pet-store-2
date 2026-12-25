<?php

namespace BmContent\Plugins\InternalLinks\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Hook
{   
    public static function init()
    {
        add_filter('bulk_actions_'.SCREEN_ID, [__CLASS__, 'bulk_actions']);
        add_filter(SCREEN_ID.'_row_actions', [__CLASS__, 'post_row_actions'], 10, 2);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [__CLASS__, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [__CLASS__, 'manage_sortable_columns']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [__CLASS__, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [__CLASS__, 'manage_row_actions_column']);
    }
    
    public static function manage_columns($columns)
    {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'title' => 'Tiêu đề',
                'keywords' => 'Các từ khóa',
                'url' => 'URL',
                'clicked' => 'Lượt nhấp',
                'status' => 'Trạng thái',
                'created_at' => 'Thời gian',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns)
    {
        $columns['created_at'] = 'created_at';
        return $columns;
    }

    public static function bulk_actions($actions)
    {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $id, $data)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $id . '">';
            break;

            case 'title':
                $editUrl = admin_url(TAXONOMY, 'edit', $id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo  e($data->$column ?? '');
                echo '</a>';
            break;

            case 'keywords':
                echo nl2br($data->$column);
            break;
            
            case 'url':
            case 'clicked':
                echo e($data->$column);
            break;

            case 'created_at':
                $time = strtotime($data->$column);
                $date = date('d/m/Y', $time);
                
                if ($data->status) {
                    echo sprintf('Đã xuất bản<br><abbr>%s</abbr>', $date);
                }
                else {
                    $date = date('d/m/Y', $time);
                    $datetime = date('h:i', $time);
                    echo sprintf('Lần sửa gần nhất<br><abbr>%s lúc %s</abbr>', $date, $datetime);
                }
            break;

            case 'status':
                echo '<label class="switch">
                    <input type="checkbox"
                        name="status[' . $id . ']"
                        value="1"
                        onchange="do_check(' . $id . '); do_submit(\'' . ($data->status ? 'inactive' : 'active') . '\')"
                        ' . ($data->status ? 'checked="checked"' : '') . '>
                    <span class="slider round"></span>
                </label>';
            break;
            
            case 'action':
                $linkEdit = admin_url(TAXONOMY, 'edit', $id);

                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit bg-blue" href="' . $linkEdit . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ"  onclick="do_check(' . $id . '); return do_submit(\'delete\');">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';
                echo '</div>';
            break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'title';
        return $column;
    }

    public static function post_row_actions($actions, $id)
    {            
        $editUrl = admin_url(TAXONOMY, 'edit', $id);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $id);
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="do_check('.$id.'); return do_submit(\'delete\');">Xóa</a></li>';
        
        return $actions;
    }
}
