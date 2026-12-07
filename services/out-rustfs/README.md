<p align="center">
  <a href="../../README.md" title="OUT Sovereign Object Vault — The Open University of Tanzania">
    <img src="branding/out-vault-logo-light.svg" alt="OUT Sovereign Object Vault Logo" width="360" />
  </a>
</p>

<h1 align="center">OUT RustFS — Sovereign S3 Object Vault &amp; HLS Media Storage</h1>

<p align="center">
  <strong>The Open University of Tanzania (OUT) — IEMT Private Media, Moodle &amp; Archival Storage Engine</strong><br/>
  <em>Engineered &amp; Branded by <strong>Wolinet Technology</strong> · <code>* @author Renatus Bernardo</code> · Governed by the <a href="LICENSE">Wolinet Licence</a></em>
</p>

<p align="center">
  <a href="#quickstart">Quickstart</a> ·
  <a href="#declarative-bucket-architecture">Buckets</a> ·
  <a href="OUT_MODIFICATIONS.md">OUT Modifications</a> ·
  <a href="README_ZH.md">简体中文</a> ·
  <a href="../../README.md">LMSOUT Monorepo</a> ·
  <a href="LICENSE">Wolinet Licence</a>
</p>

---

**OUT RustFS (`out-rustfs`)** is a high-performance, Rust-powered, S3-compatible sovereign object storage system integrated directly inside the unified **LMSOUT (`OUT LMS`)** monorepo for **The Open University of Tanzania (OUT — IEMT)** by **Wolinet Technology** (`* @author Renatus Bernardo`).

It delivers memory-safe performance and private institutional control across **four hardened S3 buckets** (`out-media-raw`, `out-media-hls`, `out-moodle-objects`, `out-backups`), replacing third-party commercial cloud buckets and public video hosting (such as YouTube) with sovereign university-owned infrastructure.

---

## Feature & Institutional Status

Status legend: **✅ Active in OUT Stack** — configured and verified in `LMSOUT`; **🧪 Optional** — supported behind build flags or enterprise configuration.

| Capability | Status | OUT Institutional Role |
| :--- | :--- | :--- |
| **S3 Core API & Multipart Uploads** | ✅ Active | Private lecture video ingestion (`out-media-raw`) and S3 SDK uploads via `RustFsMediaService` |
| **Bucket Versioning** | ✅ Active | Enabled automatically on `out-backups` (`bootstrap/versioning/out-backups.json`) for disaster recovery |
| **Public Access Block Governance** | ✅ Active | Strictly enforces `block_public_acls`, `ignore_public_acls`, `block_public_policy`, and `restrict_public_buckets` |
| **Web Management Console (`/rustfs/console/`)** | ✅ Active | OUT-branded UI (`#013BA6`, `#228DDD`, `#F4ED2D`, OUT logo & favicons) via `out-edge` at `:9001` & `:8080/rustfs/console` |
| **Adaptive HLS Media Delivery** | ✅ Active | Serves FFmpeg `360p`/`480p`/`720p` segments (`out-media-hls`) privately via Nginx `X-Accel-Redirect` (`/_rustfs-internal/`) |
| **OUT Moodle `tool_objectfs` Store** | ✅ Active | Stores offloaded OER, H5P, SCORM, and course binary files inside `out-moodle-objects` |
| **Non-Root Container Hardening** | ✅ Active | Runs strictly as non-root `rustfs:rustfs` (`10001:10001`) with `af-east-tz-1` region identity |
| **OIDC / IAM Policies / KMS** | 🧪 Optional | Supports enterprise institutional OIDC claim mapping (`roles_claim`), IAM policies, and KMS backends |
| **Distributed / Erasure Coding / ILM** | ✅ Active | Supports SNSD or multi-drive EC pools, bitrot protection, lifecycle expiry, and bucket replication |

---

## Why OUT RustFS Inside `LMSOUT`?

| Dimension | OUT RustFS (`Wolinet Technology`) | Legacy Cloud / Restrictive AGPL Storage |
| :--- | :--- | :--- |
| **Web Console Branding** | Branded for **OUT — IEMT** (`OUT Sovereign Object Vault`, OUT logo, Navy/Sky/Gold tokens) | Generic third-party branding or limited controls |
| **Runtime Safety** | Built in Rust — zero GC pauses and memory-safe I/O concurrency | Runtime GC stalls or unsafe manual memory management |
| **Data Sovereignty** | Zero telemetry; 100% of university lectures, OERs & student data stay on OUT servers | External SaaS dependencies or unauthorized telemetry risk |
| **Media Security** | Private S3 buckets + signed Laravel URLs + Nginx `X-Accel-Redirect` | Exposed public links or YouTube/cloud vendor lock-in |
| **Licensing** | **Wolinet Licence** over institutional customizations + permissible Apache-2.0 core | Restrictive AGPL v3 license traps |

---

## Declarative Bucket Architecture (`bootstrap/`)

