<div class="variation-item bm-box" data-index="{{ $index }}">
    <div class="bm-box__header">
        <strong>Biến thể #<span class="index-label">{{ is_numeric($index) ? ($index + 1) : 'Mới' }}</span></strong>
        <button type="button" class="bm-btn remove-variation">Xóa</button>
    </div>
    <div class="bm-box__body">
        <input type="hidden" name="variations[{{ $index }}][id]" value="{{ $variation->id ?? '' }}">
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="variation-sku-{{ $index }}">SKU</label>
                </th>
                <td>
                    <input type="text" id="variation-sku-{{ $index }}" name="variations[{{ $index }}][sku]" value="{{ $variation->sku ?? '' }}" class="bm-form-control regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="variation-price-{{ $index }}">Giá bán</label>
                </th>
                <td>
                    <input type="text" id="variation-price-{{ $index }}" name="variations[{{ $index }}][price]" value="{{ $variation->price ?? '' }}" class="bm-form-control regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="variation-sale-price-{{ $index }}">Giá Khuyến mãi</label>
                </th>
                <td>
                    <input type="text" id="variation-sale-price-{{ $index }}" name="variations[{{ $index }}][sale_price]" value="{{ $variation->sale_price ?? '' }}" class="bm-form-control regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Quản lý tồn kho</label>
                </th>
                <td>
                    <label class="switch">
                        <input id="manage_stock" type="checkbox" name="variations[{{ $index }}][manage_stock]"
                            {{ isset($variation) && $variation->manage_stock == 1 ? 'checked' : '' }}
                            value="{{ $variation->manage_stock ?? 0 }}" class="bm-form-control regular-text">
                        <span class="slider round"></span>
                    </label>
                </td>
            </tr>
            <tr class="bm-form-field hide">
                <th scope="row">
                    <label for="variation-stock_quantity-{{ $index }}">Số lượng tồn kho</label>
                </th>
                <td>
                    <input type="number" id="variation-stock_quantity-{{ $index }}" name="variations[{{ $index }}][stock_quantity]" value="{{ $variation->stock_quantity ?? 0 }}" class="bm-form-control regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="variation-stock_status-{{ $index }}">Trạng thái kho hàng</label>
                </th>
                <td>
                    <select id="variation-stock_status-{{ $index }}" name="variations[{{ $index }}][stock_status]" class="bm-form-control">
                        <option value="instock" {{ old('stock_status', $variation->stock_status ?? '') == 'instock' ? 'selected' : '' }}>Còn hàng</option>
                        <option value="outofstock" {{ old('stock_status', $variation->stock_status ?? '') == 'outofstock' ? 'selected' : '' }}>Hết hàng</option>
                        <option value="onbackorder" {{ old('stock_status', $variation->stock_status ?? '') == 'onbackorder' ? 'selected' : '' }}>Đặt trước</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="variation-thumbnail">Thumbnail</label>
                </th>
                <td>
                    {{ form_field_upload('variations['.$index.'][thumbnail]', $variation->thumbnail ?? '', $folderUpload) }}
                </td>
            </tr>
            {{-- TODO: Hiển thị select thuộc tính --}}
            @if(isset($attributes))
                @foreach($attributes as $attr)
                    <tr>
                        <th scope="row">
                            <label for="variation-{{ $attr->name }}-{{ $index }}">{{ $attr->label }}</label>
                        </th>
                        <td>
                            <select id="variation-{{ $attr->name }}-{{ $index }}" name="variations[{{ $index }}][attributes][{{ $attr->id }}]" class="bm-form-control">
                                <option value="">-- chọn --</option>
                                @foreach($attr->values as $value)
                                    <option value="{{ $value->id }}"
                                        @if(isset($variation) && $variation->variationValues->where('attribute_value_id', $value->id)->count())
                                            selected
                                        @endif
                                    >{{ $value->value }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endforeach
            @endif
        </table>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        function initManageStockToggle(container) {
            const checkbox = container.querySelector('input[id^="manage_stock"]');
            const stockStatusRow = container.querySelector('select[id^="variation-stock_status-"]')?.closest('.bm-form-field');
            const stockQtyRow = container.querySelector('input[id^="variation-stock_quantity-"]')?.closest('.bm-form-field');

            if (!checkbox) return;

            function toggleStockFields() {
                if (checkbox.checked) {
                    stockStatusRow?.classList.add('hide');
                    stockQtyRow?.classList.remove('hide');
                } else {
                    stockStatusRow?.classList.remove('hide');
                    stockQtyRow?.classList.add('hide');
                }
            }

            toggleStockFields();
            checkbox.addEventListener('change', toggleStockFields);
        }

        // Gọi init cho tất cả variation-item
        document.querySelectorAll('.variation-item').forEach(initManageStockToggle);
    });

</script>
<style>
    .form-group {
        margin-bottom: 1rem;
    }
</style>