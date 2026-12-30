#!/usr/bin/env python3
"""Real WordPress HTTP checks; run only against the disposable CI instance."""
import sys
from urllib.error import HTTPError
from urllib.request import Request, urlopen

BASE = "http://127.0.0.1:18087"
def fetch(path, method="GET"):
    try:
        with urlopen(Request(BASE + path, method=method), timeout=15) as r:
            return r.status, r.headers, r.read().decode("utf-8", errors="replace")
    except HTTPError as e:
        return e.code, e.headers, e.read().decode("utf-8", errors="replace")

mode = sys.argv[1]
if mode == "seed":
    code, h, md = fetch("/ai-test-current.md")
    assert code == 200 and "text/markdown" in h.get("Content-Type", ""), (code, h)
    assert 'rel="canonical"' in h["Link"] and "/ai-test-current/" in h["Link"]
    assert "noindex" in h["X-Robots-Tag"] and "no-cache" in h["Cache-Control"]
    assert "7.0°C" in md and "[Original source](https://example.org/source)" in md
    assert "| Metric | Value |" in md and "| --- | --- |" in md
    assert fetch("/ai-test-current/index.md")[0] == 200
    assert fetch("/ai-test-current.md", "HEAD")[2] == ""
    assert fetch("/ai-test-current.md?preview=1")[0] == 404
    assert fetch("/ai-test-page.md")[0] == 200
    for slug in ("draft", "private", "protected", "noindex", "nonexistent"):
        assert fetch(f"/ai-test-{slug}.md")[0] == 404, slug
    _, _, html = fetch("/ai-test-current/")
    assert 'rel="alternate" type="text/markdown"' in html
    assert 'rel="describedby"' in html and "ai-test-current.md" in html
    _, _, index = fetch("/llms.txt")
    assert "ai-test-current.md" in index and "ai-test-page.md" in index
    for slug in ("draft", "private", "protected", "noindex"):
        assert f"ai-test-{slug}.md" not in index, slug
    _, _, full = fetch("/llms-full.txt")
    for secret in ("DRAFT_SENTINEL", "PRIVATE_SENTINEL", "PROTECTED_SENTINEL", "NOINDEX_SENTINEL"):
        assert secret not in full, secret
elif mode == "update":
    assert "9.5°C" in fetch("/ai-test-current.md")[2]
    assert "7.0°C" not in fetch("/ai-test-current.md")[2]
elif mode == "unpublish":
    assert fetch("/ai-test-current.md")[0] == 404
    assert "ai-test-current.md" not in fetch("/llms.txt")[2]
elif mode == "disable":
    assert fetch("/llms.txt")[0] == 404
    assert fetch("/llms-full.txt")[0] == 404
    assert fetch("/ai-test-page.md")[0] == 404
    code, _, html = fetch("/ai-test-page/")
    assert code == 200 and 'type="text/markdown"' not in html and 'rel="describedby"' not in html
    assert fetch("/robots.txt")[0] == 200
else:
    raise SystemExit("Unknown test mode")
print("PASS: real WordPress AI discovery " + mode)
