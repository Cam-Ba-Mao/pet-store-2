@extends('admin::layouts.admin_layout')
@section('title', __('page::page.Sửa trang') . ' ' . ($page->title ?? ''))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('page::page.Sửa trang') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @include('admin::components.autosave-notice', ['item' => $page])
    <form action="{{ admin_url('page', 'update', $page->id) }}" method="POST" accept-charset="utf-8">
        @csrf
        <div id="post-body">
            <div id="post-left-content">
                {{ do_action(SCREEN_ID . '_metabox_left', $page) }}
            </div>
            <!-- End #post-left-content-->
            <div id="post-right-content">
                <div class="sticky">
                    {{ do_action(SCREEN_ID . '_metabox_right', $page, $allPages) }}
                    @include('admin::components.revisions', ['item' => $page])
                    <div class="btn-publish">
                        <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('admin::global.Cập nhật') }}">
                    </div>
                </div>
            </div>
            <!-- End #post-right-content-->
        </div>
    </form>
</div>
@include('admin::components._lock', ['isLocked' => $isLocked, 'lockingUser' => $lockingUser, 'module_id' => $page->id])
@endsection