<!-- resources/views/admin/modules/language-admin/edit.blade.php -->
@extends('admin::layouts.admin_layout')
@section('title', 'Chỉnh sửa Dịch thuật')
@section('content')

<div class="bm-admin-title"> 
    <h1>Chỉnh sửa dịch thuật</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <!-- Nút quay lại Index -->
        <a href="{{ admin_url(TAXONOMY, 'index') }}" class="bm-btn-submit" style="background-color: #64748b; text-decoration: none; display: inline-block;">
            ← Danh sách File Ngôn ngữ
        </a>

        <!-- Nút Quét Tự Động -->
        <form method="POST" action="{{ admin_url(TAXONOMY, 'sync') }}">
            @csrf
            <button type="submit" class="bm-btn-submit" style="background-color: #28a569; border-color: #28a569;">
                🔍 Quét & Tự động thêm Key mới
            </button>
        </form>
    </div>

    <!-- BỘ LỌC ĐỔI NGÔN NGỮ VÀ FILE NGAY TRONG TRANG EDIT -->
    <form id="filter-lang-file-form" method="GET" action="{{ admin_url(TAXONOMY, 'edit') }}" style="display: flex; gap: 10px; align-items: center; margin-bottom: 1rem;">
        <div class="bm-field-container bm-translate-filter" style="display: flex; gap: 15px;">
            <div class="bm-form-field">
                <label class="bm-field-label" for="lang">Ngôn ngữ:</label>
                <select name="lang" id="lang" class="bm-form-control" onchange="document.getElementById('filter-lang-file-form').submit();">
                    @foreach ($languages as $l)
                        <option value="{{ $l }}" {{ $lang === $l ? 'selected' : '' }}>
                            {{ strtoupper($l) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="bm-form-field">
                <label class="bm-field-label" for="file">File dịch:</label>
                <select name="file" id="file" class="bm-form-control" onchange="document.getElementById('filter-lang-file-form').submit();">
                    @foreach ($availableFiles as $f)
                        <option value="{{ $f }}" {{ $file === $f ? 'selected' : '' }}>
                            {{ $f }}.php
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ admin_url(TAXONOMY, 'save') }}">
        @csrf
        
        @if(!empty($headerComment))
            <textarea name="header_comment" readonly class="bm-form-control" rows="3" style="font-family: monospace; margin-bottom: 15px; background: #f8f9fa;">{{ $headerComment }}</textarea>
        @endif

        <input type="hidden" name="lang" value="{{ $lang }}">
        <input type="hidden" name="file" value="{{ $file }}">

        <table class="bm-table-list" style="margin-top: 15px; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 35%;">Key</th>
                    <th style="width: 65%;">Giá trị dịch ({{ strtoupper($lang) }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $key => $value)
                    <tr>
                        <td style="font-family: monospace; font-size: 13px; font-weight: 600;">{{ $key }}</td>
                        <td>
                            <textarea name="translations[{{ $key }}]" rows="2" class="bm-form-control">{{ $value }}</textarea>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" style="text-align: center; color: #888; padding: 20px;">File chưa có dữ liệu dịch thuật nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top: 15px;">
            <button type="submit" class="bm-btn-submit">Lưu lại</button>
        </div>
    </form>
</div>
@endsection