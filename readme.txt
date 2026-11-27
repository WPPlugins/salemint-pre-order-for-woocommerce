=== SaleMint — Pre-Order for WooCommerce ===
Contributors: ok9xnirab
Tags: pre-order, preorder, woocommerce, deposit, countdown
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take pre-orders in WooCommerce: release dates, special pricing, deposits with balance pay links, countdowns, order splitting and emails.

== Description ==

**SaleMint — Pre-Order for WooCommerce** lets you sell products before they are in stock or released. Turn any simple product, or just the variations you choose, into a pre-order, set the release date, and let the plugin switch it back to a normal product on release day.

Customers can pay in full at checkout or reserve the product with a **deposit**. When the product is released, they get a link to pay the remaining balance with any payment method your store accepts.

Use it to:

* **Test demand** for a new product before you commit to production or stock.
* **Collect revenue early** for launches, limited editions, crowdfunded items and made-to-order goods.
* **Keep selling** products that are on their way from the supplier.
* **Lower the barrier to buy** expensive items with a small up-front deposit.

Everything is configured with standard WooCommerce screens: a **Pre-order** tab in the Product Data panel, a **Pre-order** tab under WooCommerce > Settings, and regular WooCommerce emails you can edit like any other.

= Pre-order products and variations =

* Enable pre-order per product from a dedicated **Pre-order** tab in the Product Data panel.
* **Variable products:** enable pre-order on individual variations in the Variations panel. Only the variations you pick become pre-orders, and the button and message switch automatically when the customer selects a variation.

= Release date and automatic release =

* **Fixed date:** pick the date and time the product becomes available. On that date it automatically goes back to a normal product, with its regular price and "Add to cart" button.
* **No date:** keep the pre-order open until you end it yourself.
* **End pre-order now:** release a product early with one click from its Pre-order tab.
* Changing or clearing the date reschedules the release automatically.

= Pre-order pricing =

Choose how the pre-order price compares to the regular price:

* **Default:** keep the regular price.
* **Fixed price:** charge a set pre-order price.
* **Percentage or fixed discount:** reward early buyers.
* **Percentage or fixed increase:** charge more for exclusive or limited launches.

Set a store-wide default under WooCommerce > Settings > Pre-order > Pricing and override it on any product. The pre-order price is locked in when the customer places the order, so changing prices later never affects existing orders.

= Payment options: pay in full or pay a deposit =

* **Upfront:** the customer pays the full pre-order price at checkout.
* **Deposit (partial payment):** the customer pays only a deposit at checkout, either a **percentage** of the price or a **fixed amount**. The product page and cart clearly show the deposit due now and the balance due later.

= Collecting the remaining balance =

For deposit pre-orders, you don't have to chase payments by hand:

1. When the product is released, the plugin creates a separate **balance order** for exactly the amount still owed. Tax is calculated the same way as for the deposit.
2. The customer gets a **"Pre-order balance due"** email with a **Pay now** link to WooCommerce's standard "Pay for order" page. They can pay with any enabled payment method.
3. The customer can also pay from **My Account**: the original order gets a **Pay balance** button and a "Balance due" notice.
4. Once the balance is paid, the original order is released from "Pre-Ordered" and moves on to normal fulfillment.

Admins stay in control from the original order's **Order actions** menu:

* **Resend pre-order balance payment request:** emails the link again, and creates a new balance order if the previous one was cancelled.
* **Mark pre-order balance as collected:** for balances paid offline, by bank transfer or in person.

Balance orders don't reduce stock a second time and aren't counted twice in sales reports. If the original order is cancelled or refunded, its unpaid balance order is cancelled too, so the link stops working.

= Dedicated "Pre-Ordered" order status =

* Paid orders that contain pre-order items are held in their own **Pre-Ordered** status instead of Processing, so nobody ships them too early.
* Filter, sort and bulk-manage pre-orders under WooCommerce > Orders like any other status.
* When every pre-order item in the order is released, and any deposit balance is paid, the order returns to its normal status automatically.

= Mixed carts: block, consolidate or split =

Choose what happens when a cart contains both pre-order and in-stock items:

