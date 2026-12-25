@extends('admin::layouts.admin_layout')
@section('title', 'Danh sách chưa có ngôn ngữ')
@section('content')
<div class="bm-admin-title">
    <h1>{{ ucfirst(str_replace('_', ' ', $type)) }} chưa có ngôn ngữ</h1>
</div>
<div class="bm-admin-content">
    <div class="pll-breakdown-box is-centered">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tiêu đề / Tên</th>
                    <th>Slug</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td>{{ $item->title ?? $item->name ?? '(Không có)' }}</td>
                    <td>{{ $item->slug }}</td>
                    <td>{{ $item->created_at }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4">✔ Không còn mục nào thiếu.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
