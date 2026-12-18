=== Universal Voice Search ===
Contributors: mspanwa2
Tags: voice search, speech recognition, accessibility, search, microphone
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let visitors search your site by voice: a mic in every search box, an optional floating mic and a spoken reply. Free, no licence key, no account.

== Description ==

Universal Voice Search adds a microphone button to the search boxes on your site. A visitor clicks the mic and says what they are looking for. The words appear in the search box as they speak, the plugin answers "Let me look this up for you." and the search runs. No typing needed, which helps on phones, for visitors who find typing hard, and for anyone who would rather just ask.

Version 3.2.0 is completely free. There is no licence key, no speak2web account and no paid tier. Voice input uses the speech recognition built into the visitor's browser.

= Features =

* **Mic in every search box** - Finds standard WordPress search forms, the Search block and most theme search fields, and places a mic button inside them.
* **Floating mic** - An optional mic button fixed to the screen (six positions) that opens a small voice search box on any page. It hides itself on pages with a speak2web AI Navigator or AI Concierge chat widget, which has its own mic.
* **Single click** - Optionally start listening as soon as the floating mic is clicked.
* **Spoken reply** - Says "Let me look this up for you." (or your own phrase) with the visitor's browser voice before the search runs. On by default; nothing is downloaded.
* **Searches when you stop talking** - The search runs as soon as the visitor stops speaking. You can turn this off so visitors can check the text first.
* **Over 120 recognition languages** - Choose the language your visitors speak, from English and Spanish to Hindi, Arabic and Japanese.
* **Keyboard shortcut** - Press a chosen key twice to start voice search without a mouse.
* **Elementor widget** - Place a "Voice Mic" anywhere with Elementor, with your own icon, colour and size.
* **Graceful fallback** - In browsers without speech recognition the mic is simply not shown and search works as before.
* **Lightweight** - One small script and stylesheet, no external libraries, no tracking.

= Browser support =

The mic appears in browsers that offer the Web Speech API: Chrome, Edge and Safari, on desktop and mobile. Firefox and some privacy-focused browsers do not offer speech recognition; there the mic stays hidden. Browsers only allow microphone access on HTTPS pages, so your site must use HTTPS.

= Privacy =

The plugin itself does not send anything anywhere, does not set cookies and does not store what visitors say. Speech is turned into text by the visitor's browser. Depending on the browser, this may happen on a speech service run by the browser vendor (for example Google for Chrome, Apple for Safari) under that vendor's own privacy terms. The plugin has no control over, and receives nothing from, that service.

= Want answers, not just search results? =

