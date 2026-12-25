(function(){
	var comment = {
		// Gửi thao tác của một dòng bình luận lên máy chủ
		request: function (el, action) {
			const rowid = Number(el.closest("tr.row-item").id.substring(4));

			return fetch(el.href, {
				method: "POST",
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': bm_vars.csrf_token,
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: JSON.stringify({
					_token: bm_vars.csrf_token,
					id: rowid,
					action: action
				})
			}).then(res => res.json());
		},

		fadeIn: function (el) {
			if (!el) return;
			el.style.opacity = 0;
			el.style.transition = "opacity 0.3s";
			setTimeout(() => (el.style.opacity = 1), 10);
		},

		// Mở khung trả lời / sửa nhanh ngay dưới dòng
		openRow: function (el, action) {
			const opened = document.getElementById("replyrow");
			if (opened) {
				BMEditor.remove(opened);
				opened.remove();
			}

			comment.request(el, action).then(response => {
				const row = document.getElementById("row_" + response.id);
				if (!row) return;

				document.documentElement.scrollTo({ top: row.offsetTop - 40, behavior: "smooth" });
				row.insertAdjacentHTML("afterend", response.html);

				const reply = document.getElementById("replyrow");
				if (reply) {
					comment.fadeIn(reply);
					comment.loadScripts(reply);
					BMEditor.init(reply);
				}
			}).catch(err => console.error(err));
		},

		// Đổi trạng thái: approved, unapproved, spam, unspam
		changeStatus: function (el, action) {
			const form = el.closest("form");
			const row = el.closest("tr.row-item");
			const rowId = row.id;

			comment.request(el, action).then(response => {
				if (response.html) {
					row.outerHTML = response.html;
					comment.fadeIn(document.getElementById(rowId));
				}
				if (response.subsubsub) {
					const sub = form.querySelector(".subsubsub");
					if (sub) sub.outerHTML = response.subsubsub;
				}
			}).catch(err => console.error(err));
		},

		loadScripts: function(container) {
			container.querySelectorAll('script').forEach(oldScript => {
				const newScript = document.createElement('script');
				if (oldScript.src) {
					newScript.src = oldScript.src;
				} else {
					// Bọc script cục bộ trong IIFE
					newScript.text = `(function(){${oldScript.textContent}})();`;
				}
				document.body.appendChild(newScript);
				oldScript.remove();
			});
		},

		init: function () {
			const emailField = document.getElementById('is_email');
			if (emailField) {
				emailField.addEventListener('change', (e) => {
					const el = e.currentTarget;
					const field = document.getElementById('field-mailtmp');
					if (Number(el.value)) {
						field.classList.remove('hide');
					} else {
						field.classList.add('hide');
					}
				});
			}

			// Gán sự kiện click động (nút xóa dùng do_delete() ngay trong HTML)
			document.addEventListener("click", function (e) {
				const target = e.target.closest("a.row-action");
				if (!target) return;

				if (target.classList.contains("row-action-replyto")) {
					e.preventDefault();
					const notice = "Bạn chắc chắn làm điều này?\nNhững bình luận mà bạn thay đổi sẽ bị mất.";
					if (document.getElementById("replyrow") && !confirm(notice)) return;
					comment.openRow(target, "replyto");
					return;
				}

				if (target.classList.contains("row-action-editjs")) {
					e.preventDefault();
					core.loader(300);
					comment.openRow(target, "editjs");
					return;
				}

				const action = ["approved", "unapproved", "spam", "unspam"]
					.find(name => target.classList.contains("row-action-" + name));
				if (action) {
					e.preventDefault();
					comment.changeStatus(target, action);
				}
			});

			// Làm sạch thẻ thead/tfoot
			document.querySelectorAll("thead .manage-column.column-content, tfoot .manage-column.column-content").forEach(el => {
				el.textContent = el.textContent;
			});
		},
	};

	document.addEventListener("DOMContentLoaded", function () {
		if (document.body.classList.contains('module-comment')) {
			comment.init();
		}
	});
})();