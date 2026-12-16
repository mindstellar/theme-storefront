# Changelog

## Unreleased

### Changed
- Requires Shopclass 7.3.
- Suggests 4:3 photo sizes (480x360, 960x720, 1600x1200) and cards pick the sharpest photo size for the screen.
- Account pages use core's grouped account menu as the tab row, with a Menu row on phones; the theme's own tabs and settings sub-tabs are gone.
- The header account dropdown lists core's account menu entries.
- Addresses and API access have a page heading.
- The post form follows the field order set in Listing basics inside each section, and shows custom fields right after Description. Photos moved into General information.
- On wide screens the post form puts half-width fields side by side, such as Price, Name, E-mail and Phone.
- The post form takes its groups, headings, City area and Address from Listing basics; a group with nothing to ask is left out.

## 2.7.2

### Changed
- The footer leaves out its post button when the saved Footer menu already has the post link.
- New setting under Footer & Social: "Show the post button in the footer" (on by default).
- The search sidebar's "Post a listing" button has its own translation entry, so it can be renamed alone.
- Button icons carry the class `sf-btn__icon`, so CSS can hide or restyle them.
- New widget location "Search sidebar": its widgets replace the "Selling something?" box on the search page.
