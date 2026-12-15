(function () {
    "use strict";

    // 1. Tính năng tìm kiếm trực tiếp (Live Search) ở cột trái
    function handleLiveSearch() {
        const searchInputs = document.querySelectorAll('.search-source-input');
            
        searchInputs.forEach(input => {
            ['input', 'search'].forEach(eventType => {
                input.addEventListener(eventType, function() {
                    const keyword = this.value.toLowerCase().trim();
                    const targetId = this.getAttribute('data-target');
                    const container = document.getElementById(targetId);
                    if (!container) return;
                    const labels = container.querySelectorAll('label');
                    
                    labels.forEach(label => {
                        const title = label.getAttribute('data-title') || '';
                        label.style.display = title.includes(keyword) ? 'block' : 'none';
                    });
                });
            });
        });
    }

    // 2. Thêm vào menu (Trang, Bài viết, Danh mục, Tag)
    window.addToMenu = function(type) {
        const checkboxes = document.querySelectorAll(`input[name="menu_items[]"][data-type="${type}"]:checked`);
        if (checkboxes.length === 0) {
            alert('Vui lòng chọn ít nhất một mục để thêm!');
            return;
        }
        const urlParams = new URLSearchParams(window.location.search);
        const location = urlParams.get('location') || 'header';
        const lang = urlParams.get('lang') || 'vi';

        checkboxes.forEach(checkbox => {
            saveMenuItem({
                title: checkbox.getAttribute('data-title'),
                type: type,
                object_id: checkbox.value,
                location: location,
                lang: lang,
                slug: '#'
            });
        });
    };

    // 3. Thêm Custom Link
    window.addCustomLinkToMenu = function() {
        const url = document.getElementById('custom-menu-url').value;
        const title = document.getElementById('custom-menu-title').value;

        if (!title || !url) {
            alert('Vui lòng nhập đầy đủ Tiêu đề và URL!');
            return;
        }

        const urlParams = new URLSearchParams(window.location.search);
        const location = urlParams.get('location') || 'header';
        const lang = urlParams.get('lang') || 'vi';

        saveMenuItem({
            title: title,
            type: 'custom',
            slug: url,
            location: location,
            lang: lang
        });
    };

    // 4. Gọi Fetch API lưu menu
    function saveMenuItem(data) {
        fetch(window.menuStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.bm_vars ? window.bm_vars.csrf_token : ''
            },
            body: JSON.stringify(data)
        })
        .then(response => {
            if (response.ok) {
                window.location.reload();
            } else {
                alert('Có lỗi xảy ra khi thêm menu!');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    // 5. Bật/Tắt Accordion mục menu
    window.toggleMenuAccordion = function(event, iconEl) {
        event.stopPropagation();
        const barEl = iconEl.closest('.menu-item-handle-box');
        const settingsBox = barEl.querySelector('.menu-item-settings');
        
        if (settingsBox.style.display === 'none' || !settingsBox.style.display) {
            settingsBox.style.display = 'block';
            iconEl.style.transform = 'rotate(180deg)';
        } else {
            settingsBox.style.display = 'none';
            iconEl.style.transform = 'rotate(0deg)';
        }
    };

    // 6. Xóa item menu
    window.deleteMenuItem = function(id) {
        if (confirm('Bạn có chắc chắn muốn xóa mục menu này không?')) {
            const form = document.getElementById('delete-form-' + id);
            if (form) form.submit();
        }
    };

    // Helper: Lấy cấp độ level hiện tại dựa vào class menu-item-depth-*
    function getItemLevel(itemLi) {
        if (!itemLi) return 0;
        for (let i = 0; i <= 11; i++) {
            if (itemLi.classList.contains(`menu-item-depth-${i}`)) {
                return i;
            }
        }
        return 0;
    }

    // Helper: Gán cấp độ mới bằng class cho item
    function setItemLevel(itemLi, level) {
        for (let i = 0; i <= 11; i++) {
            itemLi.classList.remove(`menu-item-depth-${i}`);
        }
        itemLi.classList.add(`menu-item-depth-${level}`);
    }

    // 7. Nút Thụt vào (▶)
    window.indentMenuItem = function(btn) {
        const itemBox = btn.closest('li.menu-item');
        const list = document.getElementById("menu-sortable-list");
        const items = Array.from(list.querySelectorAll('li.menu-item'));
        const currentIndex = items.indexOf(itemBox);

        if (currentIndex === 0) return;

        const prevItemBox = items[currentIndex - 1];
        const prevLevel = getItemLevel(prevItemBox);
        let currentLevel = getItemLevel(itemBox);

        if (currentLevel < prevLevel + 1 && currentLevel < 2) {
            currentLevel++;
            setItemLevel(itemBox, currentLevel);
            validateAndSanitizeIndents();
            updateOrdersAndParents();
        }
    };

    // 8. Nút Thụt ra (◀)
    window.outdentMenuItem = function(btn) {
        const itemBox = btn.closest('li.menu-item');
        let currentLevel = getItemLevel(itemBox);
        
        if (currentLevel > 0) {
            currentLevel--;
            setItemLevel(itemBox, currentLevel);
            validateAndSanitizeIndents();
            updateOrdersAndParents();
        }
    };

    // Chuyển vị trí DOM khi chọn lại thứ tự
    function moveItemToSiblingIndex(targetItem, targetIndex) {
        const list = document.getElementById("menu-sortable-list");
        const items = Array.from(list.querySelectorAll('li.menu-item'));
        
        const parentSelect = targetItem.querySelector('select[name*="[parent_id]"]');
        const currentParentId = parentSelect ? parentSelect.value : "";

        const siblings = items.filter(item => {
            const pSelect = item.querySelector('select[name*="[parent_id]"]');
            return (pSelect ? pSelect.value : "") === currentParentId;
        });

        if (siblings.includes(targetItem)) {
            siblings.splice(siblings.indexOf(targetItem), 1);
        }

        siblings.splice(targetIndex, 0, targetItem);

        if (targetIndex < siblings.length - 1) {
            const refItem = siblings[targetIndex + 1];
            if (refItem && refItem !== targetItem) {
                list.insertBefore(targetItem, refItem);
            }
        } else {
            const prevItem = siblings[targetIndex - 1];
            if (prevItem && prevItem !== targetItem) {
                list.insertBefore(targetItem, prevItem.nextSibling);
            }
        }
    }

    // Chuẩn hóa thụt lề
    function validateAndSanitizeIndents() {
        const list = document.getElementById("menu-sortable-list");
        if (!list) return;
        const items = Array.from(list.querySelectorAll('li.menu-item'));

        items.forEach((item, index) => {
            let currentLevel = getItemLevel(item);
            if (index === 0) {
                setItemLevel(item, 0); // Mục đầu tiên luôn là cấp 0
            } else {
                const prevItem = items[index - 1];
                const prevLevel = getItemLevel(prevItem);
                if (currentLevel > prevLevel + 1) {
                    currentLevel = prevLevel + 1;
                    setItemLevel(item, currentLevel);
                }
            }
        });
    }

    // Cập nhật cấu trúc menu, tính toán thứ tự và danh sách select
    function updateOrdersAndParents() {
        const list = document.getElementById("menu-sortable-list");
        if (!list) return;
        const items = Array.from(list.querySelectorAll('li.menu-item'));
        
        let parentStack = [];

        items.forEach((item) => {
            const currentLevel = getItemLevel(item);
            const itemId = item.getAttribute('data-id');
            const parentSelect = item.querySelector('select[name*="[parent_id]"]');
            const titleSpan = item.querySelector('.menu-item-title');

            parentStack[currentLevel] = itemId;

            let targetParentId = "";
            if (currentLevel > 0) {
                targetParentId = parentStack[currentLevel - 1] || "";
            }

            if (parentSelect && parentSelect.value !== targetParentId) {
                parentSelect.value = targetParentId;
                parentSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (titleSpan) {
                titleSpan.querySelectorAll('.sub-indicator').forEach(el => el.remove());
                if (currentLevel > 0) {
                    const subLabel = document.createElement('span');
                    subLabel.className = 'sub-indicator';
                    subLabel.textContent = "mục phụ";
                    titleSpan.appendChild(subLabel);
                }
            }
        });

        items.forEach((item) => {
            const parentSelect = item.querySelector('select[name*="[parent_id]"]');
            const currentParentId = parentSelect ? parentSelect.value : "";

            const siblings = items.filter(el => {
                const pSel = el.querySelector('select[name*="[parent_id]"]');
                return (pSel ? pSel.value : "") === currentParentId;
            });

            const totalSiblings = siblings.length;
            const siblingIndex = siblings.indexOf(item);

            const orderSelect = item.querySelector('select[name*="[menu_order]"]');
            const orderText = item.querySelector('.item-order-text');

            if (orderSelect) {
                orderSelect.innerHTML = '';
                for (let i = 0; i < totalSiblings; i++) {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.textContent = (i + 1) + " trên " + totalSiblings;
                    if (i === siblingIndex) {
                        opt.selected = true;
                    }
                    orderSelect.appendChild(opt);
                }

                if (typeof orderSelect.bmSelectUpdate === 'function') {
                    orderSelect.bmSelectUpdate();
                }
            }

            if (orderText) {
                orderText.textContent = 'Thứ tự: ' + (siblingIndex + 1);
            }
        });
    }

    // Khởi tạo các sự kiện khi load trang
    document.addEventListener("DOMContentLoaded", function () {
        handleLiveSearch();

        const list = document.getElementById("menu-sortable-list");
        if (!list) return;

        updateOrdersAndParents();

        // Hàm hỗ trợ lấy toàn bộ các mục con cháu thực sự bên dưới một item cha
        function getSubMenuItems(itemLi) {
            const items = Array.from(list.querySelectorAll('li.menu-item'));
            const startIndex = items.indexOf(itemLi);
            if (startIndex === -1) return [];

            const parentLevel = getItemLevel(itemLi);
            let subItems = [];

            for (let i = startIndex + 1; i < items.length; i++) {
                const currentLevel = getItemLevel(items[i]);
                // Chỉ lấy các mục có cấp độ sâu hơn mục cha hiện tại
                if (currentLevel > parentLevel) {
                    subItems.push(items[i]);
                } else {
                    // Gặp mục có cấp độ ngang hàng hoặc cấp cha cao hơn thì dừng lại ngay
                    break;
                }
            }
            return subItems;
        }

        if (typeof Sortable !== 'undefined') {
            let transportUl = null;
            let draggedSubItems = [];
            let draggedParentLevel = 0;

            Sortable.create(list, {
                animation: 200,
                handle: ".menu-item-bar",
                ghostClass: "sortable-ghost",
                // swap: true,
                // swapClass: "highlight",
                
                onStart: function (evt) {
                    // console.log(evt);
                    const item = evt.item;

                    // Lưu level ban đầu của menu cha
                    draggedParentLevel = getItemLevel(item);

                    // Lấy toàn bộ menu con và cháu
                    draggedSubItems = getSubMenuItems(item);

                    // Lấy vùng chứa tạm
                    transportUl = item.querySelector('.menu-item-transport');

                    // Đưa toàn bộ menu con vào vùng chứa tạm
                    draggedSubItems.forEach(subItem => {
                        transportUl.appendChild(subItem);
                    });

                },

                onEnd: function (evt) {
                    const item = evt.item;

                    // 1. Đưa các menu con về ngay sau menu cha
                    let refNode = item;

                    draggedSubItems.forEach(subItem => {
                        list.insertBefore(subItem, refNode.nextSibling);
                        refNode = subItem;
                    });

                    // 2. Xóa vùng chứa tạm
                    if (transportUl) {
                        transportUl.innerHTML = '';
                    }

                    const listRect = list.getBoundingClientRect();

                    const clientX = evt.originalEvent
                        ? evt.originalEvent.clientX
                        : listRect.left;

                    // 3. Tính level mới
                    let relativeX = clientX - listRect.left;
                    let targetLevel = Math.floor((relativeX - 15) / 30);

                    if (targetLevel < 0) targetLevel = 0;
                    if (targetLevel > 2) targetLevel = 2;

                    // 4. Kiểm tra menu phía trước
                    const items = Array.from(list.querySelectorAll('li.menu-item'));
                    const currentIndex = items.indexOf(item);

                    if (currentIndex > 0) {
                        const prevItem = items[currentIndex - 1];
                        const prevLevel = getItemLevel(prevItem);

                        if (targetLevel > prevLevel + 1) {
                            targetLevel = prevLevel + 1;
                        }
                    } else {
                        targetLevel = 0;
                    }

                    // 5. Tính độ chênh lệch level
                    const levelDiff = targetLevel - draggedParentLevel;

                    // 6. Cập nhật level cho menu cha
                    setItemLevel(item, targetLevel);

                    // 7. Cập nhật level cho toàn bộ menu con và cháu
                    draggedSubItems.forEach(subItem => {
                        const oldLevel = getItemLevel(subItem);
                        const newLevel = Math.max(0, oldLevel + levelDiff);

                        setItemLevel(subItem, newLevel);
                    });

                    // 8. Chuẩn hóa cấu trúc menu
                    validateAndSanitizeIndents();

                    // 9. Cập nhật parent_id và menu_order
                    updateOrdersAndParents();
                }
            });
        }

        list.addEventListener('input', function(e) {
            if (e.target.name && e.target.name.includes('[title]')) {
                const itemBox = e.target.closest('li.menu-item');
                const titleSpan = itemBox.querySelector('.menu-item-title');
                if (titleSpan) {
                    const subIndicator = titleSpan.querySelector('.sub-indicator');
                    titleSpan.textContent = e.target.value || '';
                    if (subIndicator) {
                        titleSpan.appendChild(subIndicator);
                    }
                }
            }
        });

        list.addEventListener('change', function(e) {
            if (e.target.name && e.target.name.includes('[parent_id]')) {
                const itemBox = e.target.closest('li.menu-item');
                const newParentId = e.target.value;
                
                if (newParentId) {
                    const parentItemBox = list.querySelector(`li.menu-item[data-id="${newParentId}"]`);
                    if (parentItemBox) {
                        const parentLevel = getItemLevel(parentItemBox);
                        setItemLevel(itemBox, parentLevel + 1);
                    }
                } else {
                    // 🌟 Sửa lại dùng setItemLevel thay vì style.marginLeft
                    setItemLevel(itemBox, 0);
                }

                validateAndSanitizeIndents();
                updateOrdersAndParents();
            }

            if (e.target.name && e.target.name.includes('[menu_order]')) {
                const itemBox = e.target.closest('li.menu-item');
                const selectedIndex = parseInt(e.target.value);
                
                moveItemToSiblingIndex(itemBox, selectedIndex);
                validateAndSanitizeIndents();
                updateOrdersAndParents();
            }
        });
    });
})();