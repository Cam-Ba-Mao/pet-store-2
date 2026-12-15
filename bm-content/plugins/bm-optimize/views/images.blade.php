@extends('admin::layouts.admin_layout')
@section('title', 'Nén & Cấu hình Hình ảnh')
@section('content')
<div class="bm-admin-title">
    <h1>Cấu hình Hình ảnh</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('bm-optimize/images') }}" method="post" accept-charset="utf-8">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="bm_optimaze_enable_webp">Đổi hình qua WebP</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="bm_optimaze_enable_webp" type="checkbox" name="bm_optimaze_enable_webp" value="1" {{ get_option('bm_optimaze_enable_webp') == 1 ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="bm_optimaze_resize_images">Tự động điều chỉnh kích thước ảnh (Width/Height)</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="bm_optimaze_resize_images" type="checkbox" name="bm_optimaze_resize_images" value="1" {{ get_option('bm_optimaze_resize_images') == 1 ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="bm_optimaze_max_width">Chiều rộng tối đa (Max Width - px)</label>
                    </th>
                    <td>
                        <input type="number" id="bm_optimaze_max_width" name="bm_optimaze_max_width" class="bm-form-control" value="{{ get_option('bm_optimaze_max_width') ?? 932 }}" placeholder="932">
                    </td>
                </tr>
                <tr>
                    <th scope="row" colspan="2">
                        <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection