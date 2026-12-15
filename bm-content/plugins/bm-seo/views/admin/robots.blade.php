@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Robots.txt')
@section('content')
<div class="bm-admin-title">
    <h1>Cấu hình Robots.txt</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <!-- CDN CodeMirror -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/dracula.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.js"></script>
    <!-- Chế độ code (Mode) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/xml/xml.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/javascript/javascript.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/css/css.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/htmlmixed/htmlmixed.min.js"></script>
    <form action="{{ admin_url(TAXONOMY, 'robots') }}" method="POST" accept-charset="utf-8">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="bm_seo_robots_content">Robots content</label>
                </th>
                <td>
                    <textarea 
                        name="bm_seo_robots_content" 
                        cols="40" 
                        rows="8" 
                        id="bm_seo_robots_content" 
                        class="bm-form-control large-text"
                        placeholder="User-agent: *">{{ $robotsContent }}</textarea>
                    <p class="bm-description">Tùy chỉnh file robots.txt động cho website.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                </th>
            </tr>
        </table>
    </form>
</div>
<style>
    .CodeMirror {
        max-width: 40em;
        width: 100%;
    }
</style>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editor = CodeMirror.fromTextArea(document.getElementById("bm_seo_robots_content"), {
        lineNumbers: true,
        mode: "htmlmixed", // Hỗ trợ cả HTML, JS, CSS
        theme: "dracula",   // Hoặc theme tùy chọn
        tabSize: 4,
        indentUnit: 4,
        lineWrapping: true
    });

    // Đảm bảo dữ liệu được cập nhật lại textarea trước khi submit form
    editor.on('change', function() {
        editor.save();
    });
});
</script>
@endpush
@endsection