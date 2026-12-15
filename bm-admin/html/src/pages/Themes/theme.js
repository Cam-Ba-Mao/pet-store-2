// const themes = [
//     {
//         img: './images/screenshot.png',
//         title: 'PetStore',
//         version: '1.0',
//         author: 'Cầm Bá Mão',
//         description: [
//             'Pet Store là giao diện thiết kế tối ưu cho các cửa hàng bán sản phẩm thú cưng.',
//             'Giao diện hỗ trợ trải nghiệm mượt mà trên mọi thiết bị...',
//             'Phù hợp cho các shop thú cưng, spa, doanh nghiệp...'
//         ]
//     },
//     {
//         img: './images/screenshot.png',
//         title: 'Twenty Twenty-Four',
//         version: '2.1',
//         author: 'WordPress Team',
//         description: [
//             'Một theme hiện đại, đa mục đích...',
//             'Thiết kế linh hoạt, tối ưu Gutenberg...',
//         ]
//     },
//     {
//         img: './images/screenshot.png',
//         title: 'Twenty Twenty-Three',
//         version: '2.0',
//         author: 'WordPress Team',
//         description: [
//             'Theme nhẹ, tối ưu tốc độ...',
//             'Phù hợp blog và các trang đơn giản...',
//         ]
//     }
// ];
const themes = window.themeData;

function modalTheme() {
    const modal = document.querySelector('.bm-single-theme');
    const themeItems = document.querySelectorAll('.bm-theme-item');
    const btnClose = document.querySelector('.bm-single-theme__close');
    const btnPrev = document.querySelector('.bm-single-theme__arrow--prev');
    const btnNext = document.querySelector('.bm-single-theme__arrow--next');

    // Các element trong modal
    const imgEl = document.querySelector('.theme-screenshots img');
    const nameEl = document.querySelector('.theme-name');
    const versionEl = document.querySelector('.theme-version');
    const authorEl = document.querySelector('.theme-author a');
    const descBox = document.querySelector('.theme-description');
    const currentLabel = document.querySelector('.current-label');
    const bottomBtn = document.querySelector('.bm-single-theme__bottom .bm-btn');

    if (!modal || !themeItems.length || !imgEl || !nameEl || !versionEl || !authorEl || !descBox || !currentLabel || !bottomBtn) {
        // console.warn('Theme modal elements missing!');
        return;
    }

    let currentIndex = 0;

    // Hàm render theme vào modal
    function loadTheme(index) {
        const t = themes[index];
        console.log(t);

        imgEl.src = t.screenshot;
        nameEl.childNodes[0].nodeValue = t.name + " "; // giữ span version
        versionEl.textContent = "Phiên bản: " + t.version;
        authorEl.textContent = t.author;
        authorEl.href = t.author_uri || "#";

        // render description <p>
        descBox.innerHTML = "";
        t.description.forEach(p => {
            const el = document.createElement('p');
            el.textContent = p;
            descBox.appendChild(el);
        });

        // Nút activate
        if (t.is_active) {
            bottomBtn.textContent = "Đang kích hoạt";
            bottomBtn.classList.add("disabled");
            bottomBtn.onclick = null;
        } else {
            bottomBtn.textContent = "Kích hoạt";
            bottomBtn.classList.remove("disabled");
            bottomBtn.onclick = function () {
                const form = document.querySelector(`form input[value="${t.slug}"]`)?.closest("form");
                if (form) form.submit();
            }
        }

        // ⭐ Ẩn/hiện current-label
        currentLabel.style.display = t.is_active ? "inline-block" : "none";
    }

    // Click từng theme → mở modal
    themeItems.forEach((item) => {
        item.addEventListener('click', function (e) {
            // Nếu click vào form hoặc button trong form thì không mở modal
            if (e.target.closest('form')) return;

            currentIndex = parseInt(item.dataset.index) || 0;
            loadTheme(currentIndex);
            modal.classList.add('active');
        });
    });

    // Close modal
    btnClose.addEventListener('click', function () {
        modal.classList.remove('active');
    });

    // Click ngoài modal
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });

    // Prev / Next
    btnPrev.addEventListener('click', function () {
        currentIndex = (currentIndex - 1 + themes.length) % themes.length;
        loadTheme(currentIndex);
    });

    btnNext.addEventListener('click', function () {
        currentIndex = (currentIndex + 1) % themes.length;
        loadTheme(currentIndex);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    if(document.body.classList.contains('module-themes')) {
        modalTheme();
    }
});
