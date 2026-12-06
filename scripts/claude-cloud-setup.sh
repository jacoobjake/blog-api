#!/bin/bash
# Installs project dependencies in Claude Code cloud sessions.
# Started in the background by the SessionStart hook in .claude/settings.json; exits immediately on local machines.
# Progress: /tmp/claude-cloud-setup-<repo>.status (running | ok | failed) and /tmp/claude-cloud-setup-<repo>.log
# Rerun by hand from the repo root: bash scripts/claude-cloud-setup.sh

if [ "$CLAUDE_CODE_REMOTE" != "true" ]; then
  exit 0
fi

CLAUDE_PROJECT_DIR="${CLAUDE_PROJECT_DIR:-$(cd "$(dirname "$0")/.." && pwd)}"
cd "$CLAUDE_PROJECT_DIR" || exit 1
name=$(basename "$CLAUDE_PROJECT_DIR")
status=/tmp/claude-cloud-setup-$name.status
log=/tmp/claude-cloud-setup-$name.log
lock=/tmp/claude-cloud-setup-$name.lock

# One run at a time; take over a lock left by a run that was killed
if ! mkdir "$lock" 2>/dev/null; then
  if kill -0 "$(cat "$lock/pid" 2>/dev/null)" 2>/dev/null; then
    exit 0
  fi
  rm -rf "$lock" && mkdir "$lock" || exit 1
fi
echo $$ > "$lock/pid"
trap 'rm -rf "$lock"' EXIT

setup() {
  [ -f .env ] || cp .env.example .env || return 1

  # Composer: skip when composer.lock and this script are unchanged since the last install
  local hashes=vendor/.claude_cloud_setup.sha256
  if ! sha256sum --check --status "$hashes" 2>/dev/null; then
    rm -f "$hashes"
    composer install --no-interaction --prefer-dist --no-progress || return 1
    sha256sum scripts/claude-cloud-setup.sh composer.lock > "$hashes"
  fi
  grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force || return 1

  # Node: skip when the lockfile and this script are unchanged; --ignore-scripts skips git-hook installers
  local nhashes=node_modules/.claude_cloud_setup.sha256
  if ! sha256sum --check --status "$nhashes" 2>/dev/null; then
    rm -f "$nhashes"
    if [ -f package-lock.json ]; then
      npm ci --ignore-scripts --no-audit --no-fund || return 1
      sha256sum scripts/claude-cloud-setup.sh package.json package-lock.json > "$nhashes"
    else
      npm install --ignore-scripts --no-audit --no-fund || return 1
      sha256sum scripts/claude-cloud-setup.sh package.json > "$nhashes"
    fi
  fi

  # SQLite: create and migrate. Never reset an existing database.
  if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite || return 1
    if ! php artisan migrate --seed --force; then
      rm -f database/database.sqlite  # created by this run; remove so the next run starts clean
      return 1
    fi
  else
    php artisan migrate --force || return 1
  fi
}

echo running > "$status"
if setup > "$log" 2>&1; then
  echo ok > "$status"
else
  echo "failed: see $log" > "$status"
fi
exit 0
