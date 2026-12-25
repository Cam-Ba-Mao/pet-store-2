const handlEmailTest = () => {
    const testMailCheckbox = document.getElementById('testmail');
    const testMailFields = document.querySelectorAll('.testmail');

    if (testMailCheckbox) {
        testMailCheckbox.addEventListener('change', function () {
            if (testMailCheckbox.checked) {
                testMailFields.forEach(field => {
                    field.classList.remove('hide');
                    // Đợi một chút để DOM cập nhật, rồi resize
                    setTimeout(function () {
                        const textarea = document.getElementById('smtp_test_mess');
                        ws.autoResize(textarea);
                    }, 10); // delay nhỏ để browser kịp render
                });
            } else {
                testMailFields.forEach(field => field.classList.add('hide'));
            }
        });
    }
    
};

document.addEventListener('DOMContentLoaded', () => {
    handlEmailTest();
});