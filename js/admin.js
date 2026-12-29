document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    const imageInput = document.querySelector("[data-image-preview]");
    const preview = document.querySelector("[data-preview-container]");
    if (imageInput && preview) {
        imageInput.addEventListener("change", function () {
            const file = imageInput.files && imageInput.files[0];
            if (!file) {
                return;
            }
            const image = document.createElement("img");
            image.alt = "Selected medicine image preview";
            image.src = URL.createObjectURL(file);
            preview.replaceChildren(image);
        });
    }

    const purchaseItems = document.getElementById("purchaseItems");
    const addPurchaseItem = document.getElementById("addPurchaseItem");
    if (purchaseItems && addPurchaseItem) {
        addPurchaseItem.addEventListener("click", function () {
            const row = purchaseItems.querySelector(".purchase-item-row");
            const copy = row.cloneNode(true);
            copy.querySelectorAll("input").forEach(function (input) {
                input.value = "";
            });
            copy.querySelectorAll("select").forEach(function (select) {
                select.selectedIndex = 0;
            });
            purchaseItems.appendChild(copy);
        });

        purchaseItems.addEventListener("click", function (event) {
            if (event.target.classList.contains("remove-purchase-item")) {
                const rows = purchaseItems.querySelectorAll(".purchase-item-row");
                if (rows.length > 1) {
                    event.target.closest(".purchase-item-row").remove();
                }
            }
        });
    }
});
