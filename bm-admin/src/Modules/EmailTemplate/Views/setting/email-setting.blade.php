@extends('admin::layouts.admin_layout')
@section('title', 'Tùy chọn Email Template')
@section('content')
<div class="bm-admin-title">
    <h1>Tùy chọn Email Template</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url('options', 'updatePost') }}">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
					<label for="pic_nophoto">Ảnh nophoto</label>				
                </th>
                <td>
                    {{ form_field_upload('pic_nophoto', $picNoPhoto ?? '', $fUpload); }}
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                </th>
            </tr>
        </table>
    </form>
</div>
@endsection