* **Block:** don't allow pre-order and in-stock items in the same cart. The customer sees a clear notice.
* **Consolidate:** place one order and ship it when the last pre-order item is released.
* **Split in two:** create one order for the in-stock items and one for all pre-order items.
* **Split per pre-order product:** create one order for the in-stock items, plus one order per pre-order product.

After a split, the thank-you page lists every order number the purchase created.

= Payment gateway restrictions =

* Limit which payment methods customers can use when a pre-order is in the cart, for example to hide Cash on Delivery or cheque payments for pre-orders.
* Leave the setting empty to allow every enabled gateway.

= Customer self-service cancellation =

* Optionally let customers cancel their own pre-orders from **My Account > Orders** or the order's **View order** page, before the product is released.
* Paid orders are **refunded automatically through the original payment gateway** when it supports refunds (for example Stripe or PayPal).
* For payment methods that can't refund automatically (cheque, bank transfer, cash on delivery), the order is flagged **"Refund needed – manual action required"** and the admin email asks you to refund the customer.
* Customers and admins both get a cancellation email, and an order note records that the customer cancelled.
* Cancellation is disabled by default and is unavailable after release.

= Frontend customization =

* **Button label:** replace "Add to cart" with your own text (default "Pre-order Now").
* **Availability message:** show a message on shop and product pages, with a `{date}` placeholder for the release date (default "Available on {date}"). Products without a date show a generic message.
* **Price style:** make pre-order prices stand out with a **"Pre-order price:"** label or a **distinct color**.
* Set store-wide defaults and override the button label and message per product.
* The thank-you page reminds customers which items are pre-orders and when they'll be available.

= Countdown timer =

Show a live countdown to a product's release date anywhere on your site:

`[salemint_preorder_countdown product_id="123"]`

* Works in pages, posts, widgets and page builders that support shortcodes.
* Turn the countdown on per product in its Pre-order tab. The product needs a fixed release date.
* The countdown hides itself once the product is released.

= Email notifications =

All emails are standard WooCommerce emails. You can enable, disable and edit them, and change their subject, heading and content under **WooCommerce > Settings > Emails**.

**For the store admin**

* **New pre-order:** a customer placed a pre-order.
* **Pre-order cancelled by customer:** a customer cancelled their pre-order from My Account.

**For the customer**

* **Pre-order confirmed:** sent when the pre-order is placed, with the expected release date.
* **Pre-order deposit confirmed:** the deposit was received, and the balance will be due on release.
* **Pre-order available:** the product has been released.
* **Pre-order balance due:** the amount owed, with a **Pay now** link.
* **Pre-order cancellation confirmation:** confirms the cancellation, and the refund status if a refund applies.

= Works with modern WooCommerce =

* Supports both the **classic checkout** and the **Cart and Checkout blocks**.
* Compatible with **High-Performance Order Storage (HPOS)**. Order data is only read and written through WooCommerce's CRUD API.
* Translation-ready. All strings use the `salemint-pre-order-for-woocommerce` text domain.

= For developers =

* **Email templates** can be overridden from your theme, just like WooCommerce's own: copy a file from the plugin's `templates/emails/` folder to `yourtheme/woocommerce/emails/`.
* **Other templates** can be overridden by copying them from the plugin's `templates/` folder to `yourtheme/salemint-pre-order-for-woocommerce/`, keeping the same sub-folders. Change that folder with the `salemint_preorder_theme_template_path` filter.
* **Actions** to hook into:
  * `salemint_preorder_ended` – a product left pre-order mode (`$product`, `$reason`: `scheduled` or `manual`).
  * `salemint_preorder_balance_order_created` – a balance order was created (`$balance_order`, `$parent_order`).
  * `salemint_preorder_balance_due` – a deposit order's balance became due (`$order`).
  * `salemint_preorder_balance_payment_requested` – an admin resent the balance request (`$order`).
  * `salemint_preorder_balance_collected` – the balance was paid or marked collected (`$order`).
  * `salemint_preorder_customer_cancelled` – a customer cancelled a pre-order.
  * `salemint_preorder_confirmed_notification` and `salemint_preorder_available_notification` – fired once per order when those customer emails go out.
