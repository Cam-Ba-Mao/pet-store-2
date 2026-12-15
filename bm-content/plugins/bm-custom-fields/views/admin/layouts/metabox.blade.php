<!-- Metabox for {{ $title }} Section -->
<div class="metabox acf" id="{{ $id }}">
    <div class="metabox__header">
        <h3>{{ $title }}</h3>
        <div class="metabox__actions">
            <a href="#" tooltip="Edit field group">
                <i class="fa-solid fa-gear"></i>
            </a>
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="bm-field-container">
            {!! $content !!}
        </div>
    </div>
</div>
<!-- End div.metabox -->
