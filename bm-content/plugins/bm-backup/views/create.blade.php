@extends('admin::layouts.admin_layout')
@section('title', 'Tạo bản sao lưu mới')

@section('content')
    <div class="bm-admin-title"> 
        <h1><i class="fa-solid fa-plus-circle"></i> Tạo bản sao lưu mới</h1>
        <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'index') }}">Quay lại danh sách</a>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <form id="formCreateBackup" action="{{ admin_url(TAXONOMY, 'async-store') }}" method="POST">
            @csrf
            <div style="background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd; max-width: 600px;">
                <h3 style="margin-bottom: 15px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-database"></i> Tùy chọn sao lưu
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label">Chọn thành phần muốn sao lưu ngay:</label>
                        <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 8px;">
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_db" value="1" checked>
                                Cơ sở dữ liệu (Database SQL)
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_themes" value="1" checked>
                                Giao diện (Themes - <code>bm-content/themes</code>)
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_uploads" value="1" checked>
                                Thư mục Media / Uploads
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_files" value="1">
                                Mã nguồn chính (Core / App / Plugins)
                            </label>
                            <label style="font-weight: normal; cursor: pointer; font-weight: bold; color: #d9534f;">
                                <input type="checkbox" name="backup_full" value="1">
                                Toàn bộ hệ thống (Full Source Code & Database)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="bm-submit-container" style="margin-top: 20px;">
                    <button type="submit" class="bm-btn-submit">
                        <i class="fa-solid fa-play"></i> Bắt đầu sao lưu
                    </button>
                </div>
            </div>
        </form>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const fullCheckbox = document.querySelector('input[name="backup_full"]');
        const childCheckboxes = document.querySelectorAll('input[name^="backup_"]:not([name="backup_full"])');

        if (!fullCheckbox) return;

        // Chỉ thực thi khi người dùng bấm thay đổi checkbox Full
        fullCheckbox.addEventListener('change', function () {
            const isFull = this.checked;
            childCheckboxes.forEach(cb => {
                cb.checked = isFull;
            });
        });

        // Bấm Tạo Sao Lưu
        document.querySelector('#formCreateBackup').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('{{ admin_url(TAXONOMY, "async-store") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Lưu task_id vào localStorage để theo dõi liên trang
                    localStorage.setItem('bm_active_backup_task', data.task_id);
                    // Chuyển về trang danh sách ngay lập tức
                    window.location.href = '{{ admin_url(TAXONOMY, "index") }}';
                }
            });
        });
    });
    </script>
@endsection