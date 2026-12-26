// Trường Tệp tin và Thư viện ảnh.
// Media trả đường dẫn về ô ..._pick, ở đây chuyển sang ô chính hoặc thêm vào danh sách ảnh.
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('bm-filemanager-modal');
    const iframe = document.getElementById('bm-filemanager-iframe');
    const toPath = url => url.startsWith(UPLOAD_URL) ? url.slice(UPLOAD_URL.length) : url;
    let gallery = null; // thư viện ảnh đang mở Media

    function setFile(field, path) {
        const link = field.querySelector('.bm-field-file__name');
        field.querySelector('[name]').value = path;
        link.href = /^https?:/.test(path) ? path : UPLOAD_URL + path;
        link.querySelector('span').textContent = path.split('/').pop();
        link.classList.toggle('hide', !path);
        field.querySelector('.bm-field-file__remove').classList.toggle('hide', !path);
    }

    function addImage(field, url) {
        const item = document.createElement('div');
        item.className = 'bm-field-gallery__item';
        item.innerHTML = '<img alt=""><button type="button" class="bm-field-gallery__remove" aria-label="Bỏ ảnh">&times;</button><input type="hidden">';
        item.querySelector('img').src = url;
        item.querySelector('input').name = field.dataset.name + '[]';
        item.querySelector('input').value = toPath(url);
        field.querySelector('.bm-field-gallery__items').append(item);
    }

    // Nút trong khung Media để thêm một lúc nhiều ảnh đã tick
    const insertButton = document.createElement('button');
    insertButton.type = 'button';
    insertButton.className = 'bm-btn bm-field-gallery-insert hide';
    insertButton.textContent = 'Thêm các ảnh đã tick';
    insertButton.addEventListener('click', () => {
        const ticked = iframe.contentDocument.querySelectorAll('.bm-item.bm-is-tick[data-file-url]');
        if (!ticked.length) return alert('Hãy tick vào ô chọn ở góc từng ảnh trước.');

        ticked.forEach(item => addImage(gallery, item.dataset.fileUrl));
        BMLib.modal(modal.id, 'hide');
    });
    modal?.querySelector('.modal-title')?.after(insertButton);

    // Bấm thẳng vào một file trong Media
    document.addEventListener('change', e => {
        const field = e.target.id?.endsWith('_pick') && e.target.closest('[data-media]');
        if (!field || !e.target.value) return;

        if (field.dataset.media === 'file') {
            setFile(field, toPath(e.target.value));
        } else {
            addImage(field, e.target.value);
        }
        e.target.value = '';
    });

    document.addEventListener('click', e => {
        if (e.target.closest('.btn-upload')) {
            gallery = e.target.closest('.bm-field-gallery');
            insertButton.classList.toggle('hide', !gallery);
        } else if (e.target.closest('.bm-field-gallery__remove')) {
            e.target.closest('.bm-field-gallery__item').remove();
        } else if (e.target.closest('.bm-field-file__remove')) {
            setFile(e.target.closest('.bm-field-file'), '');
        }
    });

    // Bắt đầu kéo ảnh nào thì bật sắp xếp cho thư viện đó, nên hàng mới của bộ lặp cũng kéo được
    document.addEventListener('pointerdown', e => {
        const items = e.target.closest('.bm-field-gallery__items');
        if (items && !Sortable.get(items)) Sortable.create(items, { animation: 150, draggable: '.bm-field-gallery__item' });
    }, true);
});
