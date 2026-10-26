# Runtime log retention

## Scope

This procedure manages only Kairus runtime logs:

- `~/logs/scheduler.log`;
- files matching `storage/logs/*.log` under the application root.

It never touches database backups, media, public assets, Git data, application storage outside `storage/logs`, or arbitrary files in either directory.

## Policy

- Rotate non-empty active logs once per day.
- Compress each rotated archive with gzip.
- Retain compressed archives for 14 days.
- Prune only files matching `*.log.*.gz` older than the configured retention.
- Keep the active log files in place with their original permissions.

## Script

```bash
bash scripts/rotate-runtime-logs.sh \
  --app-root "$PWD" \
  --external-log-dir "$HOME/logs" \
  --lock-file "$HOME/tmp/kairus-scheduler.lock" \
  --keep-days 14 \
  --dry-run
```

`--dry-run` reports the files that would be rotated or pruned and does not change anything.

The script obtains an exclusive `flock` lock. The production scheduler must use the same lock file so rotation never renames or compresses a scheduler-owned log while `schedule:run` is writing it.

## Production cron setup

Apply these lines only after the release containing the script has passed CI and has been deployed. Replace `<APP_ROOT>` and `<HOME>` with absolute production paths.

```cron
* * * * * /usr/bin/flock -w 55 <HOME>/tmp/kairus-scheduler.lock /bin/bash -lc 'cd <APP_ROOT> && /usr/local/bin/php artisan schedule:run >> <HOME>/logs/scheduler.log 2>&1'
7 0 * * * cd <APP_ROOT> && /bin/bash scripts/rotate-runtime-logs.sh --app-root <APP_ROOT> --external-log-dir <HOME>/logs --lock-file <HOME>/tmp/kairus-scheduler.lock --keep-days 14 >> <HOME>/logs/log-rotation.log 2>&1
```

The queue worker line remains unchanged. Its output is currently small and is intentionally outside this rotation scope because it is not protected by the scheduler lock.

Before adding the daily cron entry, run the script once with `--dry-run`. After the first real run, verify that:

- `scheduler.log` and the files in `storage/logs` still exist;
- dated `.gz` archives were created;
- `php artisan schedule:list` still succeeds;
- the scheduler continues to execute normally.

## Rollback

Remove the daily rotation line and restore the previous scheduler cron line. Existing compressed archives remain available for inspection and no application data needs restoration.