* **Filters** to change output:
  * `salemint_preorder_button_label` – the pre-order button text.
  * `salemint_preorder_availability_message` and `salemint_preorder_availability_message_html` – the availability message.
  * `salemint_preorder_countdown_html` – the countdown markup.
  * `salemint_preorder_theme_template_path` – the theme folder searched for template overrides.

= SaleMint Pre-Order Pro – coming soon =

A Pro version is on the way for stores that need more automation and control. Planned features include:

* **Automatic pre-orders for out-of-stock products:** turn products into pre-orders when they run out of stock, and back when stock returns, with a per-product **"Never pre-order"** opt-out.
* **Bulk enable by category:** make every product in a category a pre-order at once.
* **Scheduled pre-order windows:** set a start date as well as a release date.
* **Relative availability:** "available N days after the order" instead of a fixed date.
* **Pay later:** take the order now and charge nothing until the product is released.
* **Auto-charge on release:** charge the customer's saved card automatically when the product is released, for the full amount or the deposit balance (supported gateways).
* **Pre-order fees:** add an extra fee to pre-order purchases.
* **Free shipping for pre-orders.**
* **User role restrictions:** choose who can place pre-orders.
* **Quantity limits** per product and per customer.
* **Pre-order management tables:** see every pre-order, product and customer at a glance.
* **Auto-cancel** pre-orders that can no longer be fulfilled.
* **Extra notifications:** release-approaching and auto-converted emails for admins, and payment reminders and release-date-changed emails for customers.
* **Countdown styling,** plus a Gutenberg block and an Elementor widget.
* **Hide pre-order prices from guests** until they log in.

Everything in the free plugin stays free. Pro builds on top of it.

== Installation ==

= Requirements =

* WordPress 6.5 or later
* WooCommerce, installed and active
* PHP 8.0 or later

= Automatic installation =

1. In your WordPress admin, go to **Plugins > Add New Plugin**.
2. Search for "SaleMint — Pre-Order for WooCommerce".
3. Click **Install Now**, then **Activate**.

= Manual installation =

1. Download the plugin zip file.
2. Go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip and click **Install Now**. Or unzip it and upload the `salemint-pre-order-for-woocommerce` folder to `/wp-content/plugins/` by FTP.
3. Activate the plugin from the **Plugins** screen.

= Getting started =

1. Go to **WooCommerce > Settings > Pre-order** and review the defaults:
   * **Pricing:** the default pre-order pricing rule.
   * **Customization:** button label, availability message and price style.
   * **Cart/Checkout:** the mixed-cart strategy.
   * **Payment:** which payment gateways are allowed for pre-orders.
   * **Cancellation:** whether customers can cancel their own pre-orders.
2. Edit a product and open the **Pre-order** tab in the Product Data panel.
3. Check **Enable pre-order**, then set:
   * the availability date (or "No date" to end it manually),
   * the pricing override, if any,
   * the payment mode, **Upfront** or **Deposit** (with the deposit type and amount),
   * the button label, availability message and countdown, if you want them different from the defaults.
4. For a variable product, open the **Variations** panel and check **Pre-order** on each variation you want to sell as a pre-order.
5. Update the product. It now shows your pre-order button and message on the storefront.

Release dates are triggered by WP-Cron. On low-traffic sites, or when WP-Cron is disabled, set up a real server cron job so releases happen on time.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. WooCommerce must be installed and active. The plugin declares WooCommerce as a required plugin, so WordPress won't activate it without WooCommerce.

= Which product types are supported? =

Simple products, and individual variations of variable products.

= If I enable pre-order on a variable product, do all variations become pre-orders? =

No. Pre-order is enabled per variation, so you choose exactly which variations are sold as pre-orders. The others keep selling normally.

= When are customers charged? =

It depends on the product's payment mode:

* **Upfront:** the full pre-order price at checkout.
* **Deposit:** only the deposit at checkout. The remaining balance is requested when the product is released.

= How does the customer pay the remaining balance of a deposit? =

