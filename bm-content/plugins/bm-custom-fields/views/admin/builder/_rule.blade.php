{{-- Một điều kiện. Danh sách trường và phép so sánh do builder.js điền theo các trường đang có --}}
<div class="acf-rule">
    <select data-bm-select-init="1" name="{{ $ruleName }}[field]" class="acf-input" data-rule="field" aria-label="Trường"><option value="{{ $rule['field'] ?? '' }}" selected></option></select>
    <select data-bm-select-init="1" name="{{ $ruleName }}[operator]" class="acf-input" data-rule="operator" aria-label="Phép so sánh"><option value="{{ $rule['operator'] ?? '' }}" selected></option></select>
    <input type="text" name="{{ $ruleName }}[value]" value="{{ $rule['value'] ?? '' }}" class="acf-input" data-rule="value" aria-label="Giá trị">
    <button type="button" class="acf-btn" data-action="add-rule">và</button>
    <button type="button" class="acf-rule__remove" data-action="remove-rule" aria-label="Bỏ điều kiện"><i class="fa-solid fa-circle-minus"></i></button>
</div>