[speak2web AI Navigator](https://wordpress.org/plugins/speak2web-ai-navigator/) is our free AI assistant for WordPress. Visitors ask a question in their own words; it answers from your site's own content and offers to take them to the right page. It works alongside Universal Voice Search. Find it under Plugins > Add New by searching for "speak2web AI Navigator".

= About speak2web =

Universal Voice Search is made by [speak2web](https://speak2web.com/). We build AI assistants, voice and search tools for WordPress. Visit [speak2web.com](https://speak2web.com/) to learn more about us and our other plugins, or read the [Universal Voice Search guide](https://speak2web.com/universal-voice-search/).

== External services ==

This plugin does not connect to any external service. It makes no HTTP requests from your server and its script makes no network requests in the visitor's browser.

Speech recognition is performed by the visitor's own web browser through the standard Web Speech API. Some browsers send the recorded audio to their vendor's speech service to produce the text, for example:

* Google Chrome: Google speech services. Terms: https://policies.google.com/terms - Privacy: https://policies.google.com/privacy
* Microsoft Edge: Microsoft speech services. Terms: https://www.microsoft.com/servicesagreement - Privacy: https://privacy.microsoft.com/privacystatement
* Apple Safari: Apple speech recognition (Siri and Dictation). Privacy: https://www.apple.com/legal/privacy/

This happens only after the visitor clicks a mic and the browser has asked for, and been given, permission to use the microphone.

== Installation ==

1. Install and activate Universal Voice Search from Plugins > Add New.
2. Go to Settings > Universal Voice Search.
3. Choose the recognition language that matches your site, and decide whether you want the floating mic.
4. Visit your site over HTTPS in Chrome, Edge or Safari and click a mic.

== Frequently Asked Questions ==

= Do I need a licence key? =

No. Since version 3.2.0 the plugin is completely free and has no licence key. If you had a key from an earlier Pro version, it is no longer needed and the plugin removes it from your settings when it updates.

= Why don't I see the mic? =

Check that the page is served over HTTPS and that you are using Chrome, Edge or Safari. In other browsers the mic is hidden on purpose. Also check that "Add a microphone button to search boxes" or the floating mic is turned on in the settings.

= The browser says the microphone is blocked. =

The visitor once refused microphone access for your site. They can allow it again from the padlock or site settings icon in the address bar.

= Does it work with WooCommerce? =

Yes. The WooCommerce product search box is a standard search field and gets a mic like any other. Results are whatever your normal search returns.

= Can I change or turn off the spoken reply? =

Yes. Under Settings > Universal Voice Search, untick "Spoken reply", or type your own phrase. Leave the phrase empty to use "Let me look this up for you." in your site's language. The phrase is spoken by the visitor's browser voice, so it sounds slightly different in each browser.

= I changed a setting but visitors still see the old behaviour. =

Your site probably uses a page cache. Saving the settings clears the cache of the common caching plugins (SiteGround Speed Optimizer, WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache, Breeze). For other caches, clear the cache yourself after saving.

= Can I exclude a search box? =

Add the attribute `data-spkwb-uvs-ignore` to the search field or any element around it, and no mic is added there. Developers can turn the plugin off on a page with the `spkwb_uvs_enabled` filter.

= What happened to the Pro version and its cloud services? =

The Pro version, its licence keys and the speak2web cloud speech services it used have been retired. Version 3.2.0 removes that code. The browser's built-in speech recognition now covers Chrome, Edge and Safari, so most visitors get voice search for free.

== Screenshots ==

1. A mic in the site's search box. Visitors click it and say what they are looking for.
2. The words appear in the search box while the visitor speaks; the search runs when they stop.
3. The optional floating mic opens a small voice search box on any page, here on a phone.
4. Settings: recognition language, search box mics, the spoken reply and the listening time limit.
5. Settings: floating mic position, single click, keyboard shortcut and the optional credit link.

== Changelog ==

= 3.2.0 =
* Now completely free: no licence key, no speak2web account, no Pro tier.
* Voice input now uses the browser's built-in speech recognition and works in Chrome, Edge and Safari (previously Chrome only without a licence). In other browsers the mic is hidden and search works as before.
* Removed the retired Pro cloud features: licence activation, speak2web cloud speech-to-text and the IBM Watson and Google Cloud speech services, the MP3 audio responses downloaded from speak2web.com, usage counting and the site registration call on activation. The plugin now makes no remote requests.
* Removed the dashboard-wide "Go Pro" and HTTPS notices. Notices now appear only on the plugin's own settings screen.
* New, simpler settings screen. Existing settings (language, floating mic, position, single click, listening time, keyboard shortcut) are carried over.
* New floating voice search box with live transcription, clear status messages and keyboard support (Escape closes it).
* Elementor "Voice Mic" widget rebuilt; existing widgets keep working.
* Option to run the search automatically when the visitor stops speaking (on by default, as before).
* Optional "Voice search by speak2web" credit link in the floating box (off by default).
* The spoken reply before the search is back, now in the visitor's browser voice and in your site's language, with your own wording if you like. Sites that had turned off audio phrases keep it off.
* Saving the settings now clears the page cache of SiteGround Speed Optimizer, WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache and Breeze, so visitors get the new settings straight away.
* The floating mic steps aside on pages with a speak2web AI Navigator or AI Concierge chat widget, so visitors see one mic, not two.
* Uninstall now removes all plugin data, including options left by earlier versions.
* Security and code quality: all output escaped, all settings sanitized, prefixed names, no inline scripts in markup.
* Requires WordPress 6.0 and PHP 7.4. Tested up to WordPress 7.2.

= 3.1.2 =
* Improve handling of audio response file generation.

= 3.1.1 =
* Fix upgrade issue where plugin can't play audio response and fails.

= 3.1.0 =
* Improved mic icon.
* Added keyboard activation for mouseless operation.

= 3.0.0 =
* Added Elementor support.

= 2.2.0 =
* Added option for single click mic.

== Upgrade Notice ==

= 3.2.0 =
Now completely free: no licence key needed, and voice search works in Chrome, Edge and Safari. The retired Pro cloud features (cloud speech services, downloaded audio files, licence activation) are removed. Your settings are kept.
