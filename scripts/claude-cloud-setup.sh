#!/bin/bash
# Installs project dependencies in Claude Code cloud sessions.
# Runs from the SessionStart hook in .claude/settings.json; exits immediately on local machines.
# PHP 8.4 is provisioned by the cloud environment's setup script, not here.

if [ "$CLAUDE_CODE_REMOTE" != "true" ]; then
  exit 0
fi

set -u
cd "$CLAUDE_PROJECT_DIR" || exit 1

[ -f .env ] || cp .env.example .env

# Composer: skip when composer.lock and this script are unchanged since the last install
hashes=vendor/.claude_cloud_setup.sha256
if ! sha256sum --check --status "$hashes" 2>/dev/null; then
  rm -f "$hashes"
  composer install --no-interaction --prefer-dist \
    && sha256sum scripts/claude-cloud-setup.sh composer.lock > "$hashes"
fi
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force

# Node: --ignore-scripts skips the husky `prepare` hook
nhashes=node_modules/.claude_cloud_setup.sha256
if ! sha256sum --check --status "$nhashes" 2>/dev/null; then
  rm -f "$nhashes"
  if [ -f package-lock.json ]; then
    npm ci --ignore-scripts && sha256sum package.json package-lock.json > "$nhashes"
  else
    npm install --ignore-scripts && sha256sum package.json > "$nhashes"
  fi
fi

# SQLite: create and migrate. Never reset an existing database.
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
  php artisan migrate --seed --force
else
  php artisan migrate --force
fi

exit 0
