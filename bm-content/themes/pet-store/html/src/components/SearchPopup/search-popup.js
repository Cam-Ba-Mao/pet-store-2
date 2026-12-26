(function () {
    const handleSearch = () => {
        const searchPopup = document.querySelector('#search-popup');
        const searchBtns = document.querySelectorAll('.bm-btn-search');
        const btnToggler = document.querySelector('.bm-header-toggler');
        const elemHeader = document.querySelector('.bm-header');
        const searchBg = document.querySelector('.wass-header-search-background');

        // 1. Xử lý khi click vào nút search
        searchBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (searchPopup) {
                    searchPopup.classList.toggle('show');

                    // Tắt menu mobile nếu đang mở khi bật search
                    if (btnToggler?.classList.contains('is-active') && elemHeader?.classList.contains('is-active')) {
                        elemHeader.classList.remove('is-active');
                        btnToggler.classList.remove('is-active');
                        
                        BMLib.unlockBody();
                    }
                }
            });
        });

        // 2. Xử lý đóng search popup (Event Delegation)
        document.addEventListener('click', function (e) {
            const closeBtn = e.target.closest('#search-popup-close');
            if (closeBtn) {
                e.preventDefault();
                if (searchPopup) searchPopup.classList.remove('show');
                if (searchBg) searchBg.classList.remove('show');
            }
        });

        // 3. Hiệu ứng Typewriter cho input
        // Kiểm tra hàm tồn tại trước khi gọi để tránh lỗi script
        if (typeof BMLib.placeholder === "function") {
            BMLib.placeholder('.bm-search-form input', {
                delay: 50,
                pause: 1000,
                text: ["Bạn cần tìm gì..", "Nhập tên sản phẩm.."]
            });
        }
    };

    async function loadSound(name) {
        const data = new FormData();
        data.append('action', 'sound');
        data.append('name', name);

        if (typeof bm_vars === 'undefined') return;

        try {
            const res = await BMCore.ajax(bm_vars.ajax_url, data);
            const result = await res.json();
            return new Audio(result.audio); // result.audio là base64
        } catch (err) {
            console.error('Lỗi khi tạo audio:', err);
        }
    }

    class VoiceEngine {
        constructor(onResult) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                alert("Trình duyệt không hỗ trợ nhận diện giọng nói.");
                return;
            }

            this.recognition = new SpeechRecognition();
            this.recognition.lang = "vi-VN";
            this.recognition.continuous = false;
            this.recognition.interimResults = false;

            // Gán các callback từ bên ngoài truyền vào
            this.recognition.onresult = (event) => onResult(event.results[0][0].transcript);
            this.recognition.onerror = (event) => {
                let err;
                switch (event.error) {
                    case 'not-allowed':
                        err = `Micro chưa được kết nối hoặc chưa được cho phép sử dụng`;
                        break;
                    case 'no-speech':
                        err = `Không nghe thấy. Thử lại`;
                        break;
                    default:
                        err = `Di chuyển Micro gần hơn`;
                        break;
                }
                console.error("Lỗi ghi âm:", err);
            };
        }

        start() {
            try {
                this.recognition.start();
            } catch (e) {
                console.error("Ghi âm đang chạy hoặc có lỗi:", e);
            }
        }

        stop() {
            this.recognition.stop();
        }

        // Thêm hàm này để ngắt ngay lập tức
        abort() {
            this.recognition.abort();
        }
    }

    // Hàm tải toàn bộ âm thanh từ file JSON
    async function loadAllSounds(jsonPath) {
        try {
            const response = await fetch(jsonPath);
            if (!response.ok) throw new Error("Không thể tải cấu hình âm thanh");
            
            const data = await response.json();
            
            // Trả về đối tượng chứa các Audio object được tạo từ Base64
            return {
                start: new Audio(data.start),
                stop: new Audio(data.stop),
                success: new Audio(data.success)
            };
        } catch (err) {
            console.error('Lỗi khi tải JSON âm thanh:', err);
            return null;
        }
    }

    async function initVoiceRecognition() {
        // 1. Lấy tất cả các nút mic có trên trang
        const micButtons = document.querySelectorAll(".button-mic");
        const recordingPopup = document.getElementById("recordingPopup");
        const closePopupBtn = document.getElementById("closePopupBtn");

        if (micButtons.length === 0 || !recordingPopup || !closePopupBtn) {
            return;
        }

        // Biến lưu trữ ô input hiện đang được kích hoạt bởi mic nào
        let currentInput = null;
        let currentMicBtn = null;

        // Khởi tạo thư viện âm thanh
        const BASE_URL = window.location.origin; // Trả về https://petstore.com
        const soundLibrary = await loadAllSounds(`${BASE_URL}/sys/sys.json`);
        if (!soundLibrary) return;

        const { start: startSound, stop: stopSound, success: successSound } = soundLibrary;

        // 2. Định nghĩa logic xử lý khi có kết quả
        const handleSuccess = (transcript) => {
            if (currentInput) {
                currentInput.value = transcript;
                currentInput.focus();
                
                // Phát âm thanh thành công
                if (successSound) {
                    successSound.currentTime = 0;
                    successSound.play().catch(e => console.log("Audio Error:", e));
                }

                // Tự động submit form chứa input đó
                const parentForm = currentInput.closest('form');
                if (parentForm) {
                    parentForm.submit();
                }
            }

            // Đóng popup
            closePopup();
        };

        // 3. Khởi tạo Engine
        const voice = new VoiceEngine(handleSuccess);
        let recognitionTimeout = null;

        // Hàm đóng popup và reset trạng thái
        const closePopup = () => {
            if (recognitionTimeout) clearTimeout(recognitionTimeout);
            if (currentMicBtn) currentMicBtn.classList.remove("active");
            
            recordingPopup.style.display = "none";
            voice.abort();
        };

        // 4. Gán sự kiện cho TẤT CẢ các nút mic
        micButtons.forEach(btn => {
            btn.addEventListener("click", function() {
                // Xác định input tương ứng nằm cùng form với nút mic này
                const parentForm = this.closest('form');
                currentInput = parentForm.querySelector('input[type="text"]');
                currentMicBtn = this;

                if (recognitionTimeout) clearTimeout(recognitionTimeout);

                currentMicBtn.classList.add("active");
                recordingPopup.style.display = "block";
                
                if (startSound) {
                    startSound.currentTime = 0;
                    startSound.play().catch(e => console.log("Audio Error:", e));
                }

                recognitionTimeout = setTimeout(() => {
                    voice.start();
                }, 1000);
            });
        });

        // 5. Sự kiện nút đóng popup
        closePopupBtn.addEventListener("click", () => {
            if (stopSound) {
                stopSound.currentTime = 0;
                stopSound.play().catch(e => console.log("Audio Error:", e));
            }
            closePopup();
        });
    }

    document.addEventListener('DOMContentLoaded',function(e) {
        handleSearch();
        initVoiceRecognition();
    });
})();