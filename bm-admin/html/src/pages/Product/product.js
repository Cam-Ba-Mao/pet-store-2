document.addEventListener("DOMContentLoaded", function () {
	UPLOAD.init();
	UPLOAD.popup('gallery');
});

var UPLOAD = {
	box: function (name) {
		return document.querySelector('#gallery-box-' + name);
	},

	popup: function (name) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var btn = box.querySelector('.btn-popup');
		if (!btn) return;

		btn.addEventListener('click', function (e) {
			e.preventDefault();

			const fileManagerUrl = this.getAttribute('href');
			const iframe = document.getElementById('bm-filemanager-iframe');

			if (iframe && window.BMLib) {
				iframe.src = fileManagerUrl;

				BMLib.modal('bm-filemanager-modal', {
					show: true,
					backdrop: true,
					animation: 'fade',
					onClose: () => {
						iframe.src = ''; // Reset iframe khi đóng
					}
				});
			}
		});
	},

	change: function (name) {
		var input = document.getElementById(name);
		if (!input) return;
		var str = input.value.trim();
		var arr = [];

		if (str.startsWith('[')) {
			arr = JSON.parse(str);
		} else if (str) {
			arr.push(str);
		}

		UPLOAD.html(name, arr);
		UPLOAD.setVal(name);
	},

	html: function (name, arr) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var galleries = box.querySelector('.galleries');
		if (!galleries) {
			galleries = document.createElement('div');
			galleries.className = 'galleries';
			box.prepend(galleries);
		}

		var count = galleries.querySelectorAll('.gallery-item').length;

		arr.forEach((v, i) => {
			i += count;
			var val = v.replace(UPLOAD_URL, '');
			var cls = 'gallery-item gallery-item-' + i;

			var item = document.createElement('div');
			item.className = cls;

			var title = v.replace(/^.*?([^\/]+)\..+?$/, '$1');
			var inner = document.createElement('div');
			inner.className = 'inner';

			var img = document.createElement('img');
			img.src = v;

			var btn = document.createElement('button');
			btn.className = 'del button';
			btn.addEventListener('click', () => UPLOAD.del(name, i));

			var inputTitle = document.createElement('input');
			inputTitle.type = 'hidden';
			inputTitle.value = title;
			inputTitle.name = name + '[' + i + '][title]';

			var inputVal = document.createElement('input');
			inputVal.type = 'hidden';
			inputVal.value = val;
			inputVal.name = name + '[' + i + '][value]';

			inner.appendChild(img);
			inner.appendChild(btn);
			inner.appendChild(inputTitle);
			inner.appendChild(inputVal);
			item.appendChild(inner);
			galleries.appendChild(item);
		});
	},

	del: function (name, id) {
		var box = UPLOAD.box(name);
		if (!box) return;

		if (id !== 'all') {
			var item = box.querySelector('.gallery-item-' + id);
			if (item) item.remove();
		} else {
			var galleries = box.querySelector('.galleries');
			if (galleries) galleries.remove();
		}
		UPLOAD.setVal(name);
	},

	setVal: function (name) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var items = box.querySelectorAll('.gallery-item');
		var input = box.querySelector('#' + name);
		if (!input) return;

		if (items.length) {
			var arr = [];
			items.forEach((e, i) => {
				var img = e.querySelector('img');
				img.onclick = function () {
					UPLOAD.editName(name, i);
				};
				var btn = e.querySelector('.button');
				btn.onclick = function () {
					UPLOAD.del(name, i);
				};

				e.className = 'gallery-item gallery-item-' + i;
				var inputTitle = e.querySelector('input[type="hidden"]:nth-of-type(1)');
				var inputValue = e.querySelector('input[type="hidden"]:nth-of-type(2)');
				inputTitle.name = 'gallery[' + i + '][title]';
				inputValue.name = 'gallery[' + i + '][value]';

				var src = img.getAttribute('src');
				var picture = src.replace(UPLOAD_URL, '');
				arr.push(picture);
			});
			input.value = arr.join();
		} else {
			input.value = '';
			var galleries = box.querySelector('.galleries');
			if (galleries) galleries.remove();
		}

		UPLOAD.setBtn(name);
	},

	setBtn: function (name) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var btnSubmit = box.querySelector('.btn-submit');
		if (!btnSubmit) return;

		if (box.querySelectorAll('.gallery-item').length) {
			if (!box.querySelector('.btn-del-all')) {
				var uploadBtn = box.querySelector('.upload-btn');
				if (!uploadBtn) return;

				var btnDelAll = btnSubmit.cloneNode(true);
				btnDelAll.textContent = 'Xoá tất cả ảnh';
				btnDelAll.href = 'javascript:void(0);';
				btnDelAll.className = 'button btn-del-all';
				btnDelAll.addEventListener('click', () => UPLOAD.del(name, 'all'));
				uploadBtn.appendChild(btnDelAll);
			}
		} else {
			var btnDelAll = box.querySelector('.btn-del-all');
			if (btnDelAll) btnDelAll.remove();
		}
	},

	setName: function (f, name, id) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var item = box.querySelector('.gallery-item-' + id);
		if (item) {
			var input = item.querySelector('input[type="hidden"]');
			if (input) input.value = f.value;
		}

		if (document.activeElement) {
			document.activeElement.blur();
		}

		// Đóng modal sửa tiêu đề nếu có
		if (window.BMLib) {
			BMLib.modal('bm-edit-title-modal', 'hide');
		}
	},

	editName: function (name, id) {
		var box = UPLOAD.box(name);
		if (!box) return;

		var item = box.querySelector('.gallery-item-' + id);
		if (!item) return;

		// Tạo hoặc lấy modal dùng chung cho việc sửa tiêu đề
		let modalEl = document.getElementById('bm-edit-title-modal');
		if (!modalEl) {
			modalEl = document.createElement('div');
			modalEl.className = 'bm-modal fade';
			modalEl.id = 'bm-edit-title-modal';
			modalEl.innerHTML = `
				<div class="bm-modal-content" style="max-width: 500px;">
					<div class="bm-modal-head">
						<h5 class="modal-title">Sửa tiêu đề ảnh</h5>
						<span class="bm-close"><i class="bm-close__icon"></i></span>
					</div>
					<div class="bm-modal-body" id="bm-edit-title-body"></div>
				</div>
			`;
			document.body.appendChild(modalEl);
		}

		var clone = item.cloneNode(true);
		clone.querySelectorAll('.del, .edit-name').forEach(el => el.remove());

		var group = document.createElement('div');
		group.className = 'input-group';
		group.style.marginTop = '15px';

		var input = document.createElement('input');
		input.className = 'bm-form-control edit-name';
		input.type = 'text';
		input.value = clone.querySelector('input[type="hidden"]').value;
		input.addEventListener('change', function () {
			UPLOAD.setName(this, name, id);
		});

		var label = document.createElement('label');
		label.className = 'input-group-addon bg-gray';
		label.textContent = 'Tiêu đề';

		group.appendChild(label);
		group.appendChild(input);
		clone.appendChild(group);

		const modalBody = modalEl.querySelector('#bm-edit-title-body');
		modalBody.innerHTML = '';
		modalBody.appendChild(clone);

		if (window.BMLib) {
			BMLib.modal('bm-edit-title-modal', 'show');
		}
	},

	init: function () {
		document.querySelectorAll('.gallery-box').forEach((e) => {
			var name = e.id.substring(12);
			UPLOAD.setVal(name);
		});
	}
};