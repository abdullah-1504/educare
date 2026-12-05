#!/usr/bin/env bash
# Start the EduCare demo containers and load the demo course into them.
#
#   ./setup.sh           first-time setup; asks for the demo password
#   ./setup.sh --reset   wipe this copy's demo and load the original data again
#
# Set DEMO_PASSWORD in the environment to skip the password prompt.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
source ./env.sh
mdc() { ./moodle-docker/bin/moodle-docker-compose "$@"; }
fail() { echo "$*" >&2; exit 1; }

reset=0
case "${1:-}" in
  "") ;;
  --reset) reset=1 ;;
  *) fail "Usage: ./setup.sh [--reset]" ;;
esac

command -v docker >/dev/null || fail "Docker is required: https://docs.docker.com/get-docker/"
docker info >/dev/null 2>&1 || fail "Docker is installed but not running. Start Docker and try again."
docker compose version >/dev/null 2>&1 || fail "Docker Compose v2 ('docker compose') is required."

# Never touch containers that belong to another folder, and never reload over a demo
# that is already set up unless --reset was given.
existing="$(mdc ps -a -q webserver 2>/dev/null || true)"
if [ -n "$existing" ]; then
  source_dir="$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/www/html"}}{{.Source}}{{end}}{{end}}' "$existing")"
  if [ "$source_dir" != "$MOODLE_DOCKER_WWWROOT" ]; then
    fail "Docker project '$COMPOSE_PROJECT_NAME' is already used by another folder ($source_dir).
To run this copy beside it, pick another name and port, for example:
  COMPOSE_PROJECT_NAME=educare2 MOODLE_DOCKER_WEB_PORT=127.0.0.1:8086 ./setup.sh"
  fi
  if [ "$reset" -ne 1 ]; then
    fail "The demo is already set up in this folder. Start it with:  source ./env.sh && mdc start
To throw away all changes and load the original demo data again:  ./setup.sh --reset"
  fi
fi

password="${DEMO_PASSWORD:-}"
if [ -z "$password" ]; then
  read -r -s -p "Choose a password for all demo accounts: " password; echo
  read -r -s -p "Type it again: " again; echo
  [ "$password" = "$again" ] || fail "The passwords don't match."
fi
[ -n "$password" ] || fail "The password can't be empty."

echo "Starting containers (the first run downloads about 2.3 GB of Docker images)..."
# Only what the demo needs; moodle-docker's selenium and exttests services are for Moodle's own test suites.
mdc up -d webserver db mailpit

echo "Waiting for the database..."
for _ in $(seq 1 90); do
  # Over TCP only: during first start Postgres runs a socket-only init server, then restarts.
  if mdc exec -T db pg_isready -q -h 127.0.0.1 -U moodle -d moodle </dev/null; then break; fi
  sleep 2
done
mdc exec -T db pg_isready -q -h 127.0.0.1 -U moodle -d moodle </dev/null || fail "The database did not start. See: mdc logs db"

if [ "$(mdc exec -T db psql -U moodle -d moodle -Atc "select to_regclass('m_config') is not null" </dev/null)" = "t" ]; then
  [ "$reset" -eq 1 ] || fail "The database already holds a Moodle site. Use ./setup.sh --reset to replace it."
  echo "Removing the current demo data..."
  mdc exec -T db psql -q -v ON_ERROR_STOP=1 -U moodle -d moodle -c 'SET client_min_messages = warning; DROP SCHEMA public CASCADE; CREATE SCHEMA public;' </dev/null
  mdc exec -T webserver sh -c 'rm -rf /var/www/moodledata/*' </dev/null
fi

echo "Loading the demo database..."
gunzip -c data/educare-db.sql.gz | mdc exec -T db psql -q -v ON_ERROR_STOP=1 -U moodle -d moodle >/dev/null

echo "Loading uploaded files and language packs..."
mdc exec -T webserver sh -c 'tar xzf - -C /var/www/moodledata && chown -R www-data:www-data /var/www/moodledata' < data/moodledata.tar.gz

echo "Setting the demo password and this install's own keys..."
# Passed by name, so the password never appears in a command line.
DEMO_PASSWORD="$password" mdc exec -T -e DEMO_PASSWORD webserver php < scripts/finalize-demo.php

echo "Installing the EduCare theme and plugins..."
# Through sh -c so that Git Bash on Windows does not rewrite the container path.
mdc exec -T webserver sh -c 'php /var/www/html/admin/cli/upgrade.php --non-interactive >/dev/null' </dev/null

echo "Building the bilingual program course..."
mdc exec -T webserver php < scripts/build-program.php

echo "Setting role permissions from the client's account table (after the course: some items have their own access)..."
mdc exec -T webserver php < scripts/apply-roles.php

echo "Applying the Learning Hub look and site settings..."
mdc exec -T webserver php < scripts/apply-theme.php

port="${MOODLE_DOCKER_WEB_PORT##*:}"
cat <<EOF

The EduCare demo is ready: http://localhost:${port}/course/view.php?id=2
Log in with any demo account (see README.md) and the password you just chose.
Stop it with:   source ./env.sh && mdc stop
EOF
