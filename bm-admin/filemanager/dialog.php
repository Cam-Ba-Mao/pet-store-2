<?php
	define('BM_MEDIA_ACCESS', true);
	
	require_once __DIR__ . '/config/config.php';
	require_once __DIR__ . '/helpers.php';
	require_once __DIR__ . '/config/validate_cookie.php';

	validate_fm_cookie();
	// Cho phép trang hiện tại được nhúng trong <iframe> cùng domain
	header('X-Frame-Options: SAMEORIGIN');
	$csrfToken = generate_csrf_token();
?>
<!doctype html>
<html lang="vi">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta name="robots" content="noindex,nofollow">
		<title>BM FileManager</title>
		<link rel="icon" type="image/png" href="./assets/images/favicon.ico">
		<link rel="apple-touch-icon" type="image/png" href="./assets/images/favicon.ico">
		<link rel="stylesheet" href="<?php echo asset_v('./assets/font-awesome/css/fontawesome.min.css'); ?>" />
		<link rel="stylesheet" href="<?php echo asset_v('./assets/font-awesome/css/solid.min.css'); ?>" />
		<link rel="stylesheet" href="<?php echo asset_v('./assets/css/viewer.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo asset_v('./assets/css/bm-select.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo asset_v('./assets/css/bm-lib.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo asset_v('./assets/css/bm-tooltip.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo asset_v('./assets/css/style.min.css'); ?>" />
		<script>
			var bm_vars = {
                "api_url" : "api.php",
                "csrf_token" : "<?php echo $csrfToken; ?>",
                "items_per_page" : <?php echo ITEMS_PER_PAGE ?>,
                "max_size_mb" : <?php echo MAX_SIZE_UPLOAD ?>,
                "can" : <?php echo json_encode(['create' => fm_can('create'), 'purge' => fm_can('purge')]) ?>
            };
		</script>
	</head>
	<body class="bm-body">
		<div class="bm-file-manager">
			<!-- Top Action Bar -->
			<div class="bm-toolbar">
				<div class="bm-toolbar__left">
<?php if (fm_can('create')): ?>
					<button class="bm-btn bm-btn__primary">
						<i class="fa-solid fa-upload"></i> 
						<span data-i18n="upload">Tải lên</span>
					</button>
<?php endif; ?>
					<div class="bm-btn-group">
<?php if (fm_can('create')): ?>
						<button class="bm-btn bm-btn__icon bm-btn-create-folder" data-i18n-attr="tooltip:create_folder" tooltip="Tạo thư mục" flow="down">
							<i class="fa-solid fa-folder-plus"></i>
						</button>
