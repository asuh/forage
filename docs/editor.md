# Editor And Theme JSON

## Source Files

Define presets, layout widths, and shared style defaults in `resources/styles/tokens.css`. Edit WordPress options such as `appearanceTools`, the list of allowed spacing units, and `defaultSpacingSizes` directly in the root `theme.json`.

Vite updates the CSS-owned fields in that same file during `npm run build` and `npm run dev`. The build preserves other fields, including handmade block settings and theme metadata. Commit `theme.json` with token changes so the WordPress configuration is ready to use after checkout.

## Design Tokens

Both the frontend and editor stylesheets import `tokens.css`. The generator automatically exports tokens with the `--color-*`, `--font-family-*`, `--font-size-*`, and `--space-*` prefixes. An optional comment immediately above a token sets its display name. Otherwise, the generator derives the name from the slug.

```css
:where(:root, .editor-styles-wrapper) {
  --content-measure: 46rem;
  /* Primary */
  --color-primary: #1d4ed8;
  --font-family-heading: "Example Sans", sans-serif;
  --font-size-large: clamp(1.5rem, 1.25rem + 1vw, 2rem);
  /* Small */
  --space-40: 1rem;
}
```

The part after the prefix is the preset slug. For example, `--color-deep-blue` has the slug `deep-blue` and gets the label **Deep Blue** when there is no label comment. The label can change while the slug stays the same.

WordPress creates the following CSS custom properties from the generated presets and offers the presets in supported block controls.

| Source token | WordPress CSS custom property |
| --- | --- |
| `--color-{slug}` | `--wp--preset--color--{slug}` |
| `--font-family-{slug}` | `--wp--preset--font-family--{slug}` |
| `--font-size-{slug}` | `--wp--preset--font-size--{slug}` |
| `--space-{slug}` | `--wp--preset--spacing--{slug}` |

The CSS imports make the original tokens available in both bundles, including values such as `--content-measure` that have no WordPress preset. Some generated presets also rely on those imports at runtime. Forage's fluid spacing presets, for example, use the shared progress variable from `tokens.css`.

### Block Defaults

Forage uses Small (`--space-40`) for its banner and navigation spacing. The spacing scale uses `progress()` to get a shared ratio between viewport widths of `20rem` and `80rem`. Each preset uses `calc()` to interpolate between its two `rem` endpoints. Browsers without `progress()` use the minimum below `50rem`, the midpoint from `50rem`, and the maximum from `80rem`.

When defining a preset with separate responsive overrides, declare its base value first and put overrides later in the file. WordPress then uses the CSS custom property with the base value as a fallback.

In addition to the four preset lists, the build owns these fields in `theme.json`.

| CSS token | WordPress field |
| --- | --- |
| `--content-measure` | `settings.layout.contentSize` |
| `--wide-content-measure` | `settings.layout.wideSize` |
| `--default-block-gap` | `styles.spacing.blockGap` |
| `--default-font-family` | `styles.typography.fontFamily` |

Forage sets `--default-block-gap: var(--space-50)` in CSS. The build emits `"var:preset|spacing|50"` so WordPress uses Medium as the default gap. The body font follows the same pattern. Add entries to `designFields` in `.vite/theme-json.js` for new defaults that map to WordPress style fields. Keep rules that depend on theme markup or component states in their stylesheets.

Both layout widths use `rem` so they respond to the root font size and stay consistent across elements with different font sizes, such as the editable title.

The build removes a generated field or preset when its source token is removed. It warns when `theme.json` references a preset absent from Forage's lists.

## Loading Fonts

A font-family token registers the family name and editor option, but it does not load font files.

Define `@font-face` rules in a shared stylesheet and import it from both frontend and editor entry points when the font must be available in both contexts:

```css
/* resources/styles/styles.css */
@import "common/fonts.css";

/* resources/styles/editor.css */
@import "common/fonts.css";
```

Vite resolves referenced files under `resources/fonts` during development and production builds.

## Admin And Editor Styles

Forage separates WordPress administration chrome, authored editor content, and editor controls:

* `resources/styles/admin.css`: loaded with `admin_enqueue_scripts` for wp-admin UI, panels, metaboxes, and plugin/theme administration screens
* `resources/styles/editor.css`: registered with `add_editor_style()` for the block editor and Classic Editor/TinyMCE
* `resources/styles/tokens.css`: source for shared layout widths, presets, and mapped block defaults
* `theme.json`: WordPress settings and synced design values

