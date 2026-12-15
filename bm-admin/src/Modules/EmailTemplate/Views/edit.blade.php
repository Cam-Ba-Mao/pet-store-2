@extends('admin::layouts.admin_layout')
@section('title', 'Sửa mẫu thư')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa mẫu thư</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row">
        <div class="bm-column">
            <form method="POST" action="{{ admin_url(TAXONOMY, 'update', $template->id) }}" id="add-taxonomy">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="title">Tên mẫu thư</label>
                        <input class="bm-form-control" type="text" name="title" value="{{ $template->title ?? ''}}" id="title" autofocus="1" required="1">
                    </div>
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="name">Tên định danh</label>
                        <input class="bm-form-control" type="text" name="name" value="{{ $template->name ?? ''}}" id="name" autofocus="1" required="1" readonly>
                    </div>
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="subject">Tiêu đề gửi email</label>
                        <input class="bm-form-control" type="text" name="subject" value="{{ $template->subject ?? ''}}" id="subject" autofocus="1" required="1">
                    </div>
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="body">Nội dung Email</label>
                        <textarea class="bm-form-control editor-short" name="body" cols="40" rows="4" id="body">{{ $template->body ?? ''}}</textarea>
                    </div>
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Cập nhập</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <div class="bm-field-container">
                <div class="bm-form-field">
                    <iframe id="email-preview-frame" style="width:100%; height:450px; border:1px solid #ccc;"></iframe>
                    <p class="bm-description">Đây là layout khi gửi email</p>
                </div>
                <div class="bm-form-field" style="margin-top:20px;">
                    <label class="bm-field-label">Gửi email test</label>
                    <input type="text" id="test-email" class="bm-form-control" placeholder="Nhập nhiều email, cách nhau bằng dấu phẩy…" value="cambamao98@gmail.com">
                    <button type="button" id="send-test-btn" class="bm-btn" style="margin-top:10px;">Gửi test</button>
                    <p id="send-test-msg" style="color:#006600;margin-top:10px;display:none;"></p>
                </div>
            </div>
        </div>
    </div>
  
</div>
@push('bm_admin_scripts')
<script>
    // -------------------------
    // 1) HÀM LẤY CONTENT DÙNG CHUNG (HỖ TRỢ CẢ TINYMCE & CKEDITOR)
    // -------------------------
    function getBodyContent() {
        // 1. Kiểm tra TinyMCE (Đảm bảo instance tồn tại VÀ đã khởi tạo xong hoàn toàn)
        if (typeof tinymce !== "undefined") {
            const editor = tinymce.get("body");
            if (editor && editor.initialized) {
                return editor.getContent();
            }
        }

        // 2. Kiểm tra CKEditor
        if (typeof CKEDITOR !== "undefined" && CKEDITOR.instances && CKEDITOR.instances.body) {
            return CKEDITOR.instances.body.getData();
        }

        // 3. Fallback về textarea
        const textarea = document.querySelector('textarea[name="body"]');
        return textarea ? textarea.value : '';
    }

    function previewEmail() {
        const subject = document.querySelector('input[name="subject"]').value;
        const body = getBodyContent();

        return fetch("{{ admin_url('email-template', 'preview') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({ subject, body })
        })
        .then(res => res.json())
        .then(data => {
            const iframe = document.getElementById("email-preview-frame");
            const doc = iframe.contentDocument || iframe.contentWindow.document;
            doc.open();
            doc.write(data.html);
            doc.close();
        })
        .catch(err => console.error("Lỗi preview:", err));
    }

    // Debounce tránh spam request
    let previewTimer;
    function debouncePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(previewEmail, 400);
    }

    // -------------------------
    // 2) TỰ ĐỘNG LẮNG NGHE SỰ KIỆN TỪ EDITOR ĐANG DÙNG
    // -------------------------
    document.addEventListener("DOMContentLoaded", function() {

        // Lắng nghe thay đổi trên Tiêu đề (Subject)
        const subjectInput = document.querySelector('input[name="subject"]');
        if (subjectInput) {
            subjectInput.addEventListener("input", debouncePreview);
        }

        let editorBound = false;

        // Bắt sự kiện cho CKEditor (nếu có)
        if (typeof CKEDITOR !== "undefined") {
            CKEDITOR.on("instanceReady", function(event) {
                if (event.editor.name === "body") {
                    editorBound = true;
                    previewEmail();
                    event.editor.on("change", debouncePreview);
                }
            });
        }

        // Bắt sự kiện cho TinyMCE (nếu có) bằng hàm AddOn / Event chuẩn
        if (typeof tinymce !== "undefined") {
            // Trường hợp TinyMCE đã được init trước khi script này chạy
            const existingEditor = tinymce.get("body");
            if (existingEditor) {
                if (existingEditor.initialized) {
                    editorBound = true;
                    previewEmail();
                    existingEditor.on("change keyup ExecCommand", debouncePreview);
                } else {
                    existingEditor.on("init", function() {
                        editorBound = true;
                        previewEmail();
                        existingEditor.on("change keyup ExecCommand", debouncePreview);
                    });
                }
            } else {
                // Lắng nghe sự kiện khi editor chuẩn bị khởi tạo
                tinymce.on("AddEditor", function(e) {
                    if (e.editor.id === "body") {
                        e.editor.on("init", function() {
                            editorBound = true;
                            previewEmail();
                            e.editor.on("change keyup ExecCommand", debouncePreview);
                        });
                    }
                });
            }
        }

        // Trường hợp không dùng Editor nào (chỉ xài textarea thuần)
        setTimeout(() => {
            if (!editorBound) {
                const textarea = document.querySelector('textarea[name="body"]');
                if (textarea) {
                    previewEmail();
                    textarea.addEventListener("input", debouncePreview);
                }
            }
        }, 1000);
    });

    // -------------------------
    // 3) SEND TEST EMAIL
    // -------------------------
    function sendTestEmail(e) {
        const btn = e.target;

        let emailInput = document.getElementById("test-email").value.trim();

        // Tách thành danh sách email
        let emails = emailInput
            .split(/[\n,; ]+/)
            .map(e => e.trim())
            .filter(e => e.length > 0);

        if (emails.length === 0) {
            return alert("Vui lòng nhập ít nhất 1 email test");
        }

        const subject = document.querySelector('input[name="subject"]').value;
        const body = getBodyContent();

        btn.classList.add("is-loading");

        fetch("{{ admin_url('email-template', 'sendTest', $template->id) }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({ emails, subject, body })
        })
        .then(res => res.json())
        .then(res => {
            const msg = document.getElementById("send-test-msg");
            msg.style.display = "block";
            msg.style.color = res.status === "success" ? "#009900" : "#cc0000";
            msg.textContent = res.message;
        })
        .finally(() => {
            btn.classList.remove("is-loading");
        });
    }

    // Bấm nút → gửi test
    document.getElementById("send-test-btn").addEventListener("click", sendTestEmail);
</script>
@endpush
@endsection