When the product is released, the plugin creates a balance order for the amount still owed and emails the customer a **Pay now** link. They can also pay from **My Account > Orders** with the **Pay balance** button. Payment goes through WooCommerce's standard "Pay for order" page with any enabled payment method.

= What if the customer pays the balance offline? =

Open the original order and choose **Mark pre-order balance as collected** from the **Order actions** menu. You can also mark the balance order itself as Processing or Completed once the payment arrives. Both have the same effect.

= The customer lost the balance email. Can I resend it? =

Yes. On the original order, choose **Resend pre-order balance payment request** from the **Order actions** menu. If the old balance order was cancelled, a new one is created first.

= Are unpaid balances cancelled automatically? =

No. Unpaid balance orders stay open until the customer pays, you mark the balance as collected, or you cancel them. WooCommerce's "hold stock" cleanup doesn't touch them.

= What happens on the release date? =

The product leaves pre-order mode automatically: the regular price and "Add to cart" button come back, and customers who pre-ordered get the **Pre-order available** email. Orders held as **Pre-Ordered** move back to their normal status, unless a deposit balance is still unpaid. Deposit pre-orders also get their balance order and pay link.

= Can I release a product before its date? =

Yes. Click **End pre-order now** in the product's Pre-order tab.

= What if I don't know the release date yet? =

Choose **No date**. The product stays a pre-order until you end it manually, and the availability message shows a generic text instead of a date.

= Why is my order "Pre-Ordered" instead of "Processing"? =

That's intended. Paid orders that contain pre-order items are held in **Pre-Ordered** until the items are released, so they aren't fulfilled early. They move to Processing or Completed automatically on release.

= Can customers buy pre-order and in-stock products in the same order? =

That depends on the **Mixed cart strategy** setting under **WooCommerce > Settings > Pre-order > Cart/Checkout**. You can block mixed carts, combine everything into one order, or split the cart into separate orders.

= Can I stop customers paying for pre-orders with certain payment methods? =

Yes. Under **WooCommerce > Settings > Pre-order > Payment**, pick the gateways allowed for pre-orders. Leave the field empty to allow all enabled gateways.

= Can customers cancel a pre-order themselves? =

Yes, if you turn on **Allow customer cancellation** under **WooCommerce > Settings > Pre-order > Cancellation**. A **Cancel pre-order** button then appears on eligible orders in **My Account > Orders** and on the order's **View order** page, until the product is released.

= Are refunds automatic when a customer cancels? =

If the order was already paid and its payment gateway supports refunds, the plugin refunds the full amount through that gateway automatically. If the gateway can't refund automatically (cheque, bank transfer, cash on delivery), or the refund fails, the order is still cancelled, a "refund needed" note is added, and the admin email asks you to refund the customer manually.

= How do I show a countdown to the release date? =

Add `[salemint_preorder_countdown product_id="123"]` to any page, post or widget, replacing `123` with the product ID. The product needs a fixed availability date, and the countdown must be turned on in its Pre-order tab.

= Does it work with the block-based Cart and Checkout? =

Yes. Pre-orders, deposits, the Pre-Ordered status and the pre-order emails work with both the classic checkout and the Cart and Checkout blocks.

= Is it compatible with High-Performance Order Storage (HPOS)? =

Yes. The plugin declares HPOS compatibility and only accesses orders through WooCommerce's CRUD API, so it works with both HPOS and legacy post-based order storage.

= Can I change the email text? =

Yes. Every pre-order email is a regular WooCommerce email. Edit its subject, heading and additional content under **WooCommerce > Settings > Emails**, or override its template from your theme by copying it to `yourtheme/woocommerce/emails/`.

= Is the plugin translation-ready? =

Yes. All text uses the `salemint-pre-order-for-woocommerce` text domain, and translations from translate.wordpress.org load automatically.

= Does the plugin send data to external services? =

No. The plugin doesn't connect to any external service and doesn't track you or your customers. Payments are handled by the payment gateways you already use.

= Is there a Pro version? =

SaleMint Pre-Order Pro is coming soon. It adds automatic out-of-stock pre-orders, pay later, auto-charge on release, pre-order fees, free shipping, role restrictions, quantity limits, management tables, extra notifications and more. The free plugin stays fully functional on its own.

