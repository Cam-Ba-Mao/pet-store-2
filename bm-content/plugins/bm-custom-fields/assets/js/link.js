// Trường Link: chọn liên kết trong hộp thoại, giống WordPress
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('acf-link-modal');
    if (!modal) return;

    const input = name => modal.querySelector(`[data-link="${name}"]`);
    const list = modal.querySelector('.acf-link__results ul');
    const results = modal.querySelector('.acf-link__results');
    const status = modal.querySelector('.acf-link__status');
    const saveButton = modal.querySelector('[data-link-action="save"]');

    let field = null;   // trường đang sửa
    let request = null; // lượt tìm đang chạy
    let page = 0;       // trang đã tải, 0 là chưa tải gì
    let more = true;
    let autoTitle = ''; // tiêu đề tự điền từ mục đã bấm

    /* ---------- Trường trong form ---------- */
    const part = (el, name) => el.querySelector(`[data-part="${name}"]`);

    function setValue(el, { title, url, target }) {
        Object.entries({ title, url, target }).forEach(([name, value]) => part(el, name).value = value);
        el.querySelector('.bm-field-link__title').textContent = title;
        const link = el.querySelector('.bm-field-link__url');
        link.textContent = url;
        link.href = url;
        el.querySelector('.fa-arrow-up-right-from-square').classList.toggle('hide', !target);
        el.classList.toggle('is-empty', !url && !title);
        // Báo cho phần điều kiện hiển thị
        part(el, 'url').dispatchEvent(new Event('change', { bubbles: true }));
    }

    function open(el) {
        field = el;
        input('url').value = part(el, 'url').value;
        input('title').value = part(el, 'title').value;
        input('target').checked = part(el, 'target').value === '_blank';
        input('url').classList.remove('is-invalid');
        saveButton.textContent = el.classList.contains('is-empty') ? 'Thêm liên kết' : 'Cập nhật';
        autoTitle = '';
        input('search').value = '';
        search();
        BMLib.modal(modal.id, { backdrop: false });
        setTimeout(() => input('url').focus(), 100);
    }

    function save() {
        let url = input('url').value.trim();
        if (!url) {
            input('url').classList.add('is-invalid');
            return input('url').focus();
        }
        if (/^www\./i.test(url)) url = 'https://' + url;

        setValue(field, { title: input('title').value.trim(), url, target: input('target').checked ? '_blank' : '' });
        BMLib.modal(modal.id, 'hide');
    }

    /* ---------- Tìm nội dung có sẵn ---------- */
    function search() {
        request?.abort();
        request = null;
        page = 0;
        more = true;
        list.replaceChildren();
        modal.querySelector('.acf-link__notice').hidden = input('search').value.trim() !== '';
        load();
    }

    async function load() {
        if (request || !more) return;
        const current = request = new AbortController();
        status.textContent = 'Đang tải...';
        try {
            const query = new URLSearchParams({ s: input('search').value.trim(), page: page + 1 });
            const response = await fetch(`${modal.dataset.search}?${query}`, { signal: current.signal, headers: { Accept: 'application/json' } });
            const data = await response.json();
            page++;
            more = data.more;
            list.append(...data.items.map(row));
            status.textContent = list.children.length ? '' : 'Không tìm thấy nội dung nào.';
        } catch (error) {
            if (error.name === 'AbortError') return;
            more = false;
            status.textContent = 'Không tải được danh sách, hãy thử lại.';
        }
        if (request === current) request = null;
    }

    function row(item) {
        const li = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.url = item.url;
        const title = document.createElement('span');
        title.textContent = item.title || '(không có tiêu đề)';
        const info = document.createElement('small');
        info.textContent = item.info;
        button.append(title, info);
        li.append(button);
        return li;
    }

    function pick(button) {
        list.querySelector('.is-selected')?.classList.remove('is-selected');
        button.classList.add('is-selected');
        input('url').value = button.dataset.url;
        input('url').classList.remove('is-invalid');
        // Tiêu đề tự gõ thì giữ nguyên
        if (['', autoTitle].includes(input('title').value)) {
            input('title').value = autoTitle = button.firstChild.textContent;
        }
    }

    /* ---------- Sự kiện ---------- */
    document.addEventListener('click', e => {
        const el = e.target.closest('.bm-field-link');
        if (!el) return;
        if (e.target.closest('.bm-field-link__remove')) {
            setValue(el, { title: '', url: '', target: '' });
        } else if (e.target.closest('.bm-field-link__select, .bm-field-link__edit')) {
            open(el);
        }
    });

    modal.addEventListener('click', e => {
        const button = e.target.closest('li button');
        const action = e.target.closest('[data-link-action]')?.dataset.linkAction;
        if (button) pick(button);
        if (action === 'cancel') BMLib.modal(modal.id, 'hide');
        if (action === 'save') save();
    });

    list.addEventListener('dblclick', e => e.target.closest('button') && save());

    modal.addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !e.target.matches('[data-link="url"], [data-link="title"]')) return;
        e.preventDefault();
        save();
    });

    let timer;
    input('search').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });

    results.addEventListener('scroll', () => {
        if (results.scrollTop + results.clientHeight > results.scrollHeight - 60) load();
    });
});
