# Changelog

All notable changes to this plugin. Versions follow `x.y.z`.

## [0.1.0] - unreleased

First version: a WordPress recreation of the Moodle plugin `local_accessibility` 3.0.7.

### Added

- A front-end accessibility panel with sixteen features (text size, font, line height, letter and word spacing,
  alignment, colour schemes, line width, links, images, reading guide, motion, read aloud, saturation, focus ring,
  cursor), profiles, site defaults and locks, site colour schemes, uploaded fonts and device preferences on a first
  visit.
- A blocking head script that applies each visitor's settings from a first-party cookie before the first paint,
  so pages stay safe to serve from a page cache. Logged-in users' settings are stored as user meta and mirrored
  into the cookie.
- REST routes to save one value, the custom scheme and reset all, for the current user only.
- Launchers: a floating button, an admin bar item, an "Accessibility button" block, the `[jalt_accessibility]`
  shortcode and menu links to `#jalt-accessibility`; Alt+A.
- Personal data exporter and eraser, a privacy policy suggestion, and an uninstall routine.
- Colour schemes reach Max Mega Menu (its bar, sub-menus, mobile menu and toggle, with sub-menu openers kept as
  menu links rather than filled buttons) and the idea-flow theme's table of contents (`#dynamic-toc`), which paint
  fixed colours of their own.
- Colour schemes reach The Events Calendar (its colour variables, and the list widget's rows, keeping a site's
  stripes as two surface tiers). A post or event card's `<article>` inside a raised surface no longer paints a
  page-coloured box within it.
- Installation instructions in README.md: building the zip from a checkout, installing, updating and removing.

### Changed (usability review, from the Moodle plugin's issue #4)

- Line width opens in a drawer under its tile, like every other one-row feature, instead of a page of its own; its
  value field takes focus.
- "Site default" is the first button in every − / + stepper, as the default is first in every list.
- A profile replaces the user's settings: every setting it does not include goes back to the site default (a saved
  custom scheme is kept). The confirmation says so.
- The links option without an enhancement is called "Standard", not "Off", as for the cursor and the focus ring.
- The large cursors apply over checkboxes, radios, selects, sliders and buttons; only text entry keeps its text cursor.
- Under a colour scheme, hovered and keyboard-focused menu items take the scheme's hover surface, placeholders take
  the scheme's text colour, and The Events Calendar's filled buttons (whose fixed `!important` background left the
  scheme's text on the site's accent colour) are scheme buttons.
- Icons inside a highlighted link take the link's text colour, and a current menu item's underline is drawn in it.

### Fixed

- Undo of the first-visit device settings resets live and keeps the panel open, with focus on Reset All, instead of
  reloading the page. Clicking a control that the panel removes while handling the click no longer counts as a
  click outside the panel.
