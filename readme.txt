=== MAVRK Replies ===
Contributors: mavrkai
Tags: chatbot, ai chatbot, live chat, customer support, booking
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI chat for your site that answers visitors from your own website content and takes booking requests. Free for 50 conversations a month.

== Description ==

MAVRK Replies puts an AI chat bubble on your WordPress site. Visitors ask it what they would ask you at the counter (what you offer, what it costs, when you are open, where you are) and it answers from the pages already on your website. When someone wants to book or leave a message, it takes their details and passes them to you.

**What the plugin does**

* Adds the MAVRK Replies chat widget to every page of your site with the same one-line embed you could paste by hand.
* Lets you set a brand colour, pin a light or dark theme, and optionally show the widget inside wp-admin.
* Prints nothing at all until you save an App ID.

**What it does not do**

* It does not change your theme, templates or content.
* It stores only its own settings in your WordPress database.

**You need a MAVRK account**

The chat is a hosted service from MAVRK (https://mavrk.ai). You create an account, give MAVRK your website address so it can read your public pages, and copy your App ID into this plugin.

The account is free for up to 50 conversations a month, with no card. On the free plan the chat shows a small "Powered by MAVRK Replies" link. A paid plan removes the monthly limit and that link. Current prices are at https://mavrk.ai/pricing.

== External services ==

This plugin connects to MAVRK (https://mavrk.ai), the service that provides the chat. Without it the plugin does nothing.

* **What is loaded and when:** once you have saved an App ID, every front-end page loads the widget script from https://mavrk.ai/widget.js. If you tick "Admin pages", it also loads inside wp-admin. Nothing is loaded before an App ID is saved.
* **What is sent:** loading the script sends the visitor's IP address and browser details to MAVRK, as any web request does, together with your App ID and the address of the page. When a visitor uses the chat, the messages they type, and any name or contact details they choose to give, are sent to MAVRK and passed to you as the site owner.
* **Where it is processed:** conversations are processed and stored on MAVRK's servers, not in your WordPress database.

MAVRK's terms of service: https://mavrk.ai/terms
MAVRK's privacy policy: https://mavrk.ai/privacy

== Installation ==

1. In your WordPress admin go to Plugins → Add New, search for "MAVRK Replies", then click Install Now and Activate.
2. Go to Settings → MAVRK Replies and paste your App ID. Find it at https://mavrk.ai/receptionist: it is the `data-mavrk-app` value in the embed code on your Website widget card and looks like `app-1a2b3c4d`.
3. Save. The chat bubble appears bottom-right on your site.

No MAVRK account yet? Create a free one at https://mavrk.ai/ai-chatbot-for-wordpress.

== Frequently Asked Questions ==

= Where do I find my App ID? =

Sign in at https://mavrk.ai/receptionist, open the Website widget card and copy the `data-mavrk-app` value from the embed code. It looks like `app-1a2b3c4d`.

= What does it cost? =

The plugin is free. It requires a MAVRK account, which is free for up to 50 conversations a month with no card. Paid plans remove the limit and the "Powered by MAVRK Replies" link. Current prices are at https://mavrk.ai/pricing.

= What happens when the free conversations run out? =

The chat bubble stops showing for the rest of the month and comes back on the 1st. Nothing else on your site changes.

= Will it slow my site down? =

It adds one small script that loads asynchronously, after your page has rendered. The chat opens in a separate frame only when a visitor clicks the bubble.

= Does it change my theme? =

No. The plugin adds the chat bubble and nothing else. Your theme, templates and pages are untouched.

= Does it work with page builders and caching plugins? =

Yes. It is a normal WordPress-enqueued script, so page builders and caching plugins treat it like any other. If your optimisation plugin has a "delay JavaScript" option, exclude `mavrk.ai/widget.js` from it so the bubble shows as soon as the page loads.

= Can I use it on more than one site? =

Yes. Each site uses its own App ID from your MAVRK account.

= How do I remove it? =

Deactivate the plugin and the bubble disappears straight away. Deleting the plugin also removes its settings from your database.

== Changelog ==

= 1.1.0 =
* Renamed from MAVRK Front Desk to MAVRK Replies. Settings saved by 1.0.0 keep working.
* Updated wording for the free plan.

= 1.0.0 =
* Initial release: settings page (App ID, brand colour, theme, admin pages) and the one-line widget embed.

== Upgrade Notice ==

= 1.1.0 =
The plugin is now called MAVRK Replies. Your saved settings carry over.
