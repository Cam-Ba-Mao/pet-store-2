(function () {
   	function initTinyMCE(globalOptions = {}, optionsByClassOrId = {}) {
        let elems = document.querySelectorAll(".editor-full, .editor-short, .editor-note");

        if (elems.length === 0) {
            return null;
        }

        // 1️⃣ Cấu hình Toolbar giả lập chuẩn CKEditor 4
        
        // CKEditor Full Toolbar
        const ckFullToolbar = [
           	// Dòng 1: Lịch sử, Định dạng văn bản, Màu sắc, Xóa style
			'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough subscript superscript | forecolor backcolor | removeformat visualblocks',
			
			// Dòng 2: Căn chỉnh, Danh sách, Thẻ khối, Hướng chữ, Đường kẻ
			'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote div hr pagebreak | ltr rtl',
			
			// Dòng 3: Liên kết, Media, Bảng, Code, Icon, Tìm kiếm & Fullscreen
			'link unlink anchor | image media table codesample emoticons charmap | searchreplace code preview fullscreen'
        ].join(' | ');

        // CKEditor Short Toolbar (Giống nhóm toolbarGroups cơ bản)
        const ckShortToolbar = 'bold italic underline forecolor backcolor | bullist numlist | alignleft aligncenter alignright alignjustify | link unlink | code';

        // CKEditor Note Toolbar (Thu gọn tối đa, không có nút Source)
        const ckNoteToolbar = 'bold italic underline forecolor backcolor | bullist numlist | alignleft aligncenter alignright | link unlink';

        let baseUrl = (typeof BASE_URL !== 'undefined') ? BASE_URL : '';

        elems.forEach((item, index) => {
            // Tự tạo ID nếu phần tử chưa có ID (Giống logic CKEditor)
            if (!item.id) {
                item.id = 'tinymce_' + Math.random().toString(36).substr(2, 9) + '_' + index;
            }

            if (typeof tinymce !== 'undefined') {
                let defaultConfig = {
                    selector: '#' + item.id,
                    height: 400,
                    menubar: 'file edit view insert format tools table help',
                    resize: true,
                    language: 'vi',
					// 💡 BỔ SUNG CÁC CẤU HÌNH ĐƯỜNG DẪN TẠI ĐÂY:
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

                    toolbar: ckFullToolbar,
					paste_as_text: false,
					table_default_attributes: { border: '1' },
					media_live_embeds: true,

                    // Tích hợp FileManager (Responsive Filemanager)
                    file_picker_callback: function (callback, value, meta) {
                        let moduleJs = (typeof MODULEJS !== 'undefined') ? MODULEJS : '';
                        let baseUrl = (typeof BASE_URL !== 'undefined') ? BASE_URL : '';
                        let type = (meta.filetype === 'image') ? 1 : 2;
                        let fieldName = meta.fieldname || 'url_input';

                        let cmsURL = `${baseUrl}/bm-admin/filemanager/dialog.php?type=${type}&editor=tinymce&fldr=${moduleJs}&field_id=${fieldName}`;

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
                            item.value = editor.getContent();
                        });

                        if (typeof globalOptions.setup === 'function') globalOptions.setup(editor);
                    }
                };

                // 2️⃣ Ánh xạ cấu hình mặc định theo Class CSS
                let classOptions = {};
                if (item.classList.contains('editor-short')) {
                    classOptions.height = 300;
                    classOptions.toolbar = ckShortToolbar;
                }
                if (item.classList.contains('editor-note')) {
                    classOptions.height = 200;
                    classOptions.toolbar = ckNoteToolbar;
                    classOptions.menubar = false; // Thu gọn hoàn toàn thanh Menu
                }
                if (item.classList.contains('editor-full')) {
                    classOptions.height = 500;
                    classOptions.toolbar = ckFullToolbar;
                }

                // 3️⃣ Tìm cấu hình riêng theo Class Name hoặc ID được truyền từ ngoài
                let customOptions = {};
                if (item.classList.contains('editor-short') && optionsByClassOrId['editor-short']) {
                    customOptions = optionsByClassOrId['editor-short'];
                } else if (item.classList.contains('editor-note') && optionsByClassOrId['editor-note']) {
                    customOptions = optionsByClassOrId['editor-note'];
                } else if (item.classList.contains('editor-full') && optionsByClassOrId['editor-full']) {
                    customOptions = optionsByClassOrId['editor-full'];
                } else if (optionsByClassOrId[item.id]) {
                    customOptions = optionsByClassOrId[item.id];
                }

                let editorOptions = Object.assign({}, defaultConfig, classOptions, globalOptions, customOptions);

                // Hủy instance cũ nếu có trước khi khởi tạo
                if (tinymce.get(item.id)) {
                    tinymce.get(item.id).remove();
                }

                tinymce.init(editorOptions);
            }
        });
    }

	function initCKEditor(selector, options) {
		const elements = document.querySelectorAll(selector);
		if (!elements.length) return;

		let baseUrl = (typeof BASE_URL !== 'undefined') ? BASE_URL : '';
		let moduleJs = (typeof MODULEJS !== 'undefined') ? MODULEJS : '';

		elements.forEach((el, index) => {
			// 1. Tự tạo ID nếu phần tử chưa có ID
			if (!el.id) {
				el.id = 'ckeditor_' + Math.random().toString(36).substr(2, 9) + '_' + index;
			}

			let defaultConfig = {
				height: '600',
				allowedContent: true,
				extraAllowedContent: 'iframe[*]; img[*]; figure[*]; figcaption[*]; *(*);*{*}',
				autoParagraph: false,
				language: 'vi',
				filebrowserBrowseUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&fldr=' + moduleJs,
				filebrowserUploadUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&upload=1&fldr=' + moduleJs,
				filebrowserImageBrowseUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=image&editor=ckeditor&multiple=0&fldr=' + moduleJs,
				removePlugins: 'image, exportpdf, easyimage, cloudservices, uploadimage, scayt, wsc',
				extraPlugins: 'image2, youtube, video, customkeyboardshortcuts',
				versionCheck: false,
				image2_captionedClass: 'image-captioned',
				contentsCss: [
					(typeof CKEDITOR !== 'undefined' ? CKEDITOR.basePath : '') + 'contents.css',
					baseUrl + '/bm-admin/html/dist/editors/ckeditor/editor-custom.css'
				]
			};

			// Nếu options truyền vào có toolbarGroups, hãy xóa toolbar mặc định
			if (options && options.toolbarGroups) {
				delete defaultConfig.toolbar;
			} else {
				defaultConfig.toolbar = 'Normal';
			}

			const config = Object.assign({}, defaultConfig, options || {});

			if (typeof CKEDITOR !== 'undefined') {
				if (CKEDITOR.instances[el.id]) {
					CKEDITOR.instances[el.id].destroy(true);
				}

				const editor = CKEDITOR.replace(el.id, config);
				editor.on('instanceReady', function() {
					editor.dataProcessor.dataFilter.addRules({
						elements: {
							iframe: function(element) { return element; }
						}
					});
				});

				editor.on('dialogDefinition', function(ev){
					var dialogName = ev.data.name;
					var dialogDefinition = ev.data.definition;
					if(['link', 'image2'].includes(dialogName)) {
						dialogDefinition.removeContents('upload');
						dialogDefinition.removeContents('Upload');
					}
				});
			} else {
				console.error('CKEDITOR chưa được nạp vào trang!');
			}
		});
	}
   
    document.addEventListener("DOMContentLoaded", function () {
		// initCKEditor('.editor-short', {
		// 	allowedContent: true,
		// 	autoParagraph: false,
		// 	height: 300,
		// 	language: 'vi',
		// 	toolbarGroups: [{
		// 		name: 'paragraph',
		// 		groups: [
		// 			'basicstyles',
		// 			'list',
		// 			'align',
		// 			'links',
		// 			'colors'
		// 		]
		// 	}, {
		// 		name: 'document',
		// 		groups: ['mode'] // Nhóm chứa nút Source
		// 	}],
		// 	removeButtons: 'Save,NewPage,Preview,Print,Cut,Copy,Find,Replace,SelectAll,Scayt,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Outdent,Indent,BidiLtr,BidiRtl,Language,Flash,Smiley,SpecialChar,About,Subscript,Superscript,HorizontalRule,PageBreak,Strike,RemoveFormat,Anchor,Paste,PasteFromWord,CreateDiv,ShowBlocks,Youtube,NumberedList',
		// 	extraPlugins: 'sourcearea' // Quan trọng: đảm bảo plugin chỉnh HTML được bật
		// });

		// initCKEditor('.editor-note', {
		// 	allowedContent: true,
		// 	autoParagraph: false,
		// 	height: 200,
		// 	toolbar: 'Normal',
		// 	language: 'vi',
		// 	toolbarGroups: [{
		// 		name: 'paragraph',
		// 		groups: [
		// 			'basicstyles',
		// 			'list',
		// 			'align',
		// 			'links',
		// 			'colors',
		// 		]
		// 	}],
		// 	removeButtons: 'Save,NewPage,Preview,Print,Cut,Copy,Find,Replace,SelectAll,Scayt,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Outdent,Indent,BidiLtr,BidiRtl,Language,Flash,Smiley,SpecialChar,About,Subscript,Superscript,HorizontalRule,PageBreak,Strike,RemoveFormat,Anchor,Paste,PasteFromWord,CreateDiv,ShowBlocks,Youtube,NumberedList'
	
		// });

		// initCKEditor('.editor-full', {
		// 	language : 'vi',
		// 	removeButtons: 'Scayt'
		// });

		initTinyMCE(
			// 1️⃣ Cấu hình chung cho tất cả các editor TinyMCE
			{
				language: 'vi',
				branding: false
			},
			// 2️⃣ Cấu hình riêng biệt cho từng loại giống hệt CKEditor trong core.js
			{
				// Tương đương với: initCKEditor('.editor-short', { height: 300, ... })
				'editor-short': {
					height: 300,
					toolbar: 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link | code'
				},

				// Tương đương với: initCKEditor('.editor-note', { height: 200, ... })
				'editor-note': {
					height: 200,
					toolbar: 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link'
				},

				// Tương đương với: initCKEditor('.editor-full', { height: 600, ... })
				'editor-full': {
					height: 600,
				}
			}
		);
    });
})();

