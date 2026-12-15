@extends('admin::layouts.admin_layout')
@section('title', __('post::post.Thêm Bài viết'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('post::post.Thêm Bài viết') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('post', 'store') }}" method="POST">
        @csrf
        <div id="post-body">
            <div id="post-left-content">
                {{ do_action(SCREEN_ID . '_metabox_left', []) }}
            </div>
            <!-- End #post-left-content-->
            <div id="post-right-content">
                <div class="sticky">
                    {{ do_action(SCREEN_ID . '_metabox_right', isset($post) ? $post : [], isset($allPosts) ? $allPosts : []) }}
                    <div class="btn-publish">
                        <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('post::post.Đăng bài viết') }}">
                    </div>
                </div>
            </div>
            <!-- End #post-right-content-->
        </div>
    </form>
</div>
@endsection
