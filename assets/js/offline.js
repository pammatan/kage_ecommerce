(function () {
    'use strict';

    const BASE = window.APP_BASE !== undefined ? window.APP_BASE : '/kage_ecommerce';
    const CART_KEY = 'kage_offline_cart';
    let isSyncing = false;

    function isOnline() {
        return navigator.onLine;
    }

    function getOfflineCart() {
        try {
            return JSON.parse(localStorage.getItem(CART_KEY) || '{}');
        } catch (e) {
            return {};
        }
    }

    function saveOfflineCart(cart) {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
    }

    function clearOfflineCart() {
        localStorage.removeItem(CART_KEY);
    }

    function hasOfflineCartItems() {
        return Object.keys(getOfflineCart()).length > 0;
    }

    function updateCartBadge(count) {
        const cartLink = document.querySelector('.cart-link');
        if (!cartLink) return;

        let badge = cartLink.querySelector('.cart-badge');

        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'cart-badge';
                cartLink.appendChild(badge);
            }
            badge.textContent = count;
            badge.style.display = '';
        } else if (badge) {
            badge.style.display = 'none';
        }
    }

    async function fetchServerCartCount() {
        try {
            const res = await fetch(BASE + '/api/cart_count.php', { credentials: 'same-origin' });
            const data = await res.json();
            if (data.success) {
                updateCartBadge(data.cart_count);
                return data.cart_count;
            }
        } catch (e) {}
        return null;
    }

    function showOfflineBanner() {
        let banner = document.getElementById('offline-banner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'offline-banner';
            banner.className = 'offline-banner';
            document.body.prepend(banner);
        }
        banner.innerHTML = '📡 โหมด Offline — ดูหน้าที่เคยเปิดได้ | ตะกร้าบันทึกในเครื่อง';
        banner.className = 'offline-banner';
        banner.style.display = 'block';
        document.body.classList.add('has-offline-banner');
    }

    function showSyncBanner(message) {
        let banner = document.getElementById('offline-banner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'offline-banner';
            document.body.prepend(banner);
        }
        banner.innerHTML = '✓ ' + message;
        banner.className = 'offline-banner offline-banner-sync';
        banner.style.display = 'block';
        document.body.classList.add('has-offline-banner');

        setTimeout(function () {
            banner.style.display = 'none';
            document.body.classList.remove('has-offline-banner');
        }, 4000);
    }

    function hideOfflineBanner() {
        const banner = document.getElementById('offline-banner');
        if (banner && !banner.classList.contains('offline-banner-sync')) {
            banner.style.display = 'none';
            document.body.classList.remove('has-offline-banner');
        }
    }

    async function syncCartToServer() {
        if (!isOnline() || isSyncing || !hasOfflineCartItems()) {
            return;
        }

        isSyncing = true;
        const cart = getOfflineCart();

        try {
            const res = await fetch(BASE + '/api/sync_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ items: cart }),
            });

            const data = await res.json();

            if (data.success && data.synced > 0) {
                clearOfflineCart();
                updateCartBadge(data.cart_count);
                showSyncBanner(data.message || 'ซิงก์ตะกร้าสำเร็จ');

                if (window.location.pathname.indexOf('/cart.php') !== -1) {
                    setTimeout(function () { location.reload(); }, 800);
                }
            } else if (data.success) {
                clearOfflineCart();
                await fetchServerCartCount();
            }
        } catch (e) {
            // ยังซิงก์ไม่ได้ — เก็บตะกร้า offline ไว้
        } finally {
            isSyncing = false;
        }
    }

    function handleOfflineCartForm(form) {
        if (!form || !form.classList.contains('add-to-cart-form')) return;

        form.addEventListener('submit', function (e) {
            if (isOnline()) return;

            e.preventDefault();
            const productId = form.dataset.productId;
            const quantity = Math.max(1, parseInt(form.querySelector('[name="quantity"]')?.value || '1', 10));

            if (!productId) {
                alert('ไม่สามารถเพิ่มลงตะกร้าในโหมด Offline ได้');
                return;
            }

            const cart = getOfflineCart();

            if (cart[productId]) {
                cart[productId].quantity += quantity;
            } else {
                cart[productId] = {
                    id: parseInt(productId, 10),
                    name: form.dataset.productName || 'สินค้า',
                    price: parseFloat(form.dataset.productPrice || '0'),
                    image: form.dataset.productImage || '',
                    quantity: quantity,
                };
            }

            saveOfflineCart(cart);
            updateCartBadge(
                Object.values(cart).reduce(function (sum, item) { return sum + (item.quantity || 0); }, 0)
            );
            alert('เพิ่มลงตะกร้า Offline แล้ว — จะซิงก์อัตโนมัติเมื่อกลับมาออนไลน์');
        });
    }

    function syncStatus() {
        if (isOnline()) {
            hideOfflineBanner();
            syncCartToServer();
        } else {
            showOfflineBanner();
            const cart = getOfflineCart();
            updateCartBadge(
                Object.values(cart).reduce(function (sum, item) { return sum + (item.quantity || 0); }, 0)
            );
        }
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register((BASE || '') + '/sw.php', { scope: (BASE || '') + '/' }).catch(function () {});
        });
    }

    window.addEventListener('online', syncStatus);
    window.addEventListener('offline', function () {
        showOfflineBanner();
        const cart = getOfflineCart();
        updateCartBadge(
            Object.values(cart).reduce(function (sum, item) { return sum + (item.quantity || 0); }, 0)
        );
    });

    document.addEventListener('DOMContentLoaded', function () {
        syncStatus();
        document.querySelectorAll('.add-to-cart-form').forEach(handleOfflineCartForm);
    });
})();
