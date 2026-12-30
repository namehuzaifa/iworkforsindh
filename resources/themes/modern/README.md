# The "modern" theme

The new website design. The admin switches between it and the classic design on **Admin > Settings > Theme**
(`settings.website_theme`, `App\Services\Theme\ThemeManager`, `config/themes.php`).

## How it works

The middleware `ApplyTheme` puts this folder in front of `resources/views`. `view('frontend.pages.jobs')` opens
`resources/themes/modern/frontend/pages/jobs.blade.php` when it exists, otherwise the classic file. The same goes for
layouts, includes and `<x-…>` components (`components/…`). Controllers do not know about themes, so both designs always
get the same data. **A new page only has to be made once, in `resources/views`; it shows in both designs.**

There are two kinds of pages here:

| | Layout | CSS and scripts | Used for |
| --- | --- | --- | --- |
| Native | `@extends('frontend.layouts.native')` | only `theme.css`, Bootstrap Icons, jQuery, toastr, SweetAlert | public pages, log in and sign up |
| Classic markup | `@extends('frontend.layouts.app')` (file in `resources/views`) | the classic bundle, then `theme.css` and `legacy.css` | long forms, editors, chat, billing |

A classic page needs no file here: it gets the new header, side menu and footer from this theme's layout and
components, and `public/themes/modern/css/legacy.css` restyles its Bootstrap and `tw-` classes.

## Files

- `public/themes/modern/css/theme.css`: the design system. Tokens (`--primary-500`, `--s-4`, `--r-md`…) and components
  (`.btn`, `.card`, `.badge`, `.field`, `.input`, `.jcard`, `.pcard`, `.pb`, `.dash`…). Every rule is inside `.iw`.
- `public/themes/modern/css/area-*.css`: what only one group of pages needs (account, learn, people), linked by those pages.
- `public/themes/modern/css/legacy.css`: the new look for the classic markup.
- `public/themes/modern/js/theme.js`: menus, drawer, modals (`data-modal-open="id"`), tabs (`data-tabs`), filters
  (`data-filters-open`), password eye (`data-pw-toggle`), suggestions (`data-suggest`), slider, language buttons.
- `components/iw/`: `job-card`, `job-row`, `company-card`, `banner`, `breadcrumb`, `field`, `empty`, `ad`, `menu`,
  `save-job`, `initials`, `store-badges`, `dash-nav`…
- `iw_asset('css/theme.css')`: address of a file in `public/themes/modern`, with a version so browsers load changes.

## Rules for a native page

- Send the same fields to the same routes as the classic page, keep `@csrf`, `old()`, every validation message,
  every `@if` on roles and settings, the advertisements (`<x-iw.ad>`) and the `title`, `description` and `og:image` sections.
- Text through `__()`, using the existing keys of the classic page where there is one.
- Works on a phone (390px) without sideways scrolling, and with the keyboard.

## Good to know

- "Custom CSS" in the admin is written for the classic design and is not printed here; the header and body scripts are.
  WhatsApp, Pink Scooty and app store links of this theme are in `config/themes.php`.
- The words of the delete-account page are in both themes: change them in both files.
- The counseling banner on the home page is HTML; only the two people are a picture (`images/counseling-people.webp`).
- Look at the theme without switching it on: **Preview** on the theme settings page gives a link that works for 7 days.
