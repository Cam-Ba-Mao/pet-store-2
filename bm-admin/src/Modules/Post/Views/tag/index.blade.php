@extends('admin::layouts.admin_layout')
@section('title', __('post::tag.Thẻ'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('post::tag.Thẻ') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">{{ __('post::tag.Thêm thẻ') }}</h3>
            <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="title">{{ __('admin::global.Tiêu đề') }}</label>
                        <input class="bm-form-control" type="text" name="title" value="" id="title">
                        <p class="bm-description">{{ __('post::tag.Tên riêng sẽ hiển thị trên trang mạng của bạn.') }}</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="slug">{{ __('admin::global.Đường dẫn') }}</label>
                        <input class="bm-form-control" type="text" name="slug" value="" id="slug">
                        <p class="bm-description">{{ __('post::tag.Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).') }}</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="description">{{ __('admin::global.Mô tả') }}</label>
                        <textarea class="bm-form-control" name="description" cols="40" rows="4" id="description" style="height: 92px; overflow: hidden;"></textarea>
                        <p class="bm-description">{{ __('post::tag.Mô tả bình thường không được sử dụng trong giao diện, tuy nhiên có vài giao diện hiện thị mô tả này.') }}</p>
                    </div>
                    {{ do_action(TAXONOMY . '_add_form_fields') }}
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">{{ __('post::tag.Thêm thẻ') }}</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="post">
                @csrf
                <input type="hidden" name="action" value="">
                <div class="posts-filter">
                    <div class="search-box">
                        <input class="bm-form-control" type="text" name="keyword" value="">
                        <input class="bm-btn" type="submit" name="search" value="{{ __('post::tag.Tìm thẻ') }}">
                    </div>
                </div>
                {{ admin_table_list($data) }}
            </form>
            @foreach($data as $tag)
            <form id="delete-form-{{ $tag->id }}" 
                action="{{ admin_url(TAXONOMY, 'delete', $tag->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
