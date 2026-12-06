# EduCare Moodle demo: Black Opportunity Learning Hub

A local Moodle 5.3 prototype of the Black Opportunity Learning Hub: one bilingual (English / Canadian French) leadership program, with synthetic accounts and data, packaged to run on any computer with Docker. The presenter walkthrough and test checklist are in [DEMO-TEST-MANUAL.md](DEMO-TEST-MANUAL.md).

## The program

One course (`EDUCARE-DEMO`) shows one language at a time: the language switch at the top of every page changes the interface and the course content together, and progress is kept.

| Section | Contents |
|---|---|
| Program home | Announcements, "How to use the Learning Hub", the certificate |
| Modules 1–8 | Governance and board leadership · Strategic planning · Financial empowerment · Fundraising and grant writing · Programs and measuring impact · People, volunteers and wellbeing · Partnerships and advocacy · Public speaking |
| Holistic wellness seminars | Three seminars, never tracked or reported |

Every module has the same six steps, each a subsection: **Start here**, **Watch the session**, **Resources**, **Practice**, **Check your learning** and **Reflect**. Modules 1, 2 and 8 are open; modules 3–6 and Public speaking sessions 2–6 open on dates in 2027; module 7 is unpublished, so reviewers and content staff can preview it. Each item is tagged with its capability area and tier; **Explore by topic** lists the program's activities by those tags.

The five demo learners belong to five synthetic organizations, one each. Each organization is a Moodle group in the course's **Organizations** grouping (ID number `organisations`), and only those groups' members (and the staff roles that see every group) can watch the session recordings. To add a real organization, create a group in that grouping (*Participants › Groups*) and add its learners.

The **Cohort progress report** (`/theme/educare/cohortreport.php?id=2`) shows administrators, facilitators and coaches each module's progress by organization, filtered by module, capability and tier, with a CSV export. It shows group totals only, and any figure based on fewer than three organizations or learners reads "Fewer than 3" (a theme setting).

## What you need

- Docker Desktop (macOS, Windows) or Docker Engine with Compose v2 (Linux), running. The first setup downloads about 2.3 GB of Docker images.
- Git and a bash shell. On Windows, use a WSL 2 terminal.
- Port 8085 free (see below to use another).

## Set it up

```sh
git clone -b educare-demo https://github.com/abdullah-1504/educare.git
cd educare
./setup.sh
```

`setup.sh` asks you to choose a password, starts the containers and loads the demo. Every demo account uses that password. Then open http://localhost:8085/course/view.php?id=2

## Demo accounts

| Role | Usernames |
|---|---|
| Site administrator | `admin` |
| EduCare administrator | `demo_admin`, `demo_admin_2` |
| Learner | `demo_learner`, `demo_org_2` … `demo_org_5` |
| Facilitator | `demo_facilitator`, `demo_facilitator_2` … `demo_facilitator_7` |
| Coach | `demo_coach`, `demo_coach_2` … `demo_coach_5` |
| Reviewer | `demo_reviewer`, `demo_reviewer_2` … `demo_reviewer_13` |
| Content developer | `demo_content` |
| Accessibility specialist | `demo_accessibility` |

## Day to day

From the repository folder:

```sh
source ./env.sh       # defines the mdc command for this shell
mdc stop              # stop the demo; data is kept
mdc start             # start it again
./setup.sh --reset    # discard all changes and reload the original demo data
mdc down              # remove the containers and all demo data
```

To bring a demo that was set up earlier up to date (`setup.sh` does this for new installs). Each script is safe to run again:

```sh
source ./env.sh
mdc exec -T webserver php /var/www/html/admin/cli/upgrade.php --non-interactive
mdc exec -T webserver php < scripts/build-program.php
mdc exec -T webserver php < scripts/apply-roles.php
mdc exec -T webserver php < scripts/apply-theme.php
```

`apply-roles.php` runs after `build-program.php`, because it also sets who may edit the session recordings. To check every role against the client's roles table, and the cohort report's figures (both read-only; each exits with 1 on any difference):

