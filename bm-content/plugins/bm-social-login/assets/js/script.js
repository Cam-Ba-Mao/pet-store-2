(function () {
    const BMAuth = {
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
            const url = googleLoginBtn ? googleLoginBtn.getAttribute('data-url') : '/bm-login/auth/google-login';

            console.log("Gửi yêu cầu đăng nhập đến:", url);
            
            try {
                // Lấy CSRF token từ meta tag
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                
                const res = await fetch(url, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken || "",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        ...data,
                        redirect: window.location.href
                    }),
                    credentials: "include"
                });
                
                const response = await res.json();
                console.log("Phản hồi từ server:", response);
                
                if (response.success) {
                    BMLib.toast({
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
                    BMLib.toast({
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
                BMLib.toast({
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
        backupCartToLocalStorage: async function () {
            try {
                // Gọi API backend để lấy giỏ hàng session hiện tại
                let res = await fetch(bm_vars.ajax_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                    },
                    credentials: 'include',
                    body: new URLSearchParams({
                        action: 'backup_cart_session',
                    })
                });
                let data = await res.json();
                if (data.success) {
                    // localStorage.setItem("guest_cart", JSON.stringify(data.cart));
                    // Lưu giỏ hàng vào cookie (JSON.stringify rồi encode)
                    // document.cookie = "guest_cart=" + encodeURIComponent(JSON.stringify(data.cart)) + "; path=/";
                }
            } catch (err) {
                console.error("Backup cart failed", err);
            }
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
                    // await BMAuth.backupCartToLocalStorage();
                    fakeButton.click();
                }
            });
        }
    };

    document.addEventListener("DOMContentLoaded", function() {
        if(document.body.classList.contains('module-login')) {
            BMAuth.init();
        }       
    });
})();