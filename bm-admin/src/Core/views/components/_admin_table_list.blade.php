@php
    \BmAdmin\Core\Services\MetaLockService::preload(TAXONOMY, $data);

    // Xác định text domain (VD: 'admin', 'post', 'bm-backup'...)
    // Mặc định nếu không truyền thì sẽ lấy tên PAGENOW (module hiện tại) hoặc fallback về 'admin'
    $domain = $options['text_domain'] ?? (defined('PAGENOW') ? PAGENOW : 'admin');

    // Mặc định tiêu đề cột
    $columns = [
        'checkbox' => '<input type="checkbox" name="checkall">',
        'title' => __('admin::global.Tiêu đề'),
        'date' => __('admin::global.Thời gian'),
        'action' => __('admin::global.Hành động'),
    ];
    $columns = apply_filters('manage_'.SCREEN_ID.'_posts_columns', $columns);
    
    $sortable_columns = [
        'title' => 'title',
        'date' => 'date',
    ];
    $sortable_columns = apply_filters('manage_'.SCREEN_ID.'_sortable_columns', $sortable_columns);
    $order = request()->get('order', 'asc');

    $bulk_actions = [];
    $bulk_actions = apply_filters('bulk_actions_'.SCREEN_ID, $bulk_actions);

    $rowActionColumn = apply_filters('manage_'.SCREEN_ID.'_posts_row_actions_column', 'title');

    // Xử lý thông báo "no items" thông minh cho cả Core, Plugin và Options truyền vào
    if (isset($options['no_items_text'])) {
        $noItemsText = $options['no_items_text'];
    } elseif (\Illuminate\Support\Facades\Lang::has("{$domain}::default.no_items")) {
        // Nếu Plugin/Module có file lang (ví dụ: my-plugin::default.no_items)
        $noItemsText = __("{$domain}::default.no_items");
    } elseif (\Illuminate\Support\Facades\Lang::has("admin::{$domain}.no_items")) {
        // Nếu nằm trong Core Admin (ví dụ: admin::post.no_items)
        $noItemsText = __("admin::{$domain}.no_items");
    } else {
        // Fallback chung của hệ thống
        $noItemsText = __('admin::global.no_items');
    }
@endphp

<div class="tablenav top">
    <div class="btn-group">
        <div class="actions bulkactions">
            <select class="bm-form-control" id="doaction" name="doaction">
                <option value="" disabled selected>{{ __('admin::global.Hành động hàng loạt') }}</option>
                @foreach($bulk_actions as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input class="bm-btn" type="submit" value="{{ __('admin::global.Áp dụng') }}">
        </div>
        @php do_action('restrict_manage_' . TAXONOMY, 'top'); @endphp
    </div>
    <div class="tablenav-pages">
        <div>{{ method_exists($data, 'total') ? $data->total() : $data->count() }} {{ __('admin::global.mục') }}</div>
        {{ $data->onEachSide(0)->links('admin::components.pagination') }}
    </div>
</div>

<div class="bm-table-responsive">
    <table class="bm-table-list">
        <thead>
            <tr>
                @foreach ($columns as $column_name => $column_value)
                    @php
                        if(isset($sortable_columns[$column_name])) {
                            $sort_key = $sortable_columns[$column_name];
                            $column_value = sort_column($sort_key, $column_value, $order);
                        }
                    @endphp
                    {!! str_wrap($column_value, [
                        'el' => 'th',
                        'scope' => 'col',
                        'id' => $column_name,
                        'class' => sprintf('column-%s', $column_name),
                    ]) !!}
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if(!isset($data) || $data->count() == 0)
            <tr>
                <td colspan="{{ count($columns) }}" class="no-items">
                    {{ $noItemsText }}
                </td>
            </tr>
            @else
                @foreach($data as $row)
                    @php
                        $row_classes = apply_filters('manage_'.SCREEN_ID.'_row_classes', ['row-item'], $row);
                    @endphp
                    <tr id="row_{{ $row->id }}" class="{{ implode(' ', array_filter($row_classes)) }}">

                        @foreach ($columns as $column_name => $column_value)
                        <td class="column-{{ $column_name }}">            
                            @php
                                if(!empty($options)) {
                                    do_action('manage_'.SCREEN_ID.'_posts_custom_column', $column_name, $row->id, $row, $options);
                                } else {
                                    do_action('manage_'.SCREEN_ID.'_posts_custom_column', $column_name, $row->id, $row);
                                }

                                if($rowActionColumn == $column_name) {
                                    $actions = !empty($options)
                                        ? apply_filters(SCREEN_ID.'_row_actions', [], $row->id, $row, $options)
                                        : apply_filters(SCREEN_ID.'_row_actions', [], $row->id, $row);

                                    if($actions && is_array($actions)) {
                                        echo '<div class="row-actions"><ul>';
                                        foreach($actions as $key => $value) {
                                            echo $value;
                                        }
                                        echo '</ul></div>';
                                    }
                                }
                            @endphp
                        </td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            <tr>
                @foreach ($columns as $column_name => $column_value)
                    @php
                        if(isset($sortable_columns[$column_name])) {
                            $sort_key = $sortable_columns[$column_name];
                            $column_value = sort_column($sort_key, $column_value, $order);
                        }
                    @endphp
                    {!! str_wrap($column_value, [
                        'el' => 'td',
                        'scope' => 'col',
                        'id' => $column_name,
                        'class' => sprintf('column-%s', $column_name),
                    ]) !!}
                @endforeach
            </tr>
        </tfoot>
    </table>
</div>

<div class="tablenav bottom">
    <div class="btn-group">
        <div class="actions bulkactions">
            <select class="bm-form-control" id="doaction2" name="doaction2">
                <option value="" disabled selected>{{ __('admin::global.Hành động hàng loạt') }}</option>
                @foreach($bulk_actions as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input class="bm-btn" type="submit" value="{{ __('admin::global.Áp dụng') }}">
        </div>
        @php do_action('restrict_manage_' . TAXONOMY, 'bottom'); @endphp
    </div>
    <div class="tablenav-pages">
        <div>{{ method_exists($data, 'total') ? $data->total() : $data->count() }} {{ __('admin::global.mục') }}</div>
        {{ $data->onEachSide(0)->links('admin::components.pagination') }}
    </div>
</div>