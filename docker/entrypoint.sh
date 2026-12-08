#!/bin/sh
# Wrapper around the official SearXNG entrypoint for Render/Docker hosting.
set -eu

# Never start with an empty or default secret.
if [ -z "${SEARXNG_SECRET:-}" ]; then
    echo "ERROR: SEARXNG_SECRET must be set to a long random value." >&2
    exit 1
fi

# Render sets PORT (default 10000). The official image maps SEARXNG_PORT to
# GRANIAN_PORT; here PORT is authoritative so the two never disagree.
unset SEARXNG_PORT
export GRANIAN_HOST=0.0.0.0
export GRANIAN_PORT="${PORT:-10000}"

# Render Key Value exposes a redis:// connection string. SearXNG's Valkey
# client accepts valkey:// / valkeys://, so normalize the scheme here.
case "${SEARXNG_VALKEY_URL:-}" in
    redis://*)  export SEARXNG_VALKEY_URL="valkey://${SEARXNG_VALKEY_URL#redis://}" ;;
    rediss://*) export SEARXNG_VALKEY_URL="valkeys://${SEARXNG_VALKEY_URL#rediss://}" ;;
esac

exec /usr/local/searxng/entrypoint.sh "$@"
