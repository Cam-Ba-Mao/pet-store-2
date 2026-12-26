export const views = {
    initViewSwitching: () => {
        const viewContainer = document.getElementById("bm-view-container");
        const btnGrid = document.getElementById("bm-view-grid");
        const btnList = document.getElementById("bm-view-list");
        const btnColumns = document.getElementById("bm-view-columns");
        const viewBtns = [btnGrid, btnList, btnColumns];

        function switchView(viewClass, activeBtn) {
            if (!viewContainer) return;
            viewContainer.className = "bm-view " + viewClass;
            viewBtns.forEach(btn => btn?.classList.remove("bm-btn__active"));
            activeBtn?.classList.add("bm-btn__active");
        }

        btnGrid?.addEventListener("click", () => switchView("bm-view-grid", btnGrid));
        btnList?.addEventListener("click", () => switchView("bm-view-list", btnList));
        btnColumns?.addEventListener("click", () => switchView("bm-view-columns", btnColumns));
    }
};