== Screenshots ==

1. The Pre-order tab in the Product Data panel: enable pre-order, button label, availability message, pricing, payment mode, deposit and release date.
2. The per-variation "Enable pre-order" checkbox in the Variations panel.
3. A pre-order product page with the "Pre-order Now" button and the availability message.
4. A countdown to the release date, added with the `[salemint_preorder_countdown]` shortcode.
5. Pre-order products on the shop page, with custom button labels and the deposit due now and later.
6. The "Cancel pre-order" and "Pay balance" actions in My Account > Orders.
7. Pre-order orders in their own "Pre-Ordered" status on the WooCommerce Orders screen.
8. Pre-order details on the admin order screen: payment mode, availability date, deposit paid and balance due.
9. Pre-order settings: default pre-order pricing.
10. Pre-order settings: button label, availability message and price style.
11. Pre-order settings: mixed cart strategy (block, consolidate or split).
12. Pre-order settings: payment gateways allowed for pre-orders.
13. Pre-order settings: customer self-service cancellation.
14. The pre-order emails under WooCommerce > Settings > Emails.
15. The "New pre-order" admin email.
16. The "Pre-order confirmed" customer email.
17. The "Pre-order available" customer email, sent on release.
18. The "Pre-order cancelled by customer" admin email.
19. The "Pre-order cancellation confirmation" customer email.
20. The "Pre-order deposit confirmed" customer email.
21. The "Pre-order balance due" customer email.

== Changelog ==

= 1.0.2 =
* Security: the countdown shortcode output is now escaped, including markup changed through the `salemint_preorder_countdown_html` filter.
* Security: product Pre-order tab fields are sanitized once when the product is saved, before they reach the field savers or add-ons.
* Dev: the `$data` argument of the `salemint_preorder_save_product_enabled` filter now receives sanitized, unslashed request data instead of raw `$_POST`.

= 1.0.1 =
* Fix: "Balance due" and "Pre-order available" emails could fail to send when triggered by the automatic release (WP-Cron) or at checkout.
* Fix: an order paid after its pre-order products were already released is no longer held in the "Pre-Ordered" status.
* Fix: fee lines now move back to the original order when an order split is rolled back.
* Fix: removed leftover code that caused a PHP error on the frontend.
* New: a notice in the dashboard when WooCommerce is not active, instead of the plugin failing to load.
* New: developer hooks for add-ons: custom availability and payment modes, extra fields in the product Pre-order tab, items moved with an order split, and the per-variation "Enable pre-order" save (`salemint_preorder_save_variation_enabled`).
* Security: hardened output escaping for the availability message and the plain-text email pay link.
* Requires PHP 8.0 or later.

= 1.0.0 =
* Initial release.
* Enable pre-order on simple products and individual variations.
* Fixed release date with automatic release, a "No date" mode, and a manual "End pre-order now" button.
* Pre-order pricing: fixed price, or percentage/fixed discount or increase, with store-wide defaults and per-product overrides.
* Upfront payment and partial deposit payments (percentage or fixed amount).
* Balance orders with a pay link for deposit pre-orders, payable from email or My Account, plus admin "Resend" and "Mark collected" actions.
* Dedicated "Pre-Ordered" order status.
* Mixed-cart strategies: block, consolidate, split in two, split per product.
* Payment gateway restrictions for pre-orders.
* Customer self-service cancellation from My Account, with automatic gateway refunds, or a manual-refund flag for gateways that can't refund.
* Customizable button label, availability message and price style.
* Countdown timer shortcode.
* Admin and customer email notifications.
* Support for the Cart and Checkout blocks and High-Performance Order Storage (HPOS).
* Theme overrides for email and plugin templates.

== Upgrade Notice ==

= 1.0.2 =
Security hardening for the countdown shortcode and the product Pre-order tab save.

= 1.0.1 =
Fixes pre-order emails not sending on automatic release, and a frontend PHP error. Requires PHP 8.0 or later.

= 1.0.0 =
Initial release.
