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

OUT_HEAD_INJECT = r"""<style id="out-vault-theme">
:root {
  --out-navy: #013BA6;
  --out-navy-deep: #01256b;
  --out-sky: #228DDD;
  --out-gold: #F4ED2D;
  --primary: #013BA6 !important;
  --primary-foreground: #ffffff !important;
  --ring: #228DDD !important;
  --brand: #013BA6 !important;
  --sidebar-primary: #013BA6 !important;
  --sidebar-primary-foreground: #ffffff !important;
}
.dark {
  --primary: #228DDD !important;
  --primary-foreground: #ffffff !important;
  --ring: #F4ED2D !important;
  --brand: #F4ED2D !important;
  --sidebar-primary: #228DDD !important;
  --sidebar-primary-foreground: #ffffff !important;
}
.out-vault-topbar {
  background: linear-gradient(90deg, #01256b 0%, #013BA6 55%, #228DDD 100%);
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
  height: 22px;
  width: auto;
  border-radius: 4px;
  background: #ffffff;
  padding: 1px 4px;
}
.out-vault-topbar .out-vault-badge {
  background: rgba(244, 237, 45, 0.16);
  border: 1px solid rgba(244, 237, 45, 0.55);
  color: #F4ED2D;
  border-radius: 999px;
  padding: 2px 9px;
  font-size: 11px;
}
body.console-ui button[type="submit"],
body.console-ui .bg-primary {
  background-color: #013BA6 !important;
  color: #ffffff !important;
  border-color: #013BA6 !important;
}
body.console-ui button[type="submit"]:hover {
  background-color: #228DDD !important;
  border-color: #228DDD !important;
}
@media (min-width: 1024px) {
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child {
    background: linear-gradient(155deg, rgba(1, 31, 92, 0.88) 0%, rgba(1, 59, 166, 0.82) 55%, rgba(22, 114, 194, 0.86) 100%),
                url("/out/console/out-vault-cover.png") center/cover no-repeat !important;
    color: #ffffff !important;
    border-inline-end: 3px solid #F4ED2D !important;
  }
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child * {
    color: #ffffff !important;
  }
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child p.tracking-widest {
    color: #F4ED2D !important;
  }
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child a {
    background: rgba(244, 237, 45, 0.15);
    border: 1px solid rgba(244, 237, 45, 0.6);
    border-radius: 8px;
    padding: 8px 14px;
    color: #F4ED2D !important;
    text-decoration: none !important;
  }
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child a:hover {
    background: #F4ED2D !important;
    color: #01256b !important;
  }
  body.console-ui .grid.lg\\:grid-cols-\\[1\\.05fr_1fr\\] > div:first-child a:hover * {
    color: #01256b !important;
  }
}
</style>
<script id="out-vault-brand-script">
(function () {
  var prefix = window.location.pathname.indexOf('/out/console') !== -1
    ? '/out/console'
    : (window.location.pathname.indexOf('/rustfs/console') !== -1 ? '/rustfs/console' : '');
  var pUrl = window.location.protocol + '//' + window.location.hostname + (window.location.port === '9001' ? ':8080' : (window.location.port ? ':' + window.location.port : ''));
  function normalizeTitle() {
    if (document.title && document.title.indexOf('RustFS') !== -1) {
      document.title = document.title.replace(/RustFS/g, 'OUT Sovereign Object Vault');
    } else if (!document.title || document.title === 'Auth') {
      document.title = 'OUT Sovereign Object Vault — The Open University of Tanzania';
    }
  }
  function ensureTopbar() {
    if (!document.getElementById('out-vault-topbar') && document.body) {
      var bar = document.createElement('div');
      bar.id = 'out-vault-topbar';
      bar.className = 'out-vault-topbar';
      bar.innerHTML =
        '<span class="out-vault-brand">' +
        '<img src="' + prefix + '/out-logo.png" alt="OUT" onerror="this.style.display=\\'none\\'"/>' +
        '<span>The Open University of Tanzania (OUT) — IEMT Sovereign S3 Vault</span>' +
        '</span>' +
        '<span class="out-vault-badge">LMS OUT · Sovereign Storage</span>';
      document.body.insertBefore(bar, document.body.firstChild);
    }
  }
  function brandLinks() {
    document.querySelectorAll('a[href*="rustfs.com"], a[href*="github.com/rustfs"]').forEach(function (a) {
      a.href = pUrl;
      a.target = '_self';
      if (a.textContent && a.textContent.indexOf('Visit website') !== -1) {
        var span = a.querySelector('span');
        if (span) span.textContent = 'Open LMS OUT Portal';
        else a.textContent = 'Open LMS OUT Portal';
      }
    });
  }
  function brandDomNodes() {
    var imgs = document.querySelectorAll('img[src*="logo"], img[alt*="RustFS"]');
    imgs.forEach(function (img) {
      if (img.alt && img.alt.indexOf('RustFS') !== -1) {
        img.alt = 'OUT Sovereign Object Vault';
      }
    });
    var walker = document.createTreeWalker(document.body || document.documentElement, NodeFilter.SHOW_TEXT, null);
    var node;
    while ((node = walker.nextNode())) {
      if (!node.parentElement) continue;
      var tag = node.parentElement.tagName;
      if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'CODE' || tag === 'PRE') continue;
      var val = node.nodeValue;
      if (!val) continue;
      var nextVal = val
        .replace(/Sign in to RustFS/g, 'Sign in to OUT Sovereign Object Vault')
        .replace(/Welcome to RustFS/g, 'Welcome to OUT Sovereign Object Vault')
        .replace(/RustFS Console/g, 'OUT Sovereign Object Vault')
        .replace(/Object storage for the AI era/g, 'Private OER, HLS Media & Archival Vault')
        .replace(/Rust-based\s*·\s*Apache\s*2\.0/g, 'The Open University of Tanzania (OUT) — IEMT')
        .replace(/^S3 Compatible$/g, 'LMS OUT · Sovereign Storage')
        .replace(/^Visit website$/g, 'Open LMS OUT Portal')
        .replace(/RustFS/g, 'OUT Vault');
      if (nextVal !== val) {
        node.nodeValue = nextVal;
      }
    }
  }
  function applyOutBranding() {
    normalizeTitle();
    ensureTopbar();
    if (document.body) {
      brandLinks();
      brandDomNodes();
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applyOutBranding);
  } else {
    applyOutBranding();
  }
  setTimeout(applyOutBranding, 150);
  setTimeout(applyOutBranding, 600);
  if (typeof MutationObserver !== 'undefined') {
    var obs = new MutationObserver(applyOutBranding);
    obs.observe(document.documentElement, { childList: true, subtree: true });
  }
})();
</script></head>"""


