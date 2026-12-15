@php
    $label = match(PAGENOW) {
        'post' => 'Bài viết',
        'product' => 'Sản phẩm',
        'page' => 'Trang',
        default => 'Không xác định',
    };
@endphp

<div id="lock-module-config"
     data-is-locked="{{ $isLocked ? 'true' : 'false' }}"
     data-module-id="{{ $module_id }}"
     data-module-type="{{ PAGENOW }}"
     data-current-user-id="{{ session('user_id') }}"
     data-label="{{ $label }}"
     data-cancel-url="{{ admin_url(TAXONOMY, 'index') }}">
</div>

<div class="bm-modal modal-post-lock" id="modalPostLock">
    <div class="bm-modal-dialog">
        <div class="bm-modal-content">
            <div class="bm-modal-body">
                <h3>{{ $label }} đang được chỉnh sửa</h3>
                <p>{{ $label }} này hiện đang được chỉnh sửa bởi <strong>{{ $lockingUser->display_name ?? 'người khác' }}</strong>.</p>
                <p>Bạn có muốn <strong>chiếm quyền chỉnh sửa</strong> không? Điều này sẽ ngắt phiên chỉnh sửa của người kia.</p>
                <div class="modal-actions">
                    <a href="{{ admin_url(TAXONOMY, 'index') }}" class="btn btn-cancel" id="btn-cancel">Quay lại</a>
                    <button type="button" id="btn-take-over" class="btn btn-confirm">Chiếm quyền chỉnh sửa</button>
                </div>
            </div>
        </div>
    </div>
</div>
