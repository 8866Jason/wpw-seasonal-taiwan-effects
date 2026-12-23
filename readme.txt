=== Seasonal Taiwan Effects ===
Contributors: wpwdesign
Tags: taiwan, seasonal, snow, lunar new year, holiday
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight Taiwan seasonal Canvas effects (snow, Lunar New Year, New Year ribbons, Mid-Autumn osmanthus) with auto-scheduling.

== Description ==

**Seasonal Taiwan Effects** is a lightweight, zero-dependency WordPress plugin built by [WPW Design](https://wpw.design/) to add tasteful Taiwan seasonal animations to your website without hurting performance or checkout conversions.

= Four Built-in Taiwan Seasonal Effects =

* **Christmas (聖誕節)**: Falling snow animation (default: Dec 1 – Dec 26)
* **New Year (元旦)**: Festive ribbons & confetti animation (default: Dec 27 – Jan 4)
* **Lunar New Year (農曆新年)**: Falling red envelopes & plum blossoms (built-in 2025–2038 Taiwan Lunar Calendar auto-scheduling, from 6 days before Lunar New Year through Lantern Festival)
* **Mid-Autumn Festival (中秋節)**: Falling golden osmanthus blossoms (built-in 2025–2038 Taiwan Lunar Calendar auto-scheduling)

= Performance, Accessibility & Compatibility =

* **Zero Frontend Footprint Outside Festival Dates**: When no festival is active, zero JS/CSS assets are enqueued.
* **HTML5 Canvas + Vanilla JS**: No jQuery dependency, no external CDN requests, and delta-time normalized rendering for smooth consistent speed across 60Hz, 120Hz, and 144Hz displays.
* **Mobile Performance Control**: Automatically reduces particle count on viewports narrower than 768px, caps device pixel ratio at 2x, and pauses animation when browser tabs are hidden.
* **Accessibility First**: Respects `prefers-reduced-motion: reduce`, marks the overlay canvas with `aria-hidden="true"`, and uses `pointer-events: none` so clicks and forms are never blocked.
* **WooCommerce Friendly**: Automatically excludes WooCommerce Cart and Checkout pages by default.
* **Zero DOM Mutation**: Never modifies your theme markup; appends a single non-interactive overlay canvas to `<body>`.
* **Live Interactive Demo**: Preview all four effects in your browser at the [GitHub Pages Demo](https://8866jason.github.io/wpw-seasonal-taiwan-effects/).

== Installation ==

1. Upload the `seasonal-taiwan-effects` folder to `/wp-content/plugins/`, or install the plugin ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **Settings → Seasonal Taiwan Effects** to review the current year's automatic solar/lunar schedule, adjust particle counts or speed, or test effects using the admin-only Preview Mode.

== Frequently Asked Questions ==

= Does this plugin load any JavaScript or CSS outside holiday periods? =

No. Outside scheduled festival dates (when Preview Mode is off), the plugin returns early before calling `wp_enqueue_script()`, adding zero frontend requests.

= How does automatic Lunar New Year and Mid-Autumn scheduling work? =

The plugin includes a built-in official Taiwan Gregorian-to-Lunar lookup table for 2025–2038, evaluated in your WordPress site timezone (`wp_date()`). You can also override any festival with custom `MM-DD` start/end dates in the settings page.

= Will the animations interfere with WooCommerce checkout or page caching? =

No. WooCommerce Cart (`is_cart()`) and Checkout (`is_checkout()`) pages are excluded by default. For full-page caching (such as LiteSpeed Cache), saving settings triggers cache purge and the frontend script performs a secondary client-side date window check so cached pages stop animating automatically after a festival ends.

= Does it respect reduced motion preferences? =

Yes. If a visitor has `prefers-reduced-motion: reduce` enabled in their operating system or browser, the animation does not run.

== Changelog ==

= 1.0.0 =
* Initial public release with four Taiwan seasonal Canvas effects (Christmas snow, Lunar New Year red envelopes & plum blossoms, New Year ribbons, Mid-Autumn osmanthus), automatic 2025–2038 Taiwan solar/lunar scheduling, mobile particle reduction, `prefers-reduced-motion` support, WooCommerce cart/checkout exclusion, Traditional Chinese (`zh_TW`) localization, and zero asset loading outside festival windows.
