@extends('admin::layouts.admin_layout')
@section('title', __('themes::themes.Tùy chỉnh giao diện'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __('themes::themes.Tùy chỉnh giao diện') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url('themes', 'setting') }}">
        @csrf
        @foreach ($sections as $title => $fields)
        <h2>{{ $title }}</h2>
        <table class="bm-form-table">
            @foreach ($fields as $key => $field)
            @php
                $type = $field['type'] ?? 'text';
                $value = old($key, get_theme_option($key));
            @endphp
            <tr>
                <th scope="row"><label for="{{ $key }}">{{ $field['label'] }}</label></th>
                <td>
                    @if ($type === 'image')
                        {{ form_field_upload($key, $value ?? '') }}
                    @elseif ($type === 'textarea')
                        <textarea class="bm-form-control regular-text" name="{{ $key }}" id="{{ $key }}" rows="3">{{ $value }}</textarea>
                    @elseif ($type === 'color')
                        <input type="color" name="{{ $key }}" id="{{ $key }}" value="{{ $value }}" style="width:64px;height:40px;padding:4px;cursor:pointer">
                    @else
                        <input class="bm-form-control regular-text" type="{{ in_array($type, ['number', 'url']) ? $type : 'text' }}" name="{{ $key }}" id="{{ $key }}" value="{{ $value }}" @if ($type === 'number') min="1" @endif>
                    @endif
                    @if (!empty($field['description']))
                    <p class="bm-description">{{ $field['description'] }}</p>
                    @endif
                </td>
            </tr>
            @endforeach
        </table>
        @endforeach
        <p>
            <input class="bm-btn-submit" type="submit" value="{{ __('themes::themes.Lưu thay đổi') }}">
        </p>
    </form>
</div>
@endsection