<?php endif; ?>
						<button class="bm-btn bm-btn__icon" id="bm-btn-select-all" data-i18n-attr="tooltip:select_all" tooltip="Chọn tất cả" flow="down">
							<i class="fa-solid fa-square-check"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-btn-deselect-all" data-i18n-attr="tooltip:deselect_all" tooltip="Bỏ chọn" flow="down">
							<i class="fa-solid fa-square-xmark"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-btn-copy-selected" data-i18n-attr="tooltip:copy_selected" tooltip="Sao chép các mục đã chọn" flow="down" style="display: none;">
							<i class="fa-regular fa-copy"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-btn-cut-selected" data-i18n-attr="tooltip:cut_selected" tooltip="Di chuyển các mục đã chọn" flow="down" style="display: none;">
							<i class="fa-solid fa-scissors"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-btn-paste-selected" data-i18n-attr="tooltip:paste_selected" tooltip="Dán các mục đã sao chép/di chuyển" flow="down" style="display: none;">
							<i class="fa-regular fa-paste"></i>
						</button>
						<!-- NÚT XÓA BỔ SUNG (Thêm id="bm-btn-delete-selected" và class bm-btn__danger-state để ẩn mặc định) -->
						<button class="bm-btn bm-btn__icon bm-btn__danger-state" id="bm-btn-delete-selected" data-i18n-attr="tooltip:delete_selected" tooltip="Xóa các mục đã chọn" flow="down" style="display: none;">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<polyline points="3 6 5 6 21 6"></polyline>
								<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
								<line x1="10" y1="11" x2="10" y2="17"></line>
								<line x1="14" y1="11" x2="14" y2="17"></line>
							</svg>
						</button>
					</div>
				</div>

				<div class="bm-toolbar__right">
					<!-- Các nút chuyển chế độ xem -->
					<div class="bm-btn-group">
						<button class="bm-btn bm-btn__icon bm-btn__active" id="bm-view-grid" data-i18n-attr="tooltip:view_grid" tooltip="Xem dạng lưới" flow="down">
							<i class="fa-solid fa-table-cells-large"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-view-list" data-i18n-attr="tooltip:view_list" tooltip="Xem dạng danh sách" flow="down">
							<i class="fa-solid fa-list"></i>
						</button>
						<button class="bm-btn bm-btn__icon" id="bm-view-columns" data-i18n-attr="tooltip:view_columns" tooltip="Xem dạng cột" flow="down">
							<i class="fa-solid fa-table-columns"></i>
						</button>
					</div>

					<div class="bm-filter">
						<div class="bm-filter__wrap">
							<span class="bm-filter__label" data-i18n="filter_label">Lọc:</span>
							<div class="bm-btn-group" id="bm-filter-type-group">
								<button class="bm-btn bm-btn__icon" data-filter="text" data-i18n-attr="tooltip:filter_text" tooltip="Văn bản" flow="down">
									<i class="fa-solid fa-file-lines"></i>
								</button>
								<button class="bm-btn bm-btn__icon" data-filter="image" data-i18n-attr="tooltip:filter_image" tooltip="Hình ảnh" flow="down">
									<i class="fa-solid fa-image"></i>
								</button>
								<button class="bm-btn bm-btn__icon" data-filter="video" data-i18n-attr="tooltip:filter_video" tooltip="Video" flow="down">
									<i class="fa-solid fa-film"></i>
								</button>
								<button class="bm-btn bm-btn__icon" data-filter="audio" data-i18n-attr="tooltip:filter_audio" tooltip="Âm thanh" flow="down">
									<i class="fa-solid fa-music"></i>
								</button>
							</div>
						</div>
						<div class="bm-filter__search">
							<input type="search" class="bm-search-input" data-i18n-attr="placeholder:search_placeholder" placeholder="Lọc theo tên..." />
							<button class="bm-btn bm-btn__dark" id="bm-btn-filter-all" data-i18n="all">Tất cả</button>
						</div>
					</div>
				</div>
			</div>

			<!-- Sub Navigation Bar -->
			<div class="bm-subnav">
				<div class="bm-subnav__left">
					<!-- Breadcrumb Container sẽ được render động qua JS -->
					<div class="bm-breadcrumb" id="bm-breadcrumb-container"></div>
					<span class="bm-subnav__info" id="bm-subnav-info" data-i18n="info_count">(0 File - 0 Thư mục)</span>
				</div>
				<div class="bm-subnav__right">
					<div class="bm-dropdown bm-sort">
						<button class="bm-dropdown-toggle bm-btn-ghost" type="button">
							<i class="fa-solid fa-chart-simple"></i> 
						</button>
						<ul class="bm-dropdown-menu">
							<li class="bm-dropdown-item" data-i18n="sorting">Đang sắp xếp</li>
							<li class="bm-dropdown-item sorter sort-name descending">
								<i class="fa-solid fa-caret-down"></i>
								<span data-i18n="sort_name">Tên File</span>
							</li>
							<li class="bm-dropdown-item sorter sort-date descending">
								<i class="fa-solid fa-caret-down"></i>
								<span data-i18n="sort_date">Ngày tạo</span>
							</li>
							<li class="bm-dropdown-item sorter sort-size descending">
								<i class="fa-solid fa-caret-down"></i>
								<span data-i18n="sort_size">Size</span>
							</li>
							<li class="bm-dropdown-item sorter sort-extension descending">
								<i class="fa-solid fa-caret-down"></i>
								<span data-i18n="sort_extension">Loại File</span>
							</li>
						</ul>
					</div>
