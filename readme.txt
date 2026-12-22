=== Marketing deweb Gift Rules for WooCommerce ===
Contributors: marketingdeweb
Tags: woocommerce, free gifts, coupons, buy x get y, promotions
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add free gifts to WooCommerce carts by spend, quantity or category. Let shoppers choose a gift or redeem a coupon for one.

== Description ==

Give shoppers a free product when their cart qualifies. Add the gift automatically or let them choose from a selection of products. Automatic rules work even when WooCommerce coupon codes are disabled.

= One charm for every two bracelets =

Choose the bracelet category, set the minimum to two items and select a charm as the gift. Turn on repetition to give one charm for every complete pair. Three bracelets earn one charm. Four earn two. If the shopper removes a bracelet, WooCommerce recalculates the gift quantity when the cart updates.

= Ways to offer a gift =

* Set a spending threshold for the cart or a product category.
* Count purchased items across the cart, within a category or for a specific product (Buy X Get Y).
* Search by product name or SKU and select a simple product or a specific variation as a gift.
* Offer a choice of gifts in the cart and at checkout.
* Attach a product to a WooCommerce coupon, with an optional additional discount.
* Reserve an offer for first-time customers.

= Manage a promotion =

* Set start and end dates, limit the number of qualifying orders and decide whether a rule can be combined with a coupon.
* Set priorities when several rules offer the same product.
* Show shoppers how much more they need to spend or how many more items they need to add. Confirm the gift when it appears in the cart.
* Review promotion usage, sales and gift value in the dashboard. Store managers with permission can export the promotion log as a CSV file.

= Messages and languages =

Notices use your theme's styling. Customize the text with {remaining}, {gift}, {minimum}, {category} and {quantity} where indicated in the editor. English and Spanish placeholders work in either language.

The plugin uses English by default. WordPress.org provides language packs when available. Saved messages, product names and category names stay in the language you entered. The screenshots show the English plugin interface on a Spanish store.

= Calculation rules =

Spending before discounts excludes tax. Spending after discounts includes merchandise tax. Both exclude shipping and fees. Category-spending rules use the directly assigned category; category-quantity rules also include descendants.

Paid quantities exclude gifts. Repetition is opt-in and applies only to unit-based conditions. Gift stock must cover the complete required quantity; partial gifts are not granted. Sold-individually products cannot be multiplied.

When rules offer the same gift product, the lowest priority number wins, then the lowest rule ID. Different gift products accumulate. Coupon gifts are independent of rule priority.

Order quotas reserve slots for pending/on-hold orders as well as paid orders. Cancellation, failure, a full refund or order deletion releases reservations. Partial refunds keep the reservation. A voluntarily removed rule gift stays declined in the customer session until restored or the cart no longer qualifies.

Excluding a gift from shipping removes it from shipping packages; it does not make shipping of purchased products free.

= Compatibility =

Requires WooCommerce 9.4 or newer. Includes classic cart/checkout hooks, Store API quantity restrictions and a promotion panel for WooCommerce Cart and Checkout blocks. HPOS order APIs are used. Test the complete checkout with your theme, payment methods and shipping extensions before enabling promotions on a live store. No universal compatibility with third-party extensions is implied.

= Data and privacy =

The plugin stores rules and settings in WordPress, gift selections in WooCommerce sessions, and promotion logs in local database tables. Logs contain order and customer identifiers, customer email, promotion details, dates, currency and amounts. Historical snapshots also live in order metadata. First-purchase checks consult existing WooCommerce orders; the optional extended check compares phone and full address and may match members of the same household.

There is no telemetry or external service integration. Author links open https://marketingdeweb.es only when followed. WordPress handles its own plugin-update requests.

The promotion log participates in WordPress personal-data export and erasure by email. Erasure deletes matching log rows and changes statistics. It does not delete WooCommerce orders, order snapshots or quota reservations. Updating an existing order can recreate its log: coordinate erasure with WooCommerce order data handling.

Data is retained on deactivation and deletion to avoid accidental loss of promotion history. There is no automatic retention period or uninstall purge. Store owners must define and manage retention and document this processing in their privacy policy.

== Installation ==

1. Back up your store and test on staging first. If you use an older private package, read the migration instructions below before activation.
2. Install and activate WooCommerce 9.4 or later.
3. In Plugins > Add New, search for Marketing deweb Gift Rules for WooCommerce, or choose Upload Plugin and select the plugin ZIP.
4. Install and activate the plugin.
5. Open Marketing deweb Gift Rules for WooCommerce > Gift rules > + New rule. Select the condition, qualifying quantity or amount and gift product.
6. Test the cart below and above the threshold. Check stock, shipping and checkout before launching your promotion.

= Moving from a private release =

If you use cupones-y-regalos-woocommerce or mdw-coupons-gifts, deactivate the previous plugin before activating this version. Gift Rules pauses while either older package is active.

