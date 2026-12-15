@extends('admin::layouts.admin_layout')
@section('title', 'Danh sách chưa có ngôn ngữ')
@section('content')
<div class="bm-admin-title">
    <h1>{{ ucfirst(str_replace('_', ' ', $type)) }} chưa có ngôn ngữ</h1>
</div>
<div class="bm-admin-content">
    <div class="pll-breakdown-box">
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
<style>
    .pll-wizard-content {
        background: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .13);
        margin: 0 0 20px;
        overflow: hidden;
        padding: 2em;
        text-align: left;
    }

    .pll-wizard-content h4 {
        color: #666;
        font-weight: 500;
        font-size: 16px;
        margin: 0 0 20px;
        padding: 0;
    }

    .pll-wizard-content p {
        color: #666;
        font-size: 1em;
        line-height: 1.75em;
        margin: 20px 0;
    }

    .pll-wizard-content form {
        margin: 20px 0;
    }

    .pll-success {
        background: #e6ffed;
        border: 1px solid #b7f5c7;
        color: #2d662d;
        font-weight: 500;
        margin: 20px 0;
        padding: 10px;
    }

    .pll-breakdown-box {
        margin-top: 30px;
        background: #fff;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,.1);
    }

    .pll-breakdown-box table {
        width: 100%;
        border-collapse: collapse;
    }

    .pll-breakdown-box table th,
    .pll-breakdown-box table td {
        padding: 10px 12px;
        border-bottom: 1px solid #eee;
        text-align: center;
    }

    .pll-breakdown-box table th {
        background: #fafafa;
        font-weight: 600;
    }

</style>
@endsection
