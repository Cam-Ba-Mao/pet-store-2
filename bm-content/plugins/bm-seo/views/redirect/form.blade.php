@php
    $redirect = $redirect ?? null;
@endphp
<table class="bm-form-table">
    <tbody>
        <tr>
            <th scope="row">
                <label for="old_url">URL cũ <span class="text-danger">*</span></label>
            </th>
            <td>
                <div class="input-group group-url group-url-old">
                    <label class="input-group-addon bg-gray" for="old_url">{{ url('/'); }}/</label>
                    <input class="bm-form-control" type="text" name="old_url"
                        value="{{ old('old_url', ($redirect->old_url ?? '') === '/' ? '' : $redirect->old_url ?? '') }}"
                        id="old_url">
                </div>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="new_url">URL mới <span class="text-danger">*</span></label>
            </th>
            <td>
                <div class="input-group group-url group-url-new">
                    <label class="input-group-addon bg-gray" for="new_url">{{ url('/'); }}/</label>
                    <input class="bm-form-control" type="text" name="new_url"
                        value="{{ old('new_url', ($redirect->new_url ?? '') === '/' ? '' : $redirect->new_url ?? '') }}"
                        id="new_url">
                </div>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="method">Phương thức chuyển hướng</label>
            </th>
            <td>
                <select class="bm-form-control" id="method" name="method">
                    @foreach(['auto', 'refresh', 'location'] as $m)
                        <option value="{{ $m }}" {{ old('method', $redirect->method ?? '') == $m ? 'selected' : '' }}>
                            {{ ucfirst($m) }}
                        </option>
                    @endforeach
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="status_code">Mã phản hồi</label>
            </th>
            <td>
                <select class="bm-form-control" id="status_code" name="status_code">
                    @foreach([301, 302, 303] as $code)
                        <option value="{{ $code }}" {{ old('status_code', $redirect->status_code ?? 301) == $code ? 'selected' : '' }}>
                            {{ $code }}
                        </option>
                    @endforeach
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="is_active">Kích hoạt</label>
            </th>
            <td>
                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $redirect->is_active ?? false) ? 'checked' : '' }}>
            </td>
        </tr>
        @if(isset($redirect) && $redirect->browser)
        <tr>
            <th scope="row"><label>Trình duyệt / Thiết bị ghi nhận:</label></th>
            <td>
                <strong>{{ $redirect->browser }}</strong> - {{ $redirect->os_device }} 
                <br>
                <small class="text-muted">User Agent gốc: {{ $redirect->user_agent }}</small>
            </td>
        </tr>
        @endif
        <tr>
            <th scope="row"></th>
            <td>
                <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">{{ isset($redirect) ? 'Sửa chuyển hướng URL' : 'Thêm chuyển hướng URL' }}</button>
            </td>
        </tr>
    </tbody>
</table>