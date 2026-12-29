@extends('admin::layouts.admin_layout')
@section('title', __('post::post.Sửa bài viết') . ' ' . ($post->title ?? ''))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('post::post.Sửa bài viết') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @include('admin::components.autosave-notice', ['item' => $post])
    <form action="{{ admin_url('post', 'update', $post->id) }}" method="POST">
        @csrf
        <div id="post-body">
            <div id="post-left-content">                                
                {{ do_action(SCREEN_ID . '_metabox_left', $post) }}
            </div>
            <!-- End #post-left-content-->
            <div id="post-right-content">
                <div class="sticky">
                    {{ do_action(SCREEN_ID . '_metabox_right', isset($post) ? $post : [], isset($allPosts) ? $allPosts : []) }}
                    @include('admin::components.revisions', ['item' => $post])
                    <div class="btn-publish">
                        <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('admin::global.Cập nhật') }}">
                    </div>
                </div>
            </div>
            <!-- End #post-right-content-->
        </div>
    </form>
</div>
@include('admin::components._lock', ['isLocked' => $isLocked, 'lockingUser' => $lockingUser, 'module_id' => $post->id])
@endsection
