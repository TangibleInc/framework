# Design

Tangible brand assets for PHP-rendered plugin screens: the logo, favicons, and brand fonts.

For components, tokens, and interface styles, use the Tangible Design System, [`@tangible/ui`](https://design.tangible.one).

## Functions

Namespace `tangible\design`.

- `logo_url()`: URL of the Tangible logo (`tangible-logo.svg`). The default for any surface without a plugin logo of its own.
- `font_faces_css()`: `@font-face` rules for the bundled fonts, with URLs resolved wherever Framework is installed.
- `font_tokens_css()`: CSS custom properties for the font roles: `--tgbl-font-display`, `--tgbl-font-data`, `--tgbl-font-label`, and `--tgbl-font-body`.

The fonts are emitted inline by the screens that use them, such as the onboarding wizard and Hub, instead of being enqueued globally.

## Fonts

- **Space Mono** (400, 700): data only, such as numerals, values, and version chips.
- **League Spartan** (600): labels and headings.

Body copy uses the native system font. Every bundled font must be redistributable under a GPL-compatible license; both of these are OFL. Recoleta is not bundled because its license covers Tangible's own sites only.

## Files

- `fonts/`: WOFF2 font files, Latin subsets
- `favicon/`: favicon set
- `tangible-logo.svg`, `tangible-logo.png`: the logo
