var news = {
	doAction: (event, selector, callback) => {
		document.addEventListener(event, function (e) {
			const target = e.target.closest(selector);
			if (!target) return;

			e.preventDefault();

			if (typeof callback === 'function') {
				callback(target);
			} else {
				fetch(target.href)
					.then(res => res.text())
					.then(response => {
						// Sau khi lấy dữ liệu từ link (response)
						fetch(window.location.href)
							.then(res => res.text())
							.then(html => {
								const parser = new DOMParser();
								const doc = parser.parseFromString(html, 'text/html');

								const newContent = doc.querySelector('.content');
								const content = document.querySelector('.content');

								if (content && newContent) {
									content.innerHTML = newContent.innerHTML;

									// Gọi lại ws.dropdown cho tất cả <select>
									content.querySelectorAll('select').forEach(e => ws.dropdown(e));

									// Nếu response có thuộc tính "notice" thì prepend vào .content
									try {
										const json = JSON.parse(response);
										if (json.notice) {
											const temp = document.createElement('div');
											temp.innerHTML = json.notice;
											content.prepend(temp.firstElementChild);
										}
									} catch {
										// response không phải JSON => bỏ qua
									}

									// Xóa tooltip
									document.querySelectorAll('.tooltip').forEach(t => t.remove());
								}
							});
					});
			}
		});
	},
	categoryAdder: () => {
		const box = document.getElementById('category-adder');
		if (!box) return;

		// Nút mở form thêm category
		const addNewBtn = box.querySelector('.taxonomy-add-new');
		if (addNewBtn) {
			addNewBtn.addEventListener('click', () => {
				const addForm = box.querySelector('.category-add');
				addForm.classList.toggle('ws-hidden-child');
				const input = box.querySelector('[name=newcategory]');
				if (input) input.focus();
			});
		}

		// Nút submit thêm category
		const submitBtn = box.querySelector('#category-add-submit');
		if (submitBtn) {
			submitBtn.addEventListener('click', () => {
				const metabox = box.closest('.metabox');
				const nameInput = box.querySelector('[name=newcategory]');
				const parentSelect = box.querySelector('[name=newcategory_parent]');

				const name = nameInput ? nameInput.value.trim() : '';
				const parentid = parentSelect && parentSelect.value ? parentSelect.value : null;

				if (!name) {
					if (nameInput) nameInput.focus();
					return;
				}

				// CHUYỂN THÀNH AJAX THUẦN (FETCH)
                const bodyData = new URLSearchParams({
                    _token: bm_vars.csrf_token,
                    action: 'add_category',
                    taxonomy: bm_vars.taxonomy,
                    screen_id: bm_vars.screen_id,
                    name: name
                });
                if (parentid) bodyData.append('parentid', parentid);

                fetch(bm_vars.ajax_url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: bodyData
                })
                .then(res => res.json())
                .then(response => {
                    const catId = response.data.cat_id;
					const parentId = response.data.parent_id || null;

					// Tạo <li> mới
					const newItem = document.createElement('li');
					newItem.innerHTML = `
						<label>
							<input type="checkbox" name="categories[]" value="${catId}" checked>
							<input type="radio" name="cat_id" value="${catId}">
						</label>
					`;
					newItem.querySelector('label').append(name);

					if (parentId) {
						// Tìm category cha
						const parentCheckbox = metabox.querySelector(`.ul-select input[type="checkbox"][value="${parentId}"]`);
						if (parentCheckbox) {
							let parentLi = parentCheckbox.closest('li');
							let subMenu = parentLi.querySelector('.ul-select-sub');
							if (!subMenu) {
								subMenu = document.createElement('ul');
								subMenu.classList.add('ul-select-sub');
								parentLi.appendChild(subMenu);
							}
							subMenu.appendChild(newItem);
						}
					} else {
						// Thêm vào root list
						const rootList = metabox.querySelector('.ul-select');
						if (rootList) rootList.prepend(newItem);
					}

					// Reset form thêm category
					if (nameInput) {
						nameInput.value = '';
						nameInput.focus();
					}

					if (parentSelect) {
						// Hủy SlimSelect cũ nếu có
						if (parentSelect.slim) {
							parentSelect.slim.destroy();
						}

						// Thay thế select mới
						parentSelect.outerHTML = response.data.list_cat;

						// Khởi tạo lại dropdown
						const newSelect = document.getElementById('newcategory_parent');
						if (newSelect) ws.dropdown(newSelect);
					}
                })
                .catch(err => console.error('Fetch Error:', err));
			});
		}
	},

	tagAdder: () => {
		const metabox = document.getElementById('post-tag');
		const jaxtag = document.getElementById('jaxtag');

		if (!metabox || !jaxtag) return;

		// Click ngoài danh sách gợi ý thì xóa (danh sách được nạp sau nên phải tìm lúc click)
		document.addEventListener('click', (e) => {
			const taglist = jaxtag.querySelector('.jaxtag__list');
			if (taglist && !taglist.contains(e.target)) {
				taglist.remove();
			}
		});

		// Thêm tag mới
		document.addEventListener('click', (e) => {
			if (!e.target.classList.contains('tagadd')) return;

			const tagInput = jaxtag.querySelector('.bm-form-control');
			const tagchecklist = metabox.querySelector('.tagchecklist');
			if (!tagInput.value) {
				tagInput.focus();
				return;
			}

			const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

			// CHUYỂN THÀNH AJAX THUẦN (FETCH)
            const list = jaxtag.querySelector('.jaxtag__list');
            if (list) list.remove();

            const bodyData = new URLSearchParams({
                _token: bm_vars.csrf_token,
                action: 'add-tag',
                taxonomy: bm_vars.taxonomy,
                screen_id: bm_vars.screen_id,
                name: tagInput.value
            });
            tag_ids.forEach(id => bodyData.append('tag_ids[]', id));

            fetch(bm_vars.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                credentials: 'include',
                body: bodyData
            })
            .then(res => res.json())
            .then(response => {
                tagInput.value = '';
                tagInput.focus();
                tagchecklist.outerHTML = response.data.list_tag;
            })
            .catch(err => console.error('Fetch Error:', err));
		});

		// Xóa tag
		document.addEventListener('click', (e) => {
			if (!e.target.classList.contains('remove-tag-icon')) return;
			const item = e.target.parentNode;
			item.style.opacity = '0';
			setTimeout(() => item.remove(), 100);
		});

		// Gợi ý tag khi gõ (sử dụng debounce gốc)
        document.addEventListener('keyup', core.delay(function(e) {
            if (e.target.name !== 'newtag') return;
            const value = e.target.value;

            if (value.length > 1) {
                const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

                e.target.classList.add('is-loading-input');

                // CHUYỂN THÀNH AJAX THUẦN (FETCH)
                const bodyData = new URLSearchParams({
                    _token: bm_vars.csrf_token,
                    action: 'add-tag',
                    taxonomy: bm_vars.taxonomy,
                    screen_id: bm_vars.screen_id,
                    name: value,
                    type: 'search'
                });
                tag_ids.forEach(id => bodyData.append('tag_ids[]', id));

                fetch(bm_vars.ajax_url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: bodyData
                })
                .then(res => res.json())
                .then(response => {
                    const oldList = jaxtag.querySelector('.jaxtag__list');
                    if (response.data.list) {
                        if (oldList) oldList.outerHTML = response.data.list;
                        else jaxtag.insertAdjacentHTML('beforeend', response.data.list);
                    }
                    e.target.classList.remove('is-loading-input');
                })
                .catch(err => {
                    console.error('Fetch Error:', err);
                    e.target.classList.remove('is-loading-input');
                });
            } else {
                const oldList = jaxtag.querySelector('.jaxtag__list');
                if (oldList) oldList.remove();
            }
        }));

		// Click vào gợi ý tag
		document.addEventListener('click', (e) => {
			if (!e.target.closest('.jaxtag__list button')) return;
			const btn = e.target.closest('.jaxtag__list button');
			const value = btn.textContent + ', ';
			jaxtag.querySelector('.jaxtag__inner [name="newtag"]').value = value;
			const list = jaxtag.querySelector('.jaxtag__list');
			if (list) list.remove();
		});

		// Mở danh sách tag cloud
		document.addEventListener('click', (e) => {
			if (!e.target.classList.contains('tagcloud-link')) return;

			const box = e.target.parentNode;
			const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

			if (box.classList.contains('is-open')) {
				box.classList.remove('is-open');
				const divSelect = box.querySelector('.div-select');
				if (divSelect) divSelect.remove();
			} else {
				e.target.classList.add('is-loading');
                const list = jaxtag.querySelector('.jaxtag__list');
                if (list) list.remove();

                // CHUYỂN THÀNH AJAX THUẦN (FETCH)
                const bodyData = new URLSearchParams({
                    _token: bm_vars.csrf_token,
                    action: 'add-tag',
                    taxonomy: bm_vars.taxonomy,
                    screen_id: bm_vars.screen_id,
                    type: 'list'
                });
                tag_ids.forEach(id => bodyData.append('tag_ids[]', id));

                fetch(bm_vars.ajax_url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: bodyData
                })
                .then(res => res.json())
                .then(response => {
                    box.classList.add('is-open');
                    if (response.data.list) {
                        box.insertAdjacentHTML('beforeend', response.data.list);
                    }
                    e.target.classList.remove('is-loading');
                })
                .catch(err => {
                    console.error('Fetch Error:', err);
                    e.target.classList.remove('is-loading');
                });
			}
		});

		// Click vào tag trong tag cloud
        document.addEventListener('click', (e) => {
            if (!e.target.classList.contains('tag-cloud-link')) return;

            const name = e.target.textContent;
            const tagchecklist = metabox.querySelector('.tagchecklist');
            const input = jaxtag.querySelector('[name="newtag"]');
            input.focus();

            const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

            // CHUYỂN THÀNH AJAX THUẦN (FETCH)
            const bodyData = new URLSearchParams({
                _token: bm_vars.csrf_token,
                action: 'add-tag',
                taxonomy: bm_vars.taxonomy,
                screen_id: bm_vars.screen_id,
                name: name
            });
            tag_ids.forEach(id => bodyData.append('tag_ids[]', id));

            fetch(bm_vars.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                credentials: 'include',
                body: bodyData
            })
            .then(res => res.json())
            .then(response => {
                tagchecklist.outerHTML = response.data.list_tag;
                const list = jaxtag.querySelector('.jaxtag__list');
                if (list) list.remove();
            })
            .catch(err => console.error('Fetch Error:', err));
        });
	},

	init: () => {
		news.categoryAdder();
		news.tagAdder();

		// Enter / Escape trong khung sửa nhanh: chỉ đăng ký một lần
		document.addEventListener('keydown', (ev) => {
			const editjs = document.getElementById('editjs');
			if (!editjs) return;

			if (ev.key === 'Enter' && ev.target.tagName !== 'TEXTAREA') {
				ev.preventDefault();
				editjs.querySelector('.btn-submit')?.click();
			} else if (ev.key === 'Escape') {
				editjs.querySelector('.btn-cancel')?.click();
			}
		});

		news.doAction('click', '.row-action-editjs', (el) => {
			const rowitem = el.closest('tr.row-item');
			const tablelist = rowitem.closest('table');
			const colspan = rowitem.querySelectorAll('td').length;
			let rowid = Number(rowitem.id.replace('row_', ''));
			let editjs = document.getElementById('editjs');

			const autoStyle = (tablelist, action = 'remove') => {
				if (tablelist) {
					tablelist.querySelectorAll('thead th').forEach(th => {
						if (action === 'set') {
							th.style.width = `${th.offsetWidth}px`;
						} else {
							th.removeAttribute('style');
						}
					});
				}
			};

			// POST bằng fetch
			autoStyle(tablelist, 'set');
			fetch(el.href, {
				method: 'POST',
				credentials: 'same-origin', 
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': bm_vars.csrf_token,
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: JSON.stringify({
					_token: bm_vars.csrf_token,
					colspan: colspan,
					action: "editjs"
				})
			})
				.then(res => res.json())
				.then(response => {
					if (editjs) {
						document.querySelectorAll('tr.hide').forEach(tr => tr.classList.remove('hide'));
						editjs.remove();
					}

					const row = document.getElementById('row_' + rowid);
					row.insertAdjacentHTML('afterend', response.template);

					editjs = document.getElementById('editjs');
					const firstInput = editjs.querySelector('input');
					if (firstInput) firstInput.focus();

					editjs.querySelectorAll('select').forEach(s => ws.dropdown(s));
					row.classList.add('hide');

					// Nút cancel
					const cancelBtn = editjs.querySelector('.btn-cancel');
					if (cancelBtn) {
						cancelBtn.addEventListener('click', (ev) => {
							ev.preventDefault();
							editjs.style.transition = 'opacity 0.2s';
							editjs.style.opacity = '0';
							setTimeout(() => {
								editjs.remove();
								const msg = document.getElementById('message');
								if (msg) msg.remove();
								document.querySelectorAll('tr.hide').forEach(tr => tr.classList.remove('hide'));
								autoStyle(tablelist, 'remove');
							}, 200);
						});
					}

					// Nút submit
					const submitBtn = editjs.querySelector('.btn-submit');
					if (submitBtn) {
						submitBtn.addEventListener('click', (ev) => {
							ev.preventDefault();
							const form = submitBtn.closest('form');
							const formData = new FormData(form);
							formData.append('_token', bm_vars.csrf_token);

							fetch(response.action, {
								method: 'POST',
								credentials: 'same-origin',
								headers: {
									'X-Requested-With': 'XMLHttpRequest',
								},
								body: formData,
							})
								.then(res => res.json())
								.then(() => {
									fetch(window.location.href)
										.then(res => res.text())
										.then(doc => {
											const parser = new DOMParser();
											const newDoc = parser.parseFromString(doc, 'text/html');
											const newContent = newDoc.querySelector('.bm-admin-content');
											const content = document.querySelector('.bm-admin-content');

											if (newContent && content) {
												content.innerHTML = newContent.innerHTML;
												content.querySelectorAll('select').forEach(s => ws.dropdown(s));
												autoStyle(tablelist, 'remove');
											}
										});
								});
						});
					}
				});
		});
	}
};

// Khi DOM sẵn sàng
document.addEventListener('DOMContentLoaded', () => {
    if(document.body.classList.contains('module-post') || document.body.classList.contains('module-page')) {
	    news.init();
    }
});