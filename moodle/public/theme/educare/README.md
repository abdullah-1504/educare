# EduCare theme (`theme_educare`)

A warm, editorial theme for the EduCare learning platform: ivory paper, deep evergreen, a saffron
highlight and a touch of clay, with **Fraunces** headings and **Inter** text.

It is a **child of Boost**. Boost's layouts, and every template except those listed below, are used
unchanged, so pages keep the markup that Moodle's accessibility audit covered. No Moodle core file is
modified, and Moodle security updates apply as usual.

## What it adds beyond styling

| Where | What | How |
|---|---|---|
| Dashboard | Learners: a greeting, their real progress figures, and a "Continue learning" card with the next activity. Every other role: their role's figures and a "Your role" card with the role's tasks, plus the limits of the role | `classes/output/core_renderer.php`, `classes/local/roles.php` → `templates/header_dashboard.mustache` |
| Course home | A course header with artwork, summary, outline and "Your role". Tracked learners get a progress ring with a "Continue" button; every other role gets "Your access", what their permissions allow and don't | `templates/header_course.mustache` |
| Course cards | Generated artwork in the EduCare palette for courses without an image | `classes/local/artwork.php` |
| Course overview block | A progress bar next to Moodle's "% complete" text | `templates/block_myoverview/progress-bar.mustache` |
| Login | EduCare copy in the left panel (English and French) instead of Moodle's general welcome and statistics. A site's own login instructions (`auth_instructions`) still replace it | `templates/core/login_panel.mustache` |
| Every other page | Core's header markup with an eyebrow label above the title: the activity type and section, the course's category, "Your account", "Site administration", "Course catalogue" or today's date on the calendar. The label is left out when it would repeat the title | `core_renderer::page_header()` → `templates/header_page.mustache` |

All figures come from Moodle's enrolment and completion APIs (`classes/local/learning.php`). Nothing is
invented or stored. Role views are presentation only: every task link and every line of "Your access" is
checked with `has_capability()`, so the interface never offers what the permissions refuse. The
permissions themselves are set by `scripts/apply-roles.php` at the root of the demo. When there is no data, the headers say so: for example, "You are not enrolled in any
courses yet". The headers keep everything Boost's header shows: breadcrumbs, the `h1`, and header
actions and extras. If a header ever fails, the renderer falls back to Boost's header.

## Design system

| File | Role |
|---|---|
| `scss/_tokens.scss` | **The single source of truth**: colours, type scale, spacing, radii, three elevation levels, focus ring, motion, layout widths |
| `scss/_fonts.scss` | Fraunces and Inter, served from `fonts/` (both under SIL OFL 1.1). No third-party font service is contacted |
| `scss/pre.scss` | Maps the tokens onto Moodle Design System (`$mds-*`), Bootstrap and Boost variables before Boost compiles |
| `scss/post/_base.scss` | Custom properties, typography, links, focus |
| `scss/post/_shell.scss` | Top bar, navigation, page header, drawers, footer |
| `scss/post/_components.scss` | Buttons, cards, forms, tables, menus, dialogs, alerts, badges, progress |
| `scss/post/_hero.scss` | Dashboard and course headers |
| `scss/post/_dashboard.scss` | Dashboard and My courses: blocks as open sections, course cards |
| `scss/post/_course.scss` | The numbered syllabus sheet, activity rows and icon tiles, the course index |
| `scss/post/_activity.scss` | Lesson reading surface, media, the previous/next footer, quiz and forum details |
| `scss/post/_login.scss` | Login page |
| `scss/post/_pages.scss` | Every other page: the page header and its rule; data tables and long forms as white sheets; the profile banner; preferences, site administration and settings pages; calendar; course catalogue; quiz, forum and certificate pages; messaging and the notification popovers |
| `scss/post/_a11y.scss` | Breakpoints, touch targets, reduced motion, forced colours |

To change a colour or size, edit `_tokens.scss`, then purge caches with
`php admin/cli/purge_caches.php`. Course HTML can use the tokens as CSS custom properties, for example
`var(--edu-brand)`.

Course content can use these classes: `.educare-welcome`, `__eyebrow`, `__cta` and `__tags`.

## Colour roles

| Purpose | Background | Text on it |
|---|---|---|
| Page / surface | `#F7F4EE` paper / `#FFFFFF` | `#18282D` (secondary `#5A676C`) |
| Primary action | `#1F5A52` evergreen | white, 7.9:1 |
| Links, focus ring, checked controls | n/a | `#1F5A52` |
| Selected item | `#E4EFEB` | `#174841`, 8.8:1 |
| Hero surfaces | evergreen gradient | white; secondary `#CFE3DC` 5.9:1; focus ring saffron `#F2B552` |
| Eyebrows, tags | white / `#F8E6DE` clay tint | `#9A4527`, 6.5:1 |
| Success, completed | `#E3F1E8` | `#276B4A`, 5.5:1 |
| Pending, attention | `#FBEFD8` saffron tint | `#8A5A0B`, 5.2:1 |
| Error, destructive | `#F9E3E0` (button `#B0302B`) | `#B0302B` (white on the button, 6.4:1) |

Every text colour meets WCAG 2.2 AA against its background. Form-control borders (`#7F8A8E`) meet the
3:1 non-text contrast requirement. In the course header, the artwork sits under an evergreen veil that is
at least 88% opaque behind the text. Saffron is a highlight colour only and is never used for body text on
light surfaces.

## Accessibility behaviour
- One focus ring everywhere: 3px with a 2px gap, evergreen on light surfaces and saffron on dark ones.
- Section numbers in the course are decorative and kept out of the headings' accessible names.
- Progress bars and rings are decorative (`aria-hidden`); the same value is always given as text.
- `prefers-reduced-motion` switches off transitions and hover movement.
- `forced-colors` (Windows High Contrast) keeps borders, progress and focus outlines visible.
- On coarse pointers, course-index rows, buttons and previous/next links are at least 44px tall.
- The colour-mode (dark) switch of Boost is off on this site. EduCare is designed as a light theme.

## Install
The demo's `setup.sh` installs and activates the theme. For an existing site, run:

```sh
php admin/cli/upgrade.php --non-interactive
php admin/cli/cfg.php --name=theme --set=educare
php admin/cli/purge_caches.php
```
