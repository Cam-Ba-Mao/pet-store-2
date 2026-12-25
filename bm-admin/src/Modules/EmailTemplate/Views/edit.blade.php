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
    // Nội dung mail, đang dùng TinyMCE hay CKEditor đều lấy được
    function getBodyContent() {
        return BMEditor.getContent("body");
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

    // Xem trước khi mở trang, rồi cập nhật khi sửa tiêu đề hoặc nội dung
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById("subject").addEventListener("input", debouncePreview);
        BMEditor.onChange("body", debouncePreview);
        previewEmail();
    });

    // Gửi email test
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