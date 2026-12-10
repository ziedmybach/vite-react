=== Commandly – Order & Contact Form Notifications ===
Contributors: marketingduweb
Tags: whatsapp, woocommerce, contact form 7, notification, order notification
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Get every WooCommerce order and every contact form message on WhatsApp, instantly. Works with or without an API.

== Description ==

**Commandly** sends your WooCommerce orders and your contact form messages to WhatsApp, the app your customers and your team already read. WooCommerce is optional: on a simple WordPress site, Commandly forwards every contact form message to your WhatsApp.

As soon as an order is confirmed, Commandly can:

* send the **store owner** a WhatsApp message with the order number, customer, phone, delivery address, items, total and payment method;
* send the **customer** a WhatsApp confirmation with their order summary;
* tell the customer **"your order is on its way"** when you mark the order as Completed;
* add a green **"Send my order on WhatsApp"** button on the order received page (no API needed);
* add a **WhatsApp box** on each order in the admin, with one-click prefilled messages to the customer;
* forward every **contact form** message to your WhatsApp, with a one-click "reply on WhatsApp" link when the visitor left a phone number.

= Supported contact form plugins =

Contact Form 7, WPForms, Elementor Pro forms, Gravity Forms, Fluent Forms and Ninja Forms. Captcha, honeypot and password fields are never sent. You can ignore specific forms (e.g. newsletter).

= Three ways to send =

1. **No API (click-to-chat)**: works instantly, free, nothing to configure except your number. Customers send you their order from the thank-you page, and you reply in one click from the order screen.
2. **WhatsApp Cloud API (official, by Meta)**: fully automatic messages to the store owner and to customers, using your own WhatsApp Business number and approved message templates.
3. **CallMeBot (free)**: fully automatic messages to the store owner only, perfect for small shops.

= Features =

* Messages fully editable with placeholders: `{order_number}`, `{first_name}`, `{full_name}`, `{phone}`, `{address}`, `{items}`, `{total}`, `{payment_method}`, `{shipping_method}`, `{note}`, `{admin_url}`, `{site_name}`…
* WhatsApp formatting (*bold*, _italic_) and emojis.
* Smart phone number formatting (06 12 34 56 78 becomes +33 6 12 34 56 78, works with any country using the order country).
* Several store owner numbers.
* Choose which order statuses trigger the message (Processing, On hold…). Each order is sent only once.
* Background sending with Action Scheduler: checkout is never slowed down.
* Resend from the order actions menu.
* Every attempt is logged in the order notes and in WooCommerce > Status > Logs.
* Test button in the settings.
* Compatible with HPOS (High-Performance Order Storage).
* Translation ready. French included.

== External services ==

Commandly only contacts an external service if you choose one in **Commandly > Provider**. With the default "None" provider, no data leaves your site: the plugin only builds `https://wa.me/` links that the customer or the store owner opens themselves.

**WhatsApp Cloud API (Meta Platforms)**: used when the "WhatsApp Cloud API" provider is selected. When an order reaches one of the selected statuses, when a contact form is submitted (the form name and the submitted fields are sent), or when you click "Send a test message" or the "Send order on WhatsApp" order action), the plugin sends to `https://graph.facebook.com/` the recipient phone number and the message content (order number, customer name, address, items, total, payment method), or the template name and its parameters. Terms: https://www.whatsapp.com/legal/business-terms – Privacy policy: https://www.whatsapp.com/legal/privacy-policy

**CallMeBot**: used when the "CallMeBot" provider is selected, to notify the store owner only. The plugin sends to `https://api.callmebot.com/` the store owner phone number, your CallMeBot API key and the order message. Terms and privacy: https://www.callmebot.com/terms/ and https://www.callmebot.com/privacy-policy/

**wa.me (WhatsApp click-to-chat)**: the customer button and the admin buttons open `https://wa.me/` links in the visitor's browser. Nothing is sent by your server. Privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Installation ==

1. Upload the `commandly` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin. WooCommerce is optional (needed only for order notifications).
3. Go to **Commandly** in the admin menu, enter your WhatsApp number and save.
4. Optional: choose an automatic sending provider (WhatsApp Cloud API or CallMeBot) and fill in its credentials, then click "Send a test message".

== Frequently Asked Questions ==

= Is it free? =

Yes. The plugin is free. The click-to-chat mode and CallMeBot are free. The WhatsApp Cloud API is billed by Meta per conversation, with a free tier.

= Can I message customers automatically without a template? =

Meta only allows free text to a customer who wrote to your WhatsApp Business number in the last 24 hours. For other customers, create a message template in WhatsApp Manager (for example "order_confirmation" with 5 parameters) and enter its name in the settings.

= Which parameters are sent to my template? =

{{1}} first name, {{2}} order number, {{3}} total, {{4}} items (one line), {{5}} delivery address.

= Does it work without WooCommerce? =

Yes. Without WooCommerce, Commandly sends your contact form messages to WhatsApp. Order features appear automatically when WooCommerce is active.

= Does it slow down checkout? =

No. Messages are sent in the background with WooCommerce's Action Scheduler.

= Can I send to several store owner numbers? =

Yes, separate them with commas. CallMeBot only sends to the first number because its API key is tied to one number.

= Is it an official WhatsApp product? =

No. Commandly is an independent plugin and is not affiliated with or endorsed by WhatsApp or Meta. WhatsApp is a trademark of Meta Platforms, Inc.

== Screenshots ==

1. Settings page: numbers, provider, statuses and messages.
2. "Send my order on WhatsApp" button on the order received page.
3. WhatsApp box on the order screen.
4. Order message received by the store owner on WhatsApp.

== Changelog ==

= 1.1.0 =
* New: contact form notifications (Contact Form 7, WPForms, Elementor Pro, Gravity Forms, Fluent Forms, Ninja Forms).
* WooCommerce is now optional.
* New top-level "Commandly" admin menu.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Adds WhatsApp notifications for contact forms. WooCommerce is now optional.

