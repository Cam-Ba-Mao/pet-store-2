@extends('admin::layouts.admin_layout')
@section('title', __('post::category.Chuyên mục'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('post::category.Chuyên mục') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">{{ __('post::category.Thêm chuyên mục') }}</h3>
            <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="title">{{ __('admin::global.Tiêu đề') }}</label>
                        <input class="bm-form-control" type="text" name="title" value="" id="title">
                        <p class="bm-description">{{ __('post::category.Tên riêng sẽ hiển thị trên trang mạng của bạn.') }}</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="slug">{{ __('admin::global.Đường dẫn') }}</label>
                        <input class="bm-form-control" type="text" name="slug" value="" id="slug">
                        <p class="bm-description">{{ __('post::category.Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).') }}</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="parent_id">{{ __('admin::global.Cha mẹ') }}</label>
                        <select class="bm-form-control" name="parent_id" id="parent_id">
                            <option value="" selected="selected">(Không có cha mẹ)</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->title}}</option>
                            @endforeach
                        </select>
                        <p class="bm-description">{{ __('post::category.Chuyên mục khác với thẻ, bạn có thể sử dụng nhiều cấp chuyên mục. Ví dụ: Trong chuyên mục nhạc, bạn có chuyên mục con là nhạc Pop, nhạc Jazz. Việc này hoàn toàn là tùy theo ý bạn.') }}</p>
                    </div>
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="description">{{ __('admin::global.Mô tả') }}</label>
                        <textarea class="bm-form-control" name="description" cols="40" rows="4" id="description" style="height: 92px; overflow: hidden;"></textarea>
                        <p class="bm-description">{{ __('post::category.Mô tả bình thường không được sử dụng trong giao diện, tuy nhiên có vài giao diện hiện thị mô tả này.') }}</p>
                    </div>
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="thumbnail">{{ __('admin::global.Hình ảnh') }}</label>
                        {{ form_field_upload('thumbnail', '', $folderUpload); }}
                    </div>
                    {{ do_action(TAXONOMY . '_add_form_fields') }}
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">{{ __('post::category.Thêm chuyên mục') }}</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="POST">
                @csrf
                <input type="hidden" name="action" value="">
                <div class="posts-filter">
                    <div class="search-box">
                        <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                        <input class="bm-btn" type="submit" name="search" value="{{ __('post::category.Tìm chuyên mục') }}">
                    </div>
                </div>
                {{ admin_table_list($data) }}
            </form>
            <div class="edit-term-notes">
                <p>{{ __('post::category.Xóa chuyên mục sẽ không xóa bài viết trong chuyên mục đó. Thay vì thế, bài viết sẽ được chuyển đến chuyên mục mặc định Tư vấn. Chuyên mục mặc định không thể xóa.') }}</p>
            </div>
            @foreach($data as $cat)
            <form id="delete-form-{{ $cat->id }}" 
                action="{{ admin_url(TAXONOMY, 'delete', $cat->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
