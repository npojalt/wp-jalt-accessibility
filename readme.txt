=== JALT Accessibility ===
Contributors: adamjenkins
Tags: accessibility, a11y, dyslexia, text size, contrast
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

An accessibility toolbar: every visitor can adjust text size, fonts, spacing, colours, motion and more, across the whole site.

== Description ==

JALT Accessibility adds a toolbar that lets every visitor change how the site looks and reads for them. Settings apply across the whole site, are kept between visits, and show at once, with no page reload. It is one plugin with every feature built in, and it works with block and classic themes. It changes the front end only: never wp-admin or the block editor.

* A panel with one tile per setting. Each tile states its current setting in words, for example "Font, OpenDyslexic Alta". Open it with the floating button, the admin bar, a menu link, a block or shortcode, or Alt+A.
* Every option is shown and can be chosen directly, each with an icon or a preview and a label. Short lists and line width open in a drawer under the tile; text size, font, spacing and colours open a detail view. The site default always comes first. Arrow keys move between options and Enter or Space chooses one. Every choice applies at once and the panel stays open, so you can try settings one after another.
* Text size, line height, letter spacing, word spacing and line width have no fixed list of values: each has a Site default button, − and + buttons (hold one to keep stepping) and a field where you can type a number and press Enter.
* The panel follows your own text size, font, spacing, colours, focus ring, cursor and motion setting, so it stays readable. Alignment, line width, link and image options and the reading guide never apply to the panel.
* Profiles: one-click bundles of settings (Dyslexia, Low vision, Focus, Seizure-safe), and your own. A profile replaces your settings: anything it does not set goes back to the site default.
* On a first visit, the device's reduced-motion and more-contrast preferences are adopted; Undo puts everything back to the site defaults.

= Settings =

* **Text size**: any percentage up to 1000% (steps of 10), with quick picks 100%, 125%, 150%, 200%, 250% and 300%. The whole page scales in proportion, including text given a fixed size in the editor.
* **Font**: site default; the device's sans-serif, serif and monospace fonts; Atkinson Hyperlegible, Lexend, OpenDyslexic Alta and Comic Neue (included); Japanese UD Gothic, UD Mincho and textbook (device fonts); fonts uploaded by the administrator. Each option is shown in its own font.
* **Spacing**: line height (0 to 10 in steps of 0.1; paragraph spacing follows it), letter spacing (−5 to 5 em in steps of 0.01 em) and word spacing (−10 to 10 em in steps of 0.02 em). The ranges include the WCAG 1.4.12 values: line height 1.5, letter spacing 0.12 em, word spacing 0.16 em.
* **Alignment**: site default, left, centre, right, justified (page text, not the site header, footer or navigation).
* **Colours**: site default, High contrast, Yellow on black, Black on white, Cream, Dark, the site's own schemes, and Custom (your own background, text and link colours, adjusted to a 7:1 contrast ratio on every surface unless you keep your exact colours).
* **Line width**: full width, or any width from 1 to 300 characters.
* **Links**: standard, underlined, underline and outline, highlighted. Icons in a highlighted link take its text colour.
* **Images**: shown, dimmed, or hidden with their alt text shown; this includes photos drawn as inline background images, such as cover and hero blocks and page-builder cards.
* **Guide**: reading ruler or reading mask, following the pointer.
* **Motion**: stopped: animations, transitions and smooth scrolling stop, animated GIFs freeze and playing video pauses.
* **Read**: a read-aloud bar using the browser's own voices.
* **Saturation**: normal, low, greyscale, high.
* **Focus ring**: standard, strong, extra thick.
* **Cursor**: standard, large, extra large; over every control (buttons, checkboxes, radios, selects, sliders) but text entry, which keeps its text cursor.

= For administrators =

Under Settings > JALT Accessibility:

* Where the panel opens from: the floating button, the admin bar, or both; Alt+A on or off.
* Turn each feature on or off and set its order in the panel.
* A site default for each feature, and a lock per tile so that everyone uses the default. Line height, letter spacing and word spacing share the Spacing lock. Locks are enforced on the server.
* Limits of number settings: Unlimited (the default; allows negative spacing and line heights under 1) or Non-negative. Changing it never rewrites saved values: a saved value outside the limits is ignored and the site default is used.
* Which built-in fonts are offered, and up to 20 uploaded font files (.woff2, .woff, .ttf, .otf).
* Site colour schemes (checked for 7:1 contrast on every surface) and profiles, as JSON.

= Visitors and privacy =