def sync_assets() -> None:
    logo_png = BRANDING_DIR / "out-logo.png"
    cover_png = BRANDING_DIR / "out-vault-cover.png"
    fav_ico = BRANDING_DIR / "favicon.ico"
    apple_png = BRANDING_DIR / "apple-icon.png"
    light_svg = BRANDING_DIR / "out-vault-logo-light.svg"
    dark_svg = BRANDING_DIR / "out-vault-logo-dark.svg"
    symbol_svg = BRANDING_DIR / "out-vault-symbol.svg"
    console_license = BRANDING_DIR / "OUT_CONSOLE_LICENSE"

    for base in [STATIC_DIR, STATIC_DIR / "out" / "console", STATIC_DIR / "rustfs" / "console"]:
        base.mkdir(parents=True, exist_ok=True)
        if console_license.exists():
            legal_dir = base / "legal"
            legal_dir.mkdir(parents=True, exist_ok=True)
            shutil.copy2(console_license, legal_dir / "LICENSE")
        if logo_png.exists():
            shutil.copy2(logo_png, base / "out-logo.png")
        if cover_png.exists():
            shutil.copy2(cover_png, base / "out-vault-cover.png")
        if fav_ico.exists():
            shutil.copy2(fav_ico, base / "favicon.ico")
        if apple_png.exists():
            shutil.copy2(apple_png, base / "apple-icon.png")
        if symbol_svg.exists():
            shutil.copy2(symbol_svg, base / "icon.svg")
        if light_svg.exists():
            shutil.copy2(light_svg, base / "logo.svg")

    media = STATIC_DIR / "_next" / "static" / "media"
    if media.exists():
        if fav_ico.exists():
            for f in media.glob("favicon*.ico"):
                shutil.copy2(fav_ico, f)
        if apple_png.exists():
            for f in media.glob("apple-icon*.png"):
                shutil.copy2(apple_png, f)
        if dark_svg.exists():
            for f in media.glob("logo-dark*.svg"):
                shutil.copy2(dark_svg, f)
        if light_svg.exists():
            for f in media.glob("logo.*.svg"):
                if not f.name.startswith("logo-dark") and not f.name.startswith("logo-symbol"):
                    shutil.copy2(light_svg, f)
        if symbol_svg.exists():
            for f in media.glob("logo-symbol*.svg"):
                shutil.copy2(symbol_svg, f)
            for f in media.glob("icon*.svg"):
                shutil.copy2(symbol_svg, f)


def main() -> None:
    if not STATIC_DIR.exists():
        print(f"Static console directory not found: {STATIC_DIR}")
        return

    sync_assets()

    updated = 0
    for html_file in STATIC_DIR.rglob("*.html"):
        raw = html_file.read_text(encoding="utf-8", errors="ignore")
        new = raw.replace("<title>RustFS</title>", "<title>OUT Sovereign Object Vault</title>")
        new = new.replace(
            "RustFS is a distributed file system written in Rust.",
            "Open University of Tanzania (OUT) IEMT Sovereign S3 Media & Archival Vault — LMS OUT.",
        )
        if OUT_MARKER_RE.search(new):
            new = OUT_MARKER_RE.sub(lambda _: OUT_HEAD_INJECT, new, count=1)
        elif "</head>" in new:
            new = new.replace("</head>", OUT_HEAD_INJECT, 1)

        if new != raw:
            html_file.write_text(new, encoding="utf-8")
            updated += 1

    print(f"Applied OUT Vault branding, cover & icons to {updated} console HTML files.")


if __name__ == "__main__":
    main()
