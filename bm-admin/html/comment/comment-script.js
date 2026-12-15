var BMVote = {
    animate: function (el, offset = 0, duration = 400) {
        // Tính vị trí cần scroll tới
        const targetY = el.getBoundingClientRect().top + window.scrollY - offset;
        const startY = window.scrollY;
        const distance = targetY - startY;
        let startTime = null;

        function animation(currentTime) {
            if (!startTime) startTime = currentTime;
            const timeElapsed = currentTime - startTime;
            const progress = Math.min(timeElapsed / duration, 1);

            // easing (mượt hơn linear)
            const ease = progress < 0.5 
                ? 2 * progress * progress 
                : -1 + (4 - 2 * progress) * progress;

            window.scrollTo(0, startY + distance * ease);

            if (timeElapsed < duration) {
                requestAnimationFrame(animation);
            }
        }

        requestAnimationFrame(animation);
    },
    scrollTop: function(id){
        var target = document.getElementById('comment-' + id);
        if(!target) return;

        // Lấy chiều cao của adminbar + header
        var offset = 0;
        var adminbar = document.querySelector('.bm-adminbar');
        var header   = document.querySelector('.bm-header');

        if(adminbar) offset += adminbar.offsetHeight;
        if(header)   offset += header.offsetHeight;

        // // Scroll đến comment và trừ đi offset
        // var top = target.getBoundingClientRect().top + window.scrollY - offset - 10; // -10 thêm khoảng cách nhỏ
        // window.scrollTo({
        //     top: top,
        //     behavior: "smooth"
        // });
        // Gọi hàm animate để scroll mượt
        BMVote.animate(target, offset + 10, 600); // 600ms cho mượt

        // Thêm hiệu ứng highlight
        target.classList.add('highlight-comment');
        setTimeout(() => {
            target.classList.remove('highlight-comment');
        }, 2000); // sau 2s tự xóa
    },
    vote: function (num, el) {
        // tìm form gần nhất (form gốc hoặc form sub)
        var cmt = el.closest('form');
        if (!cmt) return;

        var lbl = el.getAttribute('title');

        for (var i = 1; i <= 5; i++) {
            var star = cmt.querySelector('.vote_' + i);
            if (!star) continue;

            star.className = 'vote_' + i;
            if (i <= num) {
                star.classList.add('active', 'fa-solid', 'fa-star');
            } else {
                star.classList.add('fa-regular', 'fa-star');
            }
        }

        var voteLabel = cmt.querySelector('.comment-vote__label');
        if (voteLabel) voteLabel.innerHTML = lbl;

        var hvoteInput = cmt.querySelector('input[name="hvote"]');
        if (hvoteInput) hvoteInput.value = num;
    },
    closeSatis: function(id){
        var box = document.getElementById('comment-' + id);
        if (!box) return;

        // Xóa .wrapsatis nếu có
        var wrapsatis = box.querySelector('.wrapsatis');
        if (wrapsatis) {
            wrapsatis.remove();
        }

        // Bỏ class clicked
        var clickedEl = box.querySelector('.clicked');
        if (clickedEl) {
            clickedEl.classList.remove('clicked');
        }
    },
    getCsrfToken: function() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    },
    refreshCsrfToken: async function() {
        try {
            const res = await fetch('/refresh-csrf');
            const data = await res.json();
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', data.token);
        } catch (e) {
            console.error('Không thể làm mới CSRF token:', e);
            alert('Phiên làm việc đã hết. Vui lòng tải lại trang.');
            location.reload();
        }
    },
    send: function(form, e) {
        if (e) e.preventDefault();

        let formData = new FormData(form);
        formData.append("action", "comment_send");

        // tạo div loading
        let div = document.createElement("div");
        div.className = "cmt-loading alert-warning";
        div.textContent = "Đang xử lý...";
        form.appendChild(div);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
            },
            body: formData
        })
        .then(async response => {
            if (response.status === 419) {
                // Token hết hạn → refresh rồi thử lại
                await BMVote.refreshCsrfToken();
                return BMVote.send(form, e);
            }
            return response.json();
        })
        .then(res => {
            if (res.success) {
                div.textContent = res.message;
                div.classList.remove("alert-warning");
                div.classList.add("alert-success");

                setTimeout(function(){
                    form.reset();
                    div.remove();
                }, 3000);

                // reload danh sách comment
                // if (res.results?.html) {
                //     document.querySelector('.bm-comment__list').innerHTML = res.results.html;
                // }
            } else {
                div.textContent = res.message || "Có lỗi xảy ra!";
                div.classList.remove("alert-warning");
                div.classList.add("alert-danger");
            }
        })
        .catch(() => {
            div.textContent = "Lỗi kết nối server";
            div.classList.remove("alert-warning");
            div.classList.add("alert-danger");
        });

        return false;
    },
    reply: function(id){
        BMVote.closeSatis(id);
        // Xóa form cũ nếu có
        document.querySelectorAll('.comment-form-sub').forEach(el => el.remove());

        // Chuẩn bị dữ liệu gửi lên server
        let formData = new FormData();
        formData.append("action", "comment_reply");
        formData.append("id", id);
        formData.append("post_id", post_id);
        formData.append("post_slug", post_slug);
        formData.append("post_type", post_type);

        fetch(bm_vars.ajax_url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
            },
            body: formData
        })
        .then(async response => {
            if (response.status === 419) {
                // Token hết hạn → refresh rồi thử lại
                await BMVote.refreshCsrfToken();
                return BMVote.reply(id);
            }
            return response.json();
        })
        .then(res => {
            if (!res) return;
            if(res.success && res.results?.html){
                let box = document.getElementById('comment-'+id);
                box.querySelector('.commentBody').insertAdjacentHTML('beforeend', res.results.html);

                // focus vào textarea
                let textarea = box.querySelector('.comment-form-sub textarea');
                if(textarea){
                    // Lấy tên người bình luận gốc
                    let authorName = box.querySelector('.commentName .name')?.textContent.trim() || "";
                    textarea.value = `@: ${authorName} `;
                    textarea.focus();
                    // Đưa con trỏ về cuối nội dung
                    textarea.setSelectionRange(textarea.value.length, textarea.value.length);
                }
            } else {
                alert(res.message || "Có lỗi xảy ra!");
            }
        })
        .catch(() => {
            alert("Lỗi kết nối server");
        });
    },
    init: function(){
        if (window.location.hash && window.location.hash.startsWith("#comment-")) {
            const hash = window.location.hash;
            // Xóa hash ngay lập tức để ngăn browser auto scroll
            history.replaceState(null, null, window.location.pathname + window.location.search);

            setTimeout(() => {
                const id = hash.replace("#", "");
                const target = document.getElementById(id);
                if (target) {
                    let offset = 0;
                    const adminbar = document.querySelector('.bm-adminbar');
                    const header   = document.querySelector('.bm-header');
                    if (adminbar) offset += adminbar.offsetHeight;
                    if (header)   offset += header.offsetHeight;

                    BMVote.animate(target, offset + 15, 600);

                    target.classList.add('highlight-comment');
                    setTimeout(() => target.classList.remove('highlight-comment'), 2000);
                }
                // Restore lại hash (nếu muốn hiển thị trên URL)
                history.replaceState(null, null, window.location.pathname + hash);
            }, 100);
        }
    }

};

document.addEventListener('DOMContentLoaded', () => {
    BMVote.init();
});