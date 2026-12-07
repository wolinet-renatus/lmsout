<p align="center">
  <img src="branding/out-logo.png" alt="OUT Sovereign Object Vault — The Open University of Tanzania" width="110" />
</p>

<h1 align="center">OUT RustFS — Sovereign S3 Object &amp; HLS Media Vault</h1>

<p align="center">
  <strong>Open University of Tanzania (OUT) — IEMT Unified LMS Media, Moodle Asset &amp; Backup Storage Engine</strong><br/>
  <em>Developed &amp; Customized by <strong>Wolinet Technology</strong> · <code>* @author Renatus Bernardo</code> · Governed by the <a href="LICENSE">Wolinet Licence</a></em>
</p>

<p align="center">
  <a href="README.md">English</a> |
  <a href="README_ZH.md">中文说明</a> |
  <a href="OUT_MODIFICATIONS.md">OUT Modifications</a> |
  <a href="../../README.md">LMSOUT Root Monorepo</a> |
  <a href="LICENSE">Wolinet Licence</a>
</p>

---

## Overview

**OUT RustFS (`out-rustfs`)** is the sovereign, S3-compatible object storage engine integrated into the **LMSOUT (`OUT LMS`)** monorepo for **The Open University of Tanzania (OUT — IEMT)** and engineered by **Wolinet Technology** (`* @author Renatus Bernardo`).

It eliminates proprietary cloud storage lock-in and third-party video hosting dependencies (such as external YouTube hosting for restricted lecture videos) by providing private, institutionally owned object storage for:

- **Raw Course Video Uploads** (`out-media-raw`)
- **FFmpeg Adaptive Multi-Bitrate HLS Streams (`360p` / `480p` / `720p`)** (`out-media-hls`)
- **OUT Moodle (`tool_objectfs`) Shared OER / H5P / SCORM Objects** (`out-moodle-objects`)
- **Versioned Platform & Database Disaster-Recovery Archives** (`out-backups`)

---

## Institutional Role in LMSOUT (`out-bridge`)

| Attribute | Configuration |
| :--- | :--- |
| **Service Name** | `out-rustfs` (Sovereign S3 Vault) |
| **Developed & Integrated By** | Wolinet Technology (`* @author Renatus Bernardo`) |
| **Default Region** | `af-east-tz-1` |
| **S3 API Endpoint** | Internal: `http://out-rustfs:9000` · Host mapped: `http://127.0.0.1:9000` |
| **Management Console** | Edge Proxy: `http://localhost:8080/rustfs/console` · Direct: `http://127.0.0.1:9001` |
| **Process Identity** | Non-root `rustfs:rustfs` (`10001:10001`) |
| **Visual Identity** | OUT Navy `#013BA6`, OUT Sky `#228DDD`, OUT Gold `#F4ED2D`, OUT Logo & Favicon (`branding/`) |

---

## Declarative Private Bucket Architecture (`bootstrap/`)

All buckets are automatically provisioned at startup via [entrypoint.sh](entrypoint.sh) and [bootstrap/buckets.json](bootstrap/buckets.json), locked down with [bootstrap/public-access-block.json](bootstrap/public-access-block.json):

| Bucket | Visibility | Versioning | Purpose in OUT LMS (`LMSOUT`) |
| :--- | :--- | :--- | :--- |
| **`out-media-raw`** | Private | Disabled | Raw lecture videos uploaded by instructors in the LMSOUT Course Builder (`RustFsMediaService`) |
| **`out-media-hls`** | Private | Disabled | Adaptive `360p` / `480p` / `720p` `.m3u8` playlists and `.ts` segments transcoded by `lmsout-worker` (`TranscodeLessonVideoToHlsJob`) and served securely via Nginx `X-Accel-Redirect` (`/_rustfs-internal/`) |
| **`out-moodle-objects`** | Private | Disabled | Offloaded binary OER, H5P, SCORM, and course files from `out-moodle` (`admin/tool/objectfs`) |
| **`out-backups`** | Private | **Enabled** | Automated nightly MySQL/MariaDB database & system archive mirrors (`SystemBackupService::mirrorToRustFs()`) |

---

## Branding, Icons & Edge Integration

OUT visual assets and console branding live in [`branding/`](branding/):

- [`branding/out-logo.png`](branding/out-logo.png) — Official OUT monogram emblem (`256x256`)
- [`branding/favicon.ico`](branding/favicon.ico) & [`branding/apple-icon.png`](branding/apple-icon.png) — Synchronized OUT favicons and touch icons
- [`branding/apply_out_branding.py`](branding/apply_out_branding.py) — Injects OUT topbar banner, title normalization (`OUT Sovereign Object Vault`), OUT palette tokens, and synchronized icons into static console assets (`rustfs/static/`)

Re-apply branding assets locally after any static asset update:

```bash
python3 services/out-rustfs/branding/apply_out_branding.py
```

---

## Container Packaging & Build Modes (`Dockerfile.out`)

[`Dockerfile.out`](Dockerfile.out) supports two clean build modes via `--build-arg RUSTFS_BUILD_MODE=...`:

1. **`prebuilt` (Default — Fast ~30s Institutional Image)**: Downloads the verified official RustFS binary matching `TARGETARCH` (`amd64` / `arm64`) alongside `rc`, applies OUT non-root hardening (`10001:10001`), installs OUT bucket bootstrap policies, and exposes OUT-branded console resources via `out-edge` Nginx.
2. **`source` (Full Cargo Source Compilation)**: Compiles RustFS directly from `crates/` + branded `rustfs/static/` console UI when offline or full Rust source verification is required (`RUSTFS_BUILD_MODE=source`).

### Build & Run via Monorepo Stack

```bash
# Build & start OUT RustFS together with LMSOUT & OUT Moodle
docker compose --env-file docker/.env.docker -f docker/docker-compose.yml up --build -d out-rustfs out-edge

# Verify S3 API readiness & bootstrapped buckets
curl -fsS http://127.0.0.1:9000/health/ready
```

---

## Authorship & Licensing (`Wolinet Licence`)

- **Developed & Maintained By:** **Wolinet Technology**
- **Lead Author:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Institutional Deployment:** The Open University of Tanzania (OUT) — IEMT
- **License Terms:** Governed by the **Wolinet Licence** ([LICENSE](LICENSE) and [root LICENSE](../../LICENSE)), incorporating upstream RustFS runtime components under the **Apache License 2.0**.
