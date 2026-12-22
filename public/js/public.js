/* Shared promotion panel. Forms use normal POST + nonce, including on block pages. */
(function () {
    'use strict';
    let timer, controller, previous = '';
    if (window.wc && wc.blocksCheckout && wc.blocksCheckout.registerCheckoutFilters) {
        wc.blocksCheckout.registerCheckoutFilters('mdwgr', {
            showRemoveItemLink: function (value, extensions, args) {
                const promotion = args && args.cartItem && args.cartItem.extensions && args.cartItem.extensions.mdwgr;
                return promotion && promotion.gift && !promotion.removable ? false : value;
            }
        });
    }
    function refresh() {
        clearTimeout(timer);
        timer = setTimeout(async function () {
            if (!document.querySelector('.mdwgr-promotion-panel')) return;
            if (controller) controller.abort();
            controller = new AbortController();
            try {
                const url = new URL(mdwgrPanel.url, window.location.href);
                if (mdwgrPanel.checkout) url.searchParams.set('checkout', '1');
                const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal});
                if (!response.ok) return;
                const data = await response.json();
                if (!data.success || typeof data.data.html !== 'string') return;
                document.querySelectorAll('.mdwgr-promotion-panel').forEach(function (panel) { panel.outerHTML = data.data.html; });
            } catch (e) { /* Preserve the existing forms if a refresh fails. */ }
        }, 400);
    }
    if (window.jQuery) window.jQuery(document.body).on('updated_wc_div updated_cart_totals updated_checkout applied_coupon removed_coupon', refresh);
    if (window.wp && wp.data && document.querySelector('.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout')) {
        wp.data.subscribe(function () {
            const store = wp.data.select('wc/store/cart');
            if (!store || !store.getCartData) return;
            const cart = store.getCartData();
            const signature = JSON.stringify([cart.items || cart.cartItems, cart.coupons || cart.cartCoupons, cart.totals || cart.cartTotals, cart.billingAddress, cart.shippingAddress]);
            if (signature !== previous) { previous = signature; refresh(); }
        });
        refresh();
    }
}());
