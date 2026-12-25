(function () {
    let gallery = null;

    function initGallery() {
        if (!document.querySelector('.bm-product-summary__gallery--list')) return;

        const nav = document.querySelector('.bm-product-summary__gallery--nav');
        const thumbs = nav && new Swiper(nav, {
            slidesPerView: 4.5,
            spaceBetween: 10,
            watchSlidesProgress: true,
            breakpoints: { 576: { slidesPerView: 6 } }
        });

        gallery = new Swiper('.bm-product-summary__gallery--list', thumbs ? { thumbs: { swiper: thumbs } } : {});
    }

    function initRelated() {
        if (!document.querySelector('.bm-product-related__list')) return;

        new Swiper('.bm-product-related__list', {
            slidesPerView: 'auto',
            spaceBetween: 12,
            watchOverflow: true,
            navigation: {
                prevEl: '.bm-product-related__arrow--prev',
                nextEl: '.bm-product-related__arrow--next'
            },
            breakpoints: { 768: { spaceBetween: 24 } }
        });
    }

    // Chọn phân loại: cập nhật giá, mã, ảnh, tồn kho và nút mua
    function initVariations() {
        const variations = window.productVariations;
        if (!variations || !variations.length) return;

        const buttons = [...document.querySelectorAll('[data-attribute]')];
        const labels = [...new Set(buttons.map(button => button.dataset.attribute))];
        const price = document.querySelector('.bm-product-summary__price');
        const sku = document.querySelector('.sku-value');
        const stock = document.querySelector('.bm-product-summary__stock');
        const quantity = document.querySelector('.bm-add-to-cart input[name="quantity"]');
        const ctas = document.querySelectorAll('.bm-add-to-cart .bm-add-to-cart__cta');
        const defaultPrice = price.innerHTML;
        const selected = {};

        buttons.filter(button => button.classList.contains('is-active'))
            .forEach(button => selected[button.dataset.attribute] = button.dataset.value);

        const find = attributes => labels.every(label => attributes[label])
            && variations.find(v => Object.entries(v.attributes).every(([label, value]) => attributes[label] === value));

        function update(moveGallery) {
            const match = find(selected);
            const canBuy = Boolean(match && match.in_stock);

            price.innerHTML = match ? match.price_html : defaultPrice;
            if (sku) sku.textContent = (match && match.sku) || '---';
            if (moveGallery && gallery && match && match.image !== null) gallery.slideTo(match.image);

            ctas.forEach(cta => {
                cta.dataset.variationId = canBuy ? match.id : '';
                cta.disabled = !canBuy;
                if (cta.dataset.text) cta.textContent = canBuy ? cta.dataset.text : cta.dataset.out;
            });

            const left = canBuy && Number(match.manage_stock) ? Number(match.stock_quantity) : 0;
            stock.textContent = left && left <= 5 ? stock.dataset.text.replace(':count', left) : '';

            if (quantity && canBuy) {
                quantity.max = match.max;
                if (Number(quantity.value) > match.max) {
                    quantity.value = match.max;
                    quantity.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }

            buttons.forEach(button => {
                const { attribute, value } = button.dataset;
                const active = selected[attribute] === value;
                const option = find({ ...selected, [attribute]: value });

                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active);
                button.classList.toggle('is-out-stock', !option || !option.in_stock);
            });
        }

        buttons.forEach(button => button.addEventListener('click', () => {
            selected[button.dataset.attribute] = button.dataset.value;
            update(true);
        }));

        update(false);
    }

    document.addEventListener('DOMContentLoaded', () => {
        initGallery();
        initRelated();
        initVariations();
    });
})();
