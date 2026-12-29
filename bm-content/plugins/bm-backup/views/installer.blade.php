@extends('admin::layouts.admin_layout')
@section('title', 'Bộ cài website')

@php
    $url = fn ($path) => url('bm-admin/bm-backup/installer/' . $path);
    $size = fn ($bytes) => $bytes >= 1073741824 ? round($bytes / 1073741824, 2) . ' GB' : round($bytes / 1048576, 1) . ' MB';
@endphp

@section('content')
<style>
    .bm-installer.bm-admin-content { max-width: 900px; margin: 0; }
    .bm-installer section { margin-bottom: 28px; }
    .bm-installer h2 { font-size: 18px; margin-bottom: 10px; }
    .bm-installer ol { margin: 0 0 0 20px; list-style: decimal; }
    .bm-installer li { margin-bottom: 6px; }
    .bm-installer__item { padding: 16px 0; border-top: 1px solid rgba(128, 128, 128, .3); }
    .bm-installer__item form { display: inline; }
    .bm-installer__actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .bm-installer__muted { opacity: .75; font-size: 13px; }
    .bm-installer code { word-break: break-all; }
    .bm-installer progress { width: 100%; height: 10px; }
    .bm-installer__code { font-size: 16px; font-weight: bold; user-select: all; }
</style>

<div class="bm-admin-title"><h1>Bộ cài website</h1></div>

<div class="bm-admin-content bm-installer">
    {!! bm_admin_notice() !!}

    <section>
        <p>Đóng gói toàn bộ website này để cài ở nơi khác: mã nguồn, ảnh, plugin, giao diện và database. File cài đặt sẽ tự giải nén, nhập database và đổi tên miền.</p>
    </section>

    <section>
        <h2>Tạo bộ cài mới</h2>
        <form id="bi-form">
            <div class="bm-form-field">
                <label class="bm-field-label" for="bi-name">Tên website, dùng để đặt tên file</label>
                <input class="bm-form-control regular-text" id="bi-name" type="text" name="name" maxlength="100" value="{{ get_option('blogname', 'website') }}" required>
            </div>
            @if ($folders)
            <div class="bm-form-field">
                <span class="bm-field-label">Kèm thêm thư mục riêng ở gốc website, không thuộc bm-admin</span>
                @foreach ($folders as $folder)
                    <label style="display: block;"><input type="checkbox" name="folders[]" value="{{ $folder }}"> {{ $folder }}</label>
                @endforeach
            </div>
            @endif
            <button class="bm-btn-submit" type="submit" style="margin-top: 10px;">Tạo bộ cài</button>
        </form>
        <div id="bi-progress" hidden>
            <progress max="100" value="0" aria-label="Tiến độ đóng gói"></progress>
            <p role="status"></p>
        </div>
    </section>

    @if ($packages)
    <section>
        <h2>Bộ cài đã tạo</h2>
        @foreach ($packages as $p)
        <div class="bm-installer__item">
            <strong>{{ $p['name'] }}</strong>
            <span class="bm-installer__muted">{{ \Carbon\Carbon::createFromTimestamp($p['created'], config('app.timezone'))->format('H:i d/m/Y') }}@if ($p['phase'] === 'done'), {{ $size($p['size']) }}@endif</span>
            @if ($p['phase'] === 'done')
                <p>Mã cài đặt: <code class="bm-installer__code">{{ $p['code'] }}</code></p>
                @if ($p['skipped'])
                <details>
                    <summary style="cursor: pointer;">{{ count($p['skipped']) }} mục không có trong gói</summary>
                    <ul>@foreach (array_slice($p['skipped'], 0, 100) as $line)<li><code>{{ $line }}</code></li>@endforeach</ul>
                </details>
                @endif
            @else
                <p>Chưa đóng gói xong.</p>
            @endif
            <div class="bm-installer__actions">
                @if ($p['phase'] === 'done')
                    <a class="bm-btn" href="{{ $url($p['id'] . '/zip') }}">Tải file ZIP</a>
                    <a class="bm-btn" href="{{ $url($p['id'] . '/installer') }}">Tải {{ \BmContent\Plugins\BmBackup\Services\SitePackage::installerName($p) }}</a>
                @else
                    <button class="bm-btn" type="button" data-resume="{{ $p['id'] }}">Làm tiếp</button>
                @endif
                <form action="{{ $url($p['id'] . '/delete') }}" method="POST" onsubmit="return confirm('Xóa bộ cài này?')">
                    @csrf
                    <button class="bm-btn" type="submit">Xóa</button>
                </form>
            </div>
        </div>
        @endforeach
    </section>
    @endif

    <section>
        <h2>Cách cài sang hosting khác</h2>
        <ol>
            <li>Tạo một database trống trên hosting mới và chọn đúng phiên bản PHP, từ 8.3 trở lên.</li>
            <li>Tải hai file ở trên về, rồi đưa cả hai lên thư mục gốc của website mới, thường là <code>public_html</code>. Không giải nén.</li>
            <li>Mở <code>https://ten-mien-moi/install_...php</code>, nhập mã cài đặt và làm theo hướng dẫn.</li>
        </ol>
        <p class="bm-installer__muted" style="margin-top: 10px;">Nếu thư mục đó đang có website bm-admin khác, file cài đặt sẽ báo lỗi 403. Đổi tên file <code>.htaccess</code> cũ rồi mở lại.</p>
        <p class="bm-installer__muted" style="margin-top: 10px;">File ZIP chứa toàn bộ database và khóa của website. Đừng gửi cho người khác, và xóa bộ cài ở đây khi không cần nữa.</p>
    </section>
</div>

<script>
(() => {
    const form = document.getElementById('bi-form'), box = document.getElementById('bi-progress');
    const bar = box.querySelector('progress'), text = box.querySelector('p');
    const base = @json($url('')), token = @json(csrf_token());

    const post = async (path, body) => {
        const response = await fetch(base.replace(/\/$/, '') + '/' + path, {method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'}, body});
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || data.message || 'Máy chủ trả lỗi ' + response.status + '.');
        return data;
    };

    const run = async start => {
        document.querySelectorAll('.bm-installer button').forEach(b => b.disabled = true);
        form.hidden = true;
        box.hidden = false;
        box.scrollIntoView({block: 'center'});
        text.textContent = 'Đang bắt đầu. Hãy giữ trang này mở.';
        try {
            const id = await start();
            for (let state = {}; !state.done;) {
                state = await post(id + '/step');
                bar.value = state.percent;
                text.textContent = state.message + '. Hãy giữ trang này mở.';
            }
            location.reload();
        } catch (error) {
            text.textContent = error.message + ' Tải lại trang rồi bấm "Làm tiếp" để thử lại.';
        }
    };

    form.addEventListener('submit', event => {
        event.preventDefault();
        const data = new FormData(form);
        run(async () => (await post('create', data)).id);
    });
    document.querySelectorAll('[data-resume]').forEach(b => b.addEventListener('click', () => run(async () => b.dataset.resume)));
})();
</script>
@endsection
