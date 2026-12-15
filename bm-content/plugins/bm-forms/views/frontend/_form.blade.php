<?php
    $lang = frontend_locale();
    $submitText = $lang == 'vi' ? 'Gửi' : 'Submit';
?>
<script>
    window.bmFormLang = "{{ $lang }}";
</script>
<div class="bm-form-response-message" id="bm-form-message-{{ $form->id }}" style="display: none;"></div>

@if (!empty($form->fields) && is_array($form->fields))
    <form action="/bm-ajax" method="POST" class="bm-frontend-form" id="bmform-{{ $form->id }}" data-lang="{{ $lang }}" novalidate>
        @csrf
        <input type="hidden" name="action" value="bmforms_submit">
        <input type="hidden" name="form_id" value="{{ $form->id }}">
        <input type="hidden" name="bm_upload_token" value="{{ session()->getId() }}">
        @if (!isset($showTitle) || $showTitle)
            <h3>{{ $form->title }}</h3>
        @endif
        <div class="bm-field-container">
            @foreach ($form->fields as $index => $field)
                @php
                    $view = 'bm-forms::frontend.fields.' . ($field['type'] ?? 'text');
                    $field_id = 'bm_field_' . $form->id . '_' . $index;
                @endphp
                @if (view()->exists($view))
                    @include($view, [
                        'field' => $field,
                        'field_id' => $field_id,
                    ])
                @endif
            @endforeach
            @if(!empty($form->recaptcha) && $form->recaptcha == '1')
                <div class="bm-field bm-captcha">
                    {!! google_recaptcha_verify_form() !!}
                </div>
            @endif
        </div>

        <input type="hidden" name="bm_start" value="{{ time() }}">

        <div style="display:none">
            <label for="bm_hp">Leave this field empty</label>
            <input type="text" name="bm_hp" id="bm_hp" autocomplete="off">
        </div>
        
        <div class="bm-submit-container">
            <button type="submit" class="bm-submit">
                <span class="bm-submit-text">{{ $submitText }}</span>
                <span class="bm-spinner" style="display: none;"></span>
            </button>
        </div>
    </form>
@else
    <p>Form này chưa có trường nào được định nghĩa.</p>
@endif