(function () {
    function handleButtonEyePwd() {
        if (document.body.classList.contains("page-template-login")) {
            document.addEventListener("click", function (e) {
            const button = e.target.closest(".button-eye");
            if (button) {
                e.preventDefault();
                const input = document.querySelector("#password");
                const isVisible = input.type === "text";
                input.type = isVisible ? "password" : "text";

                // Đổi icon SVG (ẩn/hiện)
                button.innerHTML = isVisible
                ? `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`
                : `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.7 20.7 0 0 1 5.1-6.15m3.14-1.72A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a20.7 20.7 0 0 1-2.24 3.26"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;
                
                input.focus();
            }
            });
        }
    }

    const BMAuth = {
        toast: function(options = {}) {
            const defaultOptions = {
                debug: false,
                title: "",
                type: "success",
                duration: 3000,
                position: "top-right",
                dismissOthers: false,
                showCloseButton: false,
                showProgress: true,
                redirect: ""
            };

            options = Object.assign({}, defaultOptions, options);

            let containerToast = document.getElementById("bm-toast-container");
            if (!containerToast) {
                containerToast = document.createElement("div");
                containerToast.id = 'bm-toast-container';
                document.body.appendChild(containerToast);
            }

            if (containerToast) {
                const toast = document.createElement("div");

                if (containerToast.firstChild && options.dismissOthers) {
                    containerToast.removeChild(containerToast.firstChild);
                }

                const positionStyles = {
                    "top-left": { top: "32px", left: "32px", right: "auto", bottom: "auto" },
                    "top-right": { top: "32px", right: "32px", left: "auto", bottom: "auto" },
                    "bottom-left": { bottom: "32px", left: "32px", top: "auto", right: "auto" },
                    "bottom-right": { bottom: "32px", right: "32px", top: "auto", left: "auto" },
                };

                Object.assign(containerToast.style, positionStyles[options.position] || positionStyles["top-right"]);

                if (!options.debug) {
                    const autoRemoveId = setTimeout(() => {
                        if (containerToast.contains(toast)) {
                            containerToast.removeChild(toast);
                        }
                        if (options.redirect) {
                            window.location.href = options.redirect;
                        }
                    }, options.duration + 1000);

                    toast.onclick = (e) => {
                        if (e.target.closest(".bm-toast__close")) {
                            containerToast.removeChild(toast);
                            clearTimeout(autoRemoveId);
                        }
                    };
                }

                const toastDetails = {
                    success: {
                        icon: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2C6.49 2 2 6.49 2 12C2 17.51 6.49 22 12 22C17.51 22 22 17.51 22 12C22 6.49 17.51 2 12 2ZM16.78 9.7L11.11 15.37C10.97 15.51 10.78 15.59 10.58 15.59C10.38 15.59 10.19 15.51 10.05 15.37L7.22 12.54C6.93 12.25 6.93 11.77 7.22 11.48C7.51 11.19 7.99 11.19 8.28 11.48L10.58 13.78L15.72 8.64C16.01 8.35 16.49 8.35 16.78 8.64C17.07 8.93 17.07 9.4 16.78 9.7Z" fill="#27A376"/>
                        </svg>`,
                        text: "Success: This is a success toast."
                    },
                    error: {
                        icon: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4.47012 20.9997H19.5301C21.0701 20.9997 22.0301 19.3297 21.2601 17.9997L13.7301 4.98969C12.9601 3.65969 11.0401 3.65969 10.2701 4.98969L2.74012 17.9997C1.97012 19.3297 2.93012 20.9997 4.47012 20.9997ZM12.0001 13.9997C11.4501 13.9997 11.0001 13.5497 11.0001 12.9997V10.9997C11.0001 10.4497 11.4501 9.99969 12.0001 9.99969C12.5501 9.99969 13.0001 10.4497 13.0001 10.9997V12.9997C13.0001 13.5497 12.5501 13.9997 12.0001 13.9997ZM13.0001 17.9997H11.0001V15.9997H13.0001V17.9997Z" fill="#E03137"/>
                        </svg>`,
                        text: "Error: This is an error toast."
                    },
                }

                const { icon, text } = toastDetails[options.type] || toastDetails["info"];
                const delay = (options.duration / 1000).toFixed(2);

                toast.className = `bm-toast bm-toast__${options.type}`;
                if (options.showProgress) {
                    toast.classList.add("bm-toast__progress");
                }
                toast.style.animation = !options.debug
                    ? `slideInLeft ease .3s, fadeOut linear 1s ${delay}s forwards`
                    : `slideInLeft ease .3s`;
                toast.style.setProperty('--delay-progress', delay + 's');

                toast.innerHTML = `
                <div class="bm-toast__icon">
                    ${icon}
                </div>
                <div class="bm-toast__body">
                    <h3 class="bm-toast__title">${options.title || text}</h3>
                </div>
                <div class="bm-toast__close">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M4.41058 4.41107C4.73614 4.08551 5.26384 4.08551 5.5894 4.41107L10 8.82167L14.4106 4.41107C14.7362 4.08551 15.2638 4.08551 15.5894 4.41107C15.915 4.73663 15.915 5.26433 15.5894 5.58989L11.1788 10.0005L15.5894 14.4111C15.915 14.7366 15.915 15.2643 15.5894 15.5899C15.2638 15.9155 14.7362 15.9155 14.4106 15.5899L10 11.1793L5.5894 15.5899C5.26384 15.9155 4.73614 15.9155 4.41058 15.5899C4.08502 15.2643 4.08502 14.7366 4.41058 14.4111L8.82117 10.0005L4.41058 5.58989C4.08502 5.26433 4.08502 4.73663 4.41058 4.41107Z" fill="#333333"/>
                    </svg>
                </div>`;

                if (options.showCloseButton) {
                    toast.querySelector('.bm-toast__close').style.display = 'block';
                }

                containerToast.appendChild(toast);
            }
        },
        decodeJwtResponse: function(token) {
            try {
                const base64Url = token.split(".")[1];
                const base64 = base64Url.replace(/-/g, "+").replace(/_/g, "/");
                const jsonPayload = decodeURIComponent(
                    atob(base64).split("").map(c =>
                        "%" + ("00" + c.charCodeAt(0).toString(16)).slice(-2)
                    ).join("")
                );
                return JSON.parse(jsonPayload);
            } catch (err) {
                console.error("Lỗi giải mã JWT:", err);
                return null;
            }
        },
        sendLoginRequest: async function(data) {
            // Sử dụng URL tuyệt đối để tránh vấn đề với đường dẫn
            // Lấy URL từ thuộc tính data-url của nút đăng nhập Google
            const googleLoginBtn = document.getElementById('bm-ggLogin');
            const url = googleLoginBtn ? googleLoginBtn.getAttribute('data-url') : '';

            console.log("Gửi yêu cầu đăng nhập đến:", url);
            
            try {
                // Lấy CSRF token từ meta tag
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                
                const res = await fetch(url, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken || "",
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    body: JSON.stringify({
                        ...data,
                        action: "login-google",
                    }),
                    credentials: "include"
                });
                
                const response = await res.json();
                console.log("Phản hồi từ server:", response);
                
                if (response.success) {
                    this.toast({
                        title: "Đăng nhập thành công!",
                        type: "success",
                        duration: 2000,
                        position: "top-right",
                        dismissOthers: false,
                        showCloseButton: false,
                        redirect: response.redirect
                    });
                    // window.location.href = response.redirect;
                } else {
                    this.toast({
                        title: response.message || "Đăng nhập thất bại.",
                        type: "error",
                        duration: 5000,
                        position: "top-right",
                        dismissOthers: false,
                        showCloseButton: true,
                    });
                }
            } catch (error) {
                console.error("Lỗi đăng nhập Google:", error);
                this.toast({
                    title: "Lỗi kết nối đến server.",
                    type: "error",
                    duration: 5000,
                    position: "top-right",
                    dismissOthers: false,
                    showCloseButton: true,
                });
            }
            document.querySelector(".is-loading").classList.remove("is-loading");
        },
        handleGoogleCallback: function(response) {
            const profile = this.decodeJwtResponse(response.credential);
            if (!profile) {
                alert("Lỗi đăng nhập Google!");
                return;
            }

            this.sendLoginRequest({
                id: profile.sub,
                login: profile.email,
                email: profile.email,
                last_name: profile.family_name,
                first_name: profile.given_name,
                avatar: profile.picture,
            });
        },
        createFakeGoogleWrapper: function() {
            const wrapper = document.createElement("div");
            wrapper.style.display = "none";
            wrapper.classList.add("custom-google-button");
            document.body.appendChild(wrapper);

            window.google.accounts.id.renderButton(wrapper, {
                theme: 'outline',
                size: 'large',
            });

            const realGoogleBtn = wrapper.querySelector("div[role=button]");
            if (!realGoogleBtn) {
                console.error("Không tìm thấy nút Google Login");
                return null;
            }

            return {
                click: () => realGoogleBtn.click(),
            };
        },
        init: function() {
            const clientId = window.GOOGLE_CLIENT_ID || "";
            const redirectUri = window.REDIRECT_URI || "";
            const usePopup = window.BM_USE_POPUP || "";

            if (!clientId) {
                // console.error("Thiếu GOOGLE_CLIENT_ID.");
                return;
            }

            if (!window.google || !window.google.accounts) {
                // console.error("Google API chưa load!");
                return;
            }
        
            const config = {
                client_id: clientId,
                ux_mode: usePopup == 1 ? "popup" : "redirect",
            };
            
            if (usePopup == 1) {
                config.callback = (response) => BMAuth.handleGoogleCallback(response);
            } else {
                if (!redirectUri) {
                    console.error("Thiếu REDIRECT_URI.");
                    return;
                }
                config.login_uri = redirectUri;
                console.log(config);
            }
            window.google.accounts.id.initialize(config);

            const fakeButton = this.createFakeGoogleWrapper();
            if (!fakeButton) return;

            document.addEventListener("click", async function (e) {
                const triggerBtn = e.target.closest('#bm-ggLogin');
                if (triggerBtn) {
                    e.preventDefault();
                    triggerBtn.classList.add("is-loading");
                    fakeButton.click();
                }
            });
        }
    };

    document.addEventListener("DOMContentLoaded", function() {
        BMAuth.init();
        handleButtonEyePwd();    
    });
})();