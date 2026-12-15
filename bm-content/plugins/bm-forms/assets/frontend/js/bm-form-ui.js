/*!
 * BM Form UI v1.0.0
 * Copyright 2026 Bá Mão
 * Released under the MIT License.
 */
(function () {
    "use strict";

    // Khai báo mảng chứa danh sách Dropzone toàn cục
    window.BM_DROPZONES = window.BM_DROPZONES || [];

    /**
     * Khởi tạo intl-tel-input cho các ô input có data-smart
     */
    function initSmartPhoneInputs() {
        if (typeof window.intlTelInput === "undefined") return;

        const smartInputs = document.querySelectorAll('input[type="tel"][data-smart]');
        smartInputs.forEach(input => {
            if (input.dataset.itiInitialized) return;

            const iti = window.intlTelInput(input, {
                initialCountry: "vn",
                countryOrder: ["vn", "us", "au", "jp", "cn", "gb"],
                separateDialCode: true,
                strictMode: false,
                autoPlaceholder: "aggressive",
                formatOnDisplay: true,
                utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@24.5.0/build/js/utils.js"
            });

            // Tự động xóa số '0' ở đầu khi người dùng nhập số điện thoại quốc tế
            input.addEventListener("input", function () {
                if (this.value.startsWith("0")) {
                    this.value = this.value.replace(/^0+/, "");
                }
            });

            input._itiInstance = iti;
            input.dataset.itiInitialized = "true";
        });
    }

    /**
     * Khởi tạo Canvas chữ ký
     */
    function signaturePad() {
        const canvas = document.getElementById("signature-pad");
        if (!canvas) return;

        if (typeof window.SignaturePad === "undefined") {
            console.error("SignaturePad library is not loaded.");
            return;
        }

        const pad = new SignaturePad(canvas, {
            backgroundColor: "rgba(255, 255, 255, 1)",
            penColor: "rgb(0, 0, 0)"
        });

        function fixCanvas() {
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            const w = canvas.offsetWidth;
            const h = canvas.offsetHeight;

            if (w === 0 || h === 0) return;

            canvas.width = w * ratio;
            canvas.height = h * ratio;

            const ctx = canvas.getContext("2d");
            ctx.scale(ratio, ratio);
            pad.clear();
        }

        requestAnimationFrame(fixCanvas);

        window.addEventListener("resize", () => {
            if (pad.isEmpty()) {
                fixCanvas();
            }
        });

        const signatureGroup = canvas.closest(".field-signature") || canvas.parentElement;
        const placeholderEl = signatureGroup?.querySelector(".bm-signature__placeholder");
        const hiddenInput = signatureGroup?.querySelector('input[data-type="signature"]') || 
                            document.getElementById("signature_id");

        canvas.addEventListener("pointerdown", () => {
            placeholderEl?.classList.add("d-none");
            canvas.classList.add("is-active");
        });

        document.addEventListener("pointerdown", (e) => {
            if (!canvas.contains(e.target)) {
                canvas.classList.remove("is-active");
            }
        });

        pad.addEventListener("endStroke", () => {
            if (!pad.isEmpty()) {
                if (hiddenInput) hiddenInput.value = pad.toDataURL("image/png");
            } else {
                if (hiddenInput) hiddenInput.value = "";
            }
        });

        const clearBtn = signatureGroup?.querySelector("#clear") || document.getElementById("clear");
        if (clearBtn) {
            clearBtn.addEventListener("click", function () {
                pad.clear();
                if (hiddenInput) hiddenInput.value = "";
                placeholderEl?.classList.remove("d-none");
            });
        }
    }

    /**
     * Khởi tạo Flatpickr Datepicker
     */
    function initDatepicker(selector = '.initDatepicker') {
        if (typeof flatpickr === "undefined") return;

        const locale_vi = {
            weekdays: {
                shorthand: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
                longhand: ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'],
            },
            months: {
                shorthand: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
                longhand: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            },
            firstDayOfWeek: 1
        };

        document.querySelectorAll(selector).forEach(function (input) {
            if (input._flatpickr) return;

            const mode = input.dataset.mode === "range" ? "range" : "single";
            const useTime = input.dataset.time === "true";
            const dateFormat = useTime ? "d/m/Y H:i" : "d/m/Y";

            const fp = flatpickr(input, {
                mode: mode,
                enableTime: useTime,
                dateFormat: dateFormat,
                locale: locale_vi,
                showMonths: 1,
                
                onReady: function(selectedDates, dateStr, instance) {
                    instance.calendarContainer.classList.add("bm-flatpickr");
                    
                    if (mode === "range") {
                        const customHeaderHTML = `
                            <div class="fp-custom-header">
                                <div class="fp-input-group">
                                    <label>Từ ngày</label>
                                    <div class="fp-input-group__wrap">
                                        <input type="text" class="start-date-display" readonly placeholder="Chọn">
                                        <div class="fp-input-group__btn-clear" style="display: none;">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                                <div class="fp-input-group">
                                    <label>Đến ngày</label>
                                    <div class="fp-input-group__wrap">
                                        <input type="text" class="end-date-display" readonly placeholder="Chọn">
                                        <div class="fp-input-group__btn-clear" style="display: none;">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        const container = instance.calendarContainer;
                        if (!container.querySelector('.fp-custom-header')) {
                            container.insertAdjacentHTML('afterbegin', customHeaderHTML);
                        }

                        container.querySelectorAll('.fp-input-group__btn-clear').forEach(btn => {
                            btn.addEventListener('click', function(e) {
                                e.stopPropagation();
                                instance.clear();
                                instance.open();
                            });
                        });
                    }
                },
                
                onChange: function(selectedDates, dateStr, instance) {
                    const container = instance.calendarContainer;
                    if (mode === "range") {
                        const startInput = container.querySelector('.start-date-display');
                        const endInput = container.querySelector('.end-date-display');
                        
                        const startClearBtn = startInput ? startInput.nextElementSibling : null;
                        const endClearBtn = endInput ? endInput.nextElementSibling : null;

                        if (startInput) {
                            const hasStart = selectedDates[0] !== undefined;
                            startInput.value = hasStart ? instance.formatDate(selectedDates[0], "d/m/Y") : "";
                            if (startClearBtn) startClearBtn.style.display = hasStart ? "block" : "none";
                        }

                        if (endInput) {
                            const hasEnd = selectedDates[1] !== undefined;
                            endInput.value = hasEnd ? instance.formatDate(selectedDates[1], "d/m/Y") : "";
                            if (endClearBtn) endClearBtn.style.display = hasEnd ? "block" : "none";
                        }

                        if (selectedDates.length === 2) {
                            const formattedRange = `${instance.formatDate(selectedDates[0], "d/m/Y")} - ${instance.formatDate(selectedDates[1], "d/m/Y")}`;
                            const wrapper = instance.element.closest('.select-time') || instance.element.parentNode;
                            const displayLabel = wrapper.querySelector('.bm-single-text');
                            const selectElement = wrapper.querySelector('.time-filter-select');
                            
                            if (displayLabel) {
                                displayLabel.textContent = formattedRange;
                            }

                            if (selectElement) {
                                selectElement.value = "select_date";
                            }

                            instance.close();
                        }
                    }
                }
            });

            input._flatpickr = fp;
        });
    }

    /**
     * Khởi tạo Dropzone
     */
    function initDropzone(element) {
        if (typeof Dropzone === 'undefined') return;

        let elements = [];
        if (!element) {
            elements = document.querySelectorAll('.bm-dropzone:not(.dz-started)');
        } else if (typeof element === 'string') {
            elements = document.querySelectorAll(element);
        } else if (element instanceof HTMLElement) {
            elements = [element];
        }

        elements.forEach(function (el) {
            if (el.dropzone) return;

            let config = {};
            const configScript = el.querySelector('script.js-bm-dropzone-config, script');

            if (configScript) {
                try {
                    config = JSON.parse(configScript.textContent.trim());
                } catch (e) {
                    console.error("Lỗi parse JSON cấu hình Dropzone:", e);
                }
            }

            const url = config.url || el.dataset.url;
            const csrfToken = config.csrfToken || el.dataset.csrf;
            const targetInputSelector = config.targetInput || el.dataset.targetInput;
            const maxSize = parseFloat(config.maxSize || el.dataset.maxSize) || 5;
            const maxFiles = parseInt(config.maxFiles || el.dataset.maxFiles) || 1;
            const acceptedFiles = config.acceptedFiles || el.dataset.acceptedFiles || null;

            const dz = new Dropzone(el, {
                url: url,
                method: "post",
                headers: { "X-CSRF-TOKEN": csrfToken },
                paramName: "file",
                thumbnailWidth: 200,
                thumbnailHeight: 200,
                maxFilesize: maxSize,
                maxFiles: maxFiles,
                acceptedFiles: acceptedFiles,
                addRemoveLinks: true,
                dictRemoveFile: "Xóa",
                dictFileTooBig: "Tệp quá lớn ({{filesize}}MB). Tối đa cho phép: {{maxFilesize}}MB.",
                dictInvalidFileType: "Bạn không thể tải lên các tập tin loại này.",

                success: function (file, response) {
                    if (response.status === "success") {
                        if (targetInputSelector) {
                            const hiddenInput = document.querySelector(targetInputSelector);
                            if (hiddenInput) {
                                hiddenInput.value = response.tmp;
                            }
                        }

                        if (typeof BMCore !== 'undefined' && BMCore.toast) {
                            BMCore.toast({
                                type: "success",
                                position: "top-right",
                                title: "Up file thành công",
                            });
                        }
                    } else {
                        if (typeof BMCore !== 'undefined' && BMCore.toast) {
                            BMCore.toast({
                                type: "error",
                                position: "top-right",
                                title: response.message || "Có lỗi xảy ra.",
                            });
                        }
                    }
                },

                error: function (file, message) {
                    console.error(message);
                    return false;
                },

                init: function () {
                    this.on("addedfile", function (file) {
                        if (this.files.length > this.options.maxFiles) {
                            this.removeFile(file);
                            if (typeof BMCore !== 'undefined' && BMCore.toast) {
                                BMCore.toast({
                                    type: "error",
                                    position: "top-right",
                                    title: `Chỉ được phép tải lên tối đa ${this.options.maxFiles} file.`,
                                });
                            }
                        }
                    });
                }
            });

            window.BM_DROPZONES.push(dz);
        });
    }

    // Tự động khởi tạo tất cả các component UI
    function initAll() {
        initSmartPhoneInputs();
        initDatepicker();
        initDropzone();
        
        if (document.getElementById("signature-pad")) {
            signaturePad();
        }
    }

    if (typeof Dropzone !== 'undefined') {
        Dropzone.autoDiscover = false;
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initAll);
    } else {
        initAll();
    }

    // Xuất hàm ra window toàn cục
    window.initSmartPhoneInputs = initSmartPhoneInputs;
    window.initDatepicker = initDatepicker;
    window.initDropzone = initDropzone;
})();