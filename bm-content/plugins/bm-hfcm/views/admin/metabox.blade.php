<!-- CDN CodeMirror -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/dracula.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.js"></script>
<!-- Chế độ code (Mode) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/htmlmixed/htmlmixed.min.js"></script>
<div class="metabox" id="post-seo">
    <div class="metabox__header">
        <h3>HFCM Plugin</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="snippet_editor">Script</label>
                <textarea id="snippet_editor" name="snippet" rows="8">{{ $object->meta_script ?? '' }}</textarea>
            </div>
        </div>
    </div>
</div>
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