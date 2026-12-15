<!-- resources/views/admin/modules/language/index.blade.php -->
@extends('admin::layouts.admin_layout')
@section('title', 'Chỉnh sửa / Dịch')
@section('content')
<div class="bm-admin-title"> 
    <h1>Chỉnh sửa / Dịch ngôn ngữ</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <p>Chọn ngôn ngữ và file cần chỉnh sửa:</p>
    <div class="language-grid">
        @foreach ($langFiles as $lang => $files)
            <div class="language-block">
                <h3>{{ strtoupper($lang) }}</h3>
                <ul>
                    @foreach ($files as $file)
                        <li>
                            <a class="lang-file-link" href="{{ admin_url('bm-lang/translate', 'edit', ['lang' => $lang, 'file' => $file]) }}">
                                {{ $file }}.php
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</div>

<style>
.language-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding: 10px 0;
}

.language-block {
    background: #f4f4f4;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 16px;
    min-width: 220px;
    flex: 1 1 220px;
}

.language-block h3 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 18px;
    border-bottom: 1px solid #ccc;
    padding-bottom: 4px;
}

.language-block ul {
    list-style: none;
    padding-left: 0;
    margin: 0;
}

.language-block li {
    margin-bottom: 8px;
}

.lang-file-link {
    text-decoration: none;
    color: #333;
    padding: 6px 10px;
    display: inline-block;
    background: #e9ecef;
    border-radius: 4px;
    transition: background 0.2s ease;
}

.lang-file-link:hover {
    background: #d6d8db;
}
</style>
@endsection
