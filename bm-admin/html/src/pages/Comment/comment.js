(function(){
	var comment = {
		replyto: function(el) {
			var rowitem = el.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));
			var replyrow = document.getElementById("replyrow");

			if (replyrow) replyrow.remove();

			fetch(el.href, {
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
					action: "replyto"
				})
			})
				.then(res => res.json())
				.then(response => {
					document.documentElement.scrollTo({
						top: document.getElementById("row_" + rowid).offsetTop - 40,
						behavior: "smooth"
					});

					const row = document.getElementById("row_" + response.id);
					row.insertAdjacentHTML("afterend", response.html);

					const reply = document.getElementById("replyrow");
					if (reply) {
						reply.style.opacity = 0;
						reply.style.transition = "opacity 0.3s";
						setTimeout(() => (reply.style.opacity = 1), 10);
						// comment.bindReplyRowEvents(reply);
						comment.loadScripts(reply);
					}
				});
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

		editjs: function (e) {
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));
			var replyrow = document.getElementById("replyrow");
			if (replyrow) replyrow.remove();

			core.loader(300);

			fetch(e.href, {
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
					action: "editjs"
				})
			})
				.then(res => res.json())
				.then(response => {
					document.documentElement.scrollTo({
						top: document.getElementById("row_" + rowid).offsetTop - 40,
						behavior: "smooth"
					});
					const row = document.getElementById("row_" + response.id);
					row.insertAdjacentHTML("afterend", response.html);
					const reply = document.getElementById("replyrow");
					if (reply) {
						reply.style.opacity = 0;
						reply.style.transition = "opacity 0.3s";
						setTimeout(() => (reply.style.opacity = 1), 10);
						comment.loadScripts(reply);
					}
				});
		},

		spam: function (e) {
			var form = e.closest("form");
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));

			fetch(e.href, {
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
					action: "spam"
				})
			})
				.then(res => res.json())
				.then(response => {
					rowitem.outerHTML = response.html;
					const newRow = document.getElementById("row_" + rowid);
					newRow.style.opacity = 0;
					newRow.style.transition = "opacity 0.3s";
					setTimeout(() => (newRow.style.opacity = 1), 10);

					const sub = form.querySelector(".subsubsub");
					if (sub) sub.outerHTML = response.subsubsub;
				});
		},

		unspam: function (e) {
			var form = e.closest("form");
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));

			fetch(e.href, {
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
					action: "unspam"
				})
			})
				.then(res => res.json())
				.then(response => {
					rowitem.outerHTML = response.html;
					const newRow = document.getElementById("row_" + rowid);
					newRow.style.opacity = 0;
					newRow.style.transition = "opacity 0.3s";
					setTimeout(() => (newRow.style.opacity = 1), 10);

					const sub = form.querySelector(".subsubsub");
					if (sub) sub.outerHTML = response.subsubsub;
				});
		},

		approved: function (e) {
			var form = e.closest("form");
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));

			fetch(e.href, {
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
					action: "approved"
				})
			})
				.then(res => res.json())
				.then(response => {
					if (response.html) {
						rowitem.outerHTML = response.html;
						const newRow = document.getElementById("row_" + rowid);
						newRow.style.opacity = 0;
						newRow.style.transition = "opacity 0.3s";
						setTimeout(() => (newRow.style.opacity = 1), 10);
					}
					if (response.subsubsub) {
						const sub = form.querySelector(".subsubsub");
						if (sub) sub.outerHTML = response.subsubsub;
					}
				});
		},

		unapproved: function (e) {
			var form = e.closest("form");
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));

			fetch(e.href, {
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
					action: "unapproved"
				})
			})
				.then(res => res.json())
				.then(response => {
					if (response.html) {
						rowitem.outerHTML = response.html;
						const newRow = document.getElementById("row_" + rowid);
						newRow.style.opacity = 0;
						newRow.style.transition = "opacity 0.3s";
						setTimeout(() => (newRow.style.opacity = 1), 10);
					}
					if (response.subsubsub) {
						const sub = form.querySelector(".subsubsub");
						if (sub) sub.outerHTML = response.subsubsub;
					}
				});
		},

		delete: function (e) {
			var form = e.closest("form");
			var rowitem = e.closest("tr.row-item");
			var rowid = Number(rowitem.id.substring(4));

			if (do_delete(rowid)) {
				fetch(e.href, {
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
						action: "delete"
					})
				})
					.then(res => res.json())
					.then(response => {
						rowitem.style.transition = "opacity 0.3s";
						rowitem.style.opacity = 0;
						setTimeout(() => rowitem.remove(), 300);

						const sub = form.querySelector(".subsubsub");
						if (sub) sub.outerHTML = response;
					});
			}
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

			// Gán sự kiện click động
			document.addEventListener("click", function (e) {
				const target = e.target.closest("a");
				if (!target) return;

				if (target.classList.contains("row-action-replyto")) {
					e.preventDefault();
					const replyrow = document.getElementById("replyrow");
					if (replyrow) {
						let notice = "Bạn chắc chắn làm điều này?\nNhững bình luận mà bạn thay đổi sẽ bị mất.";
						if (!confirm(notice)) return false;
					}
					return comment.replyto(target);
				}

				if (target.classList.contains("row-action-editjs")) 
				{
					e.preventDefault();
					return comment.editjs(target);
				}    
				if (target.classList.contains("row-action-approved")) 
				{
					e.preventDefault();
					return comment.approved(target);
				}
				if (target.classList.contains("row-action-unapproved"))
				{
					e.preventDefault();
					return comment.unapproved(target);
				}    
				if (target.classList.contains("row-action-spam")) 
				{
					e.preventDefault();
					return comment.spam(target);
				}
				if (target.classList.contains("row-action-unspam")) 
				{
					e.preventDefault();
					return comment.unspam(target);
				}
				if (target.classList.contains("row-action-delete"))
				{
					e.preventDefault();
					return comment.delete(target);
				}    
			});

			// Datepicker cơ bản (nếu bạn có lib ngoài thì thay đoạn này)
			document.querySelectorAll('.field-date > input').forEach(input => {
				input.addEventListener('change', () => {
					let d = new Date();
					let h = String(d.getHours()).padStart(2, '0');
					let m = String(d.getMinutes()).padStart(2, '0');
					let s = String(d.getSeconds()).padStart(2, '0');
					input.value = input.value; // placeholder cho datepicker nếu dùng lib ngoài
				});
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