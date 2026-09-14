=== FloraSelector ===
Contributors: ollicom
Tags: plants, garden, plant advisor, climate, flora
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Climate-based plant advisor for gardens, balconies and planters.

== Description ==

FloraSelector helps visitors find suitable plants for their garden, balcony or planter based on local climate and growing conditions.

Visitors can enter their preferences and growing conditions, and FloraSelector recommends matching plants from the available plant database.

The Free edition includes:

* Climate-based plant recommendations
* Built-in postal-code climate support for Belgium, the Netherlands, Germany and France
* Standard FloraSelector plant database
* Standard FloraSelector image repository
* Plant safety information
* Automatic and manual plant combinations
* Plant quantity calculations
* Unlimited custom plants
* Unlimited custom images
* FloraSelector interface in Dutch, English, German and French
* Support for additional regional data through FloraSelector add-ons

FloraSelector is a complete standalone plugin and does not require a license.

FloraSelector Affiliate and FloraSelector Pro are separate commercial editions distributed outside WordPress.org. Their premium implementation and commercial licensing functionality are not included in FloraSelector Free.

= External service =

FloraSelector can download its standard Core plant images from:

https://assets.floraselector.com/core/images/

This external asset service is used only when a WordPress administrator explicitly loads the Core image catalogue, verifies image links, or imports standard FloraSelector images from the plugin's Repository screen.

The plugin requests only the public image files needed for the standard 73-plant Core catalogue. It does not send visitor profiles, plant-advisor answers, frontend postal codes, analytics data or commercial license information.

Imported Core images are registered as WordPress Media Library attachments, with the image files stored under `wp-content/uploads/floraselector/core/`.

Storage/CDN provider: Cloudflare R2. Service owner: Ollicom Belgium / FloraSelector.com.

FloraSelector privacy policy: https://floraselector.com/privacy-policy/

FloraSelector Terms of Service: https://floraselector.com/floraselector-terms-of-service/

Cloudflare privacy policy: https://www.cloudflare.com/privacypolicy/

Cloudflare website terms: https://www.cloudflare.com/website-terms/

= Privacy =

FloraSelector does not include analytics or user tracking.

Frontend plant-advisor input is processed by the plugin for the recommendation and is not sent to the FloraSelector Image Repository.

The only built-in external network functionality is the administrator-initiated standard image download and link check described above.

= Commercial editions =

An informational page in the FloraSelector administration menu explains the separately distributed Affiliate and Pro editions and links to FloraSelector.com. This information is shown only in the plugin administration area and does not add promotional links to the public website.

== Installation ==

1. Install and activate the FloraSelector plugin.
2. On activation, FloraSelector automatically creates a public `FloraSelector` page containing the plant advisor.
3. Go to `FloraSelector > 1. Import images` and load the Core image catalogue.
4. Import the missing standard plant images into your WordPress Media Library.
5. Go to `FloraSelector > 2. Create pages` to verify or manage the FloraSelector page.
6. Open the FloraSelector page and test the plant advisor.

The standard plant database, postal-code data and climate data are already included with the plugin. No license is required for FloraSelector Free.

== Screenshots ==

1. FloraSelector plant advisor: visitors enter their location and growing conditions to receive climate-based plant recommendations.
2. Climate and growing-condition selection, including sunlight, soil moisture, wind exposure, planting type, hardiness and flowering preference.
3. Create a planting combination manually from the recommended plants or let FloraSelector automatically create a suitable combination and calculate plant quantities.
4. Planting combination with calculated quantities, placement guidance, plant images, match scores and relevant plant characteristics.
5. Plant climate data management with climate preferences for temperature, winter conditions, heat, rainfall, water needs, drought, waterlogging and wind.
6. Multilingual FloraSelector visitor interface with Dutch, English, German and French language support, shown here in German.

== Frequently Asked Questions ==

= Does FloraSelector require a license? =

No. FloraSelector Free is fully functional without a license.

= Does FloraSelector send visitor data to FloraSelector.com? =

No. Frontend plant-advisor answers and visitor data are not sent to FloraSelector.com or the FloraSelector Image Repository.

The built-in external asset connection is used only when a WordPress administrator explicitly loads the Core image catalogue, verifies image links, or imports standard plant images.

= Are Affiliate and Pro features locked inside FloraSelector Free? =

No. FloraSelector Affiliate and FloraSelector Pro are separate commercial editions distributed outside WordPress.org. Their premium implementation and licensing functionality are not included in FloraSelector Free.

= How many custom plants and images can I add? =

FloraSelector Free supports unlimited custom plants and unlimited custom images.

== Changelog ==

= 1.0.3 =
* First public WordPress.org release of FloraSelector.
* Added complete Dutch, English, German and French language support for the FloraSelector interface.
* Added separate visitor and administration language settings and a frontend language selector.
* Added translated plant names and content from the maintained FloraSelector translation dataset.
* Updated the Free, Affiliate and Pro information page with the current feature comparison and commercial edition information.
* Clarified that customer accounts and saved projects are available only in FloraSelector Pro.
* The automatically created FloraSelector page now uses the `floraselector` slug, with `floraselector-planten` as a fallback when the preferred slug is already in use.
* Moved standard Core image delivery to the FloraSelector Cloudflare R2 asset service.
* Removed the previous runtime catalogue scan from the Free image workflow.
* Standard Core images are imported into the WordPress Media Library and stored under `uploads/floraselector/core/`.
* Existing image filenames and stable plant IDs are preserved.

= 1.0.2 =
* Hardened backup restore: uploaded backup values are never PHP-deserialized.
* New backups store JSON-native option values (backup format 3).
* Legacy backups containing serialized option values are rejected safely.

= 1.0.1 =
* WordPress.org review compliance update: enqueued admin assets, hardened backup restore, corrected writable storage, source documentation and external-service disclosure.

= 1.0.0 =
* Initial development release of FloraSelector Free.
* Standalone Free edition without commercial licensing code.
* Includes the core plant advisor, climate data, standard plants and repository integration.

== Source code ==

The JavaScript and CSS shipped in this plugin are the human-readable source files used directly by WordPress. They are not generated by npm, webpack, a minifier, or another build tool, and no build step is required. In particular, `assets/app.js` is the maintained source file itself.
