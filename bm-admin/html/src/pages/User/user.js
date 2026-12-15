var users = {
	password: function (btn, action) {
		const node = btn.parentNode;

		switch (action) {
			default:
				// Gửi AJAX POST (dùng fetch)
				fetch(ajaxUrl, {
					method: "POST",
					headers: {
						"Content-Type": "application/x-www-form-urlencoded",
					},
					body: new URLSearchParams({
						_token: bm_vars.csrf_token,
					})
				})
					.then(response => response.text()) 
					.then(data => {
						btn.style.display = "none"; // ẩn nút "Tạo mật khẩu"

						const length = 12;
						const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+";
						let password = "";
						for (let i = 0; i < length; i++) {
							const randomIndex = Math.floor(Math.random() * charset.length);
							password += charset[randomIndex];
						}

						const container = node.querySelector("#generated-password-field");

						if (container && !document.getElementById("password")) {
							container.innerHTML = `
								<div class="password-input-wrapper">
									<input type="text" name="user_pass" value="${password}" id="password" minlength="8" required class="bm-form-control check-pwd regular-text">
									<div id="pass-strength-result"></div>
								</div>
								<button name="hide-pw" type="button" id="hide-pw" class="bm-btn">
									<i class="fa-solid fa-eye-slash"></i>Ẩn đi
								</button>
								<button name="cancel-pw" type="button" id="cancel-pw" class="bm-btn">Hủy</button>
							`;
						}

						const pwdInput = document.getElementById("password");
						if (pwdInput) {
							checkPasswordStrength(); // kiểm tra ban đầu
							pwdInput.focus();
							pwdInput.addEventListener("input", checkPasswordStrength);
						}
					})
					.catch(err => console.error("❌ error", err));
				break;

			case "cancel":
				document.getElementById("hide-pw")?.remove();
				document.getElementById("password")?.remove();
				document.getElementById("pass-strength-result")?.remove();
				btn.remove();

				const generateBtn = document.getElementById("generate-pw");
				if (generateBtn) generateBtn.style.display = "inline-block";
				break;

			case "hide":
				const pw = document.getElementById("password");
				const icon = btn.querySelector("i");

				if (!pw || !icon) return;

				if (icon.classList.contains("fa-eye")) {
					icon.classList.remove("fa-eye");
					icon.classList.add("fa-eye-slash");
					pw.type = "text";
					btn.innerHTML = '<i class="fa-solid fa-eye-slash"></i>Ẩn đi';
				} else {
					icon.classList.remove("fa-eye-slash");
					icon.classList.add("fa-eye");
					pw.type = "password";
					btn.innerHTML = '<i class="fa-solid fa-eye"></i>Hiển thị';
				}
				break;
		}
	},

	rowActions: function (action) {
		document.addEventListener("click", function (e) {
			const target = e.target.closest(".row-action-" + action);
			if (!target) return;
			const row = target.closest("tr.row-item");
			if (!row) return;

			const rowid = Number(row.id.replace("row-", ""));

			if (action === "delete" && !confirm(jLang.user_delete_mess)) {
				e.preventDefault();
				return false;
			}
			return rowid;
		});
	},

	bulkActions: function (tag, action = false) {
		const form = tag.form;
		let name = tag.name;
		const selected = tag.value;

		if (!name.includes("2")) {
			name += "2";
		} else {
			name = name.replace("2", "");
		}

		const sel = document.getElementById(name);
		if (sel) {
			// Gán value cho select
			sel.value = selected;
			if (typeof ws !== "undefined" && ws.dropdown) {
				ws.dropdown(sel);
			}
		}
		if (form && form.querySelector("[name='action']")) {
			form.querySelector("[name='action']").value = action;
		}
	},

	init: function () {
		document.addEventListener("click", function (e) {
			if (e.target.matches("#hide-pw")) {
				e.preventDefault();
				users.password(e.target, "hide");
			}
			if (e.target.matches("#cancel-pw")) {
				e.preventDefault();
				users.password(e.target, "cancel");
			}
			if (e.target.matches("#generate-pw")) {
				e.preventDefault();
				users.password(e.target, "generate");
			}
			if (e.target.matches(".btn-search")) {
				users.bulkActions(e.target, "search");
			}
			if (e.target.matches(".bulkactions input")) {
				const node = e.target.parentNode;
				const select = node.querySelector("select");
				if (select) {
					users.bulkActions(e.target, select.value);
				}
			}
			if (e.target.matches(".bulknewrole input")) {
				users.bulkActions(e.target, "new_role");
			}
		});

		document.addEventListener("keyup", function (e) {
			if (e.target.matches(".text-search")) {
				users.bulkActions(e.target, "search");
			}
		});

		document.addEventListener("change", function (e) {
			if (e.target.matches(".bulkactions select")) {
				users.bulkActions(e.target, e.target.value);
			}
			if (e.target.matches(".bulknewrole select")) {
				users.bulkActions(e.target, "new_role");
			}
		});
	}
};

// Khởi tạo khi DOM sẵn sàng
document.addEventListener("DOMContentLoaded", function () {
	users.init();
});