function checkPasswordStrength() {
    const input = document.querySelector(".check-pwd");
    const pwd = input.value.trim();
    const el = document.getElementById("pass-strength-result");

    // Reset class
    el.className = "";
    input.classList.remove("short", "bad", "good", "strong");

    // Nếu input rỗng → thêm class "hide" và kết thúc
    if (pwd === "") {
        el.classList.add("hide");
        el.textContent = "";
        return;
    }

    // Nếu có dữ liệu → hiện và đánh giá độ mạnh
    const result = zxcvbn(pwd);
    const strengthClass = result.score === 4 ? "strong" :
                          result.score === 3 ? "good" :
                          result.score === 2 ? "bad" :
                          result.score === 1 ? "bad" : "short";

    el.classList.add(strengthClass);
    input.classList.add(strengthClass);
    el.textContent = ["Rất yếu", "Yếu", "Trung bình", "Tốt", "Mạnh"][result.score];
}

var POST = {
	slugStr: (str) => {
		let slug = str.toLowerCase();
		slug = slug.replace(/á|à|ả|ạ|ã|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ/gi, 'a')
			.replace(/é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ/gi, 'e')
			.replace(/i|í|ì|ỉ|ĩ|ị/gi, 'i')
			.replace(/ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ/gi, 'o')
			.replace(/ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự/gi, 'u')
			.replace(/ý|ỳ|ỷ|ỹ|ỵ/gi, 'y')
			.replace(/đ/gi, 'd')
			.replace(/\`|\~|\!|\@|\#|\||\$|\%|\^|\&|\*|\(|\)|\+|\=|\,|\.|\/|\?|\>|\<|\'|\"|\:|\;|_/gi, '')
			.replace(/ /gi, "-")
			.replace(/\-+/g, '-');
		slug = '@' + slug + '@';
		slug = slug.replace(/\@\-|\-\@|\@/gi, '');
		return slug;
	},

	handleSlugButtons: () => {
		document.addEventListener('click', (e) => {
			const target = e.target;
			const box = document.querySelector('#edit-slug-box');
			if (!box) return;

			// ----- 1️⃣ Bấm "Chỉnh sửa" -----
			if (target.classList.contains('edit-slug')) {
				const hiddenInput = box.querySelector('input[type="hidden"][name="slug"]');
				const slugFromHidden = hiddenInput ? hiddenInput.value : '';
				const slugFromView = (box.querySelector('#editable-post-name')?.textContent || '').trim();
				const currentSlug = slugFromHidden || slugFromView || '';

				const link = box.querySelector('#sample-permalink a');
				let prefix = box.dataset.prefix;
				let hasTrailingSlash = box.dataset.trailingSlash;
				let queryString = box.dataset.queryString || '';

				if (!prefix && link) {
					const fullHref = link.getAttribute('href') || '';
					
					// Tách Query String (?...) hoặc Anchor (#...) ra khỏi URL chính
					const qIndex = fullHref.search(/[?#]/);
					let baseUrl = fullHref;
					if (qIndex !== -1) {
						baseUrl = fullHref.substring(0, qIndex);
						queryString = fullHref.substring(qIndex);
					}

					// Kiểm tra xem URL gốc có chứa dấu / ở cuối trước Query String hay không
					hasTrailingSlash = baseUrl.endsWith('/') ? '1' : '0';
					
					box.dataset.trailingSlash = hasTrailingSlash;
					box.dataset.queryString = queryString;

					// Tách prefix chính xác bằng cách bỏ slash cuối (nếu có) rồi lấy vị trí slash cuối cùng
					const cleanPath = baseUrl.replace(/\/$/, '');
					prefix = cleanPath.substring(0, cleanPath.lastIndexOf('/') + 1);
					box.dataset.prefix = prefix;
				}

				box.dataset.slug = currentSlug;
				target.textContent = 'Ok';
				target.className = 'save bm-btn';

				if (!box.querySelector('.cancel')) {
					const btns = box.querySelector('#edit-slug-buttons');
					if (btns) btns.insertAdjacentHTML('beforeend', '<button type="button" class="cancel bm-btn">Hủy</button>');
				}

				const trailingSlash = (hasTrailingSlash === '1' || box.dataset.trailingSlash === '1') ? '/' : '';
				const currentQuery = queryString || box.dataset.queryString || '';

				// Render giao diện chỉnh sửa inline (Plain Text + Input + Slash + Query String)
				box.querySelector('#sample-permalink').innerHTML = `
					${prefix}<span id="editable-post-name"><input class="post-slug bm-form-control" type="text" name="slug" value="${currentSlug}" autocomplete="off"></span>${trailingSlash}${currentQuery}
				`;

				const inputEl = box.querySelector('input.post-slug');
				if (inputEl) {
					inputEl.focus();
					
					// Bắt sự kiện phím Enter (Lưu) & Esc (Hủy) trong ô input
					inputEl.addEventListener('keydown', (evt) => {
						if (evt.key === 'Enter') {
							evt.preventDefault();
							box.querySelector('.save')?.click();
						} else if (evt.key === 'Escape') {
							evt.preventDefault();
							box.querySelector('.cancel')?.click();
						}
					});
				}
				return;
			}

			// ----- 2️⃣ Bấm "Ok" (Lưu) -----
			if (target.classList.contains('save')) {
				const input = box.querySelector('input.post-slug');
				let newSlug = (input?.value || '').trim();
				const oldSlug = box.dataset.slug || '';
				const prefix = box.dataset.prefix || '';
				const hasTrailingSlash = box.dataset.trailingSlash === '1';
				const trailingSlash = hasTrailingSlash ? '/' : '';
				const queryString = box.dataset.queryString || '';

				// Nếu người dùng để trống ô slug -> Lấy tiêu đề bài viết làm fallback
				if (!newSlug) {
					const titleInput = document.querySelector('input[name="title"]') || document.querySelector('#title');
					const postTitle = (titleInput?.value || '').trim();
					newSlug = postTitle || oldSlug; // Nếu tiêu đề cũng trống thì lấy slug cũ
				}

				// Tối ưu slug (chuyển tiếng Việt có dấu thành chao-tat-ca-moi-nguoi)
				const slug = typeof POST !== 'undefined' && POST.slugStr ? POST.slugStr(newSlug) : newSlug;
				const permalink = `${prefix}${slug}${trailingSlash}${queryString}`;

				box.dataset.edited = '1';

				// Render lại giao diện thẻ <a> hiển thị link mới
				box.querySelector('#sample-permalink').innerHTML =
					`<a href="${permalink}" target="_blank">${prefix}<span id="editable-post-name">${slug}</span>${trailingSlash}${queryString}</a>`;

				// Cập nhật giá trị slug (sạch hoặc rỗng tùy theo logic backend nhận)
				let hidden = box.querySelector('input[type="hidden"][name="slug"]');
				if (!hidden) {
					hidden = document.createElement('input');
					hidden.type = 'hidden';
					hidden.name = 'slug';
					box.appendChild(hidden);
				}
				// Gửi slug đã tạo từ tiêu đề (hoặc gửi newSlug) về backend
				hidden.value = slug;

				target.textContent = 'Chỉnh sửa';
				target.className = 'edit-slug bm-btn';
				const cancelBtn = box.querySelector('.cancel');
				if (cancelBtn) cancelBtn.remove();

				delete box.dataset.slug;
				delete box.dataset.prefix;
				delete box.dataset.trailingSlash;
				delete box.dataset.queryString;
				return;
			}

			// ----- 3️⃣ Bấm "Hủy" -----
			if (target.classList.contains('cancel')) {
				const slug = box.dataset.slug || '';
				const prefix = box.dataset.prefix || '';
				const hasTrailingSlash = box.dataset.trailingSlash === '1';
				const trailingSlash = hasTrailingSlash ? '/' : '';
				const queryString = box.dataset.queryString || '';
				const permalink = `${prefix}${slug}${trailingSlash}${queryString}`;

				box.querySelector('#sample-permalink').innerHTML =
					`<a href="${permalink}" target="_blank">${prefix}<span id="editable-post-name">${slug}</span>${trailingSlash}${queryString}</a>`;

				const saveBtn = box.querySelector('.save');
				if (saveBtn) {
					saveBtn.textContent = 'Chỉnh sửa';
					saveBtn.className = 'edit-slug bm-btn';
				}
				target.remove();

				delete box.dataset.slug;
				delete box.dataset.prefix;
				delete box.dataset.trailingSlash;
				delete box.dataset.queryString;
			}
		});
	},

	slugAdd: () => {
		if(typeof bm_vars !== 'undefined' && bm_vars.screen_id === 'post_create') {
			const title = document.querySelector('#title');
			if (!title) return;

			title.addEventListener('keyup', () => {
				let val = title.value;
				let slug = POST.slugStr(val);
				let box = document.querySelector('#edit-slug-box');
				if (!box) return;

				if (box.dataset.edited == '1') return;

				let permalinkText = document.querySelector('#sample-permalink')?.innerText || '';
				let href = permalinkText + slug + '/';
				console.log(href);

				if (val) box.style.removeProperty('z-index');
				else box.style.zIndex = -1;

				const saveBtn = box.querySelector('.save');
				if (saveBtn) saveBtn.click();

				const hidden = box.querySelector('input[name="slug"]');
				if (hidden) hidden.value = slug;

				const link = box.querySelector('a');
				if (link) link.setAttribute('href', href);

				const editable = box.querySelector('#editable-post-name');
				if (editable) editable.textContent = slug;
			});
		}
	},

	init: function () {
		core.init();
		POST.slugAdd();
		POST.handleSlugButtons(); // ✅ chỉ còn 1 listener cho cả edit/save/cancel
	}
};

function changeUpload(field_id, type = 'picture') {
    let obj = (typeof field_id === 'string') ? document.querySelector(field_id) : field_id;
    if (!obj) return;

    let parent = obj.parentElement;
    if (!parent) return;

    let rawSrc = obj.value.trim();
    if (!rawSrc) return;

    // Chuẩn hóa URL hiển thị (fullUrl) và URL lưu database (relativeUrl)
    let fullUrl = rawSrc;
    let relativeUrl = rawSrc;

    // Giả định UPLOAD_URL được khai báo toàn cục (ví dụ: 'https://domain.com/uploads/')
    if (typeof UPLOAD_URL !== 'undefined') {
        if (rawSrc.startsWith(UPLOAD_URL)) {
            relativeUrl = rawSrc.replace(UPLOAD_URL, '');
        } else if (!rawSrc.startsWith('http://') && !rawSrc.startsWith('https://') && !rawSrc.startsWith('/')) {
            fullUrl = UPLOAD_URL.replace(/\/$/, '') + '/' + rawSrc.replace(/^\//, '');
        }
    }

    // Cập nhật lại value gọn gàng cho input hidden
    obj.value = relativeUrl;

    // Xóa ảnh/video preview cũ
    let oldPreview = parent.querySelector('.bm-upload-button__picture');
    if (oldPreview) oldPreview.remove();

    // Tạo thẻ chứa preview mới
    let picWrap = document.createElement('div');
    picWrap.classList.add('bm-upload-button__picture');
    picWrap.style.marginBottom = '10px';
    parent.prepend(picWrap);

    switch (type) {
        case 'video':
            picWrap.innerHTML = `
                <div class="embed-video embed-responsive embed-responsive-16by9">
                    <video controls preload="metadata" src="${fullUrl}"></video>
                </div>
            `;
            break;

        default:
            const box = document.getElementById('site-icon-preview');
            if (box && field_id === '#favicon') {
                box.classList.remove('hide');
                
                let appIcon = document.getElementById('app-icon-preview');
                let browserIcon = document.getElementById('browser-icon-preview');
                let siteIconUrl = document.getElementById('site-icon-url');

                if (appIcon) appIcon.src = fullUrl;
                if (browserIcon) browserIcon.src = fullUrl;
                if (siteIconUrl) siteIconUrl.textContent = `:root{--site-icon-url: url('${fullUrl}')}`;
            }

            let img = document.createElement('img');
            img.src = fullUrl;
            picWrap.appendChild(img);
            break;
    }

    // Cập nhật trạng thái nút bấm
    let setThumb = parent.querySelector('.set-thumbnail');
    if (setThumb) setThumb.classList.add('hide');

    let removeThumb = parent.querySelector('.remove-thumbnail');
    if (removeThumb) removeThumb.classList.remove('hide');

    // Đóng Fancybox nếu có
    if (typeof Fancybox !== 'undefined' && Fancybox.close) {
        Fancybox.close();
    }
}

// Thêm/cập nhật callback toàn cục để iframe gọi khi chọn xong file
window.responsive_filemanager_callback = function(field_id) {
    // 1. Đóng modal BMLib
    if (window.BMLib && window.BMLib.modal) {
        BMLib.modal('bm-filemanager-modal', 'hide');
    }

    // 2. Gọi hàm cập nhật hiển thị thumbnail
    if (field_id) {
        changeUpload('#' + field_id);
    }
};

// number_format
function number_format( number, decimals, dec_point, thousands_sep ) 
{    
	number = number.replaceAll('.', ',');
	number = number.split(',').join('');
    var n = number, c = isNaN(decimals = Math.abs(decimals)) ? 0 : decimals;
    var d = dec_point == undefined ? "." : dec_point;
    var t = thousands_sep == undefined ? "," : thousands_sep, s = n < 0 ? "-" : "";
	var i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + "", j = (j = i.length) > 3 ? j % 3 : 0;
	return s + (j ? i.substr(0, j) + t : "") + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + t) + (c ? d + Math.abs(n - i).toFixed(c).slice(2) : "");
}

// do_delete
function do_delete(id)
{
    let notice = "Bạn có chắc chắn xóa ID: " + id;
    notice += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
    
    if (confirm(notice)) {
        // Tìm form ẩn theo ID và submit để gửi phương thức DELETE
        let form = document.getElementById('delete-form-' + id);
        if (form) {
            form.submit();
        } else {
            alert('Không tìm thấy form xóa cho ID này!');
        }
    }
    return false; // Trả về false để thẻ <a> không tự nhảy link GET mặc định
}

// is_num
function is_num(event,f){
	if (event.srcElement) {kc =  event.keyCode;} else {kc =  event.which;}
	if ((kc < 47 || kc > 57) && kc != 8 && kc != 0) return false;
	return true;
}

// do_submit
const do_submit = function(action, mess = "") {
	document.manage.action.value = action;
	if(selected_item()){
		if(action=="delete" || action=="del") {
			if(! mess) {
				mess = "Bạn có chắc chắn xóa dữ liệu?";
				mess += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
			}
			_confirm = confirm(mess);
			if(!_confirm) return false;
		}
		document.manage.submit();
	}
	return false;
};

// do_check
function do_check(id) {
    const row = document.getElementById('row_' + id);
    if (!row) return;

    // Tìm input có class "checkbox" bên trong
    const checkbox = row.querySelector('.checkbox');
    if (checkbox) {
        checkbox.checked = true;
    }

    // Thêm class "checked"
    row.classList.add('checked');

    // Gọi hàm allCheck nếu có
    if (typeof allCheck === 'function') {
        allCheck(row);
    }
}

// selected_item
var selected_item = function() {
    let ok = 0;
    const checkboxes = document.querySelectorAll("table.bm-table-list tbody input.checkbox");

    checkboxes.forEach(function(checkbox) {
        if (checkbox.checked) {
            ok = 1;
        }
    });

    if (ok) {
        return true;
    } else {
        alert('Hãy chọn ít nhất 1 record.');
        return false;
    }
};

// checkAll
var checkAll = function() {
    document.addEventListener("change", function(e) {
        const target = e.target;

        if (target.matches('input[name=checkall]')) {
            e.preventDefault();
            const table = target.closest('table');
            const checkboxes = table.querySelectorAll('input.checkbox');
            const allToggles = table.querySelectorAll('input[name=checkall]');
            const isChecked = target.checked;

            // Đồng bộ trạng thái của tất cả nút "checkall" trong cùng bảng
            allToggles.forEach(chk => chk.checked = isChecked);

            // Duyệt qua các checkbox trong bảng
            checkboxes.forEach(cb => {
                cb.checked = isChecked;
                const tr = cb.closest('tr');
                if (isChecked) {
                    tr.classList.add('checked');
                } else {
                    tr.classList.remove('checked');
                }
            });

            return false;
        }
    });
};

// chkClick
function chkClick() {
    document.querySelectorAll("input.checkbox").forEach(function(checkbox) {
        checkbox.addEventListener("click", function() {
            const tr = this.closest("tr");
            if (this.checked) {
                tr.classList.add("checked");
            } else {
                tr.classList.remove("checked");
            }
            allCheck(this);
        });
    });
}

// allCheck
function allCheck(obj) {
    const parents = obj.closest('.bm-table-list');
    const checkboxes = parents.querySelectorAll('tbody input.checkbox');
    const checked = parents.querySelectorAll('tbody input.checkbox:checked');
    const checkAllInputs = parents.querySelectorAll('input[name=checkall]');
    
    // console.log(parents, checkboxes.length);

    if (checked.length === checkboxes.length) {
        checkAllInputs.forEach(input => input.checked = true);
    } else {
        checkAllInputs.forEach(input => input.checked = false);
    }
}

//==========
document.addEventListener('DOMContentLoaded', () => {

	// Khi click .btn-upload mới load Fancybox
	document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-upload');
        if (!btn) return;

        e.preventDefault();

		const fileManagerUrl = btn.getAttribute('data-src');
        const iframe = document.getElementById('bm-filemanager-iframe');

        if (iframe) {
            // Đổi URL iframe thành đường dẫn dialog
            iframe.src = fileManagerUrl;

            // Mở modal thông qua BMLib.modal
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

	// Remove thumbnail click
    document.addEventListener('click', function(e) {
		// --- Sự kiện: click vào .remove-thumbnail ---
		if (e.target.closest('.remove-thumbnail')) {
			e.preventDefault();

			const el = e.target.closest('.remove-thumbnail');
			const parent = el.closest('.bm-upload-button');

			el.classList.add('hide');

			const input = parent.querySelector('input');
			if (input) input.value = '';

			const picture = parent.querySelector('.bm-upload-button__picture');
			if (picture) picture.remove();

			const setThumbnail = parent.querySelector('.set-thumbnail');
			if (setThumbnail) setThumbnail.classList.remove('hide');

			const field = el.closest('.site-icon-section');
			if (field) {
				const siteIconUrl = field.querySelector('#site-icon-url');
				if (siteIconUrl) siteIconUrl.innerHTML = '';

				const preview = field.querySelector('.site-icon-preview');
				if (preview) preview.classList.add('hide');
			}

			return false;
		}

		// --- Sự kiện: click vào .bm-upload-button__picture ---
		const pictureWrap = e.target.closest('.bm-upload-button__picture');
		if (pictureWrap) {
			const parent = pictureWrap.closest('.bm-upload-button');
			const btn = parent.querySelector('.btn-upload');
			if (btn) btn.click();
			return;
		}

		// --- 1. Xử lý click nút đóng thông báo ---
		if (e.target.matches('button.notice-dismiss')) {
			const el = e.target.parentNode;

			// Hiệu ứng fadeOut thủ công (400ms)
			el.style.transition = 'opacity 0.4s';
			el.style.opacity = '0';

			setTimeout(() => el.remove(), 400);
			return;
		}

		// --- 2. Xử lý click metabox ---
		if (e.target.matches('.metabox .metabox__btn')) {
			const self = e.target;
			const node = self.closest('.metabox'); // Dùng closest để an toàn hơn parentNode nếu cấu trúc HTML thay đổi
			const inside = node.querySelector('.metabox__inside');

			if (node.classList.contains('open')) {
				// Đang mở → đóng lại
				self.classList.add('down');
				self.classList.remove('up');
				node.classList.remove('open');
				if (inside) inside.style.display = ''; // show
			} else {
				// Đang đóng → mở ra
				self.classList.add('up');
				self.classList.remove('down');
				node.classList.add('open');
				if (inside) inside.style.display = 'none'; // hide
			}
		}
	});

	checkAll();
	chkClick();
	
	//edit slug post
	POST.init();	
});

var ws = {
	dropdown: function (sel) {
		let el = (typeof sel === 'string') ? document.querySelector(sel) : sel;
		if (!el) return;

		// 🚫 Kiểm tra xem BMSelect có tồn tại hay không trước khi gọi
		if (typeof BMSelect !== 'function') {
			console.warn('BMSelect is not defined or loaded yet.');
			return;
		}

		// bỏ class cũ
		el.classList.remove('bm-form-control');

		// 🚫 tránh init lại nhiều lần
		if (el.dataset.bmSelectInit === '1') {
			return;
		}

		let optionCount = el.options.length;

		BMSelect(el, {
			showSearch: optionCount >= 10,
			floating: true,
            dropdownAutoWidth: true,
			
		});

		// đánh dấu đã init
		el.dataset.bmSelectInit = '1';
	},

	autoResize: function(el) {
		el.style.height = "auto";
		el.style.overflow = "hidden";

		if (el.scrollHeight > 0) {
			el.style.height = el.scrollHeight + 2 + "px";
		}
	},

	bulkActions: function(doactionTopId = "doaction", doactionBottomId = "doaction2") {
		const topSel = document.getElementById(doactionTopId);
		const bottomSel = document.getElementById(doactionBottomId);
		if (!topSel || !bottomSel) return;

		const form = topSel.form;

		function syncSelect(fromSel, toSel) {
			// Chỉ xử lý nếu giá trị khác nhau để tránh vòng lặp vô tận
			if (toSel.value !== fromSel.value) {
				toSel.value = fromSel.value;
				
				// Cập nhật input hidden
				if (form.action) {
					form.action.value = fromSel.value;
				}

				// Phát sự kiện change nhưng không để nó "bubbles" lên các cấp cao hơn 
				// nếu không cần thiết, hoặc đơn giản là BMSelect sẽ nhận được.
				toSel.dispatchEvent(new Event('change')); 
			}
		}

		topSel.addEventListener("change", () => syncSelect(topSel, bottomSel));
		bottomSel.addEventListener("change", () => syncSelect(bottomSel, topSel));

		const submitBtns = form.querySelectorAll(".bulkactions input[type=submit]");
		submitBtns.forEach(btn => {
			btn.addEventListener("click", function(e) {
				let action = form.action.value;
				if (action) {
					e.preventDefault();
					form.submit();
				}
				form.action.value = "search";
			});
		});
	},

	init: function() {
		// Khởi tạo bulk action nếu có
		if (document.getElementById("doaction")) {
			ws.bulkActions("doaction", "doaction2");
		}

		// Khởi tạo dropdowns hàng loạt
		document.querySelectorAll("select").forEach(sel => {
			// 1. Bỏ qua select của Flatpickr
			if (sel.closest('.flatpickr-calendar')) return; 

			// 2. Bỏ qua select cờ
			if (sel.id === 'flag_list' || sel.classList.contains('flag_list')) return;

			// 3. Kiểm tra xem select này có nằm trong bảng điều khiển (tablenav) hay không
			// Các select trong .tablenav-top hoặc .bulkactions mới cần bật dropdownAutoWidth
			let isTableNavSelect = sel.closest('.tablenav, .bulkactions, .bulkfilters') !== null;

			let optionCount = sel.options.length;

			// Gọi trực tiếp BMSelect với cấu hình riêng biệt tùy theo vị trí
			if (typeof BMSelect === 'function') {
				// bỏ class cũ nếu có
				sel.classList.remove('bm-form-control');

				if (sel.dataset.bmSelectInit !== '1') {
					BMSelect(sel, {
						showSearch: optionCount >= 10,
						floating: true,
						// Chỉ bật dropdownAutoWidth cho các select ở thanh table nav/bộ lọc bảng
						dropdownAutoWidth: isTableNavSelect, 
					});
					sel.dataset.bmSelectInit = '1';
				}
			}
		});
		
		// Tự động resize textarea
		document.querySelectorAll("textarea").forEach(area => ws.autoResize(area));

		document.addEventListener("keyup", function(e) {
			if (e.target.matches("textarea")) {
				ws.autoResize(e.target);
			}
		});
	}
};

// Chạy khi DOM sẵn sàng
document.addEventListener("DOMContentLoaded", ws.init);


(function () {
   	function initDatepicker(selector = '.initDatepicker') {
		const lang = document.documentElement.lang || 'vi';

		// Locale VI
		const locale_vi = {
			weekdays: {
				shorthand: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
				longhand: [
					'Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư',
					'Thứ năm', 'Thứ sáu', 'Thứ bảy'
				],
			},
			months: {
				shorthand: [
					'Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6',
					'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'
				],
				longhand: [
					'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4',
					'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8',
					'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'
				],
			},
			firstDayOfWeek: 1
		};

		document.querySelectorAll(selector).forEach(function (input) {
			// Lấy cấu hình từ data attributes
			const mode = input.dataset.mode === "range" ? "range" : "single";
			const useTime = input.dataset.time === "true"; // <input data-time="true">
			const dateFormat = useTime ? "d/m/Y H:i" : "d/m/Y";

			const fp = flatpickr(input, {
				mode: mode,
				enableTime: useTime,
				time_24hr: true,
				dateFormat: dateFormat,
				locale: locale_vi,
				showMonths: mode === "range" ? 1 : 1,
				
				onReady: function(selectedDates, dateStr, instance) {
					// Chỉ hiển thị Header tùy chỉnh (Từ ngày - Đến ngày) nếu là chế độ RANGE
					if (mode === "range") {
						const customHeaderHTML = `
							<div class="fp-custom-header">
								<div class="fp-input-group">
									<label>Từ ngày</label>
									<div class="fp-input-group__wrap">
										<input type="text" class="start-date-display" readonly placeholder="Chọn">
										<div class="fp-input-group__btn-clear" style="display: none;">
											<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
											</svg>
										</div>
									</div>
								</div>
								<div class="fp-input-group">
									<label>Đến ngày</label>
									<div class="fp-input-group__wrap">
										<input type="text" class="end-date-display" readonly placeholder="Chọn">
										<div class="fp-input-group__btn-clear" style="display: none;">
											<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
											</svg>
										</div>
									</div>
								</div>
							</div>
						`;
						const container = instance.calendarContainer;
						// Tránh chèn header nhiều lần
						if (!container.querySelector('.fp-custom-header')) {
							container.insertAdjacentHTML('afterbegin', customHeaderHTML);
						}

						// LOGIC CLICK CHO NÚT CLEAR
						container.querySelectorAll('.fp-input-group__btn-clear').forEach(btn => {
							btn.addEventListener('click', function(e) {
								e.stopPropagation(); // Ngăn chặn đóng lịch ngoài ý muốn
								instance.clear();    // Xóa tất cả ngày đã chọn
								instance.open();     // Giữ lịch mở để chọn lại
							});
						});
					}
				},
				
				onChange: function(selectedDates, dateStr, instance) {
					const container = instance.calendarContainer;
					// LOGIC CHO CHẾ ĐỘ RANGE
					if (mode === "range") {
						const startInput = container.querySelector('.start-date-display');
						const endInput = container.querySelector('.end-date-display');
						
						// Tìm các nút clear tương ứng
						const startClearBtn = startInput ? startInput.nextElementSibling : null;
						const endClearBtn = endInput ? endInput.nextElementSibling : null;

						// Cập nhật text và hiển thị nút Clear cho Ngày bắt đầu
						if (startInput) {
							const hasStart = selectedDates[0] !== undefined;
							startInput.value = hasStart ? instance.formatDate(selectedDates[0], "d/m/Y") : "";
							if (startClearBtn) startClearBtn.style.display = hasStart ? "block" : "none";
						}

						// Cập nhật text và hiển thị nút Clear cho Ngày kết thúc
						if (endInput) {
							const hasEnd = selectedDates[1] !== undefined;
							endInput.value = hasEnd ? instance.formatDate(selectedDates[1], "d/m/Y") : "";
							if (endClearBtn) endClearBtn.style.display = hasEnd ? "block" : "none";
						}

						// 2. LOGIC CẬP NHẬT LABEL HIỂN THỊ
						if (selectedDates.length === 2) {
							const formattedRange = `${instance.formatDate(selectedDates[0], "d/m/Y")} - ${instance.formatDate(selectedDates[1], "d/m/Y")}`;
							
							// 'instance.element' chính là input #hidden-datepicker
							const wrapper = instance.element.closest('.select-time') || instance.element.parentNode;
							
							// Tìm phần tử hiển thị label
							const displayLabel = wrapper.querySelector('.bm-single-text');
							
							// Tìm option "Tùy chọn ngày" để cập nhật value ngầm nếu cần
							const selectElement = wrapper.querySelector('.time-filter-select');
							const customOption = selectElement ? selectElement.querySelector('option[value="select_date"]') : null;

							if (displayLabel) {
								// Thay đổi text hiển thị cho người dùng thấy
								displayLabel.textContent = formattedRange;
							}

							if (customOption) {
								// Cập nhật luôn text của option trong select để đồng bộ
								// customOption.textContent = formattedRange;
								// Force select về giá trị này
								selectElement.value = "select_date";
							}

							// Đóng lịch sau khi chọn xong
							instance.close();
						}
					}
				}
			});

			// Lưu instance vào element để sau này dễ dàng gọi từ bên ngoài
			input._flatpickr = fp;
		});
	}
   
    document.addEventListener("DOMContentLoaded", function () {
		initDatepicker();
    });
})();