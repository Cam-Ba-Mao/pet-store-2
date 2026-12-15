@extends('admin::layouts.admin_layout')
@section('title', __(PAGENOW.'::messages.all_items'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __(PAGENOW.'::messages.all_items') }}</h1>
    <div class="bm-admin-title__toolbar">
        <a class="bm-button" href="{{ admin_url(TAXONOMY, 'create') }}">{{ __(PAGENOW.'::messages.add_new') }}</a>
    </div>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="post">
        @csrf
        <input type="hidden" name="action" value="search">
        <div class="posts-filter">
            <div class="subsubsub"></div>
            <div class="search-box" id="search-box">
                <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                <input class="bm-button" type="submit" name="search" value="Tìm kiếm">
            </div>
        </div>
        {{ admin_table_list($data, [
            'no_items_text' => __(PAGENOW.'::messages.no_items')
        ]) }}
    </form>
</div>
@endsection

@push('styles')
<style>
    abbr {
        letter-spacing: 0.6px;
        text-decoration: underline dotted;
    }
    a.sorted {
        padding: 9px 10px;
        margin: -9px -10px;
    }
    .bm-form-control {
        font-family: inherit;
    }
    .column-action {
        width: 1%;
        white-space: nowrap;
    }
    .column-created_at,
    .column-keywords {
        line-height: 1.5;
    }
</style>
@endpush
