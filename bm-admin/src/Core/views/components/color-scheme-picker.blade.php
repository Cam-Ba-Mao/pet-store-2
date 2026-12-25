{{-- Chọn bảng màu admin. $current: mã đang dùng; $preview: đổi màu trang ngay khi chọn --}}
<div class="color-scheme-picker" @if($preview ?? false) data-preview @endif>
    @foreach(admin_color_schemes() as $key => $scheme)
        <label class="scheme-option">
            <input type="radio" name="admin_color" value="{{ $key }}" @checked($current === $key)>
            <span>{{ $scheme['label'] }}</span>
            <div class="preview-palette">
                @foreach($scheme['colors'] as $color)
                    <span style="background: {{ $color }}"></span>
                @endforeach
            </div>
        </label>
    @endforeach
</div>
