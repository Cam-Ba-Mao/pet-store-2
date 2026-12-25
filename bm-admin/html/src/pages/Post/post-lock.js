(function () {
	/**
	 * Quản lý tính năng Lock/Unlock và chiếm quyền chỉnh sửa bài viết (Sử dụng AJAX)
	 */
	document.addEventListener('DOMContentLoaded', () => {
		// 1. Lấy toàn bộ cấu hình từ HTML Data Attributes
		const configEl = document.getElementById('lock-module-config');
		if (!configEl) return;

		const config = {
			isLocked: configEl.dataset.isLocked === 'true',
			moduleId: configEl.dataset.moduleId,
			moduleType: configEl.dataset.moduleType,
			currentUserId: parseInt(configEl.dataset.currentUserId),
			label: configEl.dataset.label,
			cancelUrl: configEl.dataset.cancelUrl,
			ajaxUrl: typeof bm_vars !== 'undefined' ? bm_vars.ajax_url : '',
			csrfToken: typeof bm_vars !== 'undefined' ? bm_vars.csrf_token : '',
		};

		let keepLockInterval = null;
		let checkLockInterval = null;

		window.isTakingOver = false;
		window.isReloading = false;

		// ==========================================
		// TRƯỜNG HỢP 1: TRANG ĐANG BỊ KHÓA (isLocked = true)
		// ==========================================
		if (config.isLocked) {
			if (typeof BMLib !== 'undefined' && BMLib.modal) {
				BMLib.modal('modalPostLock', { 
					animation: 'fade', 
					position: 'center',
					backdrop: true,
				});
			}

			const takeOverBtn = document.getElementById('btn-take-over');
			const cancelBtn = document.getElementById('btn-cancel');

			if (takeOverBtn) {
				takeOverBtn.addEventListener('click', function () {
					window.isTakingOver = true; 

					// Chiếm quyền trực tiếp bằng cách ghi đè Lock
					fetch(config.ajaxUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded',
							'X-CSRF-TOKEN': config.csrfToken,
						},
						body: new URLSearchParams({
							action: 'keep-locking',
							module_id: config.moduleId,
							module: config.moduleType,
						})
					})
					.then(res => res.json())
					.then(data => {
						if (data.success) {
							window.isReloading = true;
							location.reload();
						} else {
							throw new Error(data.message || 'Không thể chiếm quyền chỉnh sửa.');
						}
					})
					.catch(err => {
						window.isTakingOver = false;
						alert(err.message || 'Có lỗi xảy ra khi chiếm quyền chỉnh sửa.');
					});
				});
			}

			if (cancelBtn) {
				cancelBtn.addEventListener('click', (e) => {
					e.preventDefault();
					window.location.href = config.cancelUrl;
				});
			}
		} 
		// ==========================================
		// TRƯỜNG HỢP 2: TRANG KHÔNG BỊ KHÓA (Sở hữu Lock)
		// ==========================================
		else {
			function keepLocking() {
				keepLockInterval = setInterval(() => {
					fetch(config.ajaxUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded',
							'X-CSRF-TOKEN': config.csrfToken,
						},
						body: new URLSearchParams({
							action: 'keep-locking',
							module_id: config.moduleId,
							module: config.moduleType,
						})
					})
					.then(response => response.json())
					.catch(() => {
						console.warn("⚠️ Keep locking request failed");
					});
				}, 60000); // 1 phút
			}

			function checkLockStatusAjax() {
				checkLockInterval = setInterval(() => {
					fetch(config.ajaxUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded',
							'X-CSRF-TOKEN': config.csrfToken,
						},
						body: new URLSearchParams({
							action: 'check-lock',
							module_id: config.moduleId,
							module: config.moduleType,
						})
					})
					.then(res => res.json())
					.then(data => {
						// Nếu bài viết đã bị chiếm quyền bởi người khác
						if (data.locked && config.currentUserId !== data.locked_by_user_id) {
							clearInterval(keepLockInterval);
							clearInterval(checkLockInterval);

							setTimeout(() => {
								alert(`${config.label} đang được chỉnh sửa bởi: ${data.locked_by}. Bạn sẽ được chuyển về danh sách.`);
								window.location.href = config.cancelUrl;
							}, 100);
						}
					})
					.catch(() => {
						console.warn("⚠️ Check lock request failed");
					});
				}, 5000); // 5 giây
			}

			function unlockOnLeave() {
				let isUnlocked = false;

				const sendUnlockRequest = () => {
					if (isUnlocked || window.isReloading || window.isTakingOver) return;

					const payload = new URLSearchParams({
						action: 'unlock',
						module_id: config.moduleId,
						module: config.moduleType,
						_token: config.csrfToken
					});

					isUnlocked = true;

					if (navigator.sendBeacon) {
						navigator.sendBeacon(config.ajaxUrl, payload);
					} else {
						fetch(config.ajaxUrl, {
							method: 'POST',
							headers: {
								'Content-Type': 'application/x-www-form-urlencoded',
								'X-CSRF-TOKEN': config.csrfToken,
							},
							body: payload,
							keepalive: true
						});
					}
				};

				window.addEventListener('pagehide', sendUnlockRequest);

				document.addEventListener('click', (e) => {
					// Link đã được xử lý chỗ khác, hoặc mở tab mới
					if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey) return;

					const link = e.target.closest('a');
					if (!link) return;

					const href = link.getAttribute('href');
					const target = link.getAttribute('target');

					if (!href || href.startsWith('#') || href.startsWith('javascript:') || target === '_blank') {
						return;
					}

					if (link.origin === window.location.origin) {
						e.preventDefault();
						if (!isUnlocked) {
							sendUnlockRequest();
						}
						window.location.href = href;
					}
				});
			}

			keepLocking();
			checkLockStatusAjax();
			unlockOnLeave(); 
		}
	});
})();