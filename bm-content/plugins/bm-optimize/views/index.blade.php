@extends('admin::layouts.admin_layout')
@section('title', 'BM-Optimize')
@section('content')
<div class="bm-admin-title">
    <h1>BM-Optimize</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'minify') }}" method="post" accept-charset="utf-8">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="bm_optimaze_minify_enable">Bật tắt Minify</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="bm_optimaze_minify_enable" type="checkbox" name="bm_optimaze_minify_enable" value="1" {{ get_option('bm_optimaze_minify_enable') == 1 ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection