@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Bảo mật')

@section('content')
    <div class="bm-admin-title"> 
        <h1><i class="fa-solid fa-gear"></i> Cấu hình Bảo mật</h1>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <form action="{{ admin_url(TAXONOMY, 'settings') }}" method="POST">
            @csrf
            <div style="background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd; max-width: 800px;">
                {{-- Nhóm 1: Brute Force --}}
                <h3 style="margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-user-shield"></i> Chống Brute Force Đăng nhập
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="max_retries">Số lần thử sai tối đa:</label>
                        <input type="number" name="bm_security_max_retries" class="bm-form-control" id="max_retries" value="{{ get_option('bm_security_max_retries', 5) }}" min="1" required>
                        <p class="bm-description">Số lần cho phép nhập sai thông tin hoặc mật khẩu bảo vệ trước khi bị khóa.</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="lockout_time">Thời gian khóa IP khi thử sai (Phút):</label>
                        <input type="number" name="bm_security_lockout_time" class="bm-form-control" id="lockout_time" value="{{ get_option('bm_security_lockout_time', 60) }}" min="1" required>
                    </div>
                    <!-- End div.bm-form-field-->
                </div>

                {{-- Nhóm 2: Anti-Scan --}}
                <h3 style="margin-top: 24px; margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-bug"></i> Phát hiện & Chặn Dò quét File Nhạy cảm
                </h3>

                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="ensitive_patterns">Danh sách Mẫu / File bị cấm (Mỗi từ khóa 1 dòng):</label>
                        <textarea name="bm_security_sensitive_patterns" class="bm-form-control" id="ensitive_patterns" style="width: 100%; height: 120px;">{{ get_option('bm_security_sensitive_patterns', ".env\n.git\n.htaccess\nwp-config.php\nxmlrpc.php\nphpinfo.php\ncomposer.json\ncomposer.lock\nconfig.php\ndatabase.yml") }}</textarea>
                        <p class="bm-description">Nếu URL chứa một trong các từ khóa trên, IP gửi request sẽ bị khóa ngay lập tức.</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="scan_block_hours">Thời gian cấm IP dò quét (Giờ):</label>
                          <input type="number" name="bm_security_scan_block_hours" class="bm-form-control" id="scan_block_hours" style="width: 100%;" value="{{ get_option('bm_security_scan_block_hours', 24) }}" min="1" required>
                    </div>
                    <!-- End div.bm-form-field-->
                </div>

                <div class="bm-submit-container">
                    <button type="submit" class="bm-btn-submit">
                        <i class="fa-solid fa-floppy-disk"></i> Lưu cấu hình
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection