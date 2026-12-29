{{-- Form cài plugin hoặc giao diện bằng file ZIP. Cần $kind: plugins | themes --}}
@if (session('user_role') === 'administrator')
<details class="bm-package-upload" style="margin-bottom: 20px;">
    <summary class="bm-btn" style="display: inline-block; cursor: pointer;">{{ __('admin::global.Tải lên file ZIP') }}</summary>
    <form action="{{ admin_url($kind, 'upload') }}" method="POST" enctype="multipart/form-data" style="margin-top: 12px;">
        @csrf
        <p style="margin-bottom: 10px;"><input type="file" name="package" accept=".zip" required></p>
        <p style="margin-bottom: 10px;">
            <label>
                <input type="checkbox" name="overwrite" value="1">
                {{ __('admin::global.Thay bản đang có nếu trùng. Bản cũ được giữ trong storage/app/backups') }}
            </label>
        </p>
        <button class="bm-btn" type="submit">{{ __('admin::global.Cài đặt') }}</button>
        <p class="bm-description">
            {{ __('admin::global.Chỉ cài file từ nguồn bạn tin tưởng, vì mã trong đó có toàn quyền trên website.') }}
            {{ __('admin::global.Dung lượng tối đa') }}: {{ (int) floor(\Illuminate\Http\UploadedFile::getMaxFilesize() / 1048576) }} MB.
        </p>
    </form>
</details>
@endif