```sh
mdc exec -T webserver php < scripts/check-roles.php
mdc exec -T webserver php < scripts/check-report.php
```

In the gradebook, each module's check sits in its own grade category, "Module 2: Strategic planning". Learners see a module's category once the module is open, and their totals count the checks they have taken. `apply-roles.php` makes the learner role a graded role, so learners appear in the grader report. The demo's progress is seeded as completion, not quiz attempts, so the grades stay empty until learners take the checks.

`check-report.php` expects the demo's seeded progress: once people work through the program, its figures move on and only its rule checks still apply.

If port 8085 is taken, or another copy of the demo runs on the same computer, export a different port and project name first, and keep them set in any shell you use `mdc` from:

```sh
export COMPOSE_PROJECT_NAME=educare2 MOODLE_DOCKER_WEB_PORT=127.0.0.1:8086
./setup.sh
```

## What's here

| Path | Contents |
|---|---|
| `moodle/` | Moodle 5.3.1+ (`MOODLE_503_STABLE` at `5fdb0b5b1`) with its Composer `vendor/` folder, the demo `config.php`, and the Custom certificate plugin (`mod_customcert` at `45e8663`) |
| `moodle-docker/` | [moodlehq/moodle-docker](https://github.com/moodlehq/moodle-docker) at `f0583ec` |
| `data/educare-db.sql.gz` | The demo site's PostgreSQL database |
| `data/moodledata.tar.gz` | Uploaded files and the French language packs |
| `moodle/public/theme/educare/` | The EduCare theme: the Learning Hub look, top bar, footer, login page, Program home, the module layout (the six steps at the top and every module on the right, on every page inside a module), module page, course headers, the quiz attempt page and the certificate's web page version (see its README) |
| `moodle/public/course/format/educare/` | The Learning Hub modules course format: Custom sections, where a module opens as the module page and "My modules" opens the person's current module (see its README) |
| `moodle/public/filter/multilang2/` | The [Multi-Language Content (v2)](https://moodle.org/plugins/filter_multilang2) filter, 2.0.5.5, which shows the course content in one language at a time |
| `moodle/public/local/accessibility/` | The [Accessibility](https://moodle.org/plugins/local_accessibility) plugin, 3.0.9, unchanged: **Accessibility**, opened from the button next to the language switch at the top of every page, the sign-in page included (text size, font with a dyslexia-friendly choice, line, letter and word spacing, colours, link highlighting, hiding or dimming images, stopping motion, and Reset to default). `apply-theme.php` turns on those features and turns off the plugin's others (*Site administration › Plugins › Local plugins › Accessibility › Manage features*) |
| `scripts/build-program.php` | Builds the program course from the loaded demo data: sections, the six steps, tags, dates, calendar sessions, the five organizations, each module's five-question check (complete when graded, with immediate feedback), the program's completion (all eight checks), the certificate (open once they are complete, one language at a time, with a date and verification code), and the demo learners' progress |
| `scripts/apply-roles.php`, `scripts/apply-theme.php` | Role permissions from the client's account and roles tables; the theme and site settings, the accessibility statement and Display settings (each of these two once per version, so later edits in Moodle are kept) |
| `scripts/check-roles.php` | Checks each role's real access against the client's roles table, cell by cell |
| `scripts/check-report.php` | Checks the cohort report: its counting rules, the demo's figures with the minimum group size, and that no learner is named |
| `setup.sh`, `env.sh`, `scripts/` | Setup and environment |

All accounts and data are synthetic. The exported database contains no passwords, sessions, site keys or salts: `setup.sh` sets the password you choose and generates new keys for each install.

Moodle, moodle-docker, mod_customcert, filter_multilang2 and local_accessibility are GPL v3; see their own licence files. The Atkinson Hyperlegible Next font is under the SIL Open Font License 1.1; the fonts local_accessibility includes are listed with their licences in its `thirdpartylibs.xml`.
