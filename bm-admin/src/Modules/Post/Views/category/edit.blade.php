@extends('admin::layouts.admin_layout')
@section('title', 'Chuyên mục')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa chuyên mục</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $category->id) }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="title">Tên</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="title" type="text" name="title" value="{{ $category->title ?? '' }}" required="1">
                        <p class="bm-description">Tên riêng sẽ hiển thị trên trang mạng của bạn.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="slug">Đường dẫn</label>
                    </th>
                    <td>
                        <input class="bm-form-control" id="slug" type="text" name="slug" value="{{ $category->slug ?? '' }}">
                        <p class="bm-description">Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="parent_id">Danh mục cha</label>
                    </th>
                    <td>
                        <select class="bm-form-control" name="parent_id" id="parent_id">
                            <option value="" selected="selected">(Không có cha mẹ)</option>
                            @foreach($categories as $cat)
                                @if ($cat->id != $category->id)
                                    <option value="{{ $cat->id }}" {{ $cat->id == $category->parent_id ? 'selected' : '' }}>
                                        {{ $cat->title}}
                                    </option>
                                @endif
                            @endforeach

                        </select>                        
                        <p class="bm-description">Chuyên mục khác với thẻ, bạn có thể sử dụng nhiều cấp chuyên mục. Ví dụ: Trong chuyên mục nhạc, bạn có chuyên mục con là nhạc Pop, nhạc Jazz. Việc này hoàn toàn là tùy theo ý bạn.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="description">Mô tả</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control editor-short" name="description" id="description" cols="40" rows="4">{{ $category->description ?? '' }}</textarea>
                        <p class="bm-description">Mô tả bình thường không được sử dụng trong giao diện, tuy nhiên có vài giao diện hiện thị mô tả này.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="icon">Hình ảnh</label>
                    </th>
                    <td>
                        {{ form_field_upload('thumbnail', $category->thumbnail, $folderUpload); }}
                    </td>
                </tr>
                {{ do_action(TAXONOMY . '_edit_form_fields', $category) }}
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
