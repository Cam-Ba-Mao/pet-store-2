@extends('admin::layouts.admin_layout')
@section('title', 'Quản lý Sao lưu')

@section('content')
    <div class="bm-admin-title">
        <h1><i class="fa-solid fa-floppy-disk"></i> Quản lý Sao lưu (Backup Logs)</h1>
        <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
        <button class="bm-btn" id="btnShowModalImport">Tải bản sao lưu từ máy tính</button>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        {{-- KHU VỰC HIỂN THỊ TIẾN TRÌNH BACKUP / RESTORE / IMPORT --}}
        <div id="backup-progress-box" style="display: none; margin-bottom: 20px; padding: 15px; background: #eef7ff; border: 1px solid #1890ff; border-radius: 6px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                <span style="font-weight: bold; color: #0958d9;">
                    <i class="fa-solid fa-spinner fa-spin"></i> Tiến trình xử lý ngầm:
                </span>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span id="progress-status-text" style="font-size: 13px; font-weight: bold; color: #0958d9;">
                        Đang xử lý (<span id="progress-percent">0%</span>)
                    </span>
                    <!-- NÚT HỦY TIẾN TRÌNH -->
                    <button type="button" id="btnCancelTask" onclick="cancelActiveBackupTask()" 
                            style="background: #ff4d4f; color: #fff; border: none; padding: 3px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; display: flex; align-items: center; gap: 4px;">
                        <i class="fa-solid fa-xmark"></i> Hủy tác vụ
                    </button>
                </div>
            </div>

            {{-- Thanh tiến trình Progress Bar --}}
            <div style="width: 100%; background-color: #d9d9d9; height: 10px; border-radius: 5px; overflow: hidden; margin-bottom: 8px;">
                <div id="progress-bar-fill" style="width: 0%; height: 100%; background-color: #1890ff; transition: width 0.4s ease;"></div>
            </div>

            <div id="progress-message" style="font-size: 13px; color: #333;">
                Đang khởi tạo tác vụ...
            </div>
        </div>

        <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">

            <div class="posts-filter">
                @php
                    $views = apply_filters('views_edit-' . SCREEN_ID) ?: [];
                @endphp
                <ul class="subsubsub">
                    @foreach ($views as $key => $view)
                        <li class="{{ $key }}">{!! $view !!}</li>
                    @endforeach
                    <li>
                        <a href="{{ admin_url(TAXONOMY, 'settings') }}">
                            <i class="fa-solid fa-gear"></i> Cấu hình sao lưu
                        </a>
                    </li>
                </ul>

                <div class="search-box d-flex gap-2 align-items-center">
                    <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}"
                        placeholder="Tìm tên file sao lưu...">
                    <input class="bm-btn" type="submit" name="search" value="Tìm kiếm">
                </div>
            </div>

            {{ admin_table_list($data ?? $backups, [
                'no_items_text' => 'Chưa có bản sao lưu nào.',
            ]) }}
        </form>

        @foreach ($backups as $row)
            @php $filename = is_object($row) ? $row->name :$row; @endphp
            <form id="delete-form-{{ Str::slug($filename) }}" action="{{ admin_url(TAXONOMY, 'delete', $filename) }}"
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </div>

    <div class="bm-modal" id="modalImport">
        <div class="bm-modal-dialog">
            <div class="bm-modal-content">
                <div class="bm-modal-head">
                    <h2>Tải lên</h2>
                    <button class="bm-modal-close" type="button" aria-label="Close">
                        <div class="bm-modal-close__icon"></div>
                    </button>
                </div>
                <div class="bm-modal-body">
                    <form id="formImportBackup" enctype="multipart/form-data" style="margin-bottom: 20px; background: #fff; padding: 15px; border-radius: 6px; border: 1px solid #ddd;">
                        @csrf
                        <label style="font-weight: bold; margin-bottom: 8px; display: block;">
                            <i class="fa-solid fa-file-arrow-up"></i> Tải bản sao lưu từ máy tính (.zip):
                        </label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="file" name="backup_file" accept=".zip" class="bm-form-control" required style="max-width: 400px;">
                            <button type="submit" class="bm-btn-submit" id="btnSubmitImport">
                                <i class="fa-solid fa-upload"></i> Upload lên danh sách
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.querySelector('#btnShowModalImport').addEventListener("click", function() {
            BMLib.modal('modalImport', {
                show: true,
                animation: 'fade',
                position: 'center',
                backdrop: true,        
                keyboard: true,        
                autoClose: null
            });
        });

        // LƯU Ý: Gọi AJAX cho nút Phục hồi (Restore)
        function triggerAsyncRestore(filename) {
            if (!confirm('XÁC NHẬN PHỤC HỒI: Dữ liệu hiện tại sẽ bị đè bởi bản sao lưu `' + filename + '`. Bạn có chắc chắn?')) {
                return;
            }

            fetch('{{ admin_url(TAXONOMY, "async-restore") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ file: filename })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    localStorage.setItem('bm_active_backup_task', data.task_id);
                    window.location.reload();
                } else {
                    alert('Lỗi: ' + data.message);
                }
            });
        }

        // Xử lý submit Import qua AJAX
        document.querySelector('#formImportBackup').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.querySelector('#btnSubmitImport');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang upload...';

            const formData = new FormData(this);

            fetch('{{ admin_url(TAXONOMY, "import") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    localStorage.setItem('bm_active_backup_task', data.task_id);
                    window.location.reload();
                } else {
                    alert('Lỗi Upload: ' + (data.message || 'Không thể upload file.'));
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload lên danh sách';
                }
            })
            .catch(err => {
                alert('Có lỗi xảy ra khi tải file lên!');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload lên danh sách';
            });
        });

        // THEO DÕI TIẾN TRÌNH THEO TASK (POLLING)
        // Hàm xử lý khi người dùng nhấn nút "Hủy tác vụ"
        function cancelActiveBackupTask() {
            const activeTaskId = localStorage.getItem('bm_active_backup_task');
            if (!activeTaskId) return;

            if (!confirm('Bạn có chắc chắn muốn HỦY tiến trình đang chạy?')) {
                return;
            }

            const btnCancel = document.querySelector('#btnCancelTask');
            if (btnCancel) {
                btnCancel.disabled = true;
                btnCancel.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang hủy...';
            }

            fetch('{{ admin_url(TAXONOMY, "cancel-task") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ task_id: activeTaskId })
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert('Không thể hủy tác vụ: ' + (data.message || 'Lỗi không xác định'));
                    if (btnCancel) {
                        btnCancel.disabled = false;
                        btnCancel.innerHTML = '<i class="fa-solid fa-xmark"></i> Hủy tác vụ';
                    }
                }
            })
            .catch(err => {
                alert('Có lỗi xảy ra khi gửi yêu cầu hủy!');
                if (btnCancel) {
                    btnCancel.disabled = false;
                    btnCancel.innerHTML = '<i class="fa-solid fa-xmark"></i> Hủy tác vụ';
                }
            });
        }

        // Lắng nghe trạng thái ngầm (Polling)
        document.addEventListener('DOMContentLoaded', () => {
            const activeTaskId = localStorage.getItem('bm_active_backup_task');

            if (activeTaskId) {
                const progressBox = document.querySelector('#backup-progress-box');
                const progressMsg = document.querySelector('#progress-message');
                const progressStatusText = document.querySelector('#progress-status-text');
                const progressPercent = document.querySelector('#progress-percent');
                const progressBarFill = document.querySelector('#progress-bar-fill');
                const btnCancel = document.querySelector('#btnCancelTask');

                progressBox.style.display = 'block';

                const interval = setInterval(() => {
                    fetch('{{ admin_url(TAXONOMY, "check-status") }}?task_id=' + activeTaskId)
                        .then(res => res.json())
                        .then(data => {
                            const percent = data.progress !== undefined ? data.progress : 0;

                            if (progressPercent) progressPercent.textContent = percent + '%';
                            if (progressBarFill) progressBarFill.style.width = percent + '%';

                            if (data.status === 'processing' || data.status === 'pending') {
                                progressMsg.textContent = data.message || 'Hệ thống đang xử lý...';
                            } else if (data.status === 'completed') {
                                clearInterval(interval);
                                localStorage.removeItem('bm_active_backup_task');
                                
                                if (btnCancel) btnCancel.style.display = 'none'; // Ẩn nút hủy
                                if (progressPercent) progressPercent.textContent = '100%';
                                if (progressBarFill) {
                                    progressBarFill.style.width = '100%';
                                    progressBarFill.style.backgroundColor = '#52c41a';
                                }

                                progressBox.style.background = '#f6ffed';
                                progressBox.style.borderColor = '#b7eb8f';
                                progressStatusText.style.color = '#52c41a';
                                progressStatusText.innerHTML = '<i class="fa-solid fa-circle-check"></i> Hoàn thành (100%)';
                                progressMsg.textContent = data.message || 'Tác vụ hoàn tất thành công!';

                                setTimeout(() => {
                                    window.location.reload();
                                }, 1500);
                            } else if (data.status === 'cancelled') { // Xử lý khi trạng thái là HỦY
                                clearInterval(interval);
                                localStorage.removeItem('bm_active_backup_task');

                                if (btnCancel) btnCancel.style.display = 'none';
                                if (progressBarFill) progressBarFill.style.backgroundColor = '#faad14';

                                progressBox.style.background = '#fffbe6';
                                progressBox.style.borderColor = '#ffe58f';
                                progressStatusText.style.color = '#d48806';
                                progressStatusText.innerHTML = '<i class="fa-solid fa-ban"></i> Đã hủy';
                                progressMsg.textContent = data.message || 'Tiến trình đã bị dừng bởi người dùng.';

                                setTimeout(() => {
                                    window.location.reload();
                                }, 2000);
                            } else if (data.status === 'failed') {
                                clearInterval(interval);
                                localStorage.removeItem('bm_active_backup_task');

                                if (btnCancel) btnCancel.style.display = 'none';
                                if (progressBarFill) progressBarFill.style.backgroundColor = '#ff4d4f';

                                progressBox.style.background = '#fff2f0';
                                progressBox.style.borderColor = '#ffccc7';
                                progressStatusText.style.color = '#ff4d4f';
                                progressStatusText.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Thất bại';
                                progressMsg.textContent = 'Lỗi: ' + (data.message || 'Tác vụ gặp sự cố.');
                            } else if (data.status === 'not_found') {
                                clearInterval(interval);
                                localStorage.removeItem('bm_active_backup_task');
                                progressBox.style.display = 'none';
                            }
                        })
                        .catch(err => {
                            console.error('Lỗi kiểm tra tiến trình:', err);
                        });
                }, 1500);
            }
        });
    </script>
@endsection