<?php if (fm_can('delete')): ?>
					<button class="bm-btn-ghost bm-btn-trash" data-i18n-attr="tooltip:trash" tooltip="Thùng rác" flow="down">
						<i class="fa-solid fa-trash-can"></i>
						<span class="bm-trash-count" id="bmTrashCount" hidden></span>
					</button>
<?php endif; ?>
					<button class="bm-btn-ghost bm-btn-refresh" data-i18n-attr="tooltip:refresh" tooltip="Tải lại trang" flow="down">
						<i class="fa-solid fa-rotate-right"></i>
					</button>
					<button class="bm-btn-ghost bm-btn-lang" data-i18n-attr="tooltip:change_language" tooltip="Đổi ngôn ngữ" flow="down">
						<i class="fa-solid fa-globe"></i>
					</button>
					<button class="bm-btn-ghost bm-btn-copyright" data-i18n-attr="tooltip:info" tooltip="Thông tin" flow="left">
						<i class="fa-solid fa-circle-question"></i>
					</button>
				</div>
			</div>

			<!-- Main View Area (Mặc định là bm-view-grid) -->
			<div class="bm-view bm-view-grid" id="bm-view-container">
				<!-- Header chỉ xuất hiện ở Dạng Danh Sách (List View) -->
				<div class="bm-list-header">
					<div class="bm-col-name" data-i18n="col_name">
						<i class="fa-solid fa-caret-down"></i> Tên
					</div>
					<div class="bm-col-type" data-i18n="col_type">Loại</div>
					<div class="bm-col-size" data-i18n="col_size">Size</div>
					<div class="bm-col-date" data-i18n="col_date">Ngày tạo</div>
					<div class="bm-col-dim" data-i18n="col_dim">Kích thước</div>
					<div class="bm-col-actions" data-i18n="col_actions">Tùy chọn</div>
				</div>

				<!-- Danh sách items -->
				<div class="bm-content">
					<!-- Để rỗng ở đây sau này làm Backend, JS sẽ tự chèn dữ liệu vào -->
				</div>
			</div>
			<div class="bm-scroll-loader" id="bm-scroll-loader">
				<div class="bm-spinner"></div>
				<span>Đang tải dữ liệu</span>
			</div>
		</div>
		<div class="bm-modal bm-copyright" id="modalCopyright">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content">
					<div class="bm-modal-head">
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body">
						<div class="bm-copyright__logo">
							<img src="./assets/images/logo.png" alt="logo">
						</div>
						<div class="bm-copyright__title">BM filemanager v1.0.0</div>
						<div class="bm-copyright__web">
							<a href="https://bamaodev.com">bamaodev.com</a>
						</div>
						<div class="bm-copyright__text">Copyright © Bá Mão. All rights reserved.</div>
					</div>
				</div>
			</div>
        </div>
		<!-- Modal Đổi Ngôn Ngữ -->
		<div class="bm-modal bm-language" id="modalLanguage">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content">
					<div class="bm-modal-head">
						<h2 data-i18n="modal_change_lang_title">Đổi ngôn ngữ</h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body">
						<select id="new_lang_select">
							<option value="vi" selected>Tiếng Việt</option>
							<option value="en">English</option>
						</select>
					</div>
					<div class="bm-modal-footer">
						<button type="button" class="bm-btn btn-cancel-lang" data-i18n="cancel">Huỷ</button>
						<button type="button" class="bm-btn bm-btn__dark btn-ok-lang" data-i18n="ok">OK</button>
					</div>
				</div>
			</div>
        </div>
		<!-- Modal Gộp: Tạo Thư Mục & Đổi Tên (File / Thư Mục) -->
		<div class="bm-modal bm-enter-folder-name" id="modalFolderRename">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content">
					<div class="bm-modal-head">
						<h2 id="modalFolderRenameTitle" data-i18n="modal_enter_folder_title">Nhập tên thư mục:</h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body">
						<input class="input-folder-rename-shared" autocomplete="off" type="text" value="">
					</div>
					<div class="bm-modal-footer">
						<button type="button" class="bm-btn btn-folder-rename-cancel" data-i18n="cancel">Huỷ</button>
						<button type="button" class="bm-btn bm-btn__dark btn-folder-rename-ok" data-i18n="ok">OK</button>
					</div>
				</div>
			</div>
		</div>
		<!-- Modal Thùng rác. Đứng trước modal xem trước và xác nhận để hai modal đó mở đè lên trên -->
		<div class="bm-modal bm-trash" id="modalTrash">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content modal-scrollable">
					<div class="bm-modal-head">
						<h2 data-i18n="trash">Thùng rác</h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body">
						<div class="bm-trash__list"></div>
					</div>
					<div class="bm-modal-footer">
