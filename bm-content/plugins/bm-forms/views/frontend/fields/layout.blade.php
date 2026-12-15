@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
@endphp
<div class="bm-field field-layout">
    <div class="bm-layout-row">
        @php
            $columns = $field['columns'] ?? [];
        @endphp
        @for($col = 1; $col <= 2; $col++)
        <div class="bm-layout-column">
            @if(!empty($columns[$col]))
                @foreach($columns[$col] as $childIndex => $childField)
                    @php 
                        $childType = $childField['type'] ?? '';
                        $view = 'bm-forms::frontend.fields.' . ($childType ?? 'text');
                        $field_id = "bm_field_[{$index}][columns][{$col}][{$childIndex}]";
                    @endphp
                    @if (view()->exists($view))
                        @include($view, [
                            'field' => $childField,
                            'field_id' => $field_id,
                            'invalidMessage' => $invalidMessage
                        ])
                    @endif
                @endforeach
            @endif
        </div>
        @endfor
    </div>
</div>