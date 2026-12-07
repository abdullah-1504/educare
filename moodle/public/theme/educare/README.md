# EduCare theme (`theme_educare`)

The look of the **Black Opportunity Learning Hub**: warm paper, a deep teal, an amber highlight, and
**Atkinson Hyperlegible Next** for all text. It follows the client's clickable prototype.

It is a **child of Boost**. Boost's layouts, and every template except those listed below, are used
unchanged, except on pages inside a program module, which get the theme's module layout (below); so pages keep the markup that Moodle's accessibility audit covered. No Moodle core file is
modified, and Moodle security updates apply as usual.

## What it adds beyond styling

| Where | What | How |
|---|---|---|
| Top bar | The logo and "Black Opportunity · Learning Hub" (translated). Two links: **Home** (the dashboard) and **My modules** (the program course), as buttons at least 44px tall with 18px semi-bold text: the current page filled with the logo's teal and white text, the other dark text on light teal (the same in the phone drawer). **Accessibility** next to the language switch: a teal-outlined button with the icon and the word (the icon alone below 992px wide) that opens the Accessibility plugin's panel and fills teal while it is open. The language switch is one link to the other language | `templates/theme_boost/navbar.mustache`, `templates/accessibility_toggle.mustache`, `classes/hook_callbacks.php`, `config.php` |
| Footer | A visible band with support hours, the accessibility statement and the language switch, then everything Boost's footer shows (help and support links, login information, data-privacy links, "Powered by Moodle") | `templates/theme_boost/footer.mustache` |
| Accessibility panel | The Accessibility plugin's panel as a drawer on the right, from under the top bar to the foot of the window (the whole width on a phone), over the dimmed page: a teal header with Reset to default and Close, "Quick profiles", "Settings" with each setting's name and value, and a line saying the settings are saved to the account (or on this device, before signing in). A click on the dimmed page closes it. The plugin's round floating button is hidden wherever the page has the Accessibility button | `templates/local_accessibility/panel.mustache`, `classes/output/core_renderer.php` (`render_panel`), `scss/post/_displaysettings.scss` |
| Side drawers | On wide screens the course index and the block drawer start level with the page content and always end above the footer, as the page scrolls or changes size | `lib.php` (`theme_educare_page_init()`) loads `amd/src/drawer_bounds.js`; `scss/post/_shell.scss` |
| Login | One centred card with core's login form, "About the program", the Accessibility button and the language switch above it, and a help panel below it. A site's own login instructions (`auth_instructions`) replace the help text | `templates/core/login_layout.mustache` |
| Home (dashboard) | **Program home** for learners in the program course: a welcome and "Your next step" (the step and module, and "Continue where you left off"), then their figures, what is coming up (the next live session, a new recording, their pace), a card per module with its status and one action, the wellness seminars, how-to guides and a private message to the coordinator. Learners outside the program get their courses' figures and the course to continue. Every other role: their role's figures and a "Your role" card with the role's tasks, plus the limits of the role. The card opens with the Learning Hub banner ("Strengthening the BD3 sector", the program's name, a diamond pattern and a kente-inspired stripe) unless the program course has an image of its own | `classes/output/core_renderer.php` (`dashboard_header()`, `custom_block_region()`), `classes/local/program.php`, `classes/local/roles.php` → `templates/header_dashboard.mustache`, `program_banner`, `program_home`, `glance`, `module_card`; `amd/src/coordinator_message.js` |
| Module layout | Every page inside a program module (the module page, its steps' pages and every activity, quiz attempts included), as in the prototype: a white band with the breadcrumb, "Module 2 of 8 · Watch the session", the title, the module's chips and **the six steps as a row of cards** (Done / You are here / Not started); below it the content, beside a rail with the page's blocks (the quiz panel first), **every module**, Your progress, the next live session and "Stuck?" (a private message to the coordinator). No course index or block drawer. On narrow screens the rail goes below the content | `config.php` (`course` and `incourse` layouts) → `layout/module.php`; `classes/local/module_shell.php` → `templates/module_layout.mustache`, `module_tracker`, `module_aside`, `module_nav`, `coordinator_form` |
| Module page | A module's own page, in the module layout: a card per step with the step's activities, then "Back to home" and "Next step". On a phone, the current step comes first | The course format `format_educare` (`course/format/educare`) chooses the page; `classes/local/module_page.php` → `templates/module_page.mustache` |
| Quiz attempt ("Check your learning") | "Save and leave" in place of "Back"; a line naming the module, the number of questions and that answers save automatically; each question as a card with full-width answer rows; "Previous question" / "Next question"; in the navigation panel, numbered squares with a tick when answered, "1 of 5 answered" and **Your time** (the person's own total, or "No time limit") | `classes/output/mod_quiz_renderer.php` → `templates/quiz_meta`, `quiz_time`, `quiz_save_leave`; `amd/src/quiz_save_leave.js`, `quiz_keyboard.js`; `scss/post/_quiz.scss` |
| Certificate, web page version | The program certificate as an HTML page: name, statement, date of completion, verification code and link, Print and Download the PDF. Before it is earned: each module's check, done or not | `certificate.php`, `classes/local/certificate.php` → `templates/certificate_web`, `certificate_locked`; `scss/post/_certificate.scss` |
| Explore by topic | The program's activities by capability and level, grouped by module and step, with filters. The module band's tag chips open it, filtered to that tag | `explore.php`, `classes/local/explore.php`, `tags.php` → `templates/explore`, `filters`; `scss/post/_explore.scss` |
| Cohort progress report | For administrators, facilitators and coaches: organizations enrolled, modules completed, average progress and recordings watched, then each module's organizations started and completed and average progress, filtered by module, capability and tier, with a CSV export. Group totals only, and "Fewer than 3" for small groups | `cohortreport.php`, `classes/local/cohort_report.php`, `organisations.php` → `templates/cohort_report`, `filters`, `glance`; `scss/post/_report.scss` |
| Course home | A course header with summary, outline and "Your role". Tracked learners get a progress ring with a "Continue" button; every other role gets "Your access", what their permissions allow and don't | `templates/header_course.mustache` |
| The course's own pages | Grades, Activities, Competencies, Participants, Settings and the rest of the course's navigation: titled by their own name ("Grades", not the course's name) under the program's eyebrow, without the course index, like the cohort report and Explore by topic | `classes/local/course_pages.php`; `layout/coursepage.php` (report and admin layouts) and `layout/module.php`; `classes/output/core_renderer.php` |
| Course cards | Generated artwork for courses without an image | `classes/local/artwork.php` |
| Course overview block | A progress bar next to Moodle's "% complete" text | `templates/block_myoverview/progress-bar.mustache` |
| Every other page | Core's header markup with an eyebrow label above the title: the activity type and section, the course's category, "Your account", "Site administration", "Course catalogue" or today's date on the calendar. The label is left out when it would repeat the title | `core_renderer::page_header()` → `templates/header_page.mustache` |

All figures come from Moodle's enrolment and completion APIs (`classes/local/learning.php`). Nothing is
invented or stored. Role views are presentation only: every task link and every line of "Your access" is
checked with `has_capability()`, so the interface never offers what the permissions refuse. The
permissions themselves are set by `scripts/apply-roles.php` at the root of the demo (see "Program capabilities"
below). When there is no data,
the headers say so: for example, "You are not enrolled in any courses yet". The headers keep everything
Boost's header shows: breadcrumbs, the `h1`, and header actions and extras. If a header ever fails, the
renderer falls back to Boost's header.

### Program capabilities

Two rows of the client's roles table have no Moodle capability, so the theme defines them (`db/access.php`):

| Capability | Row of the roles table | Roles |
|---|---|---|
| `theme/educare:viewcohortreport` | Cohort-level reports: group totals, no names | Administrator; facilitator and coach ("cohort only") |
| `theme/educare:managerecordings` | Upload recordings and captions | Administrator, content developer |

`classes/local/access.php` is the one place that names them. Everything that applies or shows those rows reads
them from there: `scripts/apply-roles.php`, the course header's "Your access", the dashboards' **Cohort progress
report** action, the cohort report page (`access::can_view_cohort_report()`) and `scripts/check-roles.php`. The
recordings upload tool will use them too.

A page can't check a custom capability, so `access::gate()` guards an item with permission overrides in the
item's own context. Every role that holds the program capability is allowed the item's capability, and every
other role is prevented, including the authenticated-user and guest roles. Moodle grants a capability if any of
a person's roles allows it, which is why the gate denies every other role. It guards
- **The 13 session recordings** (ID numbers `m{N}-watch-session`, plus module 8's `...-session{n}`):
  `moodle/course:manageactivities`. Facilitators can't edit, replace or delete them.

One limit can't be enforced: Moodle can't stop someone who may edit pages from embedding a video in one. What is
enforced:
- facilitators can't change the program's recordings;
- they can't record audio, video or the screen in the editor;
- the upload tool will require `theme/educare:managerecordings`.

### The Program home reads the course's structure
`classes/local/program.php` never depends on names, so the program team can rename anything in Moodle:
- a **module** is a top-level section (not section 0) that holds subsections, and its **steps** are those
  subsections, in order. A step is done when every tracked activity in it is complete;
- a top-level section whose activities are not tracked for completion is shown as the **untracked band**
  (the wellness seminars), with each activity's description;
- section 0's pages, books, links and files are the **how-to guides**;
- a **recording** is an activity whose ID number starts `m{N}-watch-`;
- **Coming up** reads the course calendar (hidden events, such as an unpublished module's, never show);
- a module is listed by the course page's own rule, so unpublished modules stay out and date-restricted ones
  show "Not open yet" with Moodle's availability text.

The sections render at the top of the dashboard's content region (`core_renderer::custom_block_region()`),
inside the page's main landmark; any blocks someone adds follow them. `scripts/apply-theme.php` removes
Moodle's default dashboard blocks, which the Program home replaces.

**Message the coordinator** sends a Moodle message through core's `core_message_send_instant_messages` web
service (`amd/src/coordinator_message.js`, a plain AMD module, so `amd/build` holds a copy until the theme is
built with `grunt amd`; the same goes for `drawer_bounds.js`, `quiz_save_leave.js` and `quiz_keyboard.js`). Without JavaScript the form opens the conversation in Moodle's messaging page. The
form shows only when Moodle's messaging rules allow the learner to write to the coordinator; otherwise the
support form link replaces it.

### Tags and Explore by topic
Every step activity carries two tags, `capability: X` and `tier: Y` (`scripts/build-program.php` sets them).
`classes/local/tags.php` is the one place that reads them: the tag `capability: Planning` gives the kind
`capability` and the slug `planning`. Each value has a label in both languages (strings `tagcapability_{slug}`
and `tagtier_{slug}`); a value added in Moodle without a string shows the tag's own text. The chips read
"Capability: Planning" / "Capacité : planification" and "Level: Foundations".

**Explore by topic** (`explore.php`, `classes/local/explore.php`) lists the program's activities by capability and
level, grouped by module and step, with Done / Not started for learners. It lists what the person can see on the
course page, plus items in a dated module that is not open yet, shown with when it opens; an item whose own
restriction is hidden stays out. The filters are a plain GET form (`templates/filters.mustache`, shared with the
cohort report), so they work without JavaScript; unknown values are ignored. Ways in: the chips in the module
band (each opens Explore filtered to that tag), the rail's "All modules" card and the Program home's guides.

### The cohort progress report
`cohortreport.php?id=` (`classes/local/cohort_report.php`, `templates/cohort_report.mustache`) shows a cohort's
progress by module and tag, as group totals with no names. Administrators, facilitators and coaches open it from
their dashboard, or from the course's reports (`theme_educare_extend_navigation_course()` in `lib.php`); the page
checks `access::can_view_cohort_report()` and refuses everyone else.

The figures use the Program home's own rules (`learning::progress()` for each learner), so they always agree with
what learners see:
- **learners** are the people whose completion is tracked (`completion_info::get_tracked_users()`), so staff are
  left out. Wellness seminars are never tracked, so they are never counted;
- **organizations** are the groups in the course's grouping with the ID number `organisations`
  (`classes/local/organisations.php`). Each counts its learners only;
- per module, an organization has **started** when any of its learners has completed an activity, and
  **completed** when all of them have completed every open activity. **Average progress** is the mean of each
  learner's share of the module's open activities, rounded down. A module no learner can open yet reads
  "Not open yet";
- the tiles cover the modules the filters select: organizations enrolled, completed (organization, module) pairs
  out of organizations × modules, the mean of the open modules' averages, and recordings watched.

**Minimum group size:** a count from 1 to k−1 reads "Fewer than k", and an average over fewer than k learners reads
"Fewer than k learners", so a small group can't be singled out. k is the **Cohort report minimum group size**
setting (below). One formatter (`cohort_report::format()`) applies the rule to the page and to the export.

The filters are module, capability and tier. **Export CSV** downloads the same rows, with the same filters and
the same rule, through Moodle's data formats (`?download=csv`). `scripts/check-report.php` checks the counting
rules, the demo's figures and that no learner is named.

### The module layout
`config.php` gives Moodle's `course` and `incourse` page layouts the theme's `layout/module.php`. It asks
`module_shell::for_page()` whether the page belongs to a program module: someone logged in, not a guest and not
editing, in a course in the `format_educare` format, on an activity page or a section's own page whose module
(`program::is_module()`) they can open, or the page of a module that is not open yet (below). If so it renders
`module_layout`; if not it hands the page to Boost's `drawers.php` unchanged. So section 0 (Program home,
announcements, how-to guides, the certificate), the wellness seminars, other courses, editing mode and a module
hidden from the person keep Boost's pages, course index included. The `secure`, `popup` and `embedded` layouts are untouched.

`module_shell` holds the band's and rail's data once for every page in a module (the module page reuses it):
- the steps' states come from `learning::progress()`. **You are here** marks the page's own step on an activity
  or step page, and on the module page the step holding the module's next activity. On the module page the
  step cards link to their anchors; elsewhere they open the module page at that step;
- the rail is the Program home's module data (`program::modules()`), its live session and its coordinator form.
  The page's blocks (the quiz navigation during an attempt) come first;
- on an activity page the eyebrow reads "Module 2 of 8 · Watch the session" (`core_renderer::page_eyebrow()`).

The landmarks are the band's "Module steps" navigation, the content (`main`) and the rail ("About this
module", an `aside` outside `main`). The keyboard order follows them.

"My modules" opens the person's current module (the course format redirects the course page, see its README),
and is the current tab on every page in the module layout.

### The course's own pages
`course_pages::applies()` picks the program course's pages that sit beside its content: in the course's own
context (not an activity's), other than the course page and the sections' pages. Participants shares the course
page's `course-view-` page type, so those two are told apart by address. On these pages:
- the course index is left out (`course_pages::prepare()`, called by `layout/module.php` for the course and
  in-course layouts, and by `layout/coursepage.php` for the report and admin layouts, before Boost's
  `drawers.php` reads it);
- the title is the course navigation's current tab (`course_pages::title()`), in place of the course's name,
  which is Moodle's default heading for them ("Course: …" on Competencies). A page with a title of its own, such
  as the cohort report, keeps it.

Activities inside the course (a quiz's results, for example) and site pages are unchanged.

### The module page
The program course uses the **Learning Hub modules** course format (`format_educare`): Custom sections, with
one addition. A module's own page (`course/section.php`) shows the module page, outside editing mode. The
format's single output class picks the template; the data and template are the theme's, next to the Program
home's, and use the same structure rules:
- the page is used for a **module** the person can open, whose items are all steps (subsections). Every other
  section, editing mode, and a module that also holds activities of its own keep Moodle's own pages;
- a module that is **not open yet** (`module_shell::is_locked()`: published, with a reason Moodle shows, such as
  an opening date) gets a variant in the same layout. Core sends its page to the restricted-section page, which
  uses this format's output class too. The band says "Not open yet" with when it opens, the six steps are listed
  as "Not open yet" without links, and the content is one card with the opening date and "Back to home". None of
  its activities are listed. An activity or step inside it keeps Moodle's own refusal;
- a step is **Done** when all its tracked activities are complete (`learning::progress()`). **You are here** is
  the step holding the module's next activity. A step whose subsection is not open yet says so. People whose
  completion is not tracked (staff) see the steps without statuses;
- each step's activities are **core's own course output** (`content\section\cmlist`), rendered as HTML: names,
  icons, "Mark as done", completion, availability, descriptions, and file type and size. Completion and the
  course index keep working through core's JavaScript;
- the band, the steps and the rail are the module layout's (above).

The goals, practice, check and reflection texts on the cards are the activities' descriptions
(`scripts/build-program.php` sets them), so the program team edits them in Moodle.

Planned for later: the recording's resume point, audio-only version and playback speed on the Watch step, and
"Explain this module in simpler words". The reflection stays Moodle's assignment, which keeps it private.

### Quiz pages
Each module's check is a five-question quiz in interactive mode: one question per page, free navigation, and
"Check" after each answer gives the feedback at once (`scripts/build-program.php` sets this). The theme's
`mod_quiz` renderer only adds to core's output; core keeps the questions, the response form, the timer and the
navigation:
- **Save and leave** posts the page's answers to the attempt form's own address, without "next" or "finish",
  then returns to the quiz page. Without JavaScript it is a link to the quiz page; answers also save
  automatically every 60 seconds (`quiz/autosaveperiod`, which `apply-theme.php` keeps at 60 or less);
- **Your time** reads the person's own quiz settings, with their overrides (`quiz_settings::create($quizid,
  $userid)`). A learner with extra time sees their own total ("Your total: 15 mins"), never a reason, and
  nothing about anyone else. Only administrators set accommodations;
- **answered** counts the questions core marks as answered. In interactive mode an answer counts once it is
  checked;
- `quiz_keyboard.js` fixes a keyboard trap from core: before an answer is chosen, core's hidden "Clear my
  choice" radio is the group's Tab stop and `qtype_multichoice/clearchoice` sends its focus back to the first
  answer, so Tab could not leave the question. Coming from the question's answers, it now moves on.

Differences from the prototype, by design: "Check" keeps Moodle's wording (a theme can't change another
component's strings), and the question header keeps core's "Question 2"; "2 of 5" is in the panel and the line
above. The questions are placeholders until the curriculum developer writes them.

`mod_quiz_renderer::attempt_page()` copies core's method to add one line; re-compare it after each Moodle
upgrade.

### The certificate's web page version
The certificate is `mod_customcert`'s PDF, in the learner's profile language. The PDF is not tagged for screen
readers, so `certificate.php?id={cmid}` gives the same facts as HTML, in the page's language, and prints as the
certificate alone. The certificate's description links to it.
- A learner who has earned it (it opens when the eight checks are complete) and hasn't downloaded it is issued
  it on this page, as customcert does on download, so both carry the same verification code. The code links to
  customcert's verification page, which anyone can open (`verifyany`).
- Someone who manages the certificate sees a preview with a sample name, and a link to the PDF's editor, where
  customcert previews the PDF.
- Anyone else sees each module's check, done or not (in words), with links to those open now. Unpublished
  modules are left out.

### Course order with subsections
Each program module holds six subsections (`mod_subsection`). Moodle's `get_cms()` lists the contents of
subsections after every top-level section. `learning::cms_in_order()` walks the course the way it is shown,
so "next step", progress totals, the course outline and the role views all follow the six steps in order.

### Overridden templates
Re-compare these with their source after each Moodle upgrade.

| Template | Started from | Change |
|---|---|---|
| `templates/theme_boost/navbar.mustache` | `theme/boost/templates/navbar.mustache` | The brand block (logo and two-line name), and the language switch in place of the language menu |
| `templates/theme_boost/footer.mustache` | `theme/boost/templates/footer.mustache` | A visible footer instead of the "?" popover. The same footer data, plus the support hours, accessibility statement and language switch |
| `templates/core/login_layout.mustache` | `theme/boost/templates/core/login_layout.mustache` (Boost's own override) | One column: the top row, the login card and the help panel |
| `templates/header_*.mustache`, `block_myoverview/progress-bar.mustache` | Boost's header and the block's progress bar | See the table above |
| `templates/module_layout.mustache`, `layout/module.php` | `theme/boost/templates/drawers.mustache`, `theme/boost/layout/drawers.php` | No course index, block drawer or drawer toggles; the band (header, chips, steps) above two columns, the content and the rail. The layout builds Boost's context minus the drawers |

The Program home's and module layout's own templates (`program_home`, `glance`, `module_card`, `module_page`,
`module_tracker`, `module_aside`, `module_nav`, `coordinator_form`), and those of Explore by topic and the
cohort report (`explore`, `filters`, `cohort_report`), are not overrides.

The language switch is its own template, `templates/language_toggle.mustache`, rendered by
`core_renderer::language_toggle()` (top bar) and `language_toggle_full()` (footer and login). It uses core's
`\core\output\language_menu` data. When more than two languages are installed it falls back to Boost's
language menu. It is not an override of `theme_boost/language_menu`, because Moodle gives logged-in users
no language menu in the top bar (only in the user menu).

### Settings
*Site administration › Appearance › Themes › EduCare* (`settings.php`):
- **Program course**: the shortname of the course "My modules" opens. The default is `EDUCARE-DEMO`.
- **About the program**: the link above the login card. The default is the site home.
- **Program coordinator**: the username of the person who receives learners' messages from the Program home.
  Learners can only write to someone who shares a course with them. `apply-theme.php` sets `demo_admin_2`.
- **Cohort report minimum group size**: figures based on fewer organizations or learners than this read
  "Fewer than …" in the cohort report and its export. From 2 to 10; the default is 3.

The logo is core's (*Appearance › Logos*). `scripts/apply-theme.php` sets `pix/logo-mark.svg` there when the
site has no logo yet. The accessibility statement is a Page on the site home with the ID number
`site-accessibility`, which the footer links to. The program team edits it in Moodle; `apply-theme.php` gives it
the client's text once per `STATEMENT_VERSION`, so raise that constant when the text in the script changes.

Display settings are the Accessibility plugin's (`local/accessibility`). `apply-theme.php` chooses its features
and names its menu entry, close and reset buttons ("Display settings", "Reset to default") through Language
customisation, and turns the plugin's floating button off (its *Launcher* setting: user menu only), once per
`DISPLAY_SETTINGS_VERSION`. The theme's Accessibility button opens the panel; `scss/post/_displaysettings.scss`
places and styles it.

## Design system

| File | Role |
|---|---|
| `scss/_tokens.scss` | **The single source of truth**: colours, type scale, spacing, radii, three elevation levels, focus ring, motion, layout widths |
| `scss/_fonts.scss` | Atkinson Hyperlegible Next (Latin and Latin Extended, for French), served from `fonts/atkinson/` under SIL OFL 1.1. No third-party font service is contacted |
| `scss/pre.scss` | Maps the tokens onto Moodle Design System (`$mds-*`), Bootstrap and Boost variables before Boost compiles |
| `scss/post/_base.scss` | Custom properties, typography, links, focus |
| `scss/post/_shell.scss` | Top bar (on a phone, the logo only), navigation pills, language switch, page header, drawers, footer |
| `scss/post/_components.scss` | Buttons, cards, forms, tables, menus, dialogs, alerts, badges, progress |
| `scss/post/_hero.scss` | Dashboard and course headers |
| `scss/post/_dashboard.scss` | Dashboard and My courses: the Program home sections, blocks as open sections, course cards |
| `scss/post/_course.scss` | The syllabus sheet, activity rows and icon tiles, the course index |
| `scss/post/_module.scss` | The module page: the step cards, the "You are here" card, the module list |
| `scss/post/_modlayout.scss` | The module layout: the band, the six step cards, the two columns and the rail's cards |
| `scss/post/_activity.scss` | Lesson reading surface, media, the previous/next footer, forum details |
| `scss/post/_login.scss` | Login page |
| `scss/post/_pages.scss` | Every other page: the page header and its rule; data tables and long forms as white sheets; the profile banner; preferences, site administration and settings pages; calendar; course catalogue; forum and certificate pages; messaging and the notification popovers |
| `scss/post/_quiz.scss` | The quiz page's facts; during an attempt, the question cards, answer rows, navigation squares and Your time; the attempt summary |
| `scss/post/_certificate.scss` | The certificate's web page version, and its print styles |
| `scss/post/_explore.scss` | The filter form (shared with the cohort report), tag chips and Explore by topic's list |
| `scss/post/_report.scss` | The cohort report: the export button row, the privacy note and the table, which scrolls on its own on a phone |
| `scss/post/_displaysettings.scss` | The Accessibility button, and the Accessibility plugin's panel as a drawer under the top bar |
| `scss/post/_a11y.scss` | Breakpoints, touch targets, reduced motion, forced colours |

To change a colour or size, edit `_tokens.scss`, then purge caches with
`php admin/cli/purge_caches.php`. Course HTML can use the tokens as CSS custom properties, for example
`var(--edu-brand)`.

Course content can use these classes: `.educare-welcome`, `__eyebrow`, `__cta` and `__tags`.

## Colour roles

| Purpose | Background | Text on it |
|---|---|---|
| Page / surface | `#F6F5F1` paper / `#FFFFFF` | `#1B1F1E`, 15.3:1 (secondary `#555D5B`, 6.2:1) |
| Primary action, top-bar pill, header bands | `#0B5F6B` teal | white, 7.3:1; secondary `#CDE4E7`, 5.5:1 |
| Links, focus ring on light, checked controls | n/a | `#0B5F6B`, 7.3:1 on white, 6.7:1 on paper |
| Selected item | `#E2EFF0` | `#084A54`, 8.4:1 |
| Footer | `#1B1F1E` ink | white, 16.7:1; secondary `#D5DAD9`, 11.8:1 |
| Eyebrows, tags | white / `#FCEBDD` amber tint | `#8A4B0F`, 6.8:1 / 5.8:1 |
| Success, completed | `#E3F1E8` | `#276B4A`, 5.5:1 |
| Pending, attention | `#FCEBDD` amber tint | `#8A4B0F`, 5.8:1 |
| Error, destructive | `#F9E3E0` (button `#B0302B`) | `#B0302B`, 5.2:1 (white on the button, 6.4:1) |

Every text colour meets WCAG 2.2 AA against its background. Form-control borders (`#7A817F`) meet the
3:1 non-text contrast requirement (4.0:1 on white). Amber is for highlights and focus rings: `#B45309`
on light surfaces (5.0:1 on white) and `#F5C26B` on teal and ink (4.4:1 and 10.2:1). It is never used for
small text on teal.

## Accessibility behaviour
- One focus ring everywhere: 3px with a 2px gap, amber `#B45309` on light surfaces and `#F5C26B` on teal
  and on the footer.
- The language switch is a link with `lang` and `hreflang`. Its visible text ("FR") is followed by the
  language's full name for screen readers. Switching keeps the page and all progress.
- Course sections are not numbered: the number would skip modules a person cannot see.
- Progress bars and rings are decorative (`aria-hidden`); the same value is always given as text.
- `prefers-reduced-motion` switches off transitions and hover movement.
- `forced-colors` (Windows High Contrast) keeps borders, progress and focus outlines visible.
- On coarse pointers, course-index rows, buttons and previous/next links are at least 44px tall. Quiz answer
  rows and question buttons are 44px on every screen.
- A question button's tick for "answered" is decorative; the button's title gives the state in words. A
  check's "Done" on the certificate page is a word, with the tick beside it.
- Tab moves through a quiz question and on to "Check" and "Next question", even before an answer is chosen.
- The colour-mode (dark) switch of Boost is off on this site. EduCare is designed as a light theme.

## Install
The demo's `setup.sh` installs and activates the theme, then `scripts/apply-theme.php` applies the site
settings it relies on (languages, logo, site name, accessibility statement). For an existing site, run:

```sh
php admin/cli/upgrade.php --non-interactive
php admin/cli/cfg.php --name=theme --set=educare
php admin/cli/purge_caches.php
```
