@extends('admin::layouts.admin_layout')
@section('title', 'Thuộc tính sản phẩm')
@section('content')
<div class="bm-admin-title"> 
    <h1>Giá trị thuộc tính: {{ $attribute->label }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">Thêm giá trị thuộc tính mới</h3>
            <form method="POST" action="{{ admin_url('product/attributes/value', 'store', ['attributeId' => $attribute->id]) }}" id="add-taxonomy">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="value">Giá trị</label>
                        <input class="bm-form-control" id="value" type="text" name="value" value="" required="1">
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="sort_order">Thứ tự</label>
                        <input class="bm-form-control" type="number" name="sort_order" value="" id="sort_order">
                    </div>
                    <!-- End div.bm-form-field-->
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm thuộc tính</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <form action="{{ admin_url('product/attributes/value', 'index', $attribute->id) }}" name="manage" method="post">
                @csrf
                <input type="hidden" name="action" value="">
                <input type="hidden" name="attributeId" value="{{ $attribute->id }}">
                {{ admin_table_list($values, ['attribute' => $attribute]) }}
            </form>
            @foreach($values as $val)
            <form id="delete-form-{{ $val->id }}" 
                action="{{ admin_url('product/attributes/value', 'delete', ['attributeId' => $attribute->id, 'valueId' => $val->id]) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
