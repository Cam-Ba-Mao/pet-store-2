<!-- resources/views/admin/language/edit.blade.php -->
@extends('admin::layouts.admin_layout')
@section('title', 'Chỉnh sửa / Dịch')
@section('content')

<div class="bm-admin-title"> 
    <h1>Chỉnh sửa dịch thuật</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <!-- Nút Quét Tự Động -->
        <form method="POST" action="{{ admin_url('bm-lang/translate', 'sync') }}">
            @csrf
            <button type="submit" class="bm-btn-submit" style="background-color: #28a569; border-color: #28a569;">
                🔍 Quét & Tự động thêm Key mới
            </button>
        </form>
    </div>
    <!-- 🔥 BỘ LỌC ĐỔI NGÔN NGỮ VÀ FILE NGAY TRONG TRANG EDIT -->
    <form id="filter-lang-file-form" method="GET" action="{{ admin_url('bm-lang/translate', 'edit') }}" style="display: flex; gap: 10px; align-items: center; margin-bottom: 1rem;">
        <div class="bm-field-container bm-translate-filter">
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
            <!-- End div.bm-form-field-->
            <div class="bm-form-field">
                <label class="bm-field-label" for="file">File</label>
                <select name="file" id="file" class="bm-form-control" onchange="document.getElementById('filter-lang-file-form').submit();">
                    @foreach ($availableFiles as $f)
                        <option value="{{ $f }}" {{ $file === $f ? 'selected' : '' }}>
                            {{ $f }}
                        </option>
                    @endforeach
                </select>
            </div>
            <!-- End div.bm-form-field-->
        </div>
    </form>
    <form method="POST" action="{{ admin_url('bm-lang/translate', 'save') }}">
        @csrf
        
        @if(!empty($headerComment))
            <textarea name="header_comment" readonly class="bm-form-control" rows="4" style="font-family: monospace; margin-bottom: 15px; background: #f8f9fa;">{{ $headerComment }}</textarea>
        @endif

        <input type="hidden" name="lang" value="{{ $lang }}">
        <input type="hidden" name="file" value="{{ $file }}">

        <table class="bm-table-list" style="margin-top: 15px;">
            <thead>
                <tr>
                    <th style="width: 30%;">Key</th>
                    <th style="width: 70%;">Giá trị dịch ({{ strtoupper($lang) }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $key => $value)
                    <tr>
                        <td>{{ $key }}</td>
                        <td>
                            <textarea name="translations[{{ $key }}]" rows="2" class="bm-form-control">{{ $value }}</textarea>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" style="text-align: center;">File chưa có dữ liệu dịch thuật.</td>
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