{{-- resources/views/admin/plugins/index.blade.php --}}
@extends('admin::layouts.admin_layout')
@section('title', 'Plugins')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Plugins</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY) }}" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            {{ admin_table_list($data) }}
        </form>
    </div>
    <div class="bm-modal modal-plugin" id="modalPluginDetail">
        <div class="bm-modal-dialog">
            <div class="bm-modal-content">
                <div class="bm-modal-head">
                    <div class="modal-plugin__banner">
                        <img src="https://connect.advancedcustomfields.com/assets/banner-772x250.jpg" alt="">
                    </div>
                    <div class="modal-plugin__title">
                        <h3>{{ __('plugins::plugins.Tên Plugin') }}</h3>
                    </div>
                    <button class="bm-modal-close" type="button" aria-label="Close">
                        <div class="bm-modal-close__icon"></div>
                    </button>
                </div>
                <div class="bm-modal-body">
                    <div class="bm-form-tabs" data-tabs>
                        <!-- Tab Header -->
                        <div class="bm-tabs-wrapper">
                            <ul class="bm-tabs">
                                <li class="bm-tab active" data-tab-target="#desc-tab">{{ __('plugins::plugins.Mô tả') }}</li>
                                <li class="bm-tab" data-tab-target="#setting-tab">{{ __('plugins::plugins.Cài đặt') }}</li>
                                <li class="bm-tab" data-tab-target="#change-log-tab">{{ __('plugins::plugins.Nhật ký thay đổi') }}</li>
                            </ul>
                        </div>
                        <!-- Tab Body -->
                        <div class="bm-tab-content">
                            <!-- TAB 1: Mô tả -->
                            <div id="desc-tab" data-tab-content class="show">
                                <p>Mô tả plugin giới thiệu plugin</p>
                            </div>
                            <!-- TAB 2: Cài đặt -->
                            <div id="setting-tab" data-tab-content>
                                <p>Từ trang quản trị WordPress của bạn</p>
                                <ul>
                                    <li>Cài đặt và kích hoạt Advanced Custom Fields từ trang Plugins của bạn.</li>
                                    <li>Nhấp vào mục menu mới "ACF" và tạo nhóm trường tùy chỉnh đầu tiên của bạn, hoặc đăng ký loại bài đăng hoặc phân loại tùy chỉnh.</li>
                                </ul>
                            </div>
                            <!-- TAB 3: Nhật ký thay đổi -->
                            <div id="change-log-tab" data-tab-content>
                                <h4>1.0.0</h4>
                                <p>Ngày phát hành: 2 tháng 6 năm 2026</p>
                                <ul>
                                    <li>Cập nhập lại giao diện và fix bug</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="modal-plugin__detail">
                        <div class="plugin-meta">
                            <p>
                                <strong>{{ __('plugins::plugins.Phiên bản') }}: </strong>
                                1.0.0
                            </p>
                            <p>
                                <strong>{{ __('admin::global.Tác giả') }}: </strong>
                                Bá Mão
                            </p>
                            <p>
                                <strong>{{ __('plugins::plugins.Yêu cầu phiên bản PHP') }}: </strong>
                                7.4 hoặc hơn
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<style>
    @keyframes bm-spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .icon-spin {
        animation: bm-spin 1s linear infinite;
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('btn-btn-upgrade-plugin')) {
            e.preventDefault();
            
            const btn = e.target;
            const slug = btn.dataset.slug;
            const packageUrl = btn.dataset.package;
            const noticeBox = document.getElementById(`notice-${slug}`);
            const icon = noticeBox ? noticeBox.querySelector('.update-icon') : null;

            const originalText = btn.innerText;
            btn.innerText = 'Đang cập nhật...';
            btn.style.pointerEvents = 'none';

            // Thêm hiệu ứng xoay icon
            if (icon) {
                icon.classList.add('icon-spin');
            }

            const formData = new FormData();
            formData.append('action', 'upgrade_plugin');
            formData.append('_token', bm_vars.csrf_token);
            formData.append('slug', slug);
            formData.append('package_url', packageUrl);
            formData.append('taxonomy', bm_vars.taxonomy);

            // Tạo hàm delay (đơn vị: ms)
            const delay = ms => new Promise(resolve => setTimeout(resolve, ms));

            // Gọi AJAX song song với Delay (tối thiểu 1 giây = 1000ms)
            Promise.all([
                fetch(bm_vars.ajax_url, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(res => res.json()),
                delay(1000) // Bạn muốn delay bao lâu thì sửa số ms ở đây (ví dụ: 2000 = 2 giây)
            ])
            .then(([data]) => {
                if (data.success) {
                    noticeBox.style.background = '#e7f4e4';
                    noticeBox.style.borderColor = '#46b450';
                    noticeBox.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#46b450" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <strong>${data.message}</strong>
                    `;
                } else {
                    alert(data.message || 'Cập nhật thất bại');
                    btn.innerText = originalText;
                    btn.style.pointerEvents = 'auto';
                    if (icon) icon.classList.remove('icon-spin');
                }
            })
            .catch(err => {
                alert('Có lỗi xảy ra trong quá trình cập nhật.');
                btn.innerText = originalText;
                btn.style.pointerEvents = 'auto';
                if (icon) icon.classList.remove('icon-spin');
            });
        }
    });
});
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.open-plugin-details-modal').forEach(btn => {
        btn.addEventListener('click', function(e){
            e.preventDefault();
            const url = this.href;
            console.log(url);
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    const modalBody = document.querySelector('#modalPluginDetail .bm-modal-content');

                    // Ghi đè HTML mới vào modal
                    modalBody.innerHTML = data.html;

                    // Gọi hàm của bạn và truyền modalBody vào làm phạm vi khởi tạo!
                    if (window.BMLib && typeof window.BMLib.tab === 'function') {
                        window.BMLib.tab(modalBody); 
                    }

                    BMLib.modal('modalPluginDetail', { show: true, animation: 'fade', position: 'center', backdrop: false });
            });
        });
    });
});
</script>
@endsection
