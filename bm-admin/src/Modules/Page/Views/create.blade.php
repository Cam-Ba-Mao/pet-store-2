@extends('admin::layouts.admin_layout')
@section('title', __('page::page.Thêm Trang'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('page::page.Thêm Trang') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('page', 'store') }}" method="POST" accept-charset="utf-8">
        @csrf
        <div id="post-body">
            <div id="post-left-content">
                {{ do_action(SCREEN_ID . '_metabox_left', []) }}
            </div>
            <!-- End #post-left-content-->
            <div id="post-right-content">
                <div class="sticky"> 
                    {{ do_action(SCREEN_ID . '_metabox_right', isset($page) ? $page : [], $allPages) }}
                    <div class="btn-publish">
                        <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('admin::global.Tạo mới') }}">
                    </div>
                </div>
            </div>
            <!-- End #post-right-content-->
        </div>
    </form>
</div>
@endsection