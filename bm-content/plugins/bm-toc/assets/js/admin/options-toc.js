function colorpicker(inputSelector) {
    const inputs = document.querySelectorAll(inputSelector);
    const triggersContainer = document.getElementById("pickr-triggers");

    // Hàm tính màu chữ (Trắng/Đen) dựa vào màu nền HEX
    const getContrastColor = (hexColor) => {
        let hex = hexColor.replace('#', '').trim();
        if (hex.length === 3) {
            hex = hex.split('').map(char => char + char).join('');
        }
        if (hex.length !== 6) return '#000000';

        const r = parseInt(hex.substring(0, 2), 16);
        const g = parseInt(hex.substring(2, 4), 16);
        const b = parseInt(hex.substring(4, 6), 16);

        // Công thức YIQ tính độ sáng
        const yiq = ((r * 299) + (g * 587) + (b * 114)) / 1000;
        return (yiq >= 128) ? '#000000' : '#ffffff';
    };

    // Hàm cập nhật cả màu nền và màu chữ cho input
    const updateInputStyle = (input, hexValue) => {
        const hex = hexValue.startsWith('#') ? hexValue : '#' + hexValue;
        input.style.backgroundColor = hex;
        input.style.color = getContrastColor(hex);
    };

    inputs.forEach((input, index) => {
        const initialColor = input.value || "ffffff";
        
        // 1. Cập nhật màu nền & màu chữ khi khởi tạo
        updateInputStyle(input, initialColor);

        // Tạo div trigger ẩn cho từng input
        const trigger = document.createElement("div");
        trigger.className = "color-trigger";
        trigger.id = "colorTrigger-" + index;
        if (triggersContainer) {
            triggersContainer.appendChild(trigger);
        }

        // Tạo pickr cho input này
        const pickr = Pickr.create({
            el: trigger,
            theme: "classic",
            default: "#" + initialColor.replace('#', ''),
            components: {
                preview: true,
                opacity: false,
                hue: true,
                interaction: {
                    hex: true,
                    input: true,
                    save: true,
                    cancel: true,
                },
            },
        });

        // Khi click input thì show color picker
        input.addEventListener("click", () => {
            pickr.show();
        });

        // Căn lại vị trí picker
        pickr.on("show", () => {
            setTimeout(() => {
                const app = pickr.getRoot().app;
                const rect = input.getBoundingClientRect();
                app.style.position = "fixed";
                app.style.top = rect.bottom + 5 + "px";
                app.style.left = rect.left + "px";
                app.style.transform = "none";
                app.style.zIndex = "9999";
            }, 10);
        });

        // 2. Khi chọn màu xong từ Pickr
        pickr.on("save", (color) => {
            if (color) {
                const hex = color.toHEXA().toString(); // e.g: "#333333"
                input.value = hex.replace("#", "");
                updateInputStyle(input, hex); // Cập nhật style nền & chữ
            }
            pickr.hide();
        });

        // 3. Khi người dùng gõ tay vào input
        input.addEventListener("input", () => {
            const value = input.value.trim().replace("#", "");
            if (/^[0-9a-fA-F]{6}$/.test(value) || /^[0-9a-fA-F]{3}$/.test(value)) {
                const hex = "#" + value;
                updateInputStyle(input, hex); // Cập nhật style nền & chữ
                pickr.setColor(hex);
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    colorpicker('.input-color');
});