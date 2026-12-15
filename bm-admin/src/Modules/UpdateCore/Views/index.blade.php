@extends('admin::layouts.admin_layout')
@section('title', 'Cập nhật hệ thống')

@section('content')
<style>
@keyframes bm-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
.icon-spin {
    animation: bm-spin 1s linear infinite;
}
.core-changelog-list {
    margin: 12px 0 16px 0;
    padding: 0;
    list-style: none;
}
.core-changelog-list li {
    position: relative;
    padding-left: 18px;
    margin-bottom: 6px;
    font-size: 13px;
    line-height: 1.5;
    color: #444;
}
.core-changelog-list li::before {
    content: "";
    position: absolute;
    left: 4px;
    top: 8px;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background-color: #d63638;
}
</style>

<div class="bm-admin-title"> 
    <h1>Cập nhật Core hệ thống</h1>
</div>

<div class="bm-admin-content">
    <section class="metabox">
        <div class="metabox__header">
            <h3>Phiên bản hiện tại: {{ $currentVersion }}</h3>
        </div>
        <div class="metabox__inside" style="padding: 20px;">
            @if(!empty($updateData['has_update']))
                {{-- TRƯỜNG HỢP CÓ PHIÊN BẢN MỚI --}}
                <div class="plugin-update-notice" id="core-notice-box" style="background: #fff8e5; border-left: 4px solid #ffb900; padding: 15px; display: flex; gap: 12px;">
                    <svg class="update-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#d63638" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                        <path d="M21.5 2v6h-6M2.5 22v-6h6"></path>
                        <path d="M2 11.5a10 10 0 0 1 18.8-4.3L21.5 8M2.5 16l1.2 1.2A10 10 0 0 0 22 12.5"></path>
                    </svg>
                    <div>
                        <div>
                            Đã có phiên bản Core mới <strong>{{ $updateData['version'] }}</strong> 
                            @if(!empty($updateData['release_date']))
                                <span style="color: #666; font-size: 13px;">(Ngày phát hành: {{ $updateData['release_date'] }})</span>
                            @endif
                        </div>
                        
                        @if(!empty($updateData['changelog']))
                            <ul class="core-changelog-list">
                                @foreach($updateData['changelog'] as $log)
                                    <li>{{ $log }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <button type="button" 
                                id="btn-update-core"
                                data-package="{{ $updateData['package_url'] }}" 
                                class="bm-btn-submit">
                            Cập nhật Core lên {{ $updateData['version'] }} ngay
                        </button>
                    </div>
                </div>
            @else
                {{-- TRƯỜNG HỢP ĐÃ Ở PHIÊN BẢN MỚI NHẤT --}}
                <div style="background: #e7f4e4; border-left: 4px solid #46b450; padding: 15px; display: flex; align-items: center; gap: 12px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#46b450" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <div>
                        <strong>Hệ thống của bạn đang ở phiên bản mới nhất (v{{ $currentVersion }}).</strong>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btn-update-core');
    if (!btn) return;

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        
        // if (!confirm('Bạn có chắc chắn muốn ghi đè toàn bộ thư mục bm-admin không?')) {
        //     return;
        // }

        const noticeBox = document.getElementById('core-notice-box');
        const icon = noticeBox ? noticeBox.querySelector('.update-icon') : null;
        const packageUrl = btn.dataset.package;

        const originalText = btn.innerText;
        btn.innerText = 'Đang cập nhật Core...';
        btn.style.pointerEvents = 'none';

        if (icon) {
            icon.classList.add('icon-spin');
        }

        const formData = new FormData();
        formData.append('action', 'update_core');
        formData.append('_token', bm_vars.csrf_token);
        formData.append('package_url', packageUrl);
        formData.append('taxonomy', bm_vars.taxonomy);

        const delay = ms => new Promise(resolve => setTimeout(resolve, ms));

        Promise.all([
            fetch(bm_vars.ajax_url, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(res => res.json()),
            delay(1500)
        ])
        .then(([data]) => {
            if (data.success) {
                noticeBox.style.background = '#e7f4e4';
                noticeBox.style.borderColor = '#46b450';
                noticeBox.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#46b450" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <div>
                        <strong>${data.message}</strong>
                        <p style="margin-top: 5px;">Hệ thống sẽ tự động làm mới sau 2 giây...</p>
                    </div>
                `;
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                alert(data.message || 'Cập nhật thất bại');
                btn.innerText = originalText;
                btn.style.pointerEvents = 'auto';
                if (icon) icon.classList.remove('icon-spin');
            }
        })
        .catch(err => {
            alert('Có lỗi xảy ra trong quá trình cập nhật Core.');
            btn.innerText = originalText;
            btn.style.pointerEvents = 'auto';
            if (icon) icon.classList.remove('icon-spin');
        });
    });
});
</script>
@endsection