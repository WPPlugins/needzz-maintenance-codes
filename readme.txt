=== NeedZZ Maintenance Codes ===
Contributors: needzz
Donate link: https://wordpress.needzz.ro
Tags: maintenance mode, access code, client preview, early access, private site
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lock your site and hand out access codes: each code has its own usage limit and a link you can share, so chosen visitors get in without an account.

== Description ==

Most maintenance plugins either close the site to everyone or let people in with one shared password or bypass link. This plugin is built around individual access codes instead. You give a code to each client, tester or early customer, and you decide how many times each code can be used, see which ones were used, and turn any of them off without affecting the others.

Typical uses:

* An agency shows an unfinished site to a client without creating a WordPress account for them.
* A shop opens a sale early for customers who received a code by email, using codes imported in bulk.
* A team runs a private beta where every tester has their own code.

Everyone else sees a 503 maintenance page. Administrators always see the site. After a code is accepted, the visitor gets a signed cookie that cannot be forged. Every feature in this plugin works without a license.

* Generate up to 1000 random codes at once or add your own, each with a maximum number of uses.
* Copy a link for any code; opening it unlocks the site.
* Put a form on the maintenance page with the `[bfcodes_form]` shortcode, so visitors can type their code.
* See how often each code was used and from which IP addresses.
* Import a list of codes and export all codes to CSV.
* IP whitelist and paths that stay reachable without a code.
* Cookie duration setting.
* Rate limiting of failed code attempts.
* Design the maintenance page in the WordPress editor or, if Elementor is installed, in Elementor.

A separate NeedZZ Maintenance Codes Pro add-on, sold at [wordpress.needzz.ro](https://wordpress.needzz.ro/product/needzz-maintenance-codes), adds access code analytics. It is a different plugin; nothing in this plugin is locked.

== Installation ==

1. Upload to `/wp-content/plugins/needzz-maintenance-codes/`, or install from Plugins → Add New.
2. Activate and open NeedZZ → Maintenance.

== Frequently Asked Questions ==

= Does it block search engines? =

Maintenance mode sends HTTP 503 and noindex.

= How do visitors enter a code? =

Send them the link from the Codes tab, or add the `[bfcodes_form]` shortcode to the maintenance page so they can type it.

= Can I put scripts on the maintenance page? =

No. The page allows the same HTML as a post, plus forms and embedded frames. Scripts and style tags are removed; inline styles work. For more design freedom, build the page with Elementor.

= Can I keep some pages public? =

Yes. Add their paths under Settings → Allowed paths.

== Changelog ==

= 2.3.0 =
* Added the `[bfcodes_form]` shortcode, a form where visitors type their access code.
* Security: the maintenance page and its preview are now filtered when shown, so scripts cannot run in them.
* Fixed codes that stopped counting uses after many different IP addresses.
* Options, tables, AJAX actions and classes use the bfcodes prefix. Existing settings and codes are moved automatically.
* Removed the bundled Bootstrap library, which was not needed.

= 2.2.0 =
* Every feature in the plugin is now free: bulk import, CSV export, IP whitelist, allowed paths, cookie duration and the Elementor page.
* Fixed the bulk import form, which did not import anything.
* Analytics and the license screen moved to the separate NeedZZ Maintenance Codes Pro add-on.
* Removed the daily license check.

= 2.1.0 =
* WordPress 7.1 headers
* HMAC access cookie
* Local vendor assets

== Upgrade Notice ==

= 2.3.0 =
Settings and codes are moved to new names automatically. Scripts and style tags in the maintenance page content are no longer shown. If you use the Pro add-on, update it to 1.0.1.

= 2.2.0 =
All features of this plugin are now free. For analytics, install the NeedZZ Maintenance Codes Pro add-on; your existing license works there.

== Privacy ==

Access codes are stored in your WordPress database, and together with the IP addresses that used them. Failed attempts are counted per IP address in transients to limit guessing. The plugin makes no requests to external servers.

== License ==

GPLv2 or later.
