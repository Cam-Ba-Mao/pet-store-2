(function () {
    let bankList = []; 

    // Demo
    const DemoCreateQR = function () {
        const bankId = 'VCB';
        const accountNumber = '123456789';
        const template = 'PvVy61J';
        const accountName = 'Nguyễn Văn A';
        const amount = 225000;
        const addInfo = 'RMJ6PB3GBP';

        const vietQRUrl = `https://img.vietqr.io/image/${bankId}-${accountNumber}-${template}.png` +
            `?amount=${amount}&addInfo=${encodeURIComponent(addInfo)}&accountName=${encodeURIComponent(accountName)}`;

        document.getElementById('vietqr_image').src = vietQRUrl;
    }

    function copyText() {
        // Copy text
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.copy-btn');
            if (btn) {
                e.preventDefault();
                const targetId = btn.dataset.copy;
                const text = document.getElementById(targetId).textContent;

                navigator.clipboard.writeText(text).then(() => {
                    btn.textContent = 'Đã copy!';
                    btn.style.background = '#28a745';

                    setTimeout(() => {
                        btn.textContent = 'Copy';
                        btn.style.background = '#007bff';
                    }, 1500);
                });
            }
        });
    }

    async function ajaxBankCodes() {
        try {
            const response = await fetch('https://api.vietqr.io/v2/banks');
            const data = await response.json();
            if (data && data.data) {
                bankList = data.data; // Gán dữ liệu vào biến chung của IIFE
            }
        } catch (err) {
            console.error('Lỗi khi lấy danh sách ngân hàng:', err);
        }
    }

    function getBankCodeByName(name) {
        if (!name || !bankList.length) return null;
        
        const clean = name.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
        const match = bankList.find(bank => {
            // Kiểm tra cả tên đầy đủ (name) và tên viết tắt (shortName) để tăng độ chính xác
            const bankName = bank.name ? bank.name.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase() : '';
            const bankShortName = bank.shortName ? bank.shortName.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase() : '';
            
            return bankName.includes(clean) || bankShortName.includes(clean);
        });
        return match ? match.code : null;
    }

    function showVietQR(bankName, accountNumber, accountName, amount, addInfo, template = 'compact2') {
        const bankCode = getBankCodeByName(bankName);

        if (!bankCode) {
            console.warn("Không tìm thấy mã ngân hàng đối với tên:", bankName);
            return;
        }

        const qrUrl = `https://img.vietqr.io/image/${bankCode}-${accountNumber}-${template}.png` +
            `?amount=${amount}&addInfo=${encodeURIComponent(addInfo)}&accountName=${encodeURIComponent(accountName)}`;

        const qrImg = document.getElementById("vietqr_image");
        if (qrImg) qrImg.src = qrUrl;
    }

    function handleCreateQR() {
        const bankInfoRaw = localStorage.getItem('bank_info');
        const bankInfoSection = document.getElementById('bank_transfer_info');
        const urlParams = new URLSearchParams(window.location.search);
        const currentOrderCode = urlParams.get('order_code'); // Lấy mã từ URL

        if (bankInfoRaw && bankInfoSection) {
            const bankInfo = JSON.parse(bankInfoRaw);

            // ✅ Kiểm tra khớp mã đơn hàng (Tránh hiển thị nhầm đơn cũ)
            if (currentOrderCode && bankInfo.order_code === currentOrderCode) {
                
                // Điền thông tin text textContent một cách an toàn
                if(document.getElementById('bank_name')) document.getElementById('bank_name').textContent = bankInfo.bank_name || '';
                if(document.getElementById('account_name')) document.getElementById('account_name').textContent = bankInfo.account_name || '';
                if(document.getElementById('account_number')) document.getElementById('account_number').textContent = bankInfo.account_number || '';
                if(document.getElementById('note')) document.getElementById('note').textContent = bankInfo.note || '';

                bankInfoSection.style.display = 'block';

                if (bankInfo.account_number && bankInfo.bank_name) {
                    const amount = bankInfo.amount || 0;
                    const template = 'PvVy61J'; // Template tùy chỉnh của bạn
                    
                    // Gọi API lấy danh sách ngân hàng trước, xong mới tạo QR
                    ajaxBankCodes().then(() => {
                        showVietQR(
                            bankInfo.bank_name,
                            bankInfo.account_number,
                            bankInfo.account_name,
                            amount,
                            bankInfo.note,
                            template
                        );
                        
                        const qrSection = document.getElementById('vietqr_section');
                        if (qrSection) qrSection.style.display = 'block';
                    });
                }
            } else {
                bankInfoSection.style.display = 'none';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // DemoCreateQR();
        handleCreateQR();
        copyText();
        
    });
})();
