{{-- Bảng danh sách trường, dùng chung cho nhóm trường và trường con của bộ lặp --}}
<div class="acf-fields">
    <div class="acf-fields__head acf-grid">
        <span>#</span>
        <span></span>
        <span>Nhãn</span>
        <span>Tên</span>
        <span>Loại</span>
    </div>
    <ul class="bm-accordion acf-fields__list" data-sub="{{ $isSub ? 1 : 0 }}">
        @foreach (array_values($list) as $i => $item)
            @include('bm-custom-fields::admin.builder._field', ['path' => "$path.$i", 'field' => $item, 'isSub' => $isSub])
        @endforeach
    </ul>
    <p class="acf-fields__empty">Chưa có trường nào. Bấm <strong>Thêm trường</strong> để tạo trường đầu tiên.</p>
    <div class="acf-fields__foot">
        <button type="button" class="acf-btn" data-action="add"><i class="fa-solid fa-plus"></i> Thêm trường</button>
    </div>
</div>
