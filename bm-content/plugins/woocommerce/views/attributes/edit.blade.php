@extends('admin::layouts.admin_layout')
@section('title', 'thuộc tính')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa thuộc tính</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $attribute->id, TYPENOW) }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="name">Tên</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="name" type="text" name="name" value="{{ $attribute->title ?? '' }}" required="1">
                        <p class="bm-description">Tên riêng sẽ hiển thị trên trang mạng của bạn.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="label">Nhãn hiển thị</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="label" type="text" name="label" value="{{ $attribute->label ?? '' }}" required="1">
                        <p class="bm-description">Hiển thị ngoài frontend</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="slug">Đường dẫn</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="slug" type="text" name="slug" value="{{ $attribute->slug ?? '' }}">
                        <p class="bm-description">Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).</p>
                    </td>
                </tr>
                {{ do_action(TAXONOMY . '_edit_form_fields', $attribute) }}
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
