@extends('admin::layouts.admin_layout')
@section('title', 'Sửa nhóm quyền')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa nhóm quyền</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $role->id, TYPENOW) }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="role_name">Tên nhóm</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" id="role_name" type="text" name="role_name" value="{{ $role->role_name ?? '' }}" required="1">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="role_key">Vai trò</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" id="role_key" type="text" name="role_key" value="{{ $role->role_key ?? '' }}" readonly>
                    </td>
                </tr>
                <tr>
                    <th scope="row" colspan="2">
                        <button class="bm-btn-submit" name="submitted" type="submit">Cập nhật</button>
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection
