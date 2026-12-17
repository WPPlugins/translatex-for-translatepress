=== TranslateX for TranslatePress ===
Contributors: edo888
Tags: translate, translatepress, translation, google translate, translator
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Author URI: https://translatex.com

Integrate the TranslateX automatic translator API with the TranslatePress plugin for seamless, neural machine translations.

== Description ==

This plugin connects the [TranslateX automatic translator API](https://translatex.com), a powerful neural machine translation engine, directly into TranslatePress, allowing you to effortlessly translate your content with advanced automation.

== External services ==

This plugin connects to TranslateX API to obtain translations.

It sends the original text strings you choose to translate every time there is a translation request from TranslatePress (e.g., every time TranslatePress discovers new content).
The data is transmitted over a secure HTTPS connection to api.translatex.com and processed on TranslateX servers located in the United States and the European Union.

This service is provided by "GTranslate, Inc.": [Terms of Service](https://translatex.com/terms), [Privacy Policy](https://translatex.com/privacy-policy)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/translatex-for-translatepress` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress
1. Navigate to Settings &rarr; TranslatePress &rarr; Automatic Translation, select the TranslateX engine, and enter your TranslateX API key
1. (Optional) To prevent TranslatePress's default daily limits, either disable the "Limit machine translation / characters per day" option or increase the limit significantly (e.g., 100x)

== Frequently Asked Questions ==

= Do I need to register to get a TranslateX API key? =
Yes, registration is required. You can sign up on our website: [translatex.com](https://translatex.com)

= Is it free? =
Yes, we have a Free plan for personal or non-commercial sites. For commercial projects or bigger needs, upgrade to a premium plan.

= Which version of TranslatePress is required to use TranslateX? =
We have tested TranslateX starting from TranslatePress version 2.9.16. The plugin works with both the free and paid versions of TranslatePress.

= It doesn't work, what to do? =
Please check [Translatex for TranslatePress Forum](https://wordpress.org/support/plugin/translatex-for-translatepress) and feel free to create a new topic if you cannot find answers.

= Which languages are supported? =
We support the following languages: English, Afrikaans, Albanian, Arabic, Armenian, Bengali, Bosnian, Bulgarian, Catalan, Chinese (Simplified), Chinese (Traditional), Croatian, Czech, Danish, Dutch, Estonian, Filipino, Finnish, French, German, Greek, Hebrew, Hindi, Hungarian, Icelandic, Indonesian, Italian, Japanese, Korean, Latvian, Lithuanian, Luxembourgish, Malay, Norwegian, Persian, Polish, Portuguese, Romanian, Russian, Serbian, Slovak, Slovenian, Spanish, Swahili, Swedish, Thai, Turkish, Ukrainian, Urdu, Vietnamese

== Screenshots ==
1. TranslateX dashboard
2. TranslatePress Automatic Translation settings page
3. Increase the default translation limits

== Changelog ==
= 1.0.0 =
* Initial release

