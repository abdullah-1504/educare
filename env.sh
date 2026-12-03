# Source this before running moodle-docker commands by hand:  source ./env.sh
# Works from bash and zsh. To run a second copy beside this one, export a different
# COMPOSE_PROJECT_NAME and MOODLE_DOCKER_WEB_PORT before sourcing (see README.md).
_educare_root="$(cd "$(dirname "${BASH_SOURCE[0]:-${(%):-%x}}")" && pwd)"
export MOODLE_DOCKER_WWWROOT="$_educare_root/moodle"
export MOODLE_DOCKER_DB=pgsql
export MOODLE_DOCKER_PHP_VERSION=8.3
export MOODLE_DOCKER_WEB_PORT="${MOODLE_DOCKER_WEB_PORT:-127.0.0.1:8085}"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-educare}"
alias mdc="$_educare_root/moodle-docker/bin/moodle-docker-compose"
unset _educare_root
