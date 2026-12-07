#!/usr/bin/env python3
"""Apply Open University of Tanzania (OUT) & Wolinet Technology branding to RustFS console assets.

@copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
@author Renatus Bernardo
@license Wolinet Licence
"""

from pathlib import Path
import re
import shutil

ROOT = Path(__file__).resolve().parent.parent
STATIC_DIR = ROOT / "rustfs" / "static"
BRANDING_DIR = ROOT / "branding"

OUT_MARKER_RE = re.compile(
    r'<style id="out-vault-theme">.*?</script></head>',
    re.DOTALL,
)

OUT_HEAD_INJECT = """<style id="out-vault-theme">
:root {
  --out-navy: #013BA6;
  --out-sky: #228DDD;
  --out-gold: #F4ED2D;
}
.out-vault-topbar {
  background: linear-gradient(90deg, #013BA6 0%, #228DDD 100%);
  color: #ffffff;
  font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
  font-size: 12px;
  font-weight: 600;
  padding: 6px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid #F4ED2D;
  letter-spacing: 0.02em;
  position: relative;
  z-index: 9999;
}
.out-vault-topbar .out-vault-brand {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.out-vault-topbar img {
  height: 20px;
  width: auto;
  border-radius: 3px;
  background: #ffffff;
  padding: 1px 4px;
}
.out-vault-topbar .out-vault-badge {
  background: rgba(244, 237, 45, 0.16);
  border: 1px solid rgba(244, 237, 45, 0.55);
  color: #F4ED2D;
  border-radius: 999px;
  padding: 2px 8px;
  font-size: 11px;
}
</style>
<script id="out-vault-brand-script">
(function () {
  function normalizeTitle() {
    if (document.title && document.title.indexOf('RustFS') !== -1) {
      document.title = document.title.replace(/RustFS/g, 'OUT Sovereign Object Vault');
    }
  }
  function ensureTopbar() {
    if (!document.getElementById('out-vault-topbar') && document.body) {
      var bar = document.createElement('div');
      bar.id = 'out-vault-topbar';
      bar.className = 'out-vault-topbar';
      var prefix = window.location.pathname.indexOf('/rustfs/console') !== -1 ? '/rustfs/console' : '';
      bar.innerHTML =
        '<span class="out-vault-brand">' +
        '<img src="' + prefix + '/out-logo.png" alt="OUT" onerror="this.style.display=\\'none\\'"/>' +
        '<span>The Open University of Tanzania (OUT) — IEMT Sovereign S3 Vault</span>' +
        '</span>' +
        '<span class="out-vault-badge">Powered by OUT RustFS</span>';
      document.body.insertBefore(bar, document.body.firstChild);
    }
  }
  function applyOutBranding() {
    normalizeTitle();
    ensureTopbar();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applyOutBranding);
  } else {
    applyOutBranding();
  }
  if (typeof MutationObserver !== 'undefined') {
    var titleEl = document.querySelector('title');
    if (titleEl) {
      new MutationObserver(normalizeTitle).observe(titleEl, { childList: true });
    }
  }
})();
</script></head>"""


def main() -> None:
    if not STATIC_DIR.exists():
        print(f"Static console directory not found: {STATIC_DIR}")
        return

    logo_src = BRANDING_DIR / "out-logo.png"
    if logo_src.exists():
        for dest in [
            STATIC_DIR / "out-logo.png",
            STATIC_DIR / "rustfs" / "console" / "out-logo.png",
        ]:
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(logo_src, dest)

    updated = 0
    for html_file in STATIC_DIR.rglob("*.html"):
        raw = html_file.read_text(encoding="utf-8", errors="ignore")
        new = raw.replace("<title>RustFS</title>", "<title>OUT Sovereign Object Vault</title>")
        new = new.replace(
            "RustFS is a distributed file system written in Rust.",
            "Open University of Tanzania (OUT) IEMT Sovereign S3 Media & Archival Vault.",
        )
        if OUT_MARKER_RE.search(new):
            new = OUT_MARKER_RE.sub(OUT_HEAD_INJECT, new, count=1)
        elif "</head>" in new:
            new = new.replace("</head>", OUT_HEAD_INJECT, 1)

        if new != raw:
            html_file.write_text(new, encoding="utf-8")
            updated += 1

    print(f"Applied OUT Vault branding to {updated} console HTML files.")


if __name__ == "__main__":
    main()
