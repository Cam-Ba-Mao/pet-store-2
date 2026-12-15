@extends('admin::layouts.admin_layout')
@section('title', 'Kiểm tra dữ liệu bản dịch')
@section('content')
<div class="bm-admin-title">
    <h1>Kiểm tra lỗi trùng lặp nhóm dịch</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}

    <div class="pll-breakdown-box">
        @if($conflicts->count() > 0)
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <p style="color: #d63638; font-weight: 600; margin: 0;">
                    ⚠️ Phát hiện {{ $conflicts->count() }} trường hợp xung đột nhóm bản dịch!
                </p>
                <form action="{{ admin_url('bm-lang/fix-duplicates') }}" method="POST">
                    @csrf
                    <button type="submit" class="bm-btn-submit" onclick="return confirm('Bạn có chắc chắn muốn tự động tách các bài bị trùng nhóm?')">
                        🔧 Sửa lỗi tự động ngay
                    </button>
                </form>
            </div>

            <table class="bm-table-list">
                <thead>
                    <tr>
                        <th>Loại (Taxonomy)</th>
                        <th>Mã nhóm (Group ID)</th>
                        <th>Ngôn ngữ</th>
                        <th>Số bài trùng</th>
                        <th>Danh sách ID bài viết dính lỗi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($conflicts as $item)
                    <tr>
                        <td><code>{{ $item->object_type }}</code></td>
                        <td><strong>{{ $item->translation_group }}</strong></td>
                        <td><span class="badge">{{ strtoupper($item->lang) }}</span></td>
                        <td style="color: red; font-weight: bold;">{{ $item->total_duplicate }}</td>
                        <td><code>{{ $item->post_ids }}</code></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="pll-success">
                ✔ Database sạch 100%! Không phát hiện bất kỳ bài viết nào bị xung đột nhóm dịch.
            </div>
        @endif
    </div>
</div>
@endsection