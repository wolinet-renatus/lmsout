(function () {
  var prefix = window.location.pathname.indexOf('/out/console') !== -1
    ? '/out/console'
    : (window.location.pathname.indexOf('/rustfs/console') !== -1 ? '/rustfs/console' : '');
  var pUrl = window.location.protocol + '//' + window.location.hostname + (window.location.port === '9001' ? ':8088' : (window.location.port ? ':' + window.location.port : ''));
  var brandingActive = false;

  function ensureStylesheet() {
    if (!document.getElementById('out-vault-theme-link') && document.head) {
      var link = document.createElement('link');
      link.id = 'out-vault-theme-link';
      link.rel = 'stylesheet';
      link.href = (prefix || '/out/console') + '/out-vault-theme.css?v=3';
      document.head.appendChild(link);
    }
  }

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
        '<img src="' + (prefix || '/out/console') + '/out-logo.png" alt="OUT" onerror="this.style.display=\'none\'"/>' +
        '<span>The Open University of Tanzania (OUT) — IEMT Sovereign S3 Vault</span>' +
        '</span>' +
        '<span class="out-vault-badge">LMS OUT · Sovereign Storage</span>';
      document.body.insertBefore(bar, document.body.firstChild);
    }
  }

  function brandLinksAndHeroCover() {
    var hero = document.querySelector('div.min-h-dvh > div.grid > div:first-child');
    if (hero && !hero.classList.contains('out-login-hero-cover')) {
      hero.classList.add('out-login-hero-cover');
    }
    document.querySelectorAll('a[href*="rustfs.com"], a[href*="github.com/rustfs"]').forEach(function (a) {
      a.href = pUrl;
      a.target = '_self';
      if (a.textContent && /Visit website/i.test(a.textContent)) {
        var span = a.querySelector('span');
        if (span) span.textContent = 'Open LMS OUT Portal';
        else a.textContent = 'Open LMS OUT Portal';
      }
    });
  }

  function brandDomNodes() {
    document.querySelectorAll('img[src*="logo"], img[alt*="RustFS"]').forEach(function (img) {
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
        .replace(/Rust-based/g, 'The Open University of Tanzania (OUT) — IEMT')
        .replace(/S3 Compatible/g, 'LMS OUT · Sovereign Storage')
        .replace(/Visit website/g, 'Open LMS OUT Portal')
        .replace(/Version 2\.0, January 2004/g, 'Institutional Edition — The Open University of Tanzania (OUT)')
        .replace(/^Apache License$/g, 'LMS OUT License Overview')
        .replace(/RustFS/g, 'OUT Vault');
      if (nextVal !== val) {
        node.nodeValue = nextVal;
      }
    }
  }

  function applyOutBranding() {
    if (!brandingActive) return;
    ensureStylesheet();
    normalizeTitle();
    ensureTopbar();
    if (document.body) {
      brandLinksAndHeroCover();
      brandDomNodes();
    }
  }

  function startAfterHydration() {
    // Wait until Next.js / React 19 finishes client hydration to avoid React #418 mismatches.
    setTimeout(function () {
      brandingActive = true;
      applyOutBranding();
      if (typeof MutationObserver !== 'undefined') {
        new MutationObserver(applyOutBranding).observe(document.documentElement, {
          childList: true,
          subtree: true,
        });
      }
    }, 450);
  }

  if (document.readyState === 'complete') {
    startAfterHydration();
  } else {
    window.addEventListener('load', startAfterHydration, { once: true });
  }
})();
