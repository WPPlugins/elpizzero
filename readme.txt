=== elpizzero – Restaurant Menu and Online Ordering ===
Contributors: elpizzero
Tags: restaurant, online ordering, food ordering, restaurant menu, reservations
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add your restaurant menu to your website and take pickup or delivery orders with no commission per order.

== Description ==

Add an "Order" button that opens your restaurant menu on top of your page. Customers choose, confirm, and the order arrives in your elpizzero account.

= What you can do =

* Place the button with a block, a shortcode, or as a floating button on every page.
* Choose the text, color and language.
* Add a "Book a table" button if your plan includes reservations.
* Change dishes and prices in one place: your website shows the new ones.

= An elpizzero account is required =

This plugin connects your website to elpizzero, an external service. There is a free plan for up to 30 orders a month, and paid plans start at €39 a month plus VAT. Among paid plans, delivery starts with Completo; card payments and reservations need Pro. elpizzero charges no commission per order. If you accept cards, your payment provider charges its own fee.

= Who issues the invoice =

The restaurant is the seller and issues its own receipts and invoices. elpizzero only provides the software.

== External services ==

This plugin uses elpizzero.com, the service that hosts your menu and receives your orders. If your menu has its own domain, that domain is used instead.

* When an administrator presses "Check" in the settings, your website requests your menu page once, to confirm that it exists and that it can be shown on your website. No personal data is sent.
* When a visitor presses "Order" or "Book a table", their browser opens the menu from elpizzero. elpizzero receives their IP address, their browser details and the name of your website. The menu counts the visit, and stores a session cookie and some data in the browser so that ordering works. If the restaurant has turned on marketing tools in its elpizzero account, the menu asks for consent first.
* The details they enter to order or book are processed by elpizzero on behalf of the restaurant. If they pay by card, the payment provider of the restaurant processes the payment.

Nothing is loaded from elpizzero before that. The plugin itself sets no cookies, does not track visitors and stores no customer data in WordPress. WordPress shows a suggested text for your privacy policy in Settings > Privacy > Policy Guide.

Terms: https://elpizzero.com/condiciones-restaurantes.php
Privacy: https://elpizzero.com/privacidad.php

== Installation ==

1. Install and activate the plugin.
2. Open "Menu and orders" in the WordPress sidebar.
3. Write the name or address of your menu and press "Check". If you do not have an account, there is a link to create one.
4. Allow your website in your elpizzero dashboard and press "Check" again. Until then, the button opens the menu in a new tab.
5. Add the "Order button (elpizzero)" block, paste `[elpizzero_carta]`, or turn on the floating button.

The shortcode accepts `action="order"`, `action="reserve"` or `action="both"`, and `text="Your text"`.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No.

= Where do I see the orders? =

In your elpizzero account, not in WordPress.

= Why does the menu open in a new tab? =

Because this website is not allowed yet in your elpizzero dashboard, or because it does not use https. The settings screen tells you which one.

= Does it add advertising to my website? =

No. The plugin adds no "powered by" link.

= What happens if I uninstall it? =

The button disappears and the plugin deletes its settings. If you pasted the shortcode, delete it from your pages, because WordPress will show it as text. Your account and your orders stay in elpizzero.

== Screenshots ==

1. Connect your menu and choose how the button looks.
2. The button on a phone.
3. The menu on a phone.
4. Booking a table on top of the page.

== Changelog ==

= 1.0.0 =
* First version.
