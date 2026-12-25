(function () {
    // Banner đầu trang
    function initHero() {
        const hero = document.querySelector('.bm-hero__list');
        if (!hero || hero.querySelectorAll('.swiper-slide').length < 2) return;

        new Swiper(hero, {
            speed: 700,
            loop: true,
            autoplay: window.matchMedia('(prefers-reduced-motion: reduce)').matches
                ? false
                : { delay: 5000, disableOnInteraction: false, pauseOnMouseEnter: true },
            pagination: { el: '.bm-hero__pagination', clickable: true },
        });
    }

    // Nút xem thêm sản phẩm
    function initLoadMore() {
        const button = document.querySelector('.bm-load-more-favorite-product');
        if (!button) return;

        button.addEventListener('click', async () => {
            const body = new FormData();
            body.append('action', 'load_more_favorite_product');
            body.append('page', parseInt(button.dataset.page) + 1);
            body.append('lang', bm_vars.current_lang);

            button.classList.add('is-loading');
            button.disabled = true;

            try {
                const res = await BMCore.ajax(bm_vars.ajax_url, body);
                const data = await res.json();

                document.querySelector('.bm-home-products .bm-product__list').insertAdjacentHTML('beforeend', data.html || '');
                button.dataset.page = data.page;
                if (!data.has_more) button.parentElement.remove();
            } catch (error) {
                console.error(error);
            } finally {
                button.classList.remove('is-loading');
                button.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initHero();
        initLoadMore();
    });
})();
