@extends('admin::layouts.admin_layout')
@section('title', $group->title)
@section('content')
<div class="bm-admin-title">
    <h1>{{ $group->title }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('bm-custom-fields/options/' . $slug) }}" method="POST">
        @csrf
        <div class="metabox acf">
            <div class="metabox__inside">
                {!! \BmContent\Plugins\BmCustomFields\Classes\Fields::renderGroup($fields, $values, 'fields', "fields_{$slug}") !!}
            </div>
        </div>
        <button type="submit" class="bm-btn-submit">Cập nhật</button>
    </form>
</div>
@endsection
