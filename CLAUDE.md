@AGENTS.md

## Claude Code cloud sessions

Dependencies install in the background when a cloud session starts (`scripts/claude-cloud-setup.sh`, run by the SessionStart hook). Before running tests, builds or the app, run `cat /tmp/claude-cloud-setup-$(basename "$PWD").status` from the repo root:
- `running`: wait and check again.
- `ok`: ready.
- `failed`: read the `.log` file next to it, fix the cause if it's environmental, then rerun `bash scripts/claude-cloud-setup.sh`.
- No status file: the hook didn't run; run `bash scripts/claude-cloud-setup.sh` yourself.
