#!/usr/bin/env bash
# Drive the NEON-vs-scalar A/B plus a ramsey/uuid headline on this ARM box.
# Usage: run_neon.sh <neon.so> <scalar.so> [core] [iters] [runs]
set -euo pipefail
if (( $# < 2 || $# > 5 )); then
  printf 'Usage: %s <neon.so> <scalar.so> [core] [iters] [runs]\n' "${0##*/}" >&2
  exit 64
fi
NEON="$1"; SCALAR="$2"; CORE="${3:-3}"; ITERS="${4:-300000}"; RUNS="${5:-25}"
if [[ ! "$ITERS" =~ ^0*[123456789][0123456789]*$ || ! "$RUNS" =~ ^0*[123456789][0123456789]*$ ]]; then
  printf 'iters and runs must be positive decimal integers\n' >&2
  exit 64
fi
PHP=php
HARNESS="$(dirname "$0")/neon_bench.php"
PIN="taskset -c $CORE"

run() { $PIN "$PHP" -d extension="$1" "$HARNESS" "$2" "$ITERS" "$RUNS"; }

echo "== host =="; uname -m; (lscpu | grep -i 'model name' | head -1) || true
echo "core=$CORE iters=$ITERS runs=$RUNS (best-of)"
echo
echo "== formatter A/B (RNG shared; delta = NEON formatter) =="
printf '%-14s %14s %14s\n' op NEON scalar
for op in from_bin v4_proc v7_proc v4_obj to_bin; do
  n=$(run "$NEON"   "$op" | awk '{print $2}')
  s=$(run "$SCALAR" "$op" | awk '{print $2}')
  printf '%-14s %14s %14s\n' "$op" "$n" "$s"
done
echo
echo "== NEON build vs ramsey/uuid =="
for op in v4_proc v4_obj v7_proc to_bin ramsey_v4 ramsey_v7 ramsey_parse; do
  run "$NEON" "$op"
done