The one-time migration preserves rule IDs, custom messages, coupon settings, gift metadata, promotion logs and quota reservations. Verify them on staging. For a rollback, recover the previous data as well as the plugin files, preserving any orders placed since the backup.

== Frequently Asked Questions ==

= Can shoppers choose their own gift? =

Yes. Select several eligible gift products and choose the customer selection option in the rule editor. Shoppers can then pick one of the available gifts and confirm their choice.

= How do I give one gift for every two bracelets? =

Select the category-quantity condition, choose the bracelet category, set the minimum to 2, gift quantity to 1 and enable repetition. Four qualifying units grant two gifts; three grant one.

= Does shipping count toward the spending minimum? =

No. Shipping and fees are excluded in both spending calculation modes.

= Do automatic promotions require coupon codes to be enabled? =

No. Enable native WooCommerce coupon codes only if you want customers to use codes.

= Why does the gift appear only after updating the cart? =

Gifts are synchronized when WooCommerce recalculates the cart. The classic cart may require the Update cart button after editing a quantity. This plugin does not replace that native behavior.

= Can customers change gift quantities? =

The promotion determines quantities on the server. Changing purchased quantities recalculates the gift entitlement.

= What happens when a gift is out of stock? =

The full gift is omitted and an availability notice is shown. A gift coupon whose gift cannot be fulfilled must be reviewed or removed before checkout can finish.

= Can I display a promotion message elsewhere? =

Use `[mdwgr_barra_regalo]` for the panel, or `[mdwgr_barra_regalo regla="123"]` for a specific rule's progress bar. Replace 123 with the rule ID. Place it outside other HTML forms.

= Does deleting the plugin remove my rules and history? =

No. Data is retained. See the Data and privacy section above.

== Screenshots ==

1. Manage automatic gift rules and compare conditions, gifts, usage and priority.
2. Offer a free charm when a shopper buys two bracelets from the selected category.
3. Repeat a gift for each qualifying group and choose how it is added to the cart.
4. Set a promotion period, cap the number of qualifying orders and control coupon combinations.
5. Show shoppers how close they are to a gift and confirm when it is added.
6. Choose how to identify new customers and which order statuses count as paid.
7. Customize notices for gift coupons, first orders and gifts added to or removed from the cart.
8. The cart automatically includes a free citrine charm with two bracelets. The order total stays at €58.
9. The shopper can choose one of three charms and confirm their selection in the cart.

== Changelog ==

= 1.5.1 =
* Align the text domain with the assigned WordPress.org slug.

= 1.5.0 =
* Distinctive plugin name and text domain for the directory submission.
* Prefix stored data and AJAX actions; migrate legacy settings, rules, coupons, logs and gift metadata without changing rule IDs.
* Enqueue scoped admin scripts and limit dependency notices to relevant admin screens.
* Use WordPress.org language packs and clarify English installation instructions.


= 1.4.2 =
* Prepared the initial directory submission.
* Added a legacy-plugin coexistence guard and namespaced internal identifiers.
* Localized message markers in help text, examples and defaults.
* Accept both English and Spanish marker aliases without rewriting saved messages.
* Use single-pass substitution to preserve product names containing marker-like text.

= 1.4.1 =
* Added English source strings and a bundled Spanish translation (PO/MO), plus a POT template.
* Made validation errors, CSV headings and fallback storefront notices translatable.
* Preserved saved custom messages and existing placeholder names.
* Updated the display name and kept the installed folder and data keys unchanged.

= 1.4.0 =
* Moved gift-choice forms outside the native classic cart form.
* Matched Store API gift quantity limits to repeated gift quantities.
* Aligned translation text domains with the plugin folder.
* Preserved apostrophes when saving custom notice settings.
* Added WordPress personal-data export and erasure callbacks for promotion logs.
* Hardened output escaping and prepared database identifiers.
* Added distribution documentation and license text.
* Added distinct MDW_CYR class prefixes and prefixed admin template variables.
* Added coupon-field nonce validation and sanitized rule inputs.

= 1.3.1 =
* Show gift confirmations from current cart contents and refresh after cart updates.
* Added the {cantidad} placeholder for gift confirmation messages.

= 1.3 =
* Added opt-in repeated gifts for complete groups of qualifying units.
* Inherit theme typography and colors in promotion panels.

= 1.2.3 =
* Hidden condition inputs no longer block rule saving.
* Accept zero as an unlimited order quota.

= 1.2.2 =
* Added message examples and product-title/SKU searches.

= 1.2.1 =
* Guard the coupon management screen when native coupons are disabled.

= 1.2 =
* Updated plugin name and marketing deweb author information.

== Upgrade Notice ==

= 1.4.0 =
Test on a copy of your store before updating. Existing rules and history are retained. Review repeated-gift stock and test your checkout flow.
