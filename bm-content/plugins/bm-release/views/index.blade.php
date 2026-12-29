@extends('admin::layouts.admin_layout')
@section('title', 'Phát hành bản cập nhật')

@php
    $labels = ['draft' => 'Bản nháp', 'published' => 'Đang phát hành'];
    $size = fn ($bytes) => $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : ceil($bytes / 1024) . ' KB';
    $url = fn ($path) => url('bm-admin/bm-release/' . $path);
    // Chưa chọn được thì mở sẵn core
    $selected = old('source', request('source'));
    $selected = is_string($selected) && isset($items[$selected]) ? $selected : 'core';
    $current = $items[$selected];
@endphp

@section('content')
<style>
    .bm-release section { margin-bottom: 28px; }
    .bm-release h2 { font-size: 18px; margin-bottom: 10px; }
    .bm-release__scroll { overflow-x: auto; }
    .bm-release table { width: 100%; border-collapse: collapse; }
    .bm-release th, .bm-release td { padding: 9px 12px; text-align: left; vertical-align: top; border-bottom: 1px solid rgba(128, 128, 128, .3); }
    .bm-release td form { display: inline-block; margin: 0 4px 4px 0; }
    .bm-release td .bm-btn { white-space: nowrap; }
    .bm-release code { font-size: 12px; word-break: break-all; }
    .bm-release__muted { opacity: .75; font-size: 13px; }
    .bm-release__form { max-width: 760px; }
    .bm-release__row { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0 16px; }
</style>

<div class="bm-admin-title"><h1>Phát hành bản cập nhật</h1></div>

