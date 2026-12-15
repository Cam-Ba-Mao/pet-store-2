@extends('admin::layouts.admin_layout')
@section('title', 'Thẻ')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa Thẻ</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $tag->id, 'tag') }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="title">Tên</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="title" type="text" name="title" value="{{ $tag->title ?? '' }}" required="1">
                        <p class="bm-description">Tên riêng sẽ hiển thị trên trang mạng của bạn.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="slug">Đường dẫn</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="slug" type="text" name="slug" value="{{ $tag->slug ?? '' }}">
                        <p class="bm-description">Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="description">Mô tả</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control" name="description" cols="40" rows="4">{{ $tag->description ?? '' }}</textarea>
                        <p class="bm-description">Mô tả bình thường không được sử dụng trong giao diện, tuy nhiên có vài giao diện hiện thị mô tả này.</p>
                    </td>
                </tr>
                {{ do_action(TAXONOMY . '_edit_form_fields', $tag) }}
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
