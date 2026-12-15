@extends('admin::layouts.admin_layout')
@section('title', 'Sửa Entry')

@section('content')
<div class="bm-admin-title">
    <h1>Sửa Entry: #{{ $entry->id }} của form "{{ $entry->form->title }}"</h1>
</div>

<div class="bm-admin-content">
    <form action="{{ url('bm-admin/bm-forms/entries/update/' . $entry->id) }}" method="POST">
        @csrf

        <table class="bm-form-table">
            @foreach ($entry->data as $key => $field)
                @php
                    $value = $field['value'] ?? '';
                    if (is_array($value)) {
                        $value = implode(', ', $value);
                    }
                @endphp

                <tr>
                    <th>
                        <label>{{ $field['label'] ?? $key }}</label>
                    </th>
                    <td>
                        <input 
                            type="text"
                            name="data[{{ $key }}][value]"
                            class="bm-form-control"
                            value="{{ $value }}"
                        >
                    </td>
                </tr>
            @endforeach
        </table>

        <button type="submit" class="bm-btn-submit">Cập nhật</button>
    </form>
</div>
@endsection
