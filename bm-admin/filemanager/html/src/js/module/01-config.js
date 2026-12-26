// Khởi tạo cấu hình mặc định nếu bm_vars chưa được định nghĩa
if (typeof window !== 'undefined' && typeof window.bm_vars === 'undefined') {
    window.bm_vars = {
        csrf_token: 'abc',
        use_mock: false,
        items_per_page: 60,
        api_url: 'api.php'
    };
}

export const config = {
    getCsrfToken: () => (typeof window !== 'undefined' && window.bm_vars?.csrf_token) ?? ''
};

export const state = {
    currentPath: 'root',
    targetItemForRename: null,
    clipboard: null, // { type, sources }
    currentPage: 1,
    hasMore: true,
    isLoading: false,
    globalTotalFiles: 0,
    globalTotalFolders: 0,
    activeFileType: "all",
    currentSortField: 'name',
    currentSortOrder: 'asc',
    // Bổ sung 2 biến mới bên dưới:
    typeFilter: '',         // ví dụ: 'image'
    selectionType: 'multi'  // 'single' hoặc 'multi'
};

export const fileTypeMap = {
    text: ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 'xls', 'xlsx', 'odt', 'key'],
    image: ['jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'avif'],
    archive: [],
    video: ['mp4', 'm4v', 'mov', 'wmv', 'avi', 'mpg', 'ogv', '3gp', '3g2'],
    audio: ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'wma']
};

export const mockData = {
    'root': [
        { type: 'folder', name: 'post_category', date: '26-06-29' },
        { type: 'folder', name: 'post', date: '26-07-17' },
        { type: 'folder', name: 'page', date: '26-08-10' },
        { type: 'file', fileType: 'pdf', name: 'tap-san-q2-2025-cai-toi-ban-sac-ca-nhan', size: '3 MB', date: '26-08-10', url: './uploads/tap-san-q2-2025-cai-toi-ban-sac-ca-nhan.pdf' },
        { type: 'file', fileType: 'image', name: 'no-thumbnail', ext: 'png', size: '1 KB', date: '26-07-01', dim: '800x600', url: './uploads/no-thumbnail.png' },
        { type: 'file', fileType: 'image', name: 'logo', ext: 'png', size: '3 KB', date: '26-07-01', dim: '500x200', url: './uploads/logo.png' },
        { type: 'file', fileType: 'image', name: 'bang-ten-cho-cho-meo', ext: 'webp', size: '3 KB', date: '26-07-01', dim: '500x200', url: './uploads/bang-ten-cho-cho-meo.webp' },
        { type: 'file', fileType: 'video', name: 'pm-puppies', ext: 'mp4', size: '15 MB', date: '26-08-12', url: './uploads/pm-puppies.mp4' },
        { type: 'file', fileType: 'video', name: 'pm-bird', ext: 'mp4', size: '15 MB', date: '26-08-12', url: './uploads/pm-bird.mp4' },
        { type: 'file', fileType: 'audio', name: 'start', ext: 'mp3', size: '15 MB', date: '26-08-12', url: './uploads/start.mp3' }
    ],
    'post_category': [
        { type: 'file', fileType: 'image', name: 'category-thumb', ext: 'jpg', size: '12 KB', date: '26-08-01', url: './uploads/logo.png' }
    ]
};