const LANG_DATA = {
    vi: {
        // --- 1. General & Toolbar ---
        "info_count": "({files} File - {folders} Thư mục)",
        "upload": "Tải lên",
        "create_file": "Tạo file",
        "create_folder": "Tạo thư mục",
        "select_all": "Chọn tất cả",
        "deselect_all": "Bỏ chọn",
        "delete_selected": "Xóa các mục đã chọn",
        "all": "Tất cả",
        "back": "Quay lại",
        "folder": "Thư mục",
        "change_language": "Đổi ngôn ngữ",
        "cancel": "Huỷ",
        "ok": "OK",
        "refresh": "Tải lại trang",
        "info": "Thông tin",

        // --- 2. View modes ---
        "view_grid": "Xem dạng lưới",
        "view_list": "Xem dạng danh sách",
        "view_columns": "Xem dạng cột",

        // --- 3. Filter ---
        "filter_label": "Lọc:",
        "filter_text": "Văn bản",
        "filter_image": "Hình ảnh",
        "filter_archive": "Lưu trữ",
        "filter_video": "Video",
        "filter_audio": "Âm thanh",
        "search_placeholder": "Lọc theo tên...",

        // --- 4. Subnav & Sort ---
        "sorting": "Đang sắp xếp",
        "sort_name": "Tên File",
        "sort_date": "Ngày tạo",
        "sort_size": "Size",
        "sort_extension": "Loại File",

        // --- 5. List Columns ---
        "col_name": "Tên",
        "col_type": "Loại",
        "col_size": "Size",
        "col_date": "Ngày tạo",
        "col_dim": "Kích thước",
        "col_actions": "Tùy chọn",

        // --- 6. Actions & Items ---
        "copy_path": "Sao chép đường dẫn",
        "download": "Tải xuống",
        "preview": "Xem trước",
        "rename": "Đổi tên",
        "copy": "Sao chép",
        "cut": "Cắt",
        "paste": "Dán",
        "delete": "Xóa",
        "empty_folder": "Thư mục trống",

        // --- 7. Modals ---
        "modal_change_lang_title": "Đổi ngôn ngữ",
        "modal_enter_folder_title": "Nhập tên thư mục:",
        "modal_rename_title": "Đổi tên:",
        "modal_preview_file_title": "Xem trước file",
        "modal_create_file_title": "Tạo File mới",

        // --- 8. Create File Form ---
        "file_name_label": "Tên File:",
        "file_content_placeholder": "Nhập nội dung file tại đây...",

        // --- 9. Upload Modal & Tabs ---
        "back_to_file_list": "Quay lại danh sách file",
        "upload_normal": "Upload thông thường",
        "upload_from_url": "Từ url",
        "btn_start_upload": "Bắt đầu upload",
        "url_input_placeholder": "Nhập đường dẫn URL của tệp tin (http://... hoặc https://...)",
        "btn_download_from_url": "Tải về từ URL",
        "upload_footer_note": "Kéo và Thả file hoặc click vào khu vực phía trên (modern browsers) và chọn file. Sau khi upload thành công, click vào nút 'Quay lại danh sách file'.",
        "status_waiting_upload": "Chờ upload",
        "status_uploaded": "Đã upload",
        "select_files": "Tải file lên",
        "unsupported_file_type": "Không hỗ trợ đọc nội dung file.",

        // --- 10. Attributes ---
        "close_title": "Đóng",

        // --- 11. Toast ---
        "toast_rename_success": "Đổi tên thành công!",
        "toast_rename_fail": "Đổi tên thất bại!",
        "toast_create_folder_success": "Tạo thư mục thành công!",
        "toast_create_folder_fail": "Tạo thư mục thất bại!",
        "toast_copy_clipboard": "Đã sao chép vào bộ nhớ tạm",
        "toast_cut_clipboard": "Đã cắt vào bộ nhớ tạm",
        "toast_copy_multiple": "Đã sao chép {count} mục vào bộ nhớ tạm",
        "toast_cut_multiple": "Đã cắt {count} mục vào bộ nhớ tạm",
        "toast_paste_success": "Đã dán thành công {success}/{total} mục!",
        "toast_paste_fail": "Dán thất bại! Vui lòng thử lại.",
        "toast_delete_success": "Đã xóa thành công!",
        "toast_delete_fail": "Xóa thất bại!",
        "toast_select_at_least_one": "Vui lòng chọn ít nhất một file để upload!",
        "toast_upload_all_success": "Tất cả file đã tải lên thành công!",
        "toast_url_empty": "Vui lòng nhập đường dẫn URL hợp lệ!",
        "toast_url_mock_unsupported": "Chức năng tải từ URL chưa hỗ trợ ở chế độ MOCK!",
        "toast_url_success": "Tải file từ URL thành công!",
        "toast_url_fail": "Không thể tải tệp từ URL!",

        // --- Xóa file & thùng rác ---
        "delete_title": "Xóa file",
        "delete_title_multiple": "Xóa {count} mục đã chọn",
        "move_to_trash": "Chuyển vào thùng rác",
        "delete_note": "File được chuyển vào thùng rác, bạn có thể khôi phục lại sau.",
        "uploaded_by": "Người tải lên",
        "uploader_unknown": "Không rõ (tải lên trước khi có ghi nhận)",
        "usage_checking": "Đang tìm nơi sử dụng...",
        "usage_title": "Đang được dùng ở {count} nơi:",
        "usage_none": "Không thấy bài viết, trang nào đang dùng.",
        "usage_error": "Không kiểm tra được nơi đang dùng file này.",
        "usage_warning": "File này đang được dùng. Xóa đi thì những nơi bên dưới sẽ bị mất ảnh.",
        "usage_warning_multiple": "Có {count} mục đang được dùng. Xóa đi thì những nơi bên dưới sẽ bị mất ảnh.",
        "toast_trashed": "Đã chuyển {count} mục vào thùng rác!",
        "trash": "Thùng rác",
        "trash_empty": "Thùng rác trống.",
        "deleted_at": "Đã xóa",
        "restore": "Khôi phục",
        "delete_forever": "Xóa hẳn",
        "empty_trash": "Dọn sạch thùng rác",
        "confirm_forever": "Xóa hẳn \"{name}\"? File sẽ không lấy lại được.",
        "confirm_empty_trash": "Xóa hẳn mọi thứ trong thùng rác? Các file sẽ không lấy lại được.",
        "toast_restored": "Đã khôi phục: {path}",

        // --- 12. Tooltip ---
        "tooltip_copy_path": "Sao chép đường dẫn",
        "tooltip_download": "Tải xuống",
        "tooltip_preview": "Xem trước",
        "tooltip_rename": "Đổi tên",
        "tooltip_delete": "Xóa",
    },
    en: {
        // --- 1. General & Toolbar ---
        "info_count": "({files} Files - {folders} Folders)",
        "upload": "Upload",
        "create_file": "Create file",
        "create_folder": "Create folder",
        "select_all": "Select all",
        "deselect_all": "Deselect all",
        "delete_selected": "Delete selected items",
        "all": "All",
        "back": "Back",
        "folder": "Folder",
        "change_language": "Change language",
        "cancel": "Cancel",
        "ok": "OK",
        "refresh": "Refresh",
        "info": "Information",

        // --- 2. View modes ---
        "view_grid": "Grid view",
        "view_list": "List view",
        "view_columns": "Column view",

        // --- 3. Filter ---
        "filter_label": "Filter:",
        "filter_text": "Text",
        "filter_image": "Images",
        "filter_archive": "Archive",
        "filter_video": "Video",
        "filter_audio": "Audio",
        "search_placeholder": "Filter by name...",

        // --- 4. Subnav & Sort ---
        "sorting": "Sorting by",
        "sort_name": "File Name",
        "sort_date": "Date Created",
        "sort_size": "Size",
        "sort_extension": "File Type",

        // --- 5. List Columns ---
        "col_name": "Name",
        "col_type": "Type",
        "col_size": "Size",
        "col_date": "Date Created",
        "col_dim": "Dimensions",
        "col_actions": "Actions",

        // --- 6. Actions & Items ---
        "copy_path": "Copy URL",
        "download": "Download",
        "preview": "Preview",
        "rename": "Rename",
        "copy": "Copy",
        "cut": "Cut",
        "paste": "Paste",
        "delete": "Delete",
        "empty_folder": "Folder is empty",

        // --- 7. Modals ---
        "modal_change_lang_title": "Change Language",
        "modal_enter_folder_title": "Enter folder name:",
        "modal_rename_title": "Rename:",
        "modal_preview_file_title": "File Preview",
        "modal_create_file_title": "Create New File",

        // --- 8. Create File Form ---
        "file_name_label": "File Name:",
        "file_content_placeholder": "Enter file content here...",

        // --- 9. Upload Modal & Tabs ---
        "back_to_file_list": "Back to file list",
        "upload_normal": "Normal Upload",
        "upload_from_url": "From URL",
        "btn_start_upload": "Start Upload",
        "url_input_placeholder": "Enter file URL (http://... or https://...)",
        "btn_download_from_url": "Download from URL",
        "upload_footer_note": "Drag and Drop files or click the area above to select files. After uploading successfully, click 'Back to file list'.",
        "status_waiting_upload": "Pending upload",
        "status_uploaded": "Uploaded",
        "select_files": "Select files",
        "unsupported_file_type": "File preview is not supported.",

        // --- 10. Attributes ---
        "close_title": "Close",

        // --- 11. Toast ---
        "toast_rename_success": "Renamed successfully!",
        "toast_rename_fail": "Rename failed!",
        "toast_create_folder_success": "Folder created successfully!",
        "toast_create_folder_fail": "Failed to create folder!",
        "toast_copy_clipboard": "Copied to clipboard",
        "toast_cut_clipboard": "Cut to clipboard",
        "toast_copy_multiple": "Copied {count} items to clipboard",
        "toast_cut_multiple": "Cut {count} items to clipboard",
        "toast_paste_success": "Successfully pasted {success}/{total} items!",
        "toast_paste_fail": "Paste failed! Please try again.",
        "toast_delete_success": "Deleted successfully!",
        "toast_delete_fail": "Deletion failed!",
        "toast_select_at_least_one": "Please select at least one file to upload!",
        "toast_upload_all_success": "All files uploaded successfully!",
        "toast_url_empty": "Please enter a valid URL!",
        "toast_url_mock_unsupported": "URL download is not supported in MOCK mode!",
        "toast_url_success": "File downloaded from URL successfully!",
        "toast_url_fail": "Failed to download file from URL!",

        // --- Xóa file & thùng rác ---
        "delete_title": "Delete file",
        "delete_title_multiple": "Delete {count} selected items",
        "move_to_trash": "Move to trash",
        "delete_note": "Files go to the trash and can be restored later.",
        "uploaded_by": "Uploaded by",
        "uploader_unknown": "Unknown (uploaded before tracking started)",
        "usage_checking": "Checking where it is used...",
        "usage_title": "Used in {count} place(s):",
        "usage_none": "Not used in any post or page.",
        "usage_error": "Could not check where this file is used.",
        "usage_warning": "This file is in use. Deleting it removes the image from the places below.",
        "usage_warning_multiple": "{count} item(s) are in use. Deleting them removes the images from the places below.",
        "toast_trashed": "Moved {count} item(s) to the trash!",
        "trash": "Trash",
        "trash_empty": "The trash is empty.",
        "deleted_at": "Deleted",
        "restore": "Restore",
        "delete_forever": "Delete permanently",
        "empty_trash": "Empty trash",
        "confirm_forever": "Permanently delete \"{name}\"? This cannot be undone.",
        "confirm_empty_trash": "Permanently delete everything in the trash? This cannot be undone.",
        "toast_restored": "Restored: {path}",

        // --- 12. Tooltip ---
        "tooltip_copy_path": "Copy URL",
        "tooltip_download": "Download",
        "tooltip_preview": "Preview",
        "tooltip_rename": "Rename",
        "tooltip_delete": "Delete",
    }
};