document.querySelectorAll('input[name="admin_color"]').forEach(radio => {
    radio.addEventListener('change', (e) => {
        const selectedTheme = e.target.value;
        
        if (selectedTheme === 'default') {
            // Quay về theme mặc định thì xóa attribute
            document.documentElement.removeAttribute('data-theme');
        } else {
            // Áp dụng theme mới lên thẻ <html>
            document.documentElement.setAttribute('data-theme', selectedTheme);
        }
    });
});