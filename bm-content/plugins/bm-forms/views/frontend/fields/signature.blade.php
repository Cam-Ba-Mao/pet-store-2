@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
    // Build class cho div
    $fieldClasses = 'bm-field field-signature';
    $otherAttrs = '';

    if (!empty($field['attrs']) && is_array($field['attrs'])) {
        foreach ($field['attrs'] as $k => $v) {
            if ($k === 'class') {
                $fieldClasses .= ' ' . e($v); // append class
            } else {
                $otherAttrs .= $k . '="' . e($v) . '" ';
            }
        }
    }
@endphp
<div class="{{ $fieldClasses }}" {!! $otherAttrs !!}>
    <label for="{{ $field_id }}" class="bm-field-label">
        {{ $label }} {!! $required ? '<span class="bm-required-label">*</span>' : '' !!}
    </label>
    <input type="hidden" name="{{ $name }}" id="{{ $field_id }}" class="bm-signature-input" {{ $required }} data-type="signature">
    <div class="bm-signature">
        <canvas id="signature-pad" width="400" height="200"></canvas>
        @if (!empty($placeholder))
        <div class="bm-signature__placeholder">{{ $placeholder }}</div>
        @endif
        <button type="button" id="clear" class="bm-signature__clear-btn" aria-label="Xóa chữ ký">
            <svg viewBox="0 0 24 24">
                <path d="M18 6L6 18M6 6l12 12"
                    stroke="white" stroke-width="2"
                    stroke-linecap="round"/>
            </svg>
        </button>
    </div>
    @if (!empty($field['description']))
    <div class="bm-description">{{ $field['description'] }}</div>
    @endif
    <span class="invalid-message" style="display:none"></span>
    <script src="{{ bm_admin_directory_uri('html/dist/js/signature_pad.umd.min.js') }}"></script> 
</div>
<script>
    const canvas = document.getElementById("signature-pad");
    function fixCanvas() {
        const ratio =  Math.max(window.devicePixelRatio || 1, 1);

        // lấy kích thước CSS thực tế
        const w = canvas.offsetWidth;
        const h = canvas.offsetHeight;

        canvas.width = w * ratio;
        canvas.height = h * ratio;

        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear(); // otherwise isEmpty() might return incorrect value
    }

    requestAnimationFrame(fixCanvas);

    const signaturePad = new SignaturePad(canvas, {
        backgroundColor: "rgba(255,255,255,1)",
        penColor: "rgb(0, 0, 0)"
    });
    const placeholderEl = document.querySelector(".bm-signature__placeholder");
    
    // Ẩn placeholder khi bắt đầu ký
    canvas.addEventListener("pointerdown", () => {
        placeholderEl?.classList.add("d-none");
        canvas.classList.add("is-active");
    });

    // Khi click ra ngoài → bỏ border
    document.addEventListener("pointerdown", (e) => {
        if (!canvas.contains(e.target)) {
            canvas.classList.remove("is-active");
        }
    });

    const hiddenInput = document.getElementById("{{ $field_id }}");

    // Cập nhật input khi vừa ký xong
    signaturePad.addEventListener("endStroke", () => {
        if (!signaturePad.isEmpty()) {
            hiddenInput.value = signaturePad.toDataURL("image/png");
        } else {
            hiddenInput.value = "";
        }
    });

    document.getElementById("clear").addEventListener("click", function () {
        signaturePad.clear();
        hiddenInput.value = ""; // xóa input khi clear
        placeholderEl?.classList.remove("d-none");
    });
</script>