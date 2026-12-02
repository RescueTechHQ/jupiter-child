# Jupiter Child

WordPress child theme for [The Milo Foundation](https://www.milofoundation.org/) (parent: [Jupiter](http://demos.artbees.net/jupiter)).

## Customizer

Always add **Customizer fields** for editable homepage copy and media. Register settings/controls in [`functions.php`](functions.php) and read them with `get_theme_mod()` in the component. Do not hardcode content only in templates. Changes must stay maintainable by Milo staff via `Appearance → Customize`.

Existing sections under `Appearance → Customize`:

- Homepage Hero
- Homepage Banner
- Giving Tuesday Banner
- Homepage Events
- Header Layout & Accessibility (mid-width logo height, compact nav padding, keyboard dropdowns, focus outline color, responsive map embeds)

Front-end UX/a11y CSS+JS also ships from `assets/css/milo-ux-fixes.css` and `assets/js/milo-ux-fixes.js` (Shelterluv deep links, mobile menu button, FAQ keyboard, overflow, contrast within existing hues).

## Local testing

1. Create a site in **[Local](https://localwp.com/)** (Local WP).
2. Restore a **WPvivid** production backup into that site.
3. Symlink this repo into the Local site’s `wp-content/themes/jupiter-child`.
4. Preview on `milo-local.local` before deploying.

## Deploy

Production pulls this theme from GitHub via **[WPPusher](https://wppusher.com/)**. A [GitHub webhook](https://github.com/RescueTechHQ/jupiter-child/settings/hooks) updates the theme automatically when you push to `main`.

1. Push to `main`.
2. Clear the **theme cache** and **Breeze cache** on the live site.

Visitors will see broken CSS and templates until the caches are cleared.
