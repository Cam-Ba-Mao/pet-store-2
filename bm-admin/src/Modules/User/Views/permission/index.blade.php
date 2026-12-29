@extends('admin::layouts.admin_layout')
@section('title', 'Quyền hạn nhóm')

@section('content')
<div class="bm-admin-title"> 
    <h1>Quyền hạn nhóm "{{ $roleName }}"</h1>
</div>

<div class="bm-admin-content">
{!! bm_admin_notice() !!}
<form method="GET" action="">
    <div class="bm-field-container">
        <div class="bm-form-field">
            <label class="bm-field-label" for="role">Chọn vai trò:</label>
            <select name="role" id="role" onchange="this.form.submit()" class="bm-form-control">
                @foreach($roles as $r)
                    <option value="{{ $r->role_key }}" {{ $r->role_key == $role ? 'selected' : '' }}>
                        {{ $r->role_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</form>

<hr style="margin: 1rem 0;">

<form method="POST" action="{{ admin_url(TAXONOMY, 'updatePermission', '', TYPENOW) }}">
    @csrf
    <input type="hidden" name="role" value="{{ $role }}">

    <div class="bm-table-responsive">
        <table class="bm-table-list" id="manage">
            <thead>
                <tr>
                    <th>Module / Action</th>
                    <th colspan="{{ max(array_map('count', $moduleActions)) }}">Action</th>
                </tr>
            </thead>

            <tbody>
            @foreach($modules as $module)
            <tr>
                <td>{{ ucfirst($module) }}</td>
                @foreach($moduleActions[$module] as $action)
                    @php
                        $isChecked = isset($permissions[$module][$action]) && $permissions[$module][$action];
                    @endphp
                    <td>
                        <input type="checkbox" name="permissions[{{ $module }}][{{ $action }}]" 
                            class="check-box" 
                            data-module="{{ $module }}" 
                            data-action="{{ $action }}" 
                            {{ $isChecked ? 'checked' : '' }}>
                        {{ ['publish' => 'Xuất bản', 'edit_others' => 'Sửa bài của người khác'][$action] ?? ucfirst($action) }}
                    </td>
                @endforeach
            </tr>
            @endforeach
            </tbody>

        </table>
    </div>

    <button type="submit" class="bm-btn-submit">Lưu phân quyền</button>
</form>

<script>
    // Check theo action (cột)
    document.querySelectorAll('.check-action').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            let action = this.dataset.action;
            document.querySelectorAll(`.check-box[data-action="${action}"]`).forEach(box => {
                box.checked = this.checked;
            });
        });
    });

    // Check theo module (hàng)
    document.querySelectorAll('.check-module').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            let module = this.dataset.module;
            document.querySelectorAll(`.check-box[data-module="${module}"]`).forEach(box => {
                box.checked = this.checked;
            });
        });
    });
</script>

</div>
@endsection