Visitors who are not logged in keep their settings in a first-party cookie (jalt_a11y) in their own browser: nothing is stored on the server for them. Logged-in users' settings are stored as user meta, with a copy in the same cookie so pages can show them before the first paint; the copy is removed on logout. The plugin registers a personal data exporter and eraser and suggests text for the privacy policy.

= Page caches =

Pages never contain visitor-specific settings: a small script at the top of the page reads the cookie and applies the settings before the page is drawn. So page caches can serve one copy of a page to everyone, and nobody sees another visitor's settings.

== Installation ==

1. Upload the plugin through Plugins > Add New > Upload Plugin, or copy the jalt-accessibility folder to wp-content/plugins.
2. Activate it. The floating button appears on every page.
3. If the site has a page cache, clear it, so that pages cached before activation pick up the toolbar.
4. Optional: adjust Settings > JALT Accessibility.

To update, upload the newer zip the same way and choose "Replace current with uploaded". Settings and saved preferences are kept.

== Frequently Asked Questions ==

= How do I put the toolbar in a menu? =

Add a custom link to a menu with the URL #jalt-accessibility. The "Accessibility button" block and the [jalt_accessibility] shortcode (with an optional label="..." attribute) add a button anywhere.

= My theme uses its own content containers. =

Read aloud works in the main content area; alignment and line width apply to page text outside the site header, footer and navigation; and some rules apply to authored content (posts, pages, comments and widgets). Developers can change the selectors with the filters jalt_a11y_main_selectors, jalt_a11y_content_selectors and jalt_a11y_exclude_selectors. The theme colour variables a scheme repoints are filterable with jalt_a11y_colour_tokens.

= My theme sets a root font size, such as 62.5%. =

Text size scales the root font size and the theme's font-size presets (theme.json), including fixed px and fluid sizes. For a theme that sets one on the html element, return that percentage from the jalt_a11y_root_font_size filter, so the text size scales it instead.

= My theme has its own dark mode. =

The plugin's colour schemes are applied on top of the theme. If the theme's own dark mode is on as well, the scheme's colours still win on the surfaces the plugin recolours; choose either the theme's dark mode or one of the plugin's schemes, not both.

= What happens in Windows High Contrast (forced colours)? =

The operating system's colours win: colour schemes and saturation step aside, and the colour tile says "Controlled by your device".

= Known limitations =

* Content inside iframes (embedded videos, maps, H5P) is not changed.
* Text given a fixed size in the editor follows the text size by script, so for a moment after a page loads it can show at its original size.
* Images covers background images only when they are set in the page itself (an inline style). A background image set in a stylesheet is not hidden or dimmed.
* The colour contrast guarantee covers the surfaces the plugin recolours, not images or media.
* Line height, letter spacing and word spacing do not apply to headings.
* At 200% text with extra spacing on a 320 px wide screen, some theme controls that never wrap can make the page scroll sideways.
* Read aloud depends on the browser's voices; in a browser with no voices installed the tile is hidden.

== Changelog ==

= 0.1.0 =
* First release: a WordPress version of the Moodle plugin local_accessibility 3.0.7.

== Credits ==

* Adam Jenkins, author of this plugin and of the Moodle plugin's 3.0 rebuild that it recreates.
* Ponlawat Weerapanpisit, original author of the Moodle accessibility plugin (local_accessibility) and its widget framework.
* Bartlomiej Jencz, for the 2024 work on the Moodle plugin.

= Included fonts and images =

* Atkinson Hyperlegible 1.393 (regular, bold), from https://github.com/googlefonts/atkinson-hyperlegible, SIL Open Font License 1.1 (assets/fonts/OFL-atkinsonhyperlegible.txt).
* Lexend 1.007 (regular, bold), from https://github.com/googlefonts/lexend, SIL Open Font License 1.1 (assets/fonts/OFL-lexend.txt).
* Comic Neue 2.003 (regular, bold), from https://github.com/google/fonts/tree/main/ofl/comicneue, SIL Open Font License 1.1 (assets/fonts/OFL-comicneue.txt).
* OpenDyslexic Alta (OpenDyslexic 2.001 "Alt-A" by Abelardo Gonzalez, regular, bold, italic), from https://antijingoist.itch.io/opendyslexic: Bitstream Vera Fonts licence for the original glyphs, Creative Commons Attribution 3.0 for the OpenDyslexic changes (assets/fonts/LICENSE-opendyslexic.txt).
* The large cursor images (assets/images/cursor.svg, cursor-xlarge.svg) come from the Moodle plugin local_accessibility 3.0.7, GPL-3.0-or-later.
