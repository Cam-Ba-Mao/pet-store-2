export const config = {
    getCsrfToken: () => window.bm_vars?.csrf_token ?? ''
};

export const state = {
    currentPath: 'root',
    targetItemForRename: null,
    clipboard: null, // { type, folder, sources: [{ source, isFolder }] }
    currentPage: 1,
    hasMore: true,
    isLoading: false,
    listRequest: 0,         // số thứ tự lần tải danh sách, chỉ hiện kết quả của lần mới nhất
    keyword: '',
    activeFileType: 'all',  // nút Lọc đang bấm
    currentSortField: 'name',
    currentSortOrder: 'asc',
    typeFilter: '',         // loại file nơi mở FileManager yêu cầu, ví dụ: 'image'
    selectionType: 'multi'  // 'single' hoặc 'multi'
};
