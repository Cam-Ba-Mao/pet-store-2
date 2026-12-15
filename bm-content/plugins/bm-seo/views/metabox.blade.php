<script>
    const wordLength = function(name, minLength, maxLength){
        const self = document.querySelector('[name='+name+']');
        if (self) {
            const parent = self.parentNode;
            const wordLength = self.value.length;
            const span = parent.querySelector('.word_length');
            span.innerHTML = wordLength;
            span.classList.remove('orange', 'red');
            if (wordLength && (wordLength < minLength)) {
                span.classList.remove('red');
                span.classList.add('orange');
            }
            if (wordLength && (wordLength > maxLength)) {
                span.classList.remove('orange');
                span.classList.add('red');
            }
        }
    };
    document.addEventListener('DOMContentLoaded', function(event) {
        wordLength('seo_title', 50, 70);
        wordLength('meta_desc', 120, 160);
    });
    document.addEventListener('keyup', function(event){
        wordLength('seo_title', 50, 70);
        wordLength('meta_desc', 120, 160);
    });
</script>
<div class="metabox" id="post-seo">
    <div class="metabox__header">
        <h3>Thông tin thẻ SEO</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="friendly_title">Meta Title</label>
                <input class="bm-form-control" type="text" id="friendly_title" name="seo_title" value="{{ $object->seo_title ?? '' }}" >
                <p class="bm-description">Thẻ tiêu đề trang hiệu quả phải dài từ 10-60 ký tự, bao gồm cả dấu cách. <span class="word_length orange">8</span></p>
            </div>
            <div class="bm-form-field">
                <label class="bm-field-label" for="metadesc">Meta Description</label>
                <textarea class="bm-form-control" id="metadesc" name="meta_desc" cols="40" rows="3" style="height: 72px; overflow: hidden;">{{ $object->meta_desc ?? '' }}</textarea>
                <p class="bm-description">Thẻ Meta Description hiệu quả phải dài từ 160-300 ký tự, ngắn gọn và chứa các từ khóa tốt nhất. <span class="word_length">0</span></p>
            </div>
        </div>
    </div>
</div>