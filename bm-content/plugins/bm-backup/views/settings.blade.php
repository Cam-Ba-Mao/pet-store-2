@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Sao lưu')

@section('content')
    <div class="bm-admin-title"> 
        <h1><i class="fa-solid fa-gear"></i> Cấu hình Sao lưu (Backup Settings)</h1>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <form action="{{ admin_url(TAXONOMY, 'settings') }}" method="POST">
            @csrf
            <div style="background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd; max-width: 800px;">
                
                {{-- Nhóm 1: Lưu trữ & Giới hạn --}}
                <h3 style="margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-hard-drive"></i> Lưu trữ & Giới hạn
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="keep_last">Số lượng bản sao lưu giữ lại tối đa:</label>
                        <input type="number" name="keep_last" class="bm-form-control" id="keep_last" value="{{ $settings['keep_last'] ?? get_option('bm_backup_keep_last', 20) }}" min="1" max="100" required>
                        <p class="bm-description">Khi số lượng bản sao lưu vượt quá con số này, các bản sao lưu cũ nhất sẽ tự động bị xóa.</p>
                    </div>
                </div>

                {{-- Nhóm 2: Nội dung Sao lưu --}}
                <h3 style="margin-top: 24px; margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-sliders"></i> Nội dung Sao lưu
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label">Thành phần bao gồm trong bản sao lưu:</label>
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 6px;">
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_db" value="1" {{ ($settings['backup_db'] ?? get_option('bm_backup_include_db', 1)) ? 'checked' : '' }}>
                                Sao lưu Cơ sở dữ liệu (Database SQL)
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_themes" value="1" {{ ($settings['backup_themes'] ?? get_option('bm_backup_include_themes', 1)) ? 'checked' : '' }}>
                                Sao lưu Giao diện (Themes - <code>bm-content/themes</code>)
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_uploads" value="1" {{ ($settings['backup_uploads'] ?? get_option('bm_backup_include_uploads', 1)) ? 'checked' : '' }}>
                                Sao lưu Thư mục Media / Uploads
                            </label>
                            <label style="font-weight: normal; cursor: pointer;">
                                <input type="checkbox" name="backup_files" value="1" {{ ($settings['backup_files'] ?? get_option('bm_backup_include_files', 1)) ? 'checked' : '' }}>
                                Sao lưu Mã nguồn chính (Core / App / Plugins)
                            </label>
                            <label style="font-weight: normal; cursor: pointer; font-weight: bold; color: #d9534f;">
                                <input type="checkbox" name="backup_full" value="1" {{ ($settings['backup_full'] ?? get_option('bm_backup_include_full', 0)) ? 'checked' : '' }}>
                                Sao lưu Toàn bộ hệ thống (Full Source Code & Database)
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Nhóm 3: Lịch chạy tự động --}}
                <h3 style="margin-top: 24px; margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-calendar-days"></i> Lịch chạy tự động (Cron Job)
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="schedule">Tần suất sao lưu tự động:</label>
                        @php $schedule = $settings['schedule'] ?? 'disabled'; @endphp
                        <select name="schedule" class="bm-form-control" id="schedule">
                            <option value="disabled" {{ $schedule === 'disabled' ? 'selected' : '' }}>Tắt sao lưu tự động</option>
                            <option value="hourly" {{ $schedule === 'hourly' ? 'selected' : '' }}>Mỗi giờ một lần</option>
                            <option value="daily" {{ $schedule === 'daily' ? 'selected' : '' }}>Hàng ngày (Daily)</option>
                            <option value="weekly" {{ $schedule === 'weekly' ? 'selected' : '' }}>Hàng tuần (Weekly)</option>
                            <option value="monthly" {{ $schedule === 'monthly' ? 'selected' : '' }}>Hàng tháng (Monthly)</option>
                        </select>
                        <p class="bm-description">Tự động khởi chạy tiến trình sao lưu nền theo chu kỳ đã chọn.</p>
                    </div>
                </div>

                {{-- Nhóm 4: Đồng bộ đám mây --}}
                <h3 style="margin-top: 24px; margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-cloud"></i> Đồng bộ Đám mây (Cloud Storage)
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="cloud_driver">Dịch vụ lưu trữ:</label>
                        @php $cloudDriver = $settings['cloud_driver'] ?? get_option('bm_backup_cloud_driver', 'none'); @endphp
                        <select name="cloud_driver" class="bm-form-control" id="cloud_driver">
                            <option value="none" {{ $cloudDriver === 'none' ? 'selected' : '' }}>Không sử dụng</option>
                            <option value="google_drive" {{ $cloudDriver === 'google_drive' ? 'selected' : '' }}>Google Drive</option>
                            <option value="s3" {{ $cloudDriver === 's3' ? 'selected' : '' }}>Amazon S3</option>
                        </select>
                    </div>

                    <div class="bm-form-field">
                        <label class="bm-field-label" for="gdrive_client_id">Google Drive Client ID / Key:</label>
                        <input type="text" name="gdrive_client_id" class="bm-form-control" id="gdrive_client_id" value="{{ $settings['gdrive_client_id'] ?? get_option('bm_backup_gdrive_client_id', '') }}" placeholder="Nhập Client ID...">
                        <p class="bm-description">Khóa xác thực OAuth2 khi kết nối tới dịch vụ lưu trữ Google Drive.</p>
                    </div>
                </div>

                <div class="bm-submit-container" style="margin-top: 20px;">
                    <button type="submit" class="bm-btn-submit">
                        <i class="fa-solid fa-floppy-disk"></i> Lưu cấu hình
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
    });
    </script>
@endsection