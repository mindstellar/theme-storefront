# Storefront

The default Shopclass theme for classifieds sites. It has a card-grid layout, three colour palettes, light and dark schemes, and plain JavaScript with no jQuery.

## Requirements

- Shopclass 7.3.0 or later. Use Storefront 2.8.0 on Shopclass 7.2 and Storefront 2.7.x on Shopclass 7.0 or 7.1.
- PHP 8.2 or later
- No plugins needed.

## Install

Shopclass bundles Storefront and activates it on a fresh install. To install it yourself:

1. Go to **Appearance → Manage themes**.
2. Find Storefront in **Browse**, or upload `storefront_X.Y.Z.zip` from the [releases](https://github.com/mindstellar/theme-storefront/releases).
3. Click **Install**, then **Activate**.

## Set up

1. Go to **Appearance → Storefront: Brand**:
   - **Site name**: the wordmark shown when no logo is set.
   - **Logo**: SVG, PNG or JPG. An SVG is cleaned on upload and follows the text colour, so one file works in light and dark. PNG and JPG are saved to `oc-content/uploads/`.
   - **Compact logo (optional)**: a small mark for phones. The main logo shows if it is empty.
2. Go to **Appearance → Storefront: Settings**:
   - **Colour palette**: Teal, Indigo or Violet.
   - **Colour scheme**: Light, Dark or Auto (follow device).
   - **Home / Hero**: **Headline** and **Tagline**, plus switches for the decorative graphic, the popular-category chips and the featured listings row.
   - **Search & Location**: **Search page location** (country, region and city; region and city; or autocomplete), **Search box placeholder** and **Default results view** (gallery or list).
   - **Footer & Social**: **Footer tagline**, links for Facebook, X, Instagram, YouTube and LinkedIn, the footer post button and the "Powered by Shopclass" credit.
3. Press **Save**. An empty text field restores its default.

## Features

- Every palette and scheme pair meets WCAG 2.1 AA contrast.
- Right-to-left locales switch the layout by themselves.
- Featured listings on the home page, related listings and custom fields on the item page.
- Widget zones: `header`, `footer`, `item_sidebar` and `search_sidebar`. A widget in `search_sidebar` replaces the "Selling something?" box on the search page.
- Core draws the account, sign-in, profile, contact and credits pages inside Storefront's header and footer. The theme styles them through hooks in `inc/core-pages.php`.

## Customising

Settings are stored as theme preferences, so they survive updates. For deeper changes, edit the design tokens at the top of `css/storefront.css` (`--color-*`, `--font-*`, `--space-*`, `--radius-*`, `--shadow-*`) or use a child theme.

### Customising with CSS

Add rules in a child theme or a CSS plugin. For example:

```css
.sf-btn__icon { display: none; }    /* hides the icons inside buttons */
.sf-footer__cta { display: none; }  /* hides the footer post button */
```

## For developers

Storefront skips the hidden `.sf-card__desc` paragraph on grids. List views and child themes keep it.
If your CSS or JavaScript uses grid descriptions, add this filter in a plugin. Your CSS still controls visibility.

```php
osc_add_filter('storefront_grid_descriptions', static fn () => true);
```

- Hooks fired:

  | Hook | Where |
  |---|---|
  | `header`, `footer` | End of `<head>`, before `</body>` |
  | `before-main`, `after-main` | Around the main content |
  | `search_ads_listing_top` | Top of home and search results |
  | `search_ads_listing_medium` | Every 6 search results |
  | `home_before_featured`, `home_after_featured` | Around the featured row |
  | `home_before_listings`, `home_after_listings` | Around the latest-listings row |
  | `item_meta`, `item_detail` | Item page body |
  | `item_before_related`, `item_after_related` | Around the related row |
  | `item_sidebar` | Item page aside |
  | `item_contact_form` | Inside the seller contact form |

- `css/` and `js/` run as they are. `npm install` then `npm run build` writes the `*.min.*` files and compiles `languages/*/theme.mo`. Both are gitignored.
- Strings use the text domain `storefront`. Run `npm run i18n` to update `languages/storefront.pot` and `languages/en_US/theme.po`.
- To work on the theme, clone it and symlink it into `oc-content/themes/storefront`.
- A `vX.Y.Z` tag runs `.github/workflows/release.yml`, which builds and publishes `storefront_X.Y.Z.zip`.

## Support

Report problems at [github.com/mindstellar/theme-storefront/issues](https://github.com/mindstellar/theme-storefront/issues).

## License

GPL-3.0-or-later. Copyright Navjot Tomer (Mindstellar) and contributors.
