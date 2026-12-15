(function () {
    function handleScrollToTop() {
        const scrollBtn = document.querySelector('.bm-scroll-to-top');

        if (!scrollBtn) return;

        scrollBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (typeof BMLib !== 'undefined' && BMLib.scrollTo) {
                BMLib.scrollTo('body');
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        let isScrolling = false; 

        const updateScrollVisuals = () => {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;

            if (scrollTop > 100) {
                scrollBtn.classList.add('visible');
            } else {
                scrollBtn.classList.remove('visible');
            }

            isScrolling = false;
        };

        window.addEventListener('scroll', () => {
            if (!isScrolling) {
                isScrolling = true;
                requestAnimationFrame(updateScrollVisuals);
            }
        }, { passive: true });
    }
            
    document.addEventListener('DOMContentLoaded',function(e) {
        handleScrollToTop();
    });
})();
