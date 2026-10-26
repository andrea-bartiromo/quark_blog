#!/usr/bin/env bash
set -euo pipefail

usage() {
  echo "Usage: $0 --app-root DIR --external-log-dir DIR --lock-file FILE --keep-days DAYS [--dry-run]" >&2
  exit 2
}

fail() {
  echo "ERROR: $*" >&2
  exit 1
}

canonical_dir() {
  [[ -d "$1" ]] || fail "directory does not exist: $1"
  realpath -e -- "$1" 2>/dev/null || fail "cannot resolve directory: $1"
}

app_root=""
external_log_dir=""
lock_file=""
keep_days=""
dry_run=false

while [[ $# -gt 0 ]]; do
  case "$1" in
    --app-root) app_root="${2:-}"; shift 2 ;;
    --external-log-dir) external_log_dir="${2:-}"; shift 2 ;;
    --lock-file) lock_file="${2:-}"; shift 2 ;;
    --keep-days) keep_days="${2:-}"; shift 2 ;;
    --dry-run) dry_run=true; shift ;;
    *) usage ;;
  esac
done

[[ -n "$app_root" && -n "$external_log_dir" && -n "$lock_file" && -n "$keep_days" ]] || usage
[[ "$keep_days" =~ ^[1-9][0-9]*$ ]] || fail "keep-days must be a positive integer"

app_root="$(canonical_dir "$app_root")"
app_logs_dir="$(canonical_dir "$app_root/storage/logs")"
external_log_dir="$(canonical_dir "$external_log_dir")"

lock_parent="$(canonical_dir "$(dirname -- "$lock_file")")"
lock_name="$(basename -- "$lock_file")"
[[ "$lock_name" != "." && "$lock_name" != ".." && "$lock_name" != */* ]] || fail "invalid lock file"
lock_file="$lock_parent/$lock_name"

stamp="$(date -u +%Y%m%dT%H%M%SZ)"
rotated=0
pruned=0

rotate_log() {
  local file="$1"
  local archive mode

  [[ -f "$file" && ! -L "$file" ]] || return 0
  [[ -s "$file" ]] || return 0

  archive="${file}.${stamp}"
  [[ ! -e "$archive" ]] || fail "archive path already exists: $archive"

  if "$dry_run"; then
    printf 'Would rotate: %s -> %s.gz\n' "$file" "$archive"
    return 0
  fi

  mode="$(stat -c '%a' -- "$file")"
  mv -- "$file" "$archive"
  : > "$file"
  chmod "$mode" -- "$file"
  gzip -9 -- "$archive"
  touch -- "${archive}.gz"

  printf 'Rotated: %s -> %s.gz\n' "$file" "$archive"
  rotated=$((rotated + 1))
}

prune_archives() {
  local directory="$1"
  local archive

  while IFS= read -r -d '' archive; do
    if "$dry_run"; then
      printf 'Would prune: %s\n' "$archive"
      continue
    fi

    rm -f -- "$archive"
    printf 'Pruned: %s\n' "$archive"
    pruned=$((pruned + 1))
  done < <(
    find -P "$directory" -maxdepth 1 -type f \
      -name '*.log.*.gz' -mtime "+$keep_days" -print0
  )
}

run_rotation() {
  rotate_log "$external_log_dir/scheduler.log"

  shopt -s nullglob
  local file
  for file in "$app_logs_dir"/*.log; do
    rotate_log "$file"
  done
  shopt -u nullglob

  prune_archives "$external_log_dir"
  prune_archives "$app_logs_dir"

  if "$dry_run"; then
    echo "Dry-run completed: no file changed."
  else
    echo "Rotation completed: $rotated log(s) rotated, $pruned archive(s) pruned."
  fi
}

if "$dry_run"; then
  run_rotation
  exit 0
fi

exec 9>"$lock_file"
flock -w 60 9 || fail "could not acquire runtime log lock within 60 seconds"

run_rotation