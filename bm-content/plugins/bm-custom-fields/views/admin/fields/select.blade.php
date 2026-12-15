@php
    $selectedValues = (array) $value; 
    $optionsData = [];
    $postType = $field['post_type'] ?? 'custom';

     // Xác định bảng ánh xạ từ hàm get_taxonomy_map của bạn
    $taxonomyMap = function_exists('get_taxonomy_map') ? get_taxonomy_map() : [];
    $targetTable = $taxonomyMap[$postType] ?? null;

    if ($postType === 'product_category' && function_exists('get_category_tree_options')) {
        // Nếu là danh mục sản phẩm -> Gọi đệ quy dạng cây mã cũ
        $optionsData = get_category_tree_options();
    } elseif ($targetTable && bm_has_table($targetTable)) {
        // 1. Lấy danh sách gốc (Chưa lọc ngôn ngữ)
        $items = \Illuminate\Support\Facades\DB::table($targetTable)
                    ->select('id', 'title')
                    ->orderBy('title', 'asc')
                    ->get()
                    ->toArray(); // Chuyển về array để filter dễ xử lý

        // 2. 🌟 SỬ DỤNG FILTER: Chạy qua filter để lọc theo ngôn ngữ nếu có Polylang
        // Truyền thêm $postType và ID của page hiện tại (nếu cần lấy ngữ cảnh ngôn ngữ)
        $pageID = request()->segments()[3] ?? 0; 
        $items = apply_filters('acf_field_select_options', $items, $postType, PAGE_ID);
                    
        foreach ($items as $item) {
            $optionsData[] = [
                'id' => $item->id,
                'title' => $item->title
            ];
        }
    }
@endphp
<div class="bm-form-field">
    <label class="bm-field-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
    <select id="{{ $inputId }}" name="{{ $inputName }}[]" class="bm-form-control" data-multiple="1" data-placeholder="Chọn dữ liệu..." multiple>
        @foreach ($optionsData as $option)
            <option value="{{ $option['id'] }}" {{ in_array($option['id'], $selectedValues) ? 'selected' : '' }}>
                {{ $option['title'] }}
            </option>
        @endforeach
    </select>
</div>