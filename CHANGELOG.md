# Changelog

## Unreleased

### Changed
- On Shopclass 7.3 the share tags and structured data come from Shopclass. On 7.2 the theme prints them.
- On Shopclass 7.3 the dashboard cards say why a listing is off, and show Edit only when it is allowed.
- On Shopclass 7.3 cards and the listing gallery load the photo size that fits the screen. The theme suggests 4:3 photo sizes.

### Performance
- Listing cards build each URL once and skip hidden grid descriptions.

## 2.8.0

### Changed
- Links and forms keep the visitor's language on Shopclass 7.3 and later.
- Requires Shopclass 7.2.0.beta2.
- The account tabs and header menu show the same grouped account links.
- Phones show a Menu button above the account page.
- Addresses and API access have page headings.
- The posting form follows the groups, headings and field order in Listing basics.
- Custom fields follow Description, and photos appear under General information.
- Short fields sit side by side on wide screens. Empty groups stay hidden.
- Role requests use the full row and hide the Ask button while open.

### Fixed
- Account tabs stay in a row across browsers.
- Account cards, including Sign out of all devices, fill the available width.

## 2.7.2

### Changed
- The footer leaves out its post button when the saved Footer menu already has the post link.
- New setting under Footer & Social: "Show the post button in the footer" (on by default).
- The search sidebar's "Post a listing" button has its own translation entry, so it can be renamed alone.
- Button icons carry the class `sf-btn__icon`, so CSS can hide or restyle them.
- New widget location "Search sidebar": its widgets replace the "Selling something?" box on the search page.
