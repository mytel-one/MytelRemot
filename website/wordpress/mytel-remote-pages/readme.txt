=== MyTel Remote Pages ===
Contributors: mytel-one
Tags: remote desktop, remote support, self-hosted, rustdesk, cortendesk
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Text Domain: mytel-remote-pages
Stable tag: 1.0.0
License: AGPL-3.0-or-later
License URI: https://www.gnu.org/licenses/agpl-3.0.html

The MyTel Remote product pages on the MyTel.one website: overview, download center, help and security, in Persian and in English.

== Description ==

MyTel Remote is a self-hosted remote desktop and remote support platform under the MyTel.one brand. This plugin serves its four product pages on the company site:

* `/remote/` — the product overview
* `/remote/download/` — the download center
* `/remote/help/` — self-hosting, installation guide, compatibility and FAQ
* `/remote/security/` — security, supported versions and how to report a problem

The English pages are under `/remote/en/`. The base address can be changed with the constant `MYTEL_REMOTE_SLUG`.

Each page can also be embedded with the shortcode `[mytel_remote page="download" lang="fa" schema="no"]`.

**What it does not do:** it creates no post, no table, no REST route; it loads no script; it has no settings besides its own addresses. Uninstalling removes the settings, the cached answer and what the plugin keeps in mind about releases.

**Download center:** the download page reads the public GitHub Releases API of the repository that is set, at most two requests every fifteen minutes, without a token. "Latest release" is the newest release that is not a pre-release, however old it is; a pre-release is shown, with its label, only while there is none. While no release exists it says so and links to the releases page.

== Installation ==

1. Install as any plugin (upload the zip, or copy the folder `mytel-remote-pages` into `wp-content/plugins/`) and activate it.
2. Visit **Settings > MyTel Remote** once: the addresses of the documentation, the security policy and the support page, and the default language.
3. Open `/remote/download/` once. The other pages never wait for GitHub; they show what the download page last cached.
4. If a page answers 404: visit **Settings > Permalinks** and save, so that the addresses are refreshed.

== Frequently Asked Questions ==

= The pages show "The list of releases could not be loaded" =

GitHub did not answer within eight seconds altogether (two requests at most), or it is limiting the requests of the server. The plugin tries again after five minutes; nothing is shown that is not in the answer of GitHub.

= Where do the translations come from? =

From `languages/`: a complete Persian and a complete English catalog. Both languages always work, whatever the language of the site is.

== Changelog ==

= 1.0.0 =

* The four pages, in Persian and in English, with the download center that reads the public releases of GitHub.
