# EduCare Moodle demo

A local Moodle 5.3 prototype of the EduCare bilingual (English / Canadian French) course, with synthetic accounts and data, packaged to run on any computer with Docker. The presenter walkthrough and test checklist are in [DEMO-TEST-MANUAL.md](DEMO-TEST-MANUAL.md).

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

To apply the EduCare theme to a demo that was set up before the theme existed (`setup.sh` does this for new installs):

```sh
source ./env.sh
mdc exec -T webserver php /var/www/html/admin/cli/upgrade.php --non-interactive
mdc exec -T webserver php < scripts/apply-theme.php
```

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
| `moodle/public/theme/educare/` | The EduCare theme: a Boost child theme with its own design system, dashboard and course headers (see its README) |
| `setup.sh`, `env.sh`, `scripts/` | Setup and environment |

All accounts and data are synthetic. The exported database contains no passwords, sessions, site keys or salts: `setup.sh` sets the password you choose and generates new keys for each install.

Moodle, moodle-docker and mod_customcert are GPL v3; see their own licence files.