Provisioned automatically on boot by [`entrypoint.sh`](entrypoint.sh), [`bootstrap/buckets.json`](bootstrap/buckets.json), and [`bootstrap/public-access-block.json`](bootstrap/public-access-block.json):

| Bucket | Access Policy | Versioning | Institutional Purpose |
| :--- | :--- | :--- | :--- |
| **`out-media-raw`** | Private | Disabled | Raw instructor course video uploads from `LMSOUT` Course Builder |
| **`out-media-hls`** | Private | Disabled | FFmpeg transcoded multi-bitrate (`360p` / `480p` / `720p`) `.m3u8` and `.ts` streams |
| **`out-moodle-objects`** | Private | Disabled | Shared binary objects for `out-moodle` (`admin/tool/objectfs`) |
| **`out-backups`** | Private | **Enabled** | Automated nightly MariaDB & archive mirrors (`SystemBackupService::mirrorToRustFs()`) |

---

<a id="quickstart"></a>
## Quickstart & Deployment (`out-bridge`)

### 1. Non-Root Ownership (`10001:10001`)

The `out-rustfs` container runs as non-root user `rustfs` (`UID/GID 10001:10001`). Any host bind-mounted `/data` or `/logs` directory must grant write permissions to `10001:10001`:

```bash
mkdir -p data logs
chown -R 10001:10001 data logs
```

Named Docker volumes (`rustfs_data`, `rustfs_logs`) defined in [`../../docker/docker-compose.yml`](../../docker/docker-compose.yml) are managed automatically.

### 2. Unified Stack Start (`out-rustfs` + `out-edge`)

```bash
# Build & launch OUT RustFS and OUT-branded Nginx Console edge
docker compose --env-file docker/.env.docker -f docker/docker-compose.yml up --build -d out-rustfs out-edge

# Verify S3 API health
curl -fsS http://127.0.0.1:9000/health/ready
```

### 3. Accessing OUT Sovereign Object Vault Console

- **OUT-Branded Console URL**: `http://localhost:9001/rustfs/console/auth/login/` *(or `http://localhost:8080/rustfs/console/auth/login/`)*
- **S3 API Endpoint**: `http://127.0.0.1:9000` *(internal `out-bridge`: `http://out-rustfs:9000`)*
- **Default Credentials**: Configured via `RUSTFS_ACCESS_KEY` and `RUSTFS_SECRET_KEY` in `docker/.env.docker` (`outvaultadmin` / `OutVaultSovereign2026!` in local dev template; **rotate for production!**).

### 4. Dual Dockerfile Build Modes (`Dockerfile.out`)

- **Default Fast Mode (`RUSTFS_BUILD_MODE=prebuilt`)**: Downloads verified official release binaries (`amd64`/`arm64`) with SHA-256 verification and serves OUT-branded console templates, SVGs, and icons via `out-edge`.
- **Full Source Audit Mode (`RUSTFS_BUILD_MODE=source`)**: Re-applies [`branding/apply_out_branding.py`](branding/apply_out_branding.py) into `rustfs/static/` and compiles RustFS directly from `crates/`:
  ```bash
  docker build --build-arg RUSTFS_BUILD_MODE=source -f services/out-rustfs/Dockerfile.out -t out-rustfs:source services/out-rustfs
  ```

### 5. Outbound Security & OIDC SSO Notes

- Webhook / outbound targets on private Docker subnets require explicit origin allowlisting via `RUSTFS_OUTBOUND_ALLOW_ORIGINS` (already configured in `docker-compose.yml`: `http://lmsout-app:9000,http://lmsout-worker:9000,http://out-edge,http://out-moodle:9000`).
- Optional enterprise OIDC roles claim (`RUSTFS_IDENTITY_OPENID_ROLES_CLAIM="roles"`) supports role-scoped console policies via `jwt:roles`.

---

## Documentation, Branding & Support

- **OUT Branding Assets**: [`branding/out-vault-logo-light.svg`](branding/out-vault-logo-light.svg), [`branding/out-vault-logo-dark.svg`](branding/out-vault-logo-dark.svg), [`branding/out-vault-symbol.svg`](branding/out-vault-symbol.svg), [`branding/out-logo.png`](branding/out-logo.png), [`branding/favicon.ico`](branding/favicon.ico), [`branding/apple-icon.png`](branding/apple-icon.png)
- **Internal Storage Docs**: [`docs/`](docs/) (S3 compatibility, KMS security, pool expansion, scanner controls)
- **Institutional Engineering Lead**: **Wolinet Technology** (`* @author Renatus Bernardo`)

---

## Authorship & License (`Wolinet Licence`)

- **Developed & Maintained By:** **Wolinet Technology**
- **Lead Author:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Institutional Client:** The Open University of Tanzania (OUT) — IEMT
- **License Terms:** Customizations, branding (`branding/`), icons, bucket policies (`bootstrap/`), Nginx integration, and `Dockerfile.out` are proprietary to **Wolinet Technology** under the **[Wolinet Licence](../../LICENSE)** ([service notice](LICENSE)). Underlying RustFS core crates remain licensed under the **Apache License 2.0**.
