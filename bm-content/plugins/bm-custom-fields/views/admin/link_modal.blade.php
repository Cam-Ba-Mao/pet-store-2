{{-- Hộp thoại chọn liên kết, dùng chung cho mọi trường Link trong trang --}}
<div class="bm-modal acf-link" id="acf-link-modal" data-search="{{ admin_url('bm-custom-fields/links') }}">
    <div class="bm-modal-dialog">
        <div class="bm-modal-content modal-scrollable">
            <div class="bm-modal-head">
                <h3>Thêm/sửa đường dẫn</h3>
                <button type="button" class="bm-modal-close" aria-label="Đóng"><div class="bm-modal-close__icon"></div></button>
            </div>
            <div class="bm-modal-body">
                <p>Nhập địa chỉ đích</p>
                <label class="acf-link__row"><span>URL</span><input type="text" class="bm-form-control" data-link="url"></label>
                <label class="acf-link__row"><span>Văn bản liên kết</span><input type="text" class="bm-form-control" data-link="title"></label>
                <label class="acf-link__check"><input type="checkbox" data-link="target"> Mở liên kết trong 1 thẻ mới</label>
                <p>Hoặc liên kết đến nội dung đã tồn tại</p>
                <label class="acf-link__row is-search"><span>Tìm kiếm</span><input type="search" class="bm-form-control" data-link="search" autocomplete="off"></label>
                <div class="acf-link__results">
                    <div class="acf-link__notice">Thiếu từ khóa tìm kiếm. Hiển thị các nội dung mới nhất.</div>
                    <ul></ul>
                    <div class="acf-link__status"></div>
                </div>
            </div>
            <div class="bm-modal-footer">
                <button type="button" class="bm-btn" data-link-action="cancel">Hủy</button>
                <button type="button" class="bm-btn-submit" data-link-action="save">Thêm liên kết</button>
            </div>
        </div>
    </div>
</div>
