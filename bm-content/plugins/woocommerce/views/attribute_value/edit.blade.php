@extends('admin::layouts.admin_layout')
@section('title', 'Sửa Giá trị thuộc tính')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa Giá trị thuộc tính: {{ $attribute->label }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('product/attributes/value', 'update', ['attributeId' => $attribute->id, 'valueId' => $value->id], TYPENOW) }}" method="post">
        @csrf
        @method('PUT')
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row"><label for="value">Giá trị</label></th>
                    <td>
                        <input class="bm-form-control" id="value" type="text" name="value" value="{{ old('value', $value->value) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sort_order">Thứ tự</label></th>
                    <td>
                        <input class="bm-form-control" type="text" name="sort_order" value="{{ old('sort_order', $value->sort_order) }}" id="sort_order">
                    </td>
                </tr>
                <tr>
                    <th scope="row" colspan="2">
                        <button class="bm-btn-submit" name="submitted" type="submit">Cập nhật</button>
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection
