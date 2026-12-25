(function () {
    // Âm thanh nằm cạnh file JS này: dist/js/main.min.js → dist/sys/sys.json
    const SOUNDS_URL = new URL('../sys/sys.json', document.currentScript.src).href;

    const handleSearch = () => {
        const popup = document.getElementById('search-popup');
        if (!popup) return;

        const input = popup.querySelector('input[type="text"]');
        const setOpen = open => {
            popup.classList.toggle('show', open);
            if (open) setTimeout(() => input.focus(), 50);
        };

        document.addEventListener('click', e => {
            if (e.target.closest('.bm-btn-search')) {
                e.preventDefault();
                setOpen(true);
            } else if (e.target.closest('#search-popup-close') || !popup.contains(e.target)) {
                setOpen(false);
            }
        });
        document.addEventListener('keydown', e => e.key === 'Escape' && setOpen(false));
    };

    class VoiceEngine {
        constructor(onResult) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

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

        // Trình duyệt không nhận giọng nói (Firefox...) thì ẩn nút micro
        if (!window.SpeechRecognition && !window.webkitSpeechRecognition) {
            micButtons.forEach(btn => btn.remove());
            return;
        }

        // Biến lưu trữ ô input hiện đang được kích hoạt bởi mic nào
        let currentInput = null;
        let currentMicBtn = null;

        // Âm thanh chỉ tải khi khách bấm micro lần đầu
        let startSound, stopSound, successSound;
        const initSounds = async () => {
            if (startSound) return;
            const sounds = await loadAllSounds(SOUNDS_URL);
            if (sounds) ({ start: startSound, stop: stopSound, success: successSound } = sounds);
        };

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
            btn.addEventListener("click", async function() {
                // Xác định input tương ứng nằm cùng form với nút mic này
                const parentForm = this.closest('form');
                currentInput = parentForm.querySelector('input[type="text"]');
                currentMicBtn = this;

                if (recognitionTimeout) clearTimeout(recognitionTimeout);

                currentMicBtn.classList.add("active");
                recordingPopup.style.display = "block";
                await initSounds();
                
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