<div class="bm-admin-content bm-release">
    {!! bm_admin_notice() !!}

    <section>
        <h2>Máy chủ cập nhật</h2>
        @if ($isServer)
            <p style="margin-bottom: 10px;">Website này đang là máy chủ cập nhật tại <code>{{ $server }}</code>. Bản nào bạn bấm Phát hành, website khác sẽ thấy ở lần kiểm tra tới.</p>
        @else
            <p style="margin-bottom: 10px;"><strong>Website này chưa phải máy chủ cập nhật.</strong> Các website khác hỏi bản mới ở <code>{{ $server }}</code>. Hãy đặt website này (kèm plugin BM Phát hành) lên tên miền đó rồi phát hành từ đó.</p>
        @endif
        <form action="{{ $url('check') }}" method="POST" style="margin-bottom: 10px;">
            @csrf
            <button class="bm-btn" type="submit">Kiểm tra máy chủ</button>
        </form>
        @if (!$isServer)
        <details>
            <summary style="cursor: pointer;">Tên miền đó không chạy bm-admin?</summary>
            <p style="margin: 10px 0;">Tải bộ file PHP thuần, giải nén rồi đưa thư mục <code>bm-cms</code> lên hosting. Mỗi lần phát hành phải tải và chép lại.
                @if ($pending && $canExport) <strong>Có thay đổi chưa tải.</strong> @endif</p>
            <form action="{{ $url('export') }}" method="POST">
                @csrf
                <button class="bm-btn" type="submit" @disabled(!$canExport)>Tải bộ file</button>
            </form>
        </details>
        @endif
    </section>

    <section>
        <h2>Core và plugin</h2>
        <div class="bm-release__scroll">
            <table>
                <thead><tr><th>Tên</th><th>Mã nguồn</th><th>Đang phát hành</th><th>Tình trạng</th><th></th></tr></thead>
                <tbody>
                @foreach ($items as $key => $item)
                    <tr>
                        <td><strong>{{ $item['name'] }}</strong><br><span class="bm-release__muted">{{ $item['folder'] }}</span></td>
                        <td>{{ $item['version'] }}</td>
                        <td>{{ $item['published']['version'] ?? 'Chưa có' }}</td>
                        <td>
                            @if (!$item['valid'])
                                {{ basename($item['manifest']) }} không đọc được
                            @elseif (!$item['released'])
                                Chưa đóng gói lần nào
                            @elseif ($item['changed'])
                                <strong>Mã đã sửa sau lần đóng gói gần nhất</strong>
                            @else
                                Không có thay đổi mới
                            @endif
                        </td>
                        <td><a class="bm-btn" href="{{ url('bm-admin/bm-release') . '?' . http_build_query(['source' => $key]) }}#tao-ban-moi">Tạo bản mới</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section id="tao-ban-moi">
        <h2>Tạo bản mới: {{ $current['name'] }}</h2>
        <form class="bm-release__form" action="{{ $url('build') }}" method="POST">
            @csrf
            <input type="hidden" name="source" value="{{ $selected }}">
            <div class="bm-release__row">
                <div class="bm-form-field">
                    <label class="bm-field-label" for="rl-version">Phiên bản</label>
                    <input class="bm-form-control" id="rl-version" type="text" name="version" value="{{ old('version', $current['next']) }}" pattern="\d+\.\d+\.\d+" required>
                </div>
                <div class="bm-form-field">
                    <label class="bm-field-label" for="rl-date">Ngày phát hành</label>
                    <input class="bm-form-control" id="rl-date" type="date" name="release_date" value="{{ old('release_date', date('Y-m-d')) }}" required>
                </div>
                <div class="bm-form-field">
                    <label class="bm-field-label" for="rl-php">PHP tối thiểu</label>
                    <input class="bm-form-control" id="rl-php" type="text" name="requires_php" value="{{ old('requires_php', $current['info']['requires_php'] ?? '') }}" placeholder="8.2">
                </div>
                @if ($current['type'] === 'plugin')
                <div class="bm-form-field">
                    <label class="bm-field-label" for="rl-core">Core tối thiểu</label>
                    <input class="bm-form-control" id="rl-core" type="text" name="requires_core" value="{{ old('requires_core', $current['info']['requires_core'] ?? '') }}" placeholder="1.1.0">
                </div>
                @endif
            </div>
            <div class="bm-form-field">
                <label class="bm-field-label" for="rl-log">Thay đổi, mỗi dòng một mục</label>
                <textarea class="bm-form-control" id="rl-log" name="changelog" rows="5" style="width: 100%;" required>{{ old('changelog') }}</textarea>
            </div>
            @if ($current['type'] === 'plugin')
            <div class="bm-form-field">
                <label class="bm-field-label" for="rl-setting">Hướng dẫn cài đặt (HTML), hiện trong "Xem chi tiết"</label>
                <textarea class="bm-form-control" id="rl-setting" name="setting" rows="4" style="width: 100%;">{{ old('setting', $current['setting']) }}</textarea>
            </div>
            @endif
            <p style="margin: 10px 0;">
                <label><input type="checkbox" name="with_sources" value="1" @checked(old('with_sources'))> Kèm mã nguồn SCSS và JS chưa biên dịch (<code>html/src</code>)</label>
            </p>
            <button class="bm-btn-submit" type="submit">Đóng gói bản nháp</button>
            <p class="bm-description">
                Số phiên bản mới sẽ được ghi vào <code>{{ basename($current['manifest']) }}</code> của {{ $current['folder'] }} trên website này.
                @if ($current['type'] === 'core')
                    Gói chỉ có thư mục <code>bm-admin</code>. Các file ngoài thư mục đó như <code>.htaccess</code>, <code>index.php</code>, <code>vendor</code> phải chép riêng.
                @endif
            </p>
        </form>
    </section>

    <section>
        <h2>Lịch sử phát hành</h2>
        @if (!$releases)
            <p>Chưa có bản nào.</p>
        @else
        <div class="bm-release__scroll">
            <table>
                <thead><tr><th>Bản</th><th>Thay đổi</th><th>Gói</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                @foreach ($releases as $release)
                    @php $title = $release['name'] . ' ' . $release['version']; @endphp
                    <tr>
                        <td><strong>{{ $title }}</strong><br><span class="bm-release__muted">{{ $release['release_date'] }}</span></td>
                        <td>@foreach ($release['changelog'] as $line)<div>{{ $line }}</div>@endforeach</td>
                        <td>{{ $size($release['size']) }}, {{ $release['files'] }} file
                            <br><code title="SHA-256: {{ $release['sha256'] }}">{{ substr($release['sha256'], 0, 12) }}…</code></td>
                        <td>{{ $labels[$release['status']] ?? $release['status'] }}</td>
                        <td>
                            <a class="bm-btn" href="{{ $url($release['id'] . '/download') }}">Tải về</a>
                            @if ($release['status'] === 'draft')
                                <form action="{{ $url($release['id'] . '/publish') }}" method="POST">@csrf<button class="bm-btn" type="submit">Phát hành</button></form>
                                <form action="{{ $url($release['id'] . '/delete') }}" method="POST" data-confirm="Xóa bản nháp {{ $title }}?">@csrf<button class="bm-btn" type="submit">Xóa</button></form>
                            @else
                                <form action="{{ $url($release['id'] . '/withdraw') }}" method="POST" data-confirm="Ngừng phát hành {{ $title }}? Website đã cập nhật vẫn giữ bản này.">@csrf<button class="bm-btn" type="submit">Ngừng phát hành</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>
</div>
<script>
document.querySelectorAll('.bm-release form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
});
</script>
@endsection
