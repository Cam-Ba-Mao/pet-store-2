const handlEmailTest = () => {
    const testMailCheckbox = document.getElementById('testmail');
    const testMailFields = document.querySelectorAll('.testmail');
    const sendTestMailButton = document.getElementById('send-test-mail');

    if (testMailCheckbox) {
        testMailCheckbox.addEventListener('change', function () {
            if (testMailCheckbox.checked) {
                console.log('aaaaa');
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
    
    if (sendTestMailButton) {
        sendTestMailButton.addEventListener('click', function () {
            const to = document.getElementById('smtp_test_to').value;
            const message = document.getElementById('smtp_test_mess').value;
    
            if (!to || !message) {
                alert('Vui lòng nhập địa chỉ email và nội dung.');
                return;
            }

            console.log(BASE_URL + '/bm-admin/email/send-test');
    
            // Gửi yêu cầu Ajax
            fetch(BASE_URL + '/bm-admin/email/send-test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    to,
                    message,
                }),
            })
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.text(); // Đọc phản hồi dưới dạng text thay vì JSON
                })
                .then(text => {
                    console.log('Response text:', text);
                    const data = JSON.parse(text); // Thử parse JSON
                    if (data.success) {
                        alert('Gửi mail test thành công!');
                    } else {
                        alert('Gửi mail test thất bại: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Đã xảy ra lỗi: ' + error.message);
                });
            
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    handlEmailTest();
});