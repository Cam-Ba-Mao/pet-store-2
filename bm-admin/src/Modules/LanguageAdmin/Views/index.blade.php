<!-- resources/views/admin/modules/language-admin/index.blade.php -->
@extends('admin::layouts.admin_layout')
@section('title', 'Quản lý Ngôn ngữ')
@section('content')

<div class="bm-admin-title"> 
    <h1>Chỉnh sửa / Dịch ngôn ngữ</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    
    <div style="margin-bottom: 20px;">
        <!-- Nút Quét & Đồng bộ ngôn ngữ ngay tại trang Index -->
        <form method="POST" action="{{ admin_url(TAXONOMY, 'sync') }}">
            @csrf
            <button type="submit" class="bm-btn-submit" style="background-color: #28a569; border-color: #28a569;">
                🔍 Quét & Tự động thêm Key mới
            </button>
        </form>
    </div>

    <p style="margin-bottom: 15px; color: #555;">Chọn ngôn ngữ và file cần chỉnh sửa:</p>

    <div class="language-grid">
        @foreach ($langFiles as $lang => $files)
            <div class="language-block">
                <h3>🌐 {{ strtoupper($lang) }}</h3>
                <ul>
                    @forelse ($files as $item)
                        <li>
                            <a class="lang-file-link" href="{{ admin_url(TAXONOMY, 'edit', ['lang' => $lang, 'file' => $item['file']]) }}">
                                <span class="file-name">📄 {{ $item['file'] }}.php</span>
                                <span class="source-badge {{ $item['source'] === 'core' ? 'badge-core' : 'badge-module' }}">
                                    {{ $item['source'] === 'core' ? 'Core' : $item['source'] }}
                                </span>
                            </a>
                        </li>
                    @empty
                        <li style="color: #888; font-style: italic;">Chưa có file ngôn ngữ nào.</li>
                    @endforelse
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
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 16px;
    min-width: 260px;
    flex: 1 1 260px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.language-block h3 {
    margin-top: 0;
    margin-bottom: 12px;
    font-size: 16px;
    font-weight: 600;
    color: #1e293b;
    border-bottom: 2px solid #f1f5f9;
    padding-bottom: 8px;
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
    color: #334155;
    padding: 8px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.2s ease;
}

.lang-file-link:hover {
    background: #edf2f7;
    border-color: #cbd5e1;
}

.source-badge {
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 500;
}

.badge-core {
    background: #e0f2fe;
    color: #0369a1;
}

.badge-module {
    background: #fef3c7;
    color: #b45309;
}
</style>
@endsection