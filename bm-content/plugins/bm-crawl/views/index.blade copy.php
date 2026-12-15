@extends('admin::layouts.admin_layout')
@section('title', 'Hệ thống Crawl Data')
@section('content')
<div class="bm-admin-title">
    <h1>Plugin Thu thập & Import Dữ liệu Tự động</h1>
</div>
<div class="bm-admin-content">
    <div class="bm-row" style="display: flex; gap: 20px;"> 
        <div class="bm-column" style="flex: 1; background: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">Bảng điều khiển Tiến trình</h3>
            
            <div style="margin-bottom: 20px; padding: 15px; background: #f7f9fa; border-left: 4px solid #007bff; border-radius: 0 4px 4px 0;">
                <label for="target_url" style="display: block; font-weight: bold; margin-bottom: 8px; color: #333;">Nhập Domain Target URL:</label>
                <input type="url" id="target_url" value="https://jonathanmpham.com" placeholder="Ví dụ: https://tenmien.com" style="width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 14px;">
                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">Hệ thống sẽ tự động nối chuỗi với các file dạng <code>/category-sitemap.xml</code>, <code>/post-sitemap.xml</code>...</p>
            </div>

            <div class="bm-field-container" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <div>
                    <button class="bm-btn-crawl" data-type="category" style="background: #28a745; color: #fff; padding: 10px 15px; border: none; cursor: pointer; border-radius: 3px; font-weight: bold; transition: opacity 0.2s;">
                        Crawl Danh mục (Categories)
                    </button>
                </div>

                <div>
                    <button class="bm-btn-crawl" data-type="post" style="background: #007bff; color: #fff; padding: 10px 15px; border: none; cursor: pointer; border-radius: 3px; font-weight: bold; transition: opacity 0.2s;">
                        Crawl Bài viết (Posts)
                    </button>
                </div>

                <div>
                    <button class="bm-btn-crawl" data-type="page" style="background: #17a2b8; color: #fff; padding: 10px 15px; border: none; cursor: pointer; border-radius: 3px; font-weight: bold; transition: opacity 0.2s;">
                        Crawl Trang tĩnh (Pages)
                    </button>
                </div>
            </div>

            <div id="crawl-status" style="margin-top: 20px; padding: 15px; border: 1px dashed #ccc; display: none; background: #fffde7; border-radius: 4px; line-height: 1.5;">
                Đang chuẩn bị tiến trình...
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusBox = document.getElementById('crawl-status');
    const urlInput = document.getElementById('target_url');
    const crawlButtons = document.querySelectorAll('.bm-btn-crawl');

    crawlButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            // 1. Lấy và chuẩn hóa URL nhập vào
            let targetUrl = urlInput.value.trim();
            if (!targetUrl) {
                alert('Vui lòng nhập đầy đủ Target URL trước khi chạy!');
                return;
            }
            // Loại bỏ dấu gạch chéo cuối cùng nếu người dùng nhập thừa (ví dụ: domain.com/ -> domain.com)
            if (targetUrl.endsWith('/')) {
                targetUrl = targetUrl.slice(0, -1);
            }

            const type = this.getAttribute('data-type');
            
            // 2. Disable tất cả các nút để tránh bấm trùng lặp khi đang chạy
            crawlButtons.forEach(btn => {
                btn.disabled = true;
                btn.style.opacity = '0.5';
                btn.style.cursor = 'not-allowed';
            });

            // 3. Hiển thị thông báo bắt đầu
            statusBox.style.display = 'block';
            statusBox.style.backgroundColor = '#fffde7';
            statusBox.style.borderColor = '#f57f17';
            statusBox.innerHTML = `🔄 Hệ thống đang kết nối tới <strong>${targetUrl}/${type}-sitemap.xml</strong> và import dữ liệu, vui lòng không tắt trình duyệt...`;

            // 4. Khởi tạo dữ liệu gửi đi (FormData) mang theo Target URL động
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('type', type);
            formData.append('target_url', targetUrl); // Đẩy URL lên Controller xử lý luôn

            // 5. Gửi Request bằng Fetch API
            fetch("{{ route('crawl.execute') }}", {
                method: "POST",
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Mã phản hồi hệ thống không hợp lệ (HTTP Error).');
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    statusBox.style.backgroundColor = '#e8f5e9';
                    statusBox.style.borderColor = '#2e7d32';
                    statusBox.innerHTML = `✅ <strong>Thành công:</strong> ${data.message}`;
                } else {
                    statusBox.style.backgroundColor = '#ffebee';
                    statusBox.style.borderColor = '#c62828';
                    statusBox.innerHTML = `❌ <strong>Thất bại:</strong> ${data.message}`;
                }
            })
            .catch(error => {
                statusBox.style.backgroundColor = '#ffebee';
                statusBox.style.borderColor = '#c62828';
                statusBox.innerHTML = `❌ <strong>Lỗi:</strong> Đã xảy ra lỗi kết nối HTTP hoặc timeout trong quá trình bóc tách.`;
                console.error(error);
            })
            .finally(() => {
                // 6. Khôi phục lại trạng thái các nút bấm sau khi hoàn thành
                crawlButtons.forEach(btn => {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                });
            });
        });
    });
});
</script>
@endsection