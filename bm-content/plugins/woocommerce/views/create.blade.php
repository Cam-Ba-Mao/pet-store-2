@extends('admin::layouts.admin_layout')
@push('script-head')
@endpush
@section('title', 'Sản phẩm')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm sản phẩm</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('product', 'store') }}" method="POST">
        @csrf
        <div id="post-body">
            <div id="post-left-content">
                <div id="post-title">
                    <input id="title" type="text" name="title" value="" placeholder="Nhập tiêu đề ở đây" autofocus="1" required="1" autocomplete="off">
                </div>
                <div id="edit-slug-box" style="z-index: -1">
                    <strong>Đường dẫn:</strong>
                    <span id="sample-permalink">
                       @php
                        $productSingleBase = get_option('product_slug');
                        $productSlug = $product->slug ?? '';

                        // Kiểm tra xem $productSingleBase có phải chuỗi không rỗng hay không
                        if (!empty($productSingleBase) && is_string($productSingleBase)) {
                            $baseUrl = url($productSingleBase) . '/';
                            $link = url($productSingleBase . '/' . $productSlug);
                        } else {
                            $baseUrl = url('/') . '/';
                            $link = url($productSlug);
                        }
                        @endphp

                        <a href="{{ $link }}" target="_blank">{!! $baseUrl !!}<span id="editable-post-name">{{ $productSlug }}</span></a>
                        <input class="post-slug bm-form-control" type="hidden" name="slug" value="{{ $productSlug }}" autocomplete="off"></span><span id="edit-slug-buttons">
                        <button class="edit-slug bm-btn" type="button">Chỉnh sửa</button>
                    </span>
                </div>
                <div class="post-content" id="post-content">                       
                    <textarea class="bm-form-control editor-full" id="description" name="content" cols="40" rows="10"></textarea>
                </div>
                <div class="metabox" id="short_description">
                    <div class="metabox__header">
                        <h3>Mô tả ngắn</h3>
                        <div class="metabox__actions">
                            <div class="metabox__btn down"></div>
                        </div>
                    </div>
                    <div class="metabox__inside">
                        <textarea class="bm-form-control editor-note" id="short" name="excerpt" cols="40" rows="3" value=""></textarea>
                    </div>
                </div>
                {!! metabox_product_gallery('gallery','', 'product') !!}
                <div class="metabox">
                    <div class="metabox__header">
                        <h3>Thông tin sản phẩm</h3>
                        <div class="metabox__actions">
                            <div class="metabox__btn down"></div>
                        </div>
                    </div>
                    <div class="metabox__inside">
                        <table class="bm-form-table">
                            <tr>
                                <th scope="row">
                                    <label for="product_type">Loại sản phẩm</label>
                                </th>
                                <td>
                                    <select class="bm-form-control" id="product_type" name="type">
                                        <option value="simple">Sản phẩm đơn giản</option>
                                        <option value="variable">Sản phẩm có biến thể</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="sku">SKU</label>
                                </th>
                                <td>
                                    <input type="text" class="bm-form-control regular-text" id="sku" name="sku" value="{{ old('sku') }}">
                                    <p class="bm-description">Nếu không nhập Mã sản phẩm hoặc Mã sản phẩm đã tồn tại. Hệ thống sẽ tự động tạo mã theo chuẩn.</p>
                                </td>
                            </tr>
                            <tr class="bm-form-field" id="price_row">
                                <th scope="row">
                                    <label for="price">Giá bán</label>
                                </th>
                                <td>
                                    <input class="bm-form-control" id="price" type="text" name="price" value="" onkeypress="return is_num(event)" onkeyup="this.value = number_format(this.value)">
                                    <p class="bm-description">Giá đặt hàng sản phẩm.</p>
                                </td>
                            </tr>
                            <tr class="bm-form-field" id="sale_price_row">
                                <th scope="row">
                                    <label for="sale_price">Giá khuyến mãi</label>
                                </th>
                                <td>
                                    <input class="bm-form-control" type="text" name="sale_price" value="" id="sale_price" onkeypress="return is_num(event)" onkeyup="this.value = number_format(this.value)">
                                    <p class="bm-description">Lưu ý: Nếu nhập Giá khuyến mãi thì Giá khuyến mãi bắt buộc phải lớn hơn Giá bán.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="manage_stock">Quản lý tồn kho</label>
                                </th>
                                <td>
                                    <label class="switch">
                                        <input id="manage_stock" type="checkbox" name="manage_stock" value="1">
                                        <span class="slider round"></span>
                                    </label>
                                    <p class="bm-description">Theo dõi số lượng tồn kho cho sản phẩm này</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="stock_status">Trạng thái kho hàng</label>
                                </th>
                                <td>
                                    <select name="stock_status">
                                        <option value="instock">Còn hàng</option>
                                        <option value="outofstock">Hết hàng</option>
                                        <option value="onbackorder">Đặt trước</option>
                                    </select>
                                </td>
                            </tr>
                            <tr class="bm-form-field hide">
                                <th scope="row">
                                    <label for="stock_quantity">Số lượng tồn kho</label>
                                </th>
                                <td>
                                    <input type="number" class="bm-form-control regular-text" id="stock_quantity" name="stock_quantity" value="">
                                </td>
                            </tr>
                            @include('woocommerce::_attributes')
                        </table>
                    </div>
                </div>
                @if(($product->type ?? old('type')) == 'variable')
                    <div class="metabox" id="product-variations-box">
                        <div class="metabox__header">
                            <h3>Biến thể sản phẩm</h3>
                            <div class="metabox__actions">
                                <div class="metabox__btn down"></div>
                            </div>
                        </div>
                        <div class="metabox__inside">
                            <button type="button" class="bm-btn generate_variations" style="margin-bottom: 1rem;">Tạo các biến thể</button>
                            <div id="variation-list">
                                @foreach($product->variations as $index => $variation)
                                    @include('woocommerce::_variation_form', ['variation' => $variation, 'index' => $index])
                                @endforeach
                            </div>

                            <template id="variation-template">
                                @include('woocommerce::_variation_form', ['variation' => null, 'index' => '__INDEX__'])
                            </template>

                            <button type="button" class="bm-btn add-variation">+ Thêm biến thể</button>
                        </div>
                    </div>
                @endif
            </div>
            <!-- End #post-left-content-->
            <div id="post-right-content">
                <div class="sticky">
                    {{ do_action(TAXONOMY . '_edit_meta_box', 'right', '', $allProducts) }}
                     <div class="metabox" id="post-attributes">
                        <div class="metabox__header">
                            <h3>Thuộc tính</h3>
                            <div class="metabox__actions">
                                <div class="metabox__btn down"></div>
                            </div>
                        </div>
                        <div class="metabox__inside">
                            <div class="post-noindex">
                                <label class="td-check">
                                    <input type="checkbox" name="noindex" value="1">Noindex, follow
                                </label>
                            </div>
                            <div class="bm-field-container">
                                {{-- <div class="bm-form-field">
                                    <label class="bm-field-label" for="disable-elements">Tắt phần tử</label>
                                    <ul class="ul-select">
                                        <li>
                                            <label>
                                                <input type="checkbox" name="disable_elements[]" value="toc">Table Of Contents
                                            </label>
                                        </li>
                                        <li>
                                            <label>
                                                <input type="checkbox" name="disable_elements[]" value="author_box">Author Box
                                            </label>
                                        </li>
                                    </ul>
                                </div> --}}
                                <!-- End div.bm-form-field-->
                                <div class="bm-form-field">
                                    <label class="bm-field-label" for="author">Tác giả</label>
                                    <select class="bm-form-control" id="author" name="user_id">
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}"
                                                {{ (isset($product) && $product->user_id == $user->id) ? 'selected' : '' }}>
                                                {{ $user->display_name }} ({{ $user->user_login }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <!-- End div.bm-form-field-->
                                <div class="bm-form-field">
                                    <label class="bm-field-label" for="display">Trạng thái</label>
                                    <select class="bm-form-control" name="status">
                                        <option value="publish" {{ (isset($product) && $product->status == 'publish') ? 'selected' : '' }}>Xuất bản</option>
                                        <option value="draft" {{ (isset($product) && $product->status == 'draft') ? 'selected' : '' }}>Bản nháp</option>
                                    </select>
                                </div>
                                <!-- End div.bm-form-field-->
                            </div>
                        </div>
                    </div>
                    <div class="metabox" id="post-category">
                        <div class="metabox__header">
                            <h3>Chuyên mục</h3>
                            <div class="metabox__actions">
                                <div class="metabox__btn down"></div>
                            </div>
                        </div>
                        <div class="metabox__inside">
                            <div class="div-select">
                                <input type="hidden" name="cat_id" value="0">
                                <ul class="ul-select">
                                    @foreach($categories as $cat)
                                    <li>
                                        <label>
                                            <input type="checkbox" name="cat_list[]" value="{{ $cat->id }}"
                                                {{ isset($product) && $product->categories->contains($cat->id) ? 'checked' : '' }}>
                                            
                                            <input type="radio" name="cat_id" value="62">{{ $cat->title}}
                                        </label>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="metabox" id="post-thumbnail">
                        <div class="metabox__header">
                            <h3>Ảnh đại diện</h3>
                            <div class="metabox__actions">
                                <div class="metabox__btn down"></div>
                            </div>
                        </div>
                        <div class="metabox__inside">
                            {!! form_field_upload('thumbnail', $product->thumbnail ?? '', $folderUpload, null) !!}
                        </div>
                    </div>
                    <div class="metabox" id="post-published">
                        <div class="metabox__header">
                            <h3>Đăng bài viết</h3>
                            <div class="metabox__actions">
                                <div class="metabox__btn down"></div>
                            </div>
                        </div>
                        <div class="metabox__inside">
                            <div class="bm-field-container">
                                <div class="bm-form-field">
                                    <label class="bm-field-label" for="display">Trạng thái</label>
                                    <select class="bm-form-control" name="status">
                                        <option value="publish" {{ (isset($post) && $post->status == 'publish') ? 'selected' : '' }}>Xuất bản</option>
                                        <option value="draft" {{ (isset($post) && $post->status == 'draft') ? 'selected' : '' }}>Bản nháp</option>
                                    </select>
                                </div>
                            </div>
                            <div class="btn-publish">
                                <input class="bm-btn-submit" type="submit" name="form-submitted" value="Đăng bài viết">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End #post-right-content-->
        </div>
    </form>
    @if(isset($product) && $product->id)
    <form id="auto-generate-form" action="{{ admin_url('product', 'generateVariations', $product->id) }}" method="POST" style="display:none;">
        @csrf
        @foreach($attributes as $attribute)
            @if(isset($attribute->values) && $attribute->values->count())
                @foreach($attribute->values as $value)
                    @if(isset($product) && $product->attributeValues->contains('id', $value->id))
                        <input type="hidden" name="attribute_values[{{ $attribute->id }}][]" value="{{ $value->id }}">
                    @endif
                @endforeach
            @endif
        @endforeach
    </form>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const typeSelect = document.querySelector('select[name="type"]');
        const priceRow = document.getElementById('price_row');
        const salePriceRow = document.getElementById('sale_price_row');
        const priceInput = document.getElementById('price');
        const salePriceInput = document.getElementById('sale_price');

        function togglePriceFields() {
            console.log('aaaaa');
            if (typeSelect.value === 'variable') {
                // Ẩn và reset giá
                priceRow.style.display = 'none';
                salePriceRow.style.display = 'none';
                priceInput.value = '';
                salePriceInput.value = '';
            } else {
                // Hiện lại
                priceRow.style.display = '';
                salePriceRow.style.display = '';
            }
        }

        togglePriceFields(); // chạy khi load trang
        typeSelect.addEventListener('change', togglePriceFields); // chạy khi thay đổi loại sản phẩm
    });

    document.addEventListener('DOMContentLoaded', function () {
        const manageStockCheckbox = document.querySelector('input[name="manage_stock"]');
        const stockStatusRow = document.querySelector('select[name="stock_status"]').closest('tr');
        const stockQtyRow = document.querySelector('input[name="stock_quantity"]').closest('tr');

        function toggleStockFields() {
            if (manageStockCheckbox.checked) {
                stockStatusRow.classList.add('hide');
                stockQtyRow.classList.remove('hide');
            } else {
                stockStatusRow.classList.remove('hide');
                stockQtyRow.classList.add('hide');
            }
        }

        // Gọi 1 lần khi load trang
        toggleStockFields();

        // Gọi mỗi khi checkbox thay đổi
        manageStockCheckbox.addEventListener('change', toggleStockFields);
    });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const variationList = document.querySelector('#variation-list');
            const templateEl = document.querySelector('#variation-template');

            // Nếu không có template hoặc list => không chạy script
            if (!variationList || !templateEl) return;

            let variationIndex = {{ isset($product) && $product->variations ? $product->variations->count() : 0 }};
            const template = templateEl.innerHTML;

            document.querySelector('.generate_variations')?.addEventListener('click', function () {
                if (confirm('Bạn có chắc chắn muốn tự động tạo các biến thể từ thuộc tính?')) {
                    document.getElementById('auto-generate-form').submit();
                }
            });

            document.querySelector('.add-variation')?.addEventListener('click', function () {
                let html = template.replace(/__INDEX__/g, variationIndex);
                let div = document.createElement('div');
                div.innerHTML = html;
                variationList.appendChild(div.firstElementChild);
                updateVariationIndexes();
                variationIndex++;
            });

            variationList.addEventListener('click', function (e) {
                if (e.target.classList.contains('remove-variation')) {
                    const variationItem = e.target.closest('.variation-item');
                    const variationIdInput = variationItem.querySelector('input[name^="variations"][name$="[id]"]');

                    if (variationIdInput && variationIdInput.value) {
                        const deletedInput = document.createElement('input');
                        deletedInput.type = 'hidden';
                        deletedInput.name = 'deleted_variations[]';
                        deletedInput.value = variationIdInput.value;
                        document.querySelector('form').appendChild(deletedInput);
                    }

                    variationItem.remove();
                    updateVariationIndexes();
                }
            });

            function updateVariationIndexes() {
                const items = variationList.querySelectorAll('.variation-item');
                items.forEach((item, i) => {
                    item.dataset.index = i;
                    const label = item.querySelector('.index-label');
                    if (label) label.textContent = i + 1;
                });
            }
        });

    </script>
</div>
@endsection