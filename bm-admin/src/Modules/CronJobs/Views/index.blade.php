@extends('admin::layouts.admin_layout')
@section('title', 'Tác vụ định kỳ (Cron Jobs)')

@section('content')
    <div class="bm-admin-title"> 
        <h1>Tác vụ định kỳ (Cron Jobs)</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">
                @php 
                    $views = apply_filters('views_edit-'.SCREEN_ID, []) ?: []; 
                @endphp
                <ul class="subsubsub">
                    @php foreach($views as $key => $view) : @endphp
                        <li class="{{ $key }}">{!! $view !!}</li>
                    @php endforeach @endphp
                </ul>
                <div class="search-box" id="search-box">
                    <input class="bm-form-control text-search" type="text" name="keyword" value="{{ request('keyword') }}">
                    <input class="bm-btn btn-search" type="submit" name="search" value="Tìm tác vụ">
                </div>
            </div>
            {{ admin_table_list($data) }}
        </form>
        {{-- 🔥 Form ẩn đặt bên ngoài form chính --}}
        @foreach($data as $cron)
            <form id="schedule-form-{{ $cron->id }}" 
                  action="{{ admin_url(TAXONOMY, 'action', 'updateSchedule/' . $cron->id) }}" 
                  method="POST" style="display: none;">
                @csrf
                <input type="hidden" name="schedule" id="schedule-input-{{ $cron->id }}" value="">
            </form>   
            <form id="next-run-form-{{ $cron->id }}" 
                  action="{{ admin_url(TAXONOMY, 'action', 'updateNextRun/' . $cron->id) }}" 
                  method="POST" style="display: none;">
                @csrf
                <input type="hidden" name="next_run" id="next-run-input-{{ $cron->id }}" value="">
            </form>
        @endforeach
    </div>
    <script>
        window.submitCronSchedule = function(id, value) {
            const input = document.getElementById("schedule-input-" + id);
            const form = document.getElementById("schedule-form-" + id);
            if (input && form) {
                input.value = value;
                form.submit();
            }
        };

        window.submitCronNextRun = function(id, value) {
            const input = document.getElementById("next-run-input-" + id);
            const form = document.getElementById("next-run-form-" + id);
            if (input && form) {
                input.value = value;
                form.submit();
            }
        };
    </script>
@endsection