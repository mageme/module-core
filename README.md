# MageMe Core for Magento 2

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mageme/module-core.svg?style=flat-square)](https://packagist.org/packages/mageme/module-core)
[![Packagist Downloads](https://img.shields.io/packagist/dt/mageme/module-core.svg?style=flat-square)](https://packagist.org/packages/mageme/module-core)
[![Magento](https://img.shields.io/badge/Magento-2.4.x-EE672F.svg?style=flat-square)](https://magento.com)
[![PHP](https://img.shields.io/badge/PHP-7.4%20–%208.5-777BB4.svg?style=flat-square)](https://php.net)
[![License](https://img.shields.io/badge/license-MageMe%20EULA-blue.svg?style=flat-square)](https://mageme.com/license/)

Foundation module for all [MageMe extensions](https://mageme.com) for Magento 2. Provides the shared infrastructure used across the MageMe product family: license activation, the admin module ecosystem panel, news feed integration, and shared utility libraries.

`mageme/module-core` is normally installed automatically as a dependency when you add any other MageMe extension. You rarely need to install it on its own.

## Updating to 2.2.3

### Behind Cloudflare or Fastly? Choose your proxy provider after the update

MageMe modules now take the visitor IP address that a proxy passes on only from the proxy provider you choose, your
own trusted proxies and the server itself. **No provider is chosen by default.** Behind Cloudflare or Fastly without
a choice, form submissions, quote requests and price requests are saved with the address of the provider's server
instead of the visitor's.

Proxy Provider takes one of four values: **None** (the default: no CDN), **Cloudflare**, **Fastly**, or **Custom**
(no CDN, only your own proxies listed in Trusted Proxies).

- **EasyQuote, HidePrice Pro, and WebForms without a Network group:**

  ```bash
  bin/magento config:set mageme/network/proxy_provider cloudflare   # or fastly
  ```

- **WebForms with a Network group** under Stores › Configuration › WebForms › Developer: choose the provider in Proxy
  Provider there. Until the WebForms settings are first saved, that field follows and shows the choice made with the
  command above (or the list set for Core); saving any WebForms settings stores the shown choice as WebForms' own, and
  a later command no longer reaches WebForms. None saved there trusts no proxy list at all.

A provider chosen with the command applies to EasyQuote, HidePrice Pro and WebForms alike, until a module saves a
choice of its own.

**Your own load balancer, or a proxy on another machine or in another Docker container:** list it with
`bin/magento config:set mageme/network/trusted_proxies "10.0.0.0/8"` or in Trusted Proxies of the WebForms Network
group, and make it append the address it received the request from to `X-Forwarded-For`. Without a CDN in front of
it, leave Proxy Provider at None for the command, or choose Custom in WebForms. Behind Cloudflare or Fastly, choose the
provider as well: the field then holds your proxy that stands behind the provider. A list saved in Core 2.2.0–2.2.2
keeps working.

**Not affected:** stores that visitors reach directly, stores with only Varnish or nginx on the same server, and EU
Withdrawal, which reads the visitor address on its own.

The MageMe › Network section has left the admin; the setting stays, set by command. This update also stops a
visitor from choosing the saved address.

**How to check.** Send a test form or request from the storefront, then open it in the admin and look at
**Sent from IP**:

- WebForms: the submission (with Save Customer IP Addresses on); the submissions grid has a hidden Sent from IP
  column.
- EasyQuote: Sales › EasyQuote › Requests.
- HidePrice Pro: Sales › HidePrice › Price Requests.

The address of the device you sent it from means the setup is right. An address of your provider (Cloudflare lists its networks at cloudflare.com/ips) or of
your load balancer means the provider or the proxy is not set up yet.

**Known limitation.** While your server can be reached directly, another customer of the same provider can send
requests through it with an address of their choosing. See
[Known limitation](#proxy-provider-and-trusted-proxies-no-admin-fields) below for how to close this.

## What it provides

- **License management** — activate, deactivate, and verify MageMe extension licenses against `license.mageme.com` from each module's admin configuration section. Every request (activate, deactivate, check) sends the serial, the module name and its installed version, the store base URL, the Magento version and edition, the platform code (M2CE or M2EE) and the access token from the last activation, if there is one. The check runs from a cron job that looks every 5 minutes; each installation checks at its own minute of the hour, once a day per license (hourly while the installed version is not covered, right away after a module version changes, less often after failures), so admin pages never call the license server; "Recheck License Status" asks at once. Without a working cron the stored verdict stays as it was until a recheck or a new activation. The automatic check does not switch a license off, and neither does "Recheck License Status", whatever the license server answers: only Deactivate does. A granted check refreshes the support date and the version coverage, and the recheck says why the server did not grant the license.
- **Version coverage** — a license covers the module versions released before it expired. When the installed version is newer, one message in the admin notifications inbox (and a warning in the module's settings panel) says how to get it covered: renew the license, accept the license agreement of a free upgrade (the panel has an Accept and Upgrade button), or activate a production license instead of a development one; the storefront is not affected. There is one such message per module: a newer uncovered version replaces it, and it is marked read once the version is covered or the license is deactivated. The message links to the renewal page of the serial, so the serial is visible to every admin who may read the inbox. Other MageMe modules can read the verdict through `MageMe\Core\Api\LicenseCoverageInterface`. A free upgrade to a new product generation is finished by accepting its license agreement: `GenericLicenseHelper::acceptUpgrade()` behind the POST `core/license/acceptUpgrade` (ACL `MageMe_Core::license_accept_upgrade`, Administrators only by default) sends it for the module's serial and stores the new verdict.
- **Module ecosystem panel** — admin block injected into every MageMe module's configuration page. Shows the product family overview, installed add-ons, available updates, license status, and quick links to Renew, Get Pro, or Buy.
- **News feed** — surfaces MageMe announcements in the Magento admin notifications inbox through Magento's standard `AdminNotification` infrastructure.
- **Shared utilities** — locale-aware date and time formatting, visitor IP detection through proxies (see below), static asset content inlining, area detection helpers, and a self-sizing admin multiselect form field.
- **Bundled JS libraries** — SweetAlert2 and Tingle modal, kept for older MageMe modules (see [Third-party libraries](#third-party-libraries-deprecated-kept-for-older-modules-removal-in-core-30)).

## Data sent with the news feed

The news-feed request (at most once an hour, and only while someone is using the admin panel) carries:

- the list of enabled MageMe modules with their versions;
- a random, pseudonymous installation identifier, generated once on the first request and stored in the `flag` table — it is not derived from your domain or any other store data, and it lets us count installations rather than requests;
- a pseudonymous fingerprint of the environment (a truncated hash of the base URL and installation date) — together with the identifier it shows when a store changes its domain or is copied to staging;
- the application mode (production, developer or default) and whether the `Magento_Company` module (the B2B suite) is enabled.

It tells us which extensions and versions are actually in use and lets announcements be limited to those extensions. The store domain, customer data, and order data are never sent. On our side the raw web-server logs are kept for 52 days; the aggregated statistics contain no IP addresses.

To turn it off (nothing is sent and no identifier is generated):

```bash
bin/magento config:set mageme/feed/send_modules 0
```

The identifier stays in the `flag` table if the module is removed; delete the `mageme_feed_installation_id` row to drop it.

## Visitor IP address and trusted proxies

MageMe modules record the visitor's IP address with submissions, quote requests and price requests. Core reads it the
same way for all of them. Forwarded headers are believed only when the connection comes from a trusted address, and
which addresses those are depends on two settings, Proxy Provider and Trusted Proxies:

- **No provider and no Trusted Proxies (default).** Proxy Provider is None, or Custom with an empty list. Only the
  server itself — `127.0.0.1` and `::1` — is trusted, so Varnish or nginx on the same machine works without setup.
  Every other request is stored with its connection address (`REMOTE_ADDR`).
- **A provider, no Trusted Proxies.** The provider connects to the server. A request from its published networks is
  believed: from Cloudflare its `CF-Connecting-IP` header is read; from Fastly, `X-Forwarded-For` (Fastly appends the
  address it saw there, while a `Fastly-Client-IP` header sent by the visitor reaches the server unchanged).
- **Trusted Proxies set.** Your own proxies (load balancer, Varnish in another container) connect to the server.
  With Custom (or None set for Core) only they are trusted, without a provider. With Cloudflare or Fastly the provider
  stands in front of them: Cloudflare or Fastly → your proxy → Magento. Only your proxies and the
  server itself may connect; a request that comes straight from the provider's networks goes round your proxy and is
  stored with its connection address. A listed proxy that is not in the provider's path (the provider still
  connects to the server directly) therefore stops the provider's requests from being believed: they are stored with
  the provider's address. Route the provider through your proxy, or leave Trusted Proxies empty.

From a trusted connection, `X-Forwarded-For` is read from the right, past your proxies, the provider's networks and
the server itself; the first address that is not one of them is the visitor. Behind your own proxy this is how the
Cloudflare visitor is found too: `CF-Connecting-IP` is not read there, because your proxy passes on whatever value a
visitor who reaches it directly sends, while it appends the address it saw to `X-Forwarded-For`. **Each proxy —
listed or on the server itself — must append the address it received the request from to `X-Forwarded-For`** (in nginx,
`proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for`) rather than pass the header on unchanged or replace
it. An entry that cannot be read (for example `unknown`) stops the walk and the connection
address is stored. A visitor cannot pick the IP that gets stored, and the result is always a valid IP address, or
empty when the connection address itself is missing.

### Proxy Provider and Trusted Proxies (no admin fields)

Core has no settings section in the admin. A module with its own Proxy Provider and Trusted Proxies settings (for
example WebForms › Developer › Network) passes their paths to `NetworkHelper::getRealIp()`. Modules without them read
these two paths, set with `bin/magento config:set` or in `app/etc/env.php`. While a module's own Proxy Provider has
no value, the module follows the provider and list set here, and its admin field shows what they amount to; saving the
module's settings section stores the shown choice as the module's own, and a later change here no longer reaches it.
A provider set here therefore applies to every module that reads the visitor address through Core: always to modules
without settings of their own, and to a module with its own until that module's settings are saved. None saved for a module trusts no list at all, neither the module's nor this
one: only the server itself. None set here keeps this list in effect, as in Core 2.2.0–2.2.2:

```bash
bin/magento config:set mageme/network/proxy_provider cloudflare   # none (default), cloudflare, fastly or custom
bin/magento config:set mageme/network/trusted_proxies "10.0.0.0/8"
```

```php
'system' => ['default' => ['mageme' => ['network' => [
    'proxy_provider'  => 'cloudflare',
    'trusted_proxies' => "10.0.0.0/8\n192.0.2.10",
]]]],
```

Proxy Provider takes `none`, `cloudflare`, `fastly` or `custom`, in lowercase. `custom` trusts no provider network,
only the Trusted Proxies list; without a list it works as `none`. Any other value is refused when it is saved in the
admin or with `config:set` at `mageme/network/proxy_provider`, listing the codes; a value written straight into
`env.php` that is not one of them counts as `none`.

Trusted Proxies takes IPv4 and IPv6 addresses and CIDR ranges, separated by new lines, spaces, commas or semicolons. A list with an
entry that is neither is refused when it is saved in the admin or with `config:set` at
`mageme/network/trusted_proxies`, naming the line; a value written
straight into `env.php` is not checked, and its unreadable entries are ignored. A list entered in Stores ›
Configuration in Core 2.2.0–2.2.2 stays in effect. A module's own list replaces this one; while the module's list is
empty, this one applies. A module's list that holds no valid entry at all trusts no proxy of its own — it does not
fall back to this list. A list that is set without one valid entry, here or in a module, still counts as set: it
trusts no proxy and no direct request from the provider, only the server itself.

A proxy in another container or on another machine (Varnish in its own Docker container, a load balancer) is not "the
server itself": list its address.

`config:set` does not check a module's own paths, `webforms/general/proxy_provider` and
`webforms/general/trusted_proxies`: Magento skips the check for a setting whose admin field stores it under another
path (`config_path`). An unknown provider code saved there works as None saved for the module: no list applies, only
the server itself is trusted. List entries that are neither an address nor a range are ignored there, as in `env.php`.
The admin field checks both. `bin/magento config:set webforms/general/proxy_provider ""` stores no value, so WebForms
follows the provider set here again.

The provider networks are built into Core and change only with a Core release: Cloudflare as published at
cloudflare.com/ips on 29.11.2026, Fastly as published at api.fastly.com/public-ip-list on 02.12.2026. A request from
a network the provider adds later is treated as an ordinary visitor: the address of the provider's node is stored
until Core is updated.

**Known limitation.** A chosen provider is trusted for every request from its networks, whichever of its customers
sent it. While your server is reachable directly, another customer of the same provider can send requests to it
through the provider — a Cloudflare Worker that fetches a server outside Cloudflare sets `CF-Connecting-IP` itself —
and the visitor address those requests carry is not under your control. The same holds for your own proxy behind the
provider: a request that reaches it from the provider's networks is believed, so the proxy, like the server, should
accept only the provider's traffic. Three ways to close this, from the simplest:

1. A firewall that accepts connections to the server (or your proxy) only from the provider's networks. This stops everyone outside
   the provider, not other customers of it.
2. Cloudflare Authenticated Origin Pulls with your own certificate, so the server accepts only Cloudflare connections
   made for your zone.
3. Cloudflare Tunnel, so the server accepts no inbound connections at all.

Fastly appends the visitor's address to `X-Forwarded-For` only on TLS connections of VCL services; behind a Fastly
Compute service, or with plain HTTP between the visitor and Fastly, the stored address is whatever the right end of
that header says.

## Third-party libraries (deprecated, kept for older modules; removal in Core 3.0)

| Library | Version | License | RequireJS name |
|---|---|---|---|
| [SweetAlert2](https://sweetalert2.github.io) | 8.5.0 | MIT, © 2014 Tristan Edwards & Limon Monte | `swal` |
| [tingle.js](https://tingle.robinparisi.com) | 0.15 | MIT, © 2015 Robin Parisi | `tingle` |

Older MageMe modules still load them, so they stay in Core 2.x with their license notices. Core's own admin UI no
longer uses them; new code uses `MageMe_Core/js/dialog`. They will be removed in Core 3.0.

## Requirements

- Magento 2.4.x (Open Source or Commerce)
- PHP 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, or 8.5
- PHP `curl`, `intl`, and `json` extensions

## Installation

In most cases `mageme/module-core` is pulled in automatically as a dependency of another MageMe extension. To install it standalone:

```
composer require mageme/module-core
bin/magento setup:upgrade
bin/magento cache:flush
```

## MageMe extensions that depend on this module

[**MageMe WebForms 3**](https://mageme.com/magento-2-form-builder.html) — Magento 2 form builder with conditional fields, multi-step layouts, file uploads, approval workflows, and a full integration stack:

- Salesforce — create leads with campaign tracking
- HubSpot — sync contacts, companies, and tickets
- Zoho CRM & Desk — create leads and helpdesk tickets
- Freshdesk — support tickets with agent routing
- Zendesk — tickets with custom field types
- Klaviyo — profiles and email lists
- Mailchimp — audience subscriptions
- Zapier — connect forms to 7000+ apps

[**MageMe Hide Price**](https://mageme.com/magento-2-hide-price-extension.html) — control catalog visibility. Hide prices and the Add to Cart button from specific customer groups or per-product, with optional replacements: a sign-in button, an info alert, or a Request a Price form that emails the admin and the customer.

[**MageMe EasyQuote**](https://mageme.com/magento-2-quote-extension.html) — B2B request-a-quote workflow. Customers submit quote requests from the cart, admins respond with custom per-item pricing, volume tiers, custom shipping, and discounts. Full quote lifecycle, two-way messaging thread with attachments, PDF and CSV export, GraphQL and REST APIs.

[**MageMe EU Withdrawal**](https://mageme.com/magento-2-withdrawal-button-extension.html) — EU consumer right-of-withdrawal compliance. Adds the statutory "Withdraw from Contract" flow for B2C distance and off-premises contracts under Article 11a of Directive 2011/83/EU (as amended by Directive (EU) 2023/2673), effective 19 June 2026. Customers withdraw within the 14-day cooling-off period, with full audit trail, evidence capture, and admin approval workflow.

See the full catalog at [mageme.com](https://mageme.com).

## Custom Magento development

Need a feature an extension doesn't cover, or a bespoke Magento build? MageMe takes on custom extension development and integration work.

→ **[Custom Magento development](https://mageme.com/magento-services/custom-development)**

## Support

- Documentation: [docs.mageme.com](https://docs.mageme.com)
- Bug reports and feature requests: [GitHub Issues](https://github.com/mageme/module-core/issues)

## License

Governed by the **MageMe End User License Agreement** ([mageme.com/license](https://mageme.com/license/)). Distributed free of charge as the shared foundation for MageMe extensions. The admin panel uses icons from [Phosphor](https://phosphoricons.com) (MIT) and [Lucide](https://lucide.dev) (ISC).

---

**MageMe** builds Magento 2 and Adobe Commerce extensions for B2B merchants — form building, quoting, catalog control, and EU compliance.