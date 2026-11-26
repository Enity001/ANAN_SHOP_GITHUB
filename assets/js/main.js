document.addEventListener("DOMContentLoaded", () => {
    // Mobile navigation toggle
    const toggle = document.getElementById("menuToggle");
    const nav = document.getElementById("mainNav");

    if (toggle && nav) {
        toggle.addEventListener("click", () => {
            const isOpen = nav.classList.toggle("open");
            toggle.setAttribute("aria-expanded", String(isOpen));
            toggle.textContent = isOpen ? "×" : "☰";
        });

        nav.querySelectorAll("a").forEach((link) => {
            link.addEventListener("click", () => {
                nav.classList.remove("open");
                toggle.setAttribute("aria-expanded", "false");
                toggle.textContent = "☰";
            });
        });
    }

    // Toast notification function
    function showToast(message, type = "success") {
        let container = document.getElementById("toastContainer");
        if (!container) {
            container = document.createElement("div");
            container.id = "toastContainer";
            container.className = "toast-container";
            document.body.appendChild(container);
        }

        const toast = document.createElement("div");
        toast.className = `toast-msg toast-${type}`;
        const icon = type === "success" ? "✓" : "!";
        toast.innerHTML = `<span class="toast-icon">${icon}</span><span>${message}</span>`;
        container.appendChild(toast);

        // Animate in
        requestAnimationFrame(() => {
            toast.classList.add("show");
        });

        // Animate out and remove
        setTimeout(() => {
            toast.classList.remove("show");
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 2800);
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    // Delegated size & color pill selection (works on index, detail, and AJAX-filtered cards)
    document.addEventListener("click", (e) => {
        const pill = e.target.closest(".size-pill");
        if (pill) {
            const picker = pill.closest(".size-picker");
            const form = pill.closest("form");
            if (!picker || !form) return;
            picker.querySelectorAll(".size-pill").forEach((b) => b.classList.remove("active"));
            pill.classList.add("active");
            const sizeInput = form.querySelector('input[name="size"]');
            if (sizeInput) sizeInput.value = pill.dataset.size || "";
            return;
        }
        const colorPill = e.target.closest(".color-pill");
        if (colorPill) {
            const picker = colorPill.closest(".color-picker");
            const form = colorPill.closest("form");
            if (!picker || !form) return;
            picker.querySelectorAll(".color-pill").forEach((b) => b.classList.remove("active"));
            colorPill.classList.add("active");
            const colorInput = form.querySelector('input[name="color"]');
            if (colorInput) colorInput.value = colorPill.dataset.color || "";
        }
    });

    // Ajax add-to-cart handlers (delegated so dynamically filtered cards work too)
    document.addEventListener("submit", async (e) => {
        const form = e.target.closest(".quick-add-form, .detail-add-form");
        if (!form) return;

        // If the user clicked "Mua ngay" (buy_now), let standard POST redirect to checkout
        const submitter = e.submitter;
        if (submitter && (submitter.dataset.buyNow === "1" || submitter.value === "buy_now")) {
            const hiddenAction = form.querySelector('input[type="hidden"][name="action"]');
            if (hiddenAction) hiddenAction.value = "buy_now";
            return;
        }

        e.preventDefault();
        const submitBtn = submitter || form.querySelector('button[type="submit"]');
        if (!submitBtn) return;

        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;

        try {
            const formData = new FormData(form);
            formData.set("action", "add");
            formData.append("ajax", "1");

            const formAction = form.getAttribute("action") || "pages/giohang.php";
            const response = await fetch(formAction, {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: formData
            });

            if (!response.ok) {
                throw new Error("Lỗi mạng khi thêm vào giỏ hàng");
            }

            const result = await response.json();

            if (result.success) {
                showToast(result.message || "Đã thêm vào giỏ hàng thành công!", "success");
                if (typeof result.cart_count !== "undefined") {
                    document.querySelectorAll(".cart-link b").forEach((badge) => {
                        badge.textContent = result.cart_count;
                    });
                }
            } else {
                showToast(result.message || "Không thể thêm vào giỏ hàng", "error");
            }
        } catch (err) {
            console.warn("AJAX add to cart failed:", err);
            showToast("Không thể kết nối máy chủ, vui lòng thử lại.", "error");
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });

    // Smooth AJAX category & search filtering (prevents page reload bounce)
    const productGridWrap = document.getElementById("productGridWrap");
    if (productGridWrap) {
        const headingTitle = document.getElementById("productHeadingTitle");
        const resultNote = document.getElementById("searchResultNote");
        const searchInput = document.querySelector('.search-form input[name="q"]');

        function renderProducts(products) {
            if (!products || products.length === 0) {
                productGridWrap.innerHTML = `
                    <div class="empty-state">
                        <span>🔎</span>
                        <strong>Chưa tìm thấy sản phẩm phù hợp</strong>
                        <p>Thử một từ khóa khác hoặc xem tất cả sản phẩm.</p>
                        <a class="btn btn-primary" href="index.php#san-pham" data-reset-filter="1">Xem tất cả sản phẩm</a>
                    </div>`;
                return;
            }
            const cards = products.map((p) => {
                const qty = parseInt(p.so_luong, 10) || 0;
                const media = p.image_url
                    ? `<img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.ten_sanpham)}">`
                    : `<span class="product-emoji">${escapeHtml(p.emoji)}</span>`;
                const freshLabel = qty > 0 ? (qty <= 5 ? "Sắp hết" : "Dễ phối") : "Hết hàng";
                const stockText = qty > 0 ? `Còn ${qty} sp` : "Hết hàng";
                const sizes = Array.isArray(p.sizes) && p.sizes.length ? p.sizes : ["Freesize"];
                const sizePills = sizes.map((sz, idx) =>
                    `<button type="button" class="size-pill${idx === 0 ? " active" : ""}" data-size="${escapeHtml(sz)}">${escapeHtml(sz)}</button>`
                ).join("");
                const colors = Array.isArray(p.colors) && p.colors.length ? p.colors : [{ name: "Đen", hex: "#222222" }];
                const colorPills = colors.map((cl, idx) =>
                    `<button type="button" class="color-pill${idx === 0 ? " active" : ""}" data-color="${escapeHtml(cl.name)}"><span class="color-dot" style="background:${escapeHtml(cl.hex)};"></span>${escapeHtml(cl.name)}</button>`
                ).join("");
                const buyNowBtn = qty > 0
                    ? `<button class="quick-add btn-buy-now" style="flex: 1;" type="submit" name="action" value="buy_now" data-buy-now="1">Mua ngay <span>→</span></button>`
                    : "";
                return `
                    <article class="product-card" data-product-id="${p.id_sanpham}" data-stock="${qty}">
                        <div class="product-image">
                            ${media}
                            <span class="fresh-label">${freshLabel}</span>
                        </div>
                        <div class="product-info">
                            <span class="product-category">${escapeHtml(p.ten_danhmuc)}</span>
                            <h3>${escapeHtml(p.ten_sanpham)}</h3>
                            <div class="product-bottom">
                                <strong class="price">${escapeHtml(p.gia_formatted)}</strong>
                                <span class="stock">${stockText}</span>
                            </div>
                            <a class="product-action" href="pages/chitiet.php?id=${p.id_sanpham}">Xem chi tiết <span>↗</span></a>
                            <form class="quick-add-form" action="pages/giohang.php" method="post">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="${p.id_sanpham}">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="size" value="${escapeHtml(sizes[0])}">
                                <input type="hidden" name="color" value="${escapeHtml(colors[0].name)}">
                                <input type="hidden" name="return_url" value="${escapeHtml(window.location.pathname + window.location.search)}">
                                <div class="size-picker" role="group" aria-label="Chọn kích cỡ">
                                    <span class="size-picker-label">Size:</span>
                                    ${sizePills}
                                </div>
                                <div class="color-picker" role="group" aria-label="Chọn màu sắc">
                                    <span class="size-picker-label">Màu:</span>
                                    ${colorPills}
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <button class="quick-add" style="flex: 1;" type="submit" name="action" value="add" ${qty < 1 ? "disabled" : ""}>
                                        ${qty > 0 ? "Thêm giỏ" : "Hết hàng"} <span>＋</span>
                                    </button>
                                    ${buyNowBtn}
                                </div>
                            </form>
                        </div>
                    </article>`;
            }).join("");
            productGridWrap.innerHTML = `<div class="product-grid">${cards}</div>`;
        }

        async function loadFilteredProducts({ categoryId = 0, q = "", scrollToProducts = false } = {}) {
            const params = new URLSearchParams();
            if (categoryId > 0) params.set("danhmuc", String(categoryId));
            if (q.trim() !== "") params.set("q", q.trim());

            const ajaxParams = new URLSearchParams(params);
            ajaxParams.set("ajax", "products");

            try {
                const res = await fetch(`index.php?${ajaxParams.toString()}`, {
                    headers: { "X-Requested-With": "XMLHttpRequest" }
                });
                if (!res.ok) throw new Error("Filter request failed");
                const data = await res.json();
                if (!data.success) return;

                renderProducts(data.products);

                // Update active category highlight
                document.querySelectorAll(".category-card").forEach((c) => {
                    c.classList.toggle("active", parseInt(c.dataset.categoryId, 10) === categoryId);
                });

                // Update heading & search note
                if (headingTitle) {
                    headingTitle.innerHTML = q.trim() !== ""
                        ? 'Kết quả tìm kiếm <em>phù hợp</em>'
                        : 'Mẫu mới <em>nổi bật</em>';
                }
                if (resultNote) {
                    if (q.trim() !== "") {
                        resultNote.style.display = "";
                        resultNote.innerHTML = `Từ khóa: <strong>${escapeHtml(q.trim())}</strong>`;
                    } else {
                        resultNote.style.display = "none";
                    }
                }

                // Update URL without reloading
                const nextUrl = params.toString() ? `index.php?${params.toString()}` : "index.php";
                window.history.replaceState({}, "", nextUrl);

                if (scrollToProducts) {
                    const sec = document.getElementById("san-pham");
                    if (sec) sec.scrollIntoView({ behavior: "smooth", block: "start" });
                }
            } catch (err) {
                console.warn("AJAX filter failed:", err);
            }
        }

        document.querySelectorAll(".category-card").forEach((card) => {
            card.addEventListener("click", (e) => {
                e.preventDefault();
                const catId = parseInt(card.dataset.categoryId, 10) || 0;
                const q = searchInput ? searchInput.value : "";
                loadFilteredProducts({ categoryId: catId, q, scrollToProducts: true });
            });
        });

        const viewAllBtn = document.getElementById("viewAllProducts");
        if (viewAllBtn) {
            viewAllBtn.addEventListener("click", (e) => {
                e.preventDefault();
                if (searchInput) searchInput.value = "";
                loadFilteredProducts({ categoryId: 0, q: "", scrollToProducts: false });
            });
        }

        productGridWrap.addEventListener("click", (e) => {
            const resetLink = e.target.closest("[data-reset-filter='1']");
            if (resetLink) {
                e.preventDefault();
                if (searchInput) searchInput.value = "";
                loadFilteredProducts({ categoryId: 0, q: "", scrollToProducts: false });
            }
        });

        const searchForm = document.querySelector(".search-form");
        if (searchForm && searchInput) {
            searchForm.addEventListener("submit", (e) => {
                e.preventDefault();
                loadFilteredProducts({ categoryId: 0, q: searchInput.value, scrollToProducts: true });
            });
        }
    }
});