Since WordPress 7.1, the post editor canvas is always an iframe, including in classic themes. WordPress 7.0 iframes it when every block inserted in the post uses Block API version 3 or higher, and 6.8 and 6.9 when every registered block does. CSS loaded in `admin.css` remains in the parent administration document and does not cross into that canvas. Use `editor.css` for authored content presentation.

Enable inspector controls in `theme.json` and define their preset values in `tokens.css`.

## Matching The Published Layout

Write shared content and block styles in `resources/styles/common/content.css` using published selectors. Vite includes that file in both stylesheets. Block selectors such as `.wp-block-quote` work in both views, and the build maps `.page-title` to WordPress's editable title. If a template uses different markup in each view, its selector mapping belongs in `.vite/editor-content.js`.

Use `.main-content` to scope rules to the published article. The build maps it to the editable block list with enough specificity for rules like `.main-content .wp-block-quote` to override Gutenberg's generic wrapping. These editor classes come from Gutenberg's markup, so check the mapped styles in the editor when upgrading WordPress.

The editor replaces browser margins with its block gap, centres blocks at the content width, and wraps long words. `content.css` applies the same rules to the published article. Top-level blocks get `--default-block-gap` above them and no other vertical margin, quotes lose the browser's side indent, and long words such as URLs wrap. The editor has nothing below the article, so `styles.css` adds the same gap below `.main-content` on the published page.

Because Forage has a `theme.json` with layout sizes, the editor offers wide and full alignments and sizes them itself from `--content-measure` and `--wide-content-measure`. The published article has no WordPress layout container, so `styles.css` extends `.alignwide` and `.alignfull` children of `.main-content` beyond the content column with negative inline margins. `body` clips horizontal overflow so full-width blocks, which use `100vw`, don't add a horizontal scrollbar. Where scrollbars take up space, `100vw` includes the scrollbar, so these blocks lose about half its width at each edge, and other content wider than the page is clipped rather than scrollable. These rules stay out of `content.css` so they don't fight the editor's own layout.

Compare the published page and editing canvas at the same content viewport width. The WordPress admin sidebar can shrink the iframe, so use the iframe width for the comparison.

Forage's `rem` width resolves consistently across headings and body text. If your theme uses a `ch` measure, apply it to wrappers with the same font family and size in both views. Applying it directly to a larger editable title gives that title a wider column.

If your typography or gutters use viewport units, check how each document reserves scrollbar space. A published page with a persistent vertical scrollbar can resolve those values differently from an iframe with automatic overflow. Check both views at a narrow and a wide width before adopting the same scrollbar behavior in the canvas.

## Live Editor CSS In Development

With Vite running and detected by WordPress, open the block editor as usual. A visible editor tab checks for updated CSS about once a second and refreshes the canvas styles in place. Your unsaved post edits stay in the same session. Reload the editor when changing WordPress options or preset definitions in `theme.json`.

If Vite stops for about 30 seconds, the editor stops checking and logs a message in the browser console. Reload the editor after restarting Vite.

## Editor Browser Test

`npm run test:editor` opens a post in headless Firefox and compares the block editor with the published page. It needs Firefox and a local WordPress site with Forage active. Add these settings to `.env.development.local`, which Git ignores:

```shell
WP_TEST_URL=https://example.local
WP_TEST_USER=admin
WP_TEST_PASSWORD=local-password
WP_TEST_POST=123
```

`WP_TEST_URL` defaults to `WP_DEV_PROXY_TARGET`. Choose a published post with paragraphs, a heading, a list, and a Quote block. Set `WP_TEST_WIDTHS` to change the default `680,1300` browser widths, or `FIREFOX_PATH` when Firefox is not in the standard location.

* `npm run build`, stop Vite, then `npm run test:editor`: runs [the editor smoke test](../tests/editor-canvas.js), then compares the title, text, list, quote, and link styles, plus block widths and the gaps between blocks. The published page is laid out at the width of the editor canvas. The test fails with a list of the differences.
* `npm start`, then `npm run test:editor -- --live`: edits the post title without saving, temporarily adds a rule to `common/content.css`, and checks that the editor applies and removes it without reloading. The file is restored afterwards, including after Ctrl+C.

Neither mode saves the post. Run both after upgrading WordPress, because the editor style mappings depend on Gutenberg markup.

To check the canvas by hand, paste the smoke test into the browser console with the top-level WordPress page selected as the console context. It checks that WordPress registers and applies the compiled stylesheet, that the spacing preset resolves to the CSS token, and that the shared title and quote rules apply in the canvas.
