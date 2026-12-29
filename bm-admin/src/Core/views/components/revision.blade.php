@extends('admin::layouts.admin_layout')
@section('title', 'Bản sửa của ' . $item->title)
@section('content')
<div class="bm-admin-title">
    <h1>Bản sửa lúc {{ \Carbon\Carbon::parse($revision->created_at)->format('H:i d/m/Y') }}</h1>
    <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}">Quay lại trang sửa</a>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @if ($same)
        <p>Bản này giống nội dung hiện tại.</p>
    @else
        <p>Dòng đỏ có trong nội dung hiện tại và sẽ mất đi, dòng xanh có trong bản sửa và sẽ được đưa trở lại.</p>
        @foreach ($diffs as $label => $lines)
            @if (collect($lines)->contains(fn ($line) => $line[0] !== '='))
                <h3>{{ $label }}</h3>
                <div class="bm-diff">
                    @foreach ($lines as [$type, $text])
                        <div class="{{ ['=' => '', '-' => 'bm-diff__del', '+' => 'bm-diff__add'][$type] }}">{{ $type === '=' ? '' : $type }} {{ $text }}</div>
                    @endforeach
                </div>
            @endif
        @endforeach
        <form action="{{ admin_url(TAXONOMY, 'restoreRevision', $revision->id) }}" method="POST" style="margin-top: 16px;">
            @csrf
            <button class="bm-btn-submit" type="submit">Khôi phục bản này</button>
        </form>
    @endif
</div>
<style>
    .bm-diff { border: 1px solid #ccd0d4; background: #fff; color: #1d2327; font-family: monospace; font-size: 13px; overflow-wrap: anywhere; }
    .bm-diff > div { padding: 3px 10px; white-space: pre-wrap; }
    .bm-diff__del { background: #fbe3e4; }
    .bm-diff__add { background: #e0f4e3; }
</style>
@endsection