<?php if (fm_can('purge')): ?>
						<button type="button" class="bm-btn bm-btn__danger-state btn-empty-trash" data-i18n="empty_trash" hidden>Dọn sạch thùng rác</button>
<?php endif; ?>
						<button type="button" class="bm-btn btn-trash-close" data-i18n="close_title">Đóng</button>
					</div>
				</div>
			</div>
		</div>
		<!-- Modal Preview File (Hình ảnh, PDF, Video) -->
		<div class="bm-modal bm-modal-preview center fade" id="modalFilePreview">
			<div class="bm-modal-dialog" style="max-width: 800px; width: 90%;">
				<div class="bm-modal-content">
					<div class="bm-modal-head">
						<h2 id="modalFileTitle" style="font-size: 16px; font-weight: 600; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;" data-i18n="modal_preview_file_title">Xem trước file</h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body" id="modalFileBody" style="min-height: 200px; max-height: 75vh; overflow: auto; padding: 15px; user-select: none; display: flex; flex-direction: column;">
						<!-- Nội dung xem thử (Img, Video, Iframe PDF) sẽ tự động render vào đây -->
					</div>
				</div>
			</div>
		</div>
		<!-- Modal Tải lên (Upload) -->
		<div class="bm-modal bm-upload-modal" id="modalUpload">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content">
					<div class="bm-modal-body">
						<!-- Nút quay lại danh sách file ở trên cùng -->
						<div class="bm-upload-top">
							<button type="button" class="bm-btn bm-btn-back-files" id="bmBtnBackFiles">
								<i class="fa-solid fa-angles-left"></i> 
								<span data-i18n="back_to_file_list">Quay lại danh sách file</span>
							</button>
						</div>
						<!-- Tabs Chuyển đổi giữa Upload thông thường và Từ URL -->
						<div class="bm-upload-tabs" data-tabs> 
							<ul class="bm-tabs">
								<li class="bm-tab active" data-tab-target="#normal" data-i18n="upload_normal">Upload thông thường</li>
								<li class="bm-tab" data-tab-target="#url" data-i18n="upload_from_url">Từ url</li>
							</ul>
							<div class="bm-tab-content">
								<!-- Tab 1: Upload Thông thường -->
								<div class="show" id="normal" data-tab-content>
									<div class="bm-upload-actions">
										<label class="bm-upload-btn-select">
											<span data-i18n="select_files">Tải file lên</span>
											<input type="file" id="bmFileInput" multiple style="display: none;"/>
										</label>
										<button type="button" class="bm-upload-btn-start" id="bmBtnStartUpload" data-i18n="btn_start_upload">
											Bắt đầu upload
										</button>
									</div>
									<!-- Tiến trình tổng thể (Mặc định ẩn) -->
									<div class="bm-upload-progress-total" id="bmUploadProgressTotal" style="display: none;">
										<div class="progress-info">
											<span class="progress-label">Đang tải lên...</span>
											<span class="progress-percent" id="bmTotalPercent">0%</span>
										</div>
										<div class="progress-bar-bg">
											<div class="progress-bar-fill" id="bmTotalProgressBar" style="width: 0%;"></div>
										</div>
									</div>
									<div class="bm-upload-dropzone" id="bmDropzone">
										<div class="bm-upload-file-list" id="bmFileList"></div>
									</div>
								</div>
								<!-- Tab 2: Upload Từ URL -->
								<div id="url" data-tab-content>
									<div class="bm-upload-url-input">
										<input type="url" id="bmUrlInput" data-i18n-attr="placeholder:url_input_placeholder" placeholder="Nhập đường dẫn URL của tệp tin (http://... hoặc https://...)" />
										<button type="button" class="bm-upload-btn-start" id="bmBtnStartUrlUpload" data-i18n="btn_download_from_url">Tải về từ URL</button>
									</div>
								</div>
							</div>
						</div>

						<div class="bm-upload-footer-text" data-i18n="upload_footer_note">
							Kéo và Thả file hoặc click vào khu vực phía trên (modern browsers) và chọn file. Sau khi upload thành công, click vào nút 'Quay lại danh sách file'.
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- Modal Xác nhận xóa, nội dung do 10-trash.js điền -->
		<div class="bm-modal bm-confirm" id="modalConfirm">
			<div class="bm-modal-dialog">
				<div class="bm-modal-content modal-scrollable">
					<div class="bm-modal-head">
						<h2 class="bm-confirm__title"></h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
					<div class="bm-modal-body"></div>
					<div class="bm-modal-footer">
						<button type="button" class="bm-btn btn-confirm-cancel" data-i18n="cancel">Huỷ</button>
						<button type="button" class="bm-btn bm-btn__delete btn-confirm-ok"></button>
					</div>
				</div>
			</div>
		</div>
		<!-- Kéo thả tải lên nhanh (11-quick-upload.js) -->
		<div class="bm-drop-overlay" id="bmDropOverlay" hidden>
			<i class="fa-solid fa-cloud-arrow-up"></i>
			<span></span>
		</div>
		<div class="bm-quick" id="bmQuickUpload" hidden>
			<div class="bm-quick__head">
				<span class="bm-quick__title"></span>
				<button type="button" class="bm-quick__close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
			</div>
			<div class="bm-quick__bar"><div></div></div>
			<ul class="bm-quick__errors"></ul>
		</div>
		<!-- Custom Context Menu -->
		<div class="bm-context-menu" id="bmContextMenu">
			<ul>
				<li data-action="preview" class="ctx-file-only">
					<i class="fa-solid fa-eye"></i> 
					<span data-i18n="preview">Xem trước</span>
				</li>
				<li data-action="download" class="ctx-file-only">
					<i class="fa-solid fa-download"></i> 
					<span data-i18n="download">Tải xuống</span>
				</li>
				<li data-action="copy-link" class="ctx-file-only">
					<i class="fa-solid fa-link"></i>
					<span data-i18n="copy_path">Sao chép đường dẫn</span>
				</li>
				<div class="bm-context-divider ctx-file-only"></div>
				
				<!-- Clipboard actions -->
				<li data-action="cut">
					<i class="fa-solid fa-scissors"></i> 
					<span data-i18n="cut">Cắt</span>
				</li>
				<li data-action="copy-item">
					<i class="fa-regular fa-copy"></i> 
					<span data-i18n="copy">Sao chép</span>
				</li>
				<li data-action="paste" id="ctxPasteBtn" class="disabled">
					<i class="fa-regular fa-paste"></i> 
					<span data-i18n="paste">Dán</span>
				</li>
				
				<div class="bm-context-divider"></div>
				<li data-action="rename">
					<i class="fa-solid fa-pencil"></i> 
					<span data-i18n="rename">Đổi tên</span>
				</li>
				<li data-action="delete" class="danger">
					<i class="fa-solid fa-trash"></i> 
					<span data-i18n="delete">Xóa</span>
				</li>
			</ul>
		</div>
		<script src="<?php echo asset_v('./assets/js/viewer.min.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/bm-tooltip.min.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/bm-select.min.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/bm-lib.min.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/languages.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/i18n.js'); ?>"></script>
		<script src="<?php echo asset_v('./assets/js/script.js'); ?>"></script>
	</body>
</html>