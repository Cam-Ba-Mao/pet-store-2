(function () {
    const body = document.body;
   
    const handleNavCollapse = function () {
        const toggler = document.querySelector('.bm-header-toggler');
        const header = document.querySelector('header.bm-header');
        const popupSearch = document.querySelector('#search-popup');

        if (!toggler || !header) return;

        toggler.addEventListener('click', function () {
            // Toggle class cho chính nó và header
            this.classList.toggle('is-active');
            header.classList.toggle('is-active');

            // Gọi hàm lockBody (giả định hàm này đã được định nghĩa ở chỗ khác)
            if (typeof lockBody === "function") lockBody();

            // Kiểm tra nếu menu vừa bị đóng (không còn class is-active)
            if (!header.classList.contains('is-active')) {
                
                // Xóa class caret ở các menu con
                document.querySelectorAll('.menu-item-has-children').forEach(item => {
                    item.classList.remove('caret');
                });

                // Ẩn tất cả các sub-menu
                document.querySelectorAll('.sub-menu').forEach(subMenu => {
                    subMenu.classList.remove('is-show');
                });

                // Gọi hàm unlockBody
                if (typeof unlockBody === "function") unlockBody();
            }

            // Tắt popup search nếu đang mở
            if (popupSearch && popupSearch.classList.contains('show')) {
                popupSearch.classList.remove('show');
            }
        });
    };

    // https://gist.github.com/ohiosveryown/93015ccc1f43437db6169dbfb18196fa
    const handleScrollHeader = () => {
        let lastScroll = 0;
        const body = document.body;
        const header = document.querySelector(".bm-header");
        const offset = 50; // Chỉ bắt đầu xử lý khi cuộn qua 100px

        window.addEventListener("scroll", () => {
            const currentScroll = window.pageYOffset;

            // Trạng thái ở trên cùng
            if (currentScroll <= 0) {
                body.classList.remove("scroll-up", "scroll-down");
                return;
            }

            // Kiểm tra hướng cuộn
            if (currentScroll > lastScroll && currentScroll > offset) {
                // Cuộn xuống
                body.classList.remove("scroll-up");
                body.classList.add("scroll-down");
            } else if (currentScroll < lastScroll) {
                // Cuộn lên
                body.classList.remove("scroll-down");
                body.classList.add("scroll-up");
            }
            
            lastScroll = currentScroll;
        }, { passive: true }); // Tối ưu performance cho scroll event
    };
    
    const handleSubMenu = function () {
        document.addEventListener('click', function (e) {
            // Tìm phần tử gần nhất có class .menu-item-has-children (tương đương $(this) trong jQuery delegate)
            const element = e.target.closest('.menu-item-has-children');
            
            // Nếu không click trúng menu item hoặc màn hình >= 992px thì thoát
            if (!element || window.innerWidth >= 992) return;

            const subMenu = element.querySelector('.sub-menu');

            if (element.classList.contains('caret')) {
                // Trường hợp 1: Đóng menu hiện tại
                element.classList.remove('caret');
                if (subMenu) subMenu.classList.remove('is-show');
            } else {
                // Trường hợp 2: Mở menu mới
                
                // Xóa .caret của tất cả các menu khác
                document.querySelectorAll('.menu-item-has-children').forEach(item => {
                    item.classList.remove('caret');
                });
                
                // Ẩn tất cả các .sub-menu khác
                document.querySelectorAll('.sub-menu').forEach(menu => {
                    menu.classList.remove('is-show');
                });

                // Thêm class cho phần tử hiện tại
                element.classList.add('caret');
                if (subMenu) subMenu.classList.add('is-show');
            }
        });
    };

    let lastWindowWidth = window.innerWidth; // Lưu kích thước màn hình ban đầu
    const handleReizeMenuNav = () => {
        var wWin = window.innerWidth;
        var logoHeader = document.querySelector('.brand-logo');
        var groupCTA = document.querySelector(".bm-header__cta");
        var headerMobile = document.querySelector(".bm-header__mobile");
        var headerDesktop = document.querySelector(".bm-header__desktop--wrap");
    
        if (!headerDesktop && !headerMobile) return;
    
        if (wWin < 992) {
            headerMobile.prepend(logoHeader);
            headerMobile.querySelector(".bm-header__mobile--wrap").prepend(groupCTA);  
          
        } else {
            headerDesktop.prepend(logoHeader);
            headerDesktop.querySelector(".bm-header__desktop--left").append(groupCTA);
            
            if (lastWindowWidth < 992) {
                document.querySelectorAll(".bm-navbar-nav .sub-menu").forEach(el => {
                    el.removeAttribute("style");
                    el.classList.remove("is-show");
                });
                document.querySelectorAll(".menu-item-has-children.caret").forEach(el => el.classList.remove("caret"));
            }
        }

        lastWindowWidth = wWin; // Cập nhật lại kích thước màn hình sau khi resize
    }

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
                        
                        // Đừng quên unlockBody nếu bạn có dùng ở hàm handleNavCollapse
                        if (typeof unlockBody === "function") unlockBody();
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
        handleNavCollapse();
        handleReizeMenuNav();
        handleSubMenu();
        handleSearch();
        handleScrollHeader();
        initVoiceRecognition();
    });

    let resizeTimer;
        
    window.addEventListener("resize", function () {
        handleReizeMenuNav();
        clearTimeout(resizeTimer);
    });

})();