#!/usr/bin/env python3
"""Execute the exact Ratatouille FebBox query against SearXNG's JSON API.

Uses only the Python standard library. Exit status is 0 only when the *first*
organic result is a FebBox share URL; the second result is never substituted.

Usage:
    python tests/test_ratatouille.py --base-url http://localhost:8080
"""

from __future__ import annotations

import argparse
import gzip
import json
import os
import re
import sys
import zlib
from typing import Any
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlparse
from urllib.request import Request, urlopen

# The query under test. Do not change it to make the test pass.
QUERY = 'site:febbox.com/share/ "Ratatouille" "2007"'

FEBBOX_HOSTS = {"febbox.com", "www.febbox.com"}
FEBBOX_SHARE_PREFIX = "/share/"

# SearXNG emits Server-Timing as: total_0_engine;dur=... for engines that
# returned successfully, including engines that returned zero results.
TIMING_ENGINE_RE = re.compile(r"total_\d+_([^;,\s]+)")

DEFAULT_BASE_URL = os.environ.get("SEARXNG_URL", "http://localhost:8080")


def is_febbox_share_url(url: str) -> bool:
    """True only for http(s)://febbox.com/share/... (or www)."""
    parsed = urlparse(url)
    if parsed.scheme not in ("http", "https"):
        return False
    if parsed.hostname not in FEBBOX_HOSTS:
        return False
    return parsed.path.startswith(FEBBOX_SHARE_PREFIX)


def fetch(base_url: str, timeout: float) -> tuple[dict[str, Any], str]:
    params = urlencode(
        {
            "q": QUERY,
            "format": "json",
            "categories": "general",
            "language": "all",
        }
    )
    endpoint = base_url.rstrip("/") + "/search?" + params
    # SearXNG's limiter (kept enabled) expects these baseline headers on
    # /search requests. They are normal HTTP headers, not a bypass.
    request = Request(
        endpoint,
        headers={
            "Accept": "text/html, application/json;q=0.9, */*;q=0.8",
            "Accept-Encoding": "gzip, deflate",
            "Accept-Language": "en-US,en;q=0.9",
            "User-Agent": "febbox-search-service-test/1.0",
        },
    )
    try:
        with urlopen(request, timeout=timeout) as response:  # noqa: S310
            raw_body = response.read()
            content_encoding = (response.headers.get("Content-Encoding") or "").lower()
            if content_encoding == "gzip":
                raw_body = gzip.decompress(raw_body)
            elif content_encoding == "deflate":
                raw_body = zlib.decompress(raw_body)
            body = raw_body.decode("utf-8")
            server_timing = response.headers.get("Server-Timing", "")
    except HTTPError as exc:
        detail = exc.read().decode("utf-8", errors="replace")[:500]
        raise SystemExit(
            f"ERROR: SearXNG returned HTTP {exc.code} for the JSON endpoint.\n"
            f"{detail}\n"
            "Check that 'json' is listed under search.formats in settings.yml."
        ) from exc
    except URLError as exc:
        raise SystemExit(f"ERROR: cannot reach SearXNG at {base_url}: {exc.reason}") from exc

    try:
        payload = json.loads(body)
    except json.JSONDecodeError as exc:
        raise SystemExit(f"ERROR: SearXNG response is not valid JSON: {exc}") from exc

    if not isinstance(payload, dict):
        raise SystemExit("ERROR: unexpected JSON structure from SearXNG.")
    return payload, server_timing


def failed_engines(payload: dict[str, Any]) -> list[tuple[str, str]]:
    """Read SearXNG's unresponsive_engines list: [[name, message], ...]."""
    failures: list[tuple[str, str]] = []
    for item in payload.get("unresponsive_engines") or []:
        if isinstance(item, (list, tuple)) and len(item) >= 2:
            failures.append((str(item[0]), str(item[1])))
        else:
            failures.append((str(item), "unknown error"))
    return sorted(failures)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--base-url",
        default=DEFAULT_BASE_URL,
        help="SearXNG base URL (default: %(default)s)",
    )
    parser.add_argument(
        "--timeout",
        type=float,
        default=30.0,
        help="Request timeout in seconds (default: %(default)s)",
    )
    args = parser.parse_args()

    payload, server_timing = fetch(args.base_url, args.timeout)

    print(f"Query: {QUERY}")
    print(f"SearXNG: {args.base_url.rstrip('/')}")
    print("-" * 70)

    results = payload.get("results") or []
    if not isinstance(results, list):
        results = []

    # Inspect result #0 only. Never scan for a "better" result.
    first = results[0] if results else None
    first_title = (first or {}).get("title") or ""
    first_url = (first or {}).get("url") or ""
    first_ok = first is not None and is_febbox_share_url(first_url)

    print(f"Organic results returned: {len(results)}")
    if first is None:
        print("First result title: <none>")
        print("First result URL: <none>")
    else:
        print(f"First result title: {first_title}")
        print(f"First result URL: {first_url}")
    print(f"First result is a FebBox share URL: {'YES' if first_ok else 'NO'}")
    if results and not first_ok:
        print("NOTE: result #2+ is intentionally NOT checked or substituted.")

    failures = failed_engines(payload)
    with_results = sorted(
        {str(r.get("engine", "")) for r in results if r.get("engine")}
    )

    # Fall back to results-derived names if Server-Timing is unavailable.
    timing_engines = set(TIMING_ENGINE_RE.findall(server_timing))
    responded = sorted((timing_engines or set(with_results)) - {name for name, _ in failures})

    print("-" * 70)
    print(f"Engines responded ({len(responded)}): {', '.join(responded) if responded else 'none detected'}")
    print(f"Engines with results: {', '.join(with_results) if with_results else 'none'}")
    if failures:
        print(f"Engines failed ({len(failures)}):")
        for name, message in failures:
            print(f"  - {name}: {message}")
    else:
        print("Engines failed: none reported by SearXNG")
    print("-" * 70)

    if first_ok:
        print("RESULT: PASS - first organic result is a FebBox share URL.")
        return 0
    print("RESULT: FAIL - first organic result is not a valid FebBox share URL.")
    return 1


if __name__ == "__main__":
    sys.exit(main())
