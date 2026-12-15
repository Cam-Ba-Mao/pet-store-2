(function () {

    function handleInputOTP() {
        const inputs = document.querySelectorAll('.field-otp input');
        inputs.forEach((input, index) => {

            // --- Xử lý Chặn phím không phải là số ---
            input.addEventListener('keypress', function(e) {
                const charCode = (e.which) ? e.which : e.keyCode;
                // Chỉ cho phép các số từ 0-9 (charCode từ 48 đến 57)
                if (charCode > 31 && (charCode < 48 || charCode > 57)) {
                    e.preventDefault();
                }
            });

            // --- Xử lý Sự kiện Paste (Dán mã) ---
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const data = e.clipboardData.getData('text').trim();
                const pasteData = data.split('').filter(char => !isNaN(char));

                pasteData.forEach((char, i) => {
                    if (inputs[index + i]) {
                        inputs[index + i].value = char;
                    }
                });

                this.dispatchEvent(new Event('input', { bubbles: true }));

                const nextFocusIndex = Math.min(index + pasteData.length, inputs.length - 1);
                inputs[nextFocusIndex].focus();
            });

            // --- Xử lý Sự kiện Input ---
            input.addEventListener('input', function() {
                if (this.value.length > 1) {
                    this.value = this.value.slice(0, 1);
                }

                if (this.value.length === 1) {
                    const nextInput = inputs[index + 1];
                    if (nextInput) {
                        nextInput.focus();
                    }
                }
            });

            // --- Xử lý Sự kiện Keydown ---
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value) {
                    const prevInput = inputs[index - 1];
                    if (prevInput) {
                        prevInput.focus();
                    }
                }

                if (e.key === 'e' || e.key === '+' || e.key === '-' || e.key === '.') {
                    e.preventDefault();
                }
            });
        });
    }

    const BaMao = {
        resendBtn : document.getElementById("resendBtn"),
        countdownSpan : document.getElementById("countdown"),
        countdownTimer: null, // Lưu trữ ID của setInterval tại đây để quản lý tập trung

        int() {
            this.autoSubmit();
            this.autoLoadTime();
            this.countDownOTP();
        },
        autoSubmit() {
            const inputs = document.querySelectorAll('.field-otp input');
            if (!inputs.length) return;

            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    // Gom tất cả giá trị của các ô input lại
                    const otpCode = Array.from(inputs).map(i => i.value).join('');
                    
                    // Nếu đủ 6 chữ số thì tự động Submit Form
                    if (otpCode.length === 6) {
                        const form = input.closest('form');
                        if (form) form.submit();
                    }
                });
            });
        },
        loadTime() {
            // Nếu đang có một bộ đếm chạy ngầm, xóa nó đi trước khi tạo mới để tránh bị lặp đúp
            if (this.countdownTimer) {
                clearInterval(this.countdownTimer);
            }

            let timeLeft = window.otpRemainingSeconds || 60;
            this.resendBtn.style.display = "none";
            this.countdownSpan.style.display = "inline";
            this.countdownSpan.innerText = `Gửi lại mã sau: ${timeLeft} giây`;

            // Gán vào thuộc tính của đối tượng BaMao
            this.countdownTimer = setInterval(() => {
                timeLeft--;
                this.countdownSpan.innerText = `Gửi lại mã sau: ${timeLeft} giây`;

                if (timeLeft <= 0) {
                    clearInterval(this.countdownTimer);
                    this.resendBtn.style.display = "inline-block";
                    this.countdownSpan.style.display = "none";
                }
            }, 1000);
        },
        autoLoadTime() {
            if (window.otpRemainingSeconds > 0) {
                this.loadTime();
            }
        },
        countDownOTP() {
            if (!this.resendBtn || !this.countdownSpan) return;

            this.resendBtn.addEventListener("click", (e) => {
                e.preventDefault();

                this.loadTime();

                console.log('Đang gửi lại mã...');

                // Gửi AJAX yêu cầu resend OTP
                fetch(window.otpResendUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
                    },
                    body: JSON.stringify({})
                })
                .then(response => {
                    if (response.status === 401) {
                        window.location.href = '/bm-login';
                        return;
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data || !data.success) {
                        alert((data && data.message) || "Gửi lại mã OTP thất bại.");
                        
                        // Dừng bộ đếm và hiển thị lại nút bấm nếu API báo lỗi
                        clearInterval(this.countdownTimer);
                        this.resendBtn.style.display = "inline-block";
                        this.countdownSpan.style.display = "none";
                    }
                })
                .catch(() => {
                    alert("Lỗi gửi lại mã OTP.");
                    
                    // Dừng bộ đếm và hiển thị lại nút bấm nếu lỗi kết nối
                    clearInterval(this.countdownTimer);
                    this.resendBtn.style.display = "inline-block";
                    this.countdownSpan.style.display = "none";
                });
            });
        }        
    };

    document.addEventListener("DOMContentLoaded", function() {
        if(document.body.classList.contains('module-otp')) {
            handleInputOTP();
            BaMao.int();
        }
    });
})();