// Lớp dùng chung cho mọi ô soạn thảo trong admin (.editor-full, .editor-short, .editor-note).
// Loại editor lấy từ Cài đặt > Tổng quan (bm_vars.editor), script do admin_layout nạp.
window.BMEditor = (function () {
	const SELECTOR = 'textarea.editor-full, textarea.editor-short, textarea.editor-note';
	const listeners = {};
	let autoId = 0;

	const modeOf = el => ['full', 'short', 'note'].find(mode => el.classList.contains('editor-' + mode));

	// Gọi mỗi khi nội dung đổi: đưa nội dung về textarea rồi báo cho nơi đang theo dõi
	function changed(el, content) {
		el.value = content;
		(listeners[el.id] || []).forEach(callback => callback(content));
	}

	const ckClosing = new WeakMap();

	// Nút "Chọn từ Media": mở trình quản lý file, chọn xong thì chèn vào vị trí con trỏ
	function ckMediaPlugin(editor) {
		editor.ui.componentFactory.add('bmMedia', locale => {
			const button = new CKEDITOR.ButtonView(locale);
			button.set({ label: 'Chọn từ Media', icon: CKEDITOR.IconBrowseFiles, tooltip: true });
			button.on('execute', () => pickFile(url => ckInsertFile(editor, url)));
			return button;
		});
	}

	// Không ghi mã nội bộ data-list-item-id vào nội dung
	function ckCleanOutput(editor) {
		editor.data.on('get', (evt, args) => {
			args[0] = { ...args[0], skipListItemIds: true };
		}, { priority: 'highest' });
	}

	// Bảng mới chèn có sẵn viền mảnh, ghi thẳng vào style nên email và website đều hiện
	function ckNewTableBorder(editor) {
		editor.on('ready', () => {
			editor.commands.get('insertTable').on('execute', () => {
				const table = editor.model.document.selection.getFirstPosition()?.findAncestor('table');
				if (!table) return;

				editor.model.change(writer => {
					writer.setAttribute('htmlTableAttributes', { styles: { 'border-collapse': 'collapse' } }, table);
					for (const item of writer.createRangeIn(table).getItems()) {
						if (!item.is('element', 'tableCell')) continue;
						writer.setAttributes({
							tableCellBorderStyle: 'solid', tableCellBorderColor: '#bfbfbf', tableCellBorderWidth: '1px', tableCellPadding: '6px'
						}, item);
					}
				});
			}, { priority: 'low' });
		});
	}

	// Bảng cũ kiểu <table border="1">: CKEditor 5 đổi thành border-width mà thiếu border-style nên mất viền
	function ckOldTableBorder(editor) {
		editor.data.upcastDispatcher.on('element', (evt, data) => {
			const { name } = data.viewItem;
			if (!['table', 'td', 'th'].includes(name)) return;

			const table = name === 'table' ? data.viewItem : data.viewItem.findAncestor('table');
			if (!(parseFloat(table?.getAttribute('border')) > 0)) return;

			const element = data.modelRange?.start.nodeAfter;
			const prefix = name === 'table' ? 'tableBorder' : 'tableCellBorder';
			if (element?.hasAttribute(prefix + 'Width') && !element.hasAttribute(prefix + 'Style')) {
				editor.model.change(writer => writer.setAttribute(prefix + 'Style', 'solid', element));
			}
		}, { priority: 'lowest' });
	}

	function pickFile(callback) {
		const width = Math.round(screen.availWidth * 0.8);
		const height = Math.round(screen.availHeight * 0.7);
		const popup = window.open(
			`${BASE_URL}/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&fldr=${MODULEJS}`,
			'bm-filemanager',
			`width=${width},height=${height},left=${Math.round((screen.availWidth - width) / 2)},top=60,resizable=yes,scrollbars=yes`
		);
		if (!popup) {
			alert('Trình duyệt đang chặn cửa sổ bật lên. Hãy cho phép để chọn file.');
			return;
		}

		window.addEventListener('message', function onMessage(e) {
			if (e.source !== popup || e.origin !== location.origin) return;
			if (e.data?.source !== 'bm-filemanager' || e.data.action !== 'select_file') return;
			window.removeEventListener('message', onMessage);

			// Bỏ tên miền, chỉ giữ /uploads/... giống TinyMCE
			const url = new URL(e.data.url, BASE_URL + '/');
			callback(url.origin === location.origin ? url.pathname + url.search : url.href);
		});
	}

	function ckInsertFile(editor, url) {
		const path = url.split('?')[0];
		const safeUrl = url.replace(/"/g, '&quot;');

		if (/\.(jpe?g|png|gif|webp|svg|avif|bmp|ico)$/i.test(path)) {
			editor.execute('insertImage', { source: url });
		} else if (/\.(mp4|webm|ogv|mov)$/i.test(path)) {
			ckInsertHtml(editor, `<video controls src="${safeUrl}"></video>`);
		} else if (editor.model.document.selection.isCollapsed) {
			editor.model.change(writer => {
				const name = decodeURIComponent(path.split('/').pop());
				editor.model.insertContent(writer.createText(name, { linkHref: url }));
			});
		} else {
			editor.execute('link', url);
		}
		editor.editing.view.focus();
	}

	function ckInsertHtml(editor, html) {
		editor.model.insertContent(editor.data.toModel(editor.data.processor.toView(html)));
	}

	function ckConfig(mode) {
		const C = CKEDITOR;
		const compact = [
			'bold', 'italic', 'underline', 'fontColor', 'fontBackgroundColor', '|',
			'bulletedList', 'numberedList', '|', 'alignment', 'link'
		];
		const noBorder = { borderStyle: 'none', borderColor: '', borderWidth: '' };
		const toolbars = {
			full: [
				'undo', 'redo', 'findAndReplace', '|', 'heading', 'fontFamily', 'fontSize', '|',
				'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', 'removeFormat', '|',
				'fontColor', 'fontBackgroundColor', '|', 'alignment', 'bulletedList', 'numberedList', 'outdent', 'indent', '|',
				'link', 'bookmark', 'bmMedia', 'insertImage', 'mediaEmbed', 'insertTable', '|',
				'blockQuote', 'horizontalLine', 'pageBreak', 'codeBlock', 'htmlEmbed', 'specialCharacters', 'emoji', '|',
				'showBlocks', 'sourceEditing', 'fullscreen'
			],
			short: [...compact, '|', 'sourceEditing'],
			note: compact
		};

		return {
			licenseKey: 'GPL', // bản tự lưu trữ, mã nguồn mở
			language: 'vi',
			plugins: [
				C.Essentials, C.Paragraph, C.Heading, C.Autoformat, C.PasteFromOffice,
				C.Bold, C.Italic, C.Underline, C.Strikethrough, C.Subscript, C.Superscript, C.RemoveFormat,
				C.FontFamily, C.FontSize, C.FontColor, C.FontBackgroundColor, C.Alignment,
				C.List, C.ListProperties, C.Indent, C.IndentBlock, C.BlockQuote, C.HorizontalLine, C.PageBreak,
				C.Link, C.LinkImage, C.AutoLink, C.Bookmark,
				C.ImageBlock, C.ImageInline, C.ImageToolbar, C.ImageCaption, C.ImageStyle, C.ImageResize,
				C.ImageTextAlternative, C.ImageInsertViaUrl,
				C.Table, C.TableToolbar, C.TableProperties, C.TableCellProperties, C.TableColumnResize, C.TableCaption, C.PlainTableOutput,
				C.MediaEmbed, C.HtmlEmbed, C.CodeBlock, C.SpecialCharacters, C.SpecialCharactersEssentials, C.Mention, C.Emoji,
				C.FindAndReplace, C.SourceEditing, C.ShowBlocks, C.Fullscreen, C.GeneralHtmlSupport, C.HtmlComment,
				ckMediaPlugin, ckCleanOutput, ckNewTableBorder, ckOldTableBorder
			],
			toolbar: { items: toolbars[mode], shouldNotGroupWhenFull: true },
			ui: { viewportOffset: { top: 40 } }, // chừa thanh admin phía trên
			heading: {
				options: [
					{ model: 'paragraph', title: 'Đoạn văn', class: 'ck-heading_paragraph' },
					...[1, 2, 3, 4, 5, 6].map(level => ({
						model: 'heading' + level, view: 'h' + level, title: 'Tiêu đề ' + level, class: 'ck-heading_heading' + level
					}))
				]
			},
			fontFamily: {
				supportAllValues: true,
				options: [
					'default', 'Arial, Helvetica, sans-serif', 'Courier New, Courier, monospace', 'Georgia, serif',
					'Tahoma, Geneva, sans-serif', 'Times New Roman, Times, serif', 'Verdana, Geneva, sans-serif',
					'Roboto, sans-serif', 'Open Sans, sans-serif'
				]
			},
			fontSize: { supportAllValues: true, options: [10, 12, 14, 'default', 18, 20, 24, 28, 36, 48] },
			list: { properties: { styles: true, startIndex: true, reversed: true } },
			link: {
				decorators: {
					newTab: { mode: 'manual', label: 'Mở trong tab mới', attributes: { target: '_blank', rel: 'noopener' } }
				}
			},
			image: {
				insert: { integrations: ['url'] },
				resizeUnit: 'px',
				toolbar: [
					'imageStyle:inline', 'imageStyle:alignLeft', 'imageStyle:alignCenter', 'imageStyle:alignRight', '|',
					'toggleImageCaption', 'imageTextAlternative', 'resizeImage', 'linkImage'
				]
			},
			table: {
				contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties', 'toggleTableCaption'],
				// Mặc định là không viền để mọi viền trong bài đều được ghi ra HTML
				tableProperties: { defaultProperties: noBorder },
				tableCellProperties: { defaultProperties: noBorder }
			},
			mediaEmbed: { previewsInData: true }, // lưu sẵn iframe để ngoài web hiện được video
			// Giữ nguyên HTML có sẵn trong bài, giống allowedContent của bản cũ
			htmlSupport: {
				allow: [{ name: /.*/, attributes: true, classes: true, styles: true }],
				allowEmpty: ['i', 'span', 'em', 'b', 'a'] // giữ thẻ rỗng như icon Font Awesome
			}
		};
	}

	const drivers = {
		tinymce: {
			ready: () => typeof tinymce !== 'undefined',
			all: () => tinymce.get().map(editor => ({ el: editor.getElement(), destroy: () => editor.remove() })),
			get: id => tinymce.get(id),
			content: editor => editor.initialized ? editor.getContent() : null,

			create: function (el) {
				const baseUrl = BASE_URL;
				const short = 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link';
				const modes = {
					full: { height: 600 },
					short: { height: 300, toolbar: short + ' | code' },
					note: { height: 200, toolbar: short, menubar: false }
				};

				tinymce.init(Object.assign({
					target: el,
					menubar: 'file edit view insert format tools table help',
					resize: true,
					language: 'vi',

					relative_urls: false,        // Tắt tự động biến đổi thành đường dẫn tương đối (../../)
					remove_script_host: true,     // Xóa domain đi để chỉ giữ lại /uploads/ (ví dụ: /uploads/logo.png)
					document_base_url: baseUrl,   // Cung cấp base URL chuẩn cho editor
					entity_encoding: "raw",

					language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@24.7.29/langs5/vi.js',
					branding: false,
					license_key: 'gpl',
					promotion: false,
					toolbar_mode: 'wrap',

					// Giữ định dạng dòng chuẩn
					forced_root_block: 'p',

					// CSS tùy chỉnh giao diện người dùng
					content_css: [
						baseUrl + '/bm-admin/html/dist/editors/tinymce/editor-custom.css'
					],

					// Cho phép thẻ HTML tự do (Giống allowedContent: true của CKEditor)
					extended_valid_elements: 'iframe[src|title|width|height|allow|allowfullscreen|frameborder|style|class],figure[*],figcaption[*],script[src|async|defer|type]',
					valid_children: '+body[style],+p[strong|b|em|i|span|a|#text]',
					verify_html: false,

					// Tắt tab Upload mặc định của TinyMCE để dùng Responsive FileManager
					image_uploadtab: false,

					// Danh sách Plugins hỗ trợ
					plugins: [
						'preview', 'importcss', 'searchreplace', 'autolink', 'autosave', 'save', 
						'directionality', 'code', 'visualblocks', 'visualchars', 'fullscreen', 
						'image', 'link', 'media', 'codesample', 'table', 'charmap', 'pagebreak', 
						'nonbreaking', 'anchor', 'insertdatetime', 'advlist', 'lists', 'wordcount', 
						'help', 'quickbars', 'emoticons'
					],

					quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
					quickbars_insert_toolbar: 'image quicktable',

					toolbar: [
						'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough subscript superscript | forecolor backcolor | removeformat visualblocks',
						'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote div hr pagebreak | ltr rtl',
						'link unlink anchor | image media table codesample emoticons charmap | searchreplace code preview fullscreen'
					].join(' | '),
					paste_as_text: false,
					table_default_attributes: { border: '1' },
					media_live_embeds: true,

					// Tích hợp FileManager (Responsive Filemanager)
					file_picker_callback: function (callback, value, meta) {
						let type = (meta.filetype === 'image') ? 1 : 2;
						let fieldName = meta.fieldname || 'url_input';

						let cmsURL = `${baseUrl}/bm-admin/filemanager/dialog.php?type=${type}&editor=tinymce&fldr=${MODULEJS}&field_id=${fieldName}`;

						let instanceApi = tinymce.activeEditor.windowManager.openUrl({
							title: 'BM Media Manager',
							url: cmsURL,
							width: Math.round(window.innerWidth * 0.92),
							height: Math.round(window.innerHeight * 0.88),
							onMessage: function (api, message) {
								if (message.mceAction === 'insert') {
									callback(message.content, { alt: message.alt || '' });
									api.close();
								}
							}
						});

						window.responsive_filemanager_callback = function (fileUrl) {
							if (fileUrl) {
								if (!fileUrl.startsWith('http://') && !fileUrl.startsWith('https://') && !fileUrl.startsWith('/')) {
									fileUrl = baseUrl + '/' + fileUrl.replace(/^\.\//, '');
								}
								callback(fileUrl);
							}
							instanceApi.close();
						};
					},

					setup: function (editor) {
						// Đồng bộ dữ liệu ra Textarea realtime
						editor.on('keyup change Undo Redo ExecCommand', () => {
							changed(el, editor.getContent());
						});
					}
				}, modes[modeOf(el)]));
			}
		},

		ckeditor: {
			records: new Map(),
			ready: () => typeof CKEDITOR !== 'undefined' && typeof CKEDITOR.ClassicEditor === 'function',

			all() {
				return [...this.records.values()].map(record => ({ el: record.el, destroy: () => this.destroy(record) }));
			},

			get(id) {
				return [...this.records.values()].find(record => record.el.id === id);
			},

			content: record => record.editor ? record.editor.getData() : null,

			create(el) {
				const record = { el, editor: null, removed: false };
				this.records.set(el, record);

				// Editor cũ trên cùng ô có thể chưa gỡ xong, chờ nó rồi mới tạo
				record.done = Promise.resolve(ckClosing.get(el))
					.then(() => record.removed ? null : CKEDITOR.ClassicEditor.create(el, ckConfig(modeOf(el))))
					.then(editor => {
						if (!editor) return;

						// Bị gỡ trong lúc đang khởi tạo: đóng lại, không để nó ghi đè textarea
						if (record.removed) {
							const value = el.value;
							const closed = editor.destroy();
							el.value = value;
							return closed;
						}

						record.editor = editor;
						const update = () => changed(el, editor.getData());
						editor.model.document.on('change:data', update);
						// Chế độ mã HTML không phát sự kiện change:data
						editor.ui.view.element.addEventListener('input', e => {
							if (e.target.closest('.ck-source-editing-area')) update();
						});
					})
					.catch(error => {
						this.records.delete(el);
						console.error('Không mở được CKEditor:', error);
					});
			},

			destroy(record) {
				record.removed = true;
				this.records.delete(record.el);
				// destroy() trả nội dung về textarea ngay, phần dọn dẹp còn lại chạy sau
				ckClosing.set(record.el, record.editor ? record.editor.destroy().catch(() => {}) : record.done);
			}
		}
	};

	const driver = drivers[window.bm_vars?.editor] || drivers.tinymce; // trang mẫu tĩnh không có bm_vars

	// Gỡ các editor nằm trong root (nội dung được trả về textarea)
	function remove(root) {
		if (!driver.ready()) return;
		driver.all().filter(item => root.contains(item.el)).forEach(item => item.destroy());
	}

	// Bật editor cho mọi ô soạn thảo trong root
	function init(root = document) {
		const fields = root.querySelectorAll(SELECTOR);
		if (!fields.length) return;

		if (!driver.ready()) {
			console.error('Chưa tải được trình soạn thảo');
			return;
		}

		// Dọn editor cũ mà ô soạn thảo không còn trên trang
		driver.all().filter(item => !document.contains(item.el)).forEach(item => item.destroy());

		fields.forEach(el => {
			if (!el.id) el.id = 'bm_editor_' + (++autoId);
			if (!driver.get(el.id)) driver.create(el);
		});
	}

	// Nội dung hiện tại; editor chưa sẵn sàng thì lấy từ textarea
	function getContent(id) {
		const editor = driver.ready() ? driver.get(id) : null;
		return (editor ? driver.content(editor) : null) ?? document.getElementById(id)?.value ?? '';
	}

	function onChange(id, callback) {
		(listeners[id] = listeners[id] || []).push(callback);
	}

	return { init, remove, getContent, onChange };
})();

document.addEventListener('DOMContentLoaded', () => BMEditor.init());
