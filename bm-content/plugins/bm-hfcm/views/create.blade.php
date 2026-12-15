@extends('admin::layouts.admin_layout')
@section('title', 'Thêm mới Form')
@section('content')
<div class="bm-admin-title">
    <h1>Thêm mới Snippet</h1>
</div>
<div class="bm-admin-content">
    <!-- CDN CodeMirror -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/dracula.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.js"></script>
    <!-- Chế độ code (Mode) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/xml/xml.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/javascript/javascript.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/css/css.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/htmlmixed/htmlmixed.min.js"></script>
    <form action="{{ admin_url(TAXONOMY, 'store') }}" method="POST">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="name">Tên Snippet</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="name" value="" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="snippet">Snippet</label>
                </th>
                <td>
                    {{-- <textarea class="bm-form-control regular-text" name="snippet" rows="8"></textarea> --}}
                    <textarea id="snippet_editor" name="snippet" rows="8"></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="location">Vị trí</label>
                </th>
                <td>
                    <select class="bm-form-control" name="location" id="location">
                        <option value="header" selected="selected">Header</option>
                        <option value="body">Body</option>
                        <option value="footer">Footer</option>
                        <option value="footer_copyright_after">Dưới chữ Copyright (bm_footer_copyright_after)</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="status">Trạng thái</label>
                </th>
                <td>
                    <label class="switch">
                        <input id="status" type="checkbox" name="status" value="active">
                        <span class="slider round"></span>
                    </label>
                </td>
            </tr>
        </table>
        <button type="submit" class="bm-btn-submit">Thêm mới</button>
    </form>
</div>
<style>
    .CodeMirror {
        max-width: 40em;
        width: 100%;
    }
</style>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var editor = CodeMirror.fromTextArea(document.getElementById("snippet_editor"), {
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
@endsection