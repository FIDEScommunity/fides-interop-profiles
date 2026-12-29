=== FIDES Interop Profile Matrix ===
Contributors: fideslabs
Tags: fides, interoperability, profiles, comparison, matrix, diip, haip
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.5.4
License: Apache-2.0
License URI: https://www.apache.org/licenses/LICENSE-2.0

Interactive matrix comparison of interoperability profiles (DIIP, HAIP, EWC, Swiyu).

== Description ==

The FIDES Interop Profile Matrix plugin provides an interactive comparison matrix for interoperability profiles used in the digital identity ecosystem.

**Features:**

* Side-by-side comparison of multiple interop profiles
* One server-rendered comparison table with sticky profile headers
* Phones: capability column plus the profile columns that fit, with arrows and swipe
* Glossary definitions and profile notes in an accessible dialog
* Links to the wallet and relying party catalogs, filtered by profile
* FIDES community theme integration

**Supported Profiles:**

* DIIP (Digital Identity Interoperability Profile)
* HAIP (High Assurance Interoperability Profile)
* EWC (European Wallet Consortium)
* Swiyu (Swiyu Interoperability Profile)

Data is automatically fetched from the FIDES GitHub repository and cached locally for optimal performance.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/fides-interop-matrix/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Use the shortcode `[fides_interop_matrix]` on any page

== Frequently Asked Questions ==

= How do I display the matrix? =

Simply add the shortcode `[fides_interop_matrix]` to any page or post.

= Can I filter which profiles are shown? =

Yes, use the `profiles` attribute:
`[fides_interop_matrix profiles="diip-v5,haip-v1"]`

= Can I change the theme? =

Yes, use the `theme` attribute with values: fides, light, or dark.
`[fides_interop_matrix theme="dark"]`

= Where does the data come from? =

Profile data is automatically loaded from the FIDES GitHub repository at:
https://github.com/FIDEScommunity/interop-profiles

= Is the data cached? =

Yes, the plugin includes a local fallback for optimal performance and reliability.

== Screenshots ==

1. Desktop matrix view with side-by-side comparison
2. Mobile tab-based view
3. Capability detail with tooltip

== Changelog ==

= 1.5.4 =
* [fides_catalog_contribute catalog="interop"] supplies the GitHub contribution card. [fides_catalog_about catalog="interop"] replaces the plugin About section and keeps the footnote under the comparison.

= 1.5.3 =
* The default Learn more destination is the Learn page about credential formats and interoperability. An editor-chosen destination stays in charge.

= 1.5.2 =
* New shortcode attribute `learn`: an existing Learn more destination stays in charge of the button.
* New shortcode attribute `about="note"` for pages with their own "About the comparison" text.
* While no catalog address is saved, the catalog links stay on this site.
* White page frame and editorial styling for converted pages.

= 1.5.1 =
* Keep the theme header and footer by default. The FIDES site shell is now opt-in per site through a filter.

= 1.5.0 =
* Built-in "Learn more" button next to the introduction, unless the page content already links to that Learn article.
* Breadcrumb uses the catalog breadcrumb styling; "Tools & API" links to an overview page only when one exists.
* Shared functions for catalog plugins: fides_interop_profile_url(), fides_interop_profile_id() and fides_interop_profile_value_html(). They use stored profile data only.

= 1.4.1 =
* Phones: with Differences only and profiles outside the view, a short line says that all selected profiles are compared.
* Protocol rows read OpenID4VCI and OpenID4VP on every screen size.

= 1.4.0 =
* Status icons for Supported, Not supported and Not provided.
* Compact phone comparison with a status legend.
* New row filter: Differences only.
* Only an explicit `false` is shown as Not supported; unknown values show as Not provided.

= 1.3.0 =
* New FIDES catalog design with site shell, introduction, profile selector and closing note.
* The comparison is rendered on the server. Profile data and the glossary are now loaded by WordPress (GitHub first, last good copy, bundled snapshot) instead of by the browser.
* Phones compare two profiles side by side where they fit, with a profile dialog.
* Deeplinks: `?profile=<profile id>`.
* "Select All" is removed; the row buttons are now an "All rows" / "Supported rows only" list.
* Design dependency: `fides-community-tools-tiles` (site shell, design system and CX styles).

= 1.2.14 =
* Open the matrix on DIIP v5, EUDI Wallet ARF and HAIP v1. A selection saved before this version is not restored, so the new default is what visitors see.
* Interop profile glossary terms point to the FIDES Interop Profiles page.

= 1.2.13 =
* Resync the bundled fallback `assets/vocabulary.json` with glossary 1.13.0 (EUDI Wallet ARF 3.0.0). No existing keys were removed or renamed. The live glossary on GitHub `main` stays the primary source.

= 1.2.12 =
* Resync the bundled fallback `assets/vocabulary.json` with glossary 1.12.2: the European Unique Identifier, QERDS (both entries), EU Company Certificate and Single Digital Gateway now describe their European Business Wallet link as part of the Commission proposal. No keys were removed or renamed. The live glossary on GitHub `main` stays the primary source.

= 1.2.11 =
* Refresh the bundled fallback `assets/vocabulary.json` from the published glossary source (1.12.1): updated descriptions (including the European Business Wallet, described as a Commission proposal) and 19 added terms. No existing keys were removed or renamed. The live glossary on GitHub `main` stays the primary source.

= 1.2.10 =
* Keep a 12-hour browser cache of GitHub profile data so an outage does not immediately fall back to the bundled snapshot.

= 1.2.9 =
* Show a notice when GitHub profile data is unreachable and the plugin snapshot is used. GitHub fetches now time out after 4 seconds.

= 1.2.8 =
* Version bump; vocabulary includes vcFormat term for catalog tooltips.

= 1.0.0 =
* Initial release
* Desktop matrix view with sticky columns
* Mobile responsive tab view
* Support for DIIP, HAIP, EWC, Swiyu profiles
* Visual indicators (✓, ✗, ⚠)
* Tooltip support for notes

== Upgrade Notice ==

= 1.2.8 =
Maintenance release (vocabulary alignment).

= 1.0.0 =
Initial release of the FIDES Interop Profile Matrix plugin.

== About FIDES ==

FIDES Labs BV develops open standards and tools for digital identity interoperability.

Website: https://fides.community
GitHub: https://github.com/FIDEScommunity
