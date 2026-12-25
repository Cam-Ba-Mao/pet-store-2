// Xem trước bảng màu ngay khi chọn (chỉ ở hồ sơ của chính mình)
document.addEventListener('change', (e) => {
    if (e.target.matches('.color-scheme-picker[data-preview] input[name="admin_color"]')) {
        document.documentElement.dataset.theme = e.target.value;
    }
});
