<p align="center">
  <a href="../../README.md" title="The Open University of Tanzania — OUT LMS">
    <img src="theme/outboost/pix/logo.png" alt="OUT Moodle Logo — The Open University of Tanzania" width="120" />
  </a>
</p>

<h1 align="center">OUT Moodle — The Open University of Tanzania (OUT) OER, SCORM &amp; H5P Engine</h1>

<p align="center">
  <strong>Customized Institutional Moodle 4.5.17 Runtime for Unified Digital &amp; Blended Learning (<code>LMSOUT</code>)</strong><br/>
  <em>Developed &amp; Maintained by <strong>Wolinet Technology</strong> · <code>* @author Renatus Bernardo</code> · <a href="../../LICENSE">Wolinet Licence</a> &amp; GNU GPL v3</em>
</p>

<p align="center">
  <a href="OUT_MODIFICATIONS.md">OUT Modifications</a> ·
  <a href="UPGRADING.md">Upgrading Guide</a> ·
  <a href="CONTRIBUTING.md">Engineering Standards</a> ·
  <a href="version.php">Version Metadata</a> ·
  <a href="COPYING.txt">Wolinet &amp; GPL-3.0 License</a>
</p>

---

**OUT Moodle (`out-moodle`)** is the institutional interactive activity, OER repository, SCORM 1.2/2004, H5P microlearning, Moodle quiz-bank, and LTI 1.3 execution engine within the unified **LMSOUT (`OUT LMS`)** monorepo for **The Open University of Tanzania (OUT — IEMT)**, engineered by **Wolinet Technology** (`* @author Renatus Bernardo`).

**OUT Moodle** works hand-in-hand with the **LMSOUT** Laravel portal and **OUT RustFS** sovereign vault so educators, coordinators, tutors across all 17 regional centers, and learners operate within one unified, OUT-branded academic ecosystem.

---

## Institutional Documentation & Brand Assets

- **Brand Identity & Icons**:
  - Colors: **OUT Navy `#013BA6`**, **OUT Sky `#228DDD`**, **OUT Gold `#F4ED2D`**
  - Theme Logo & Compact Emblem: [`theme/outboost/pix/logo.png`](theme/outboost/pix/logo.png) & [`theme/outboost/pix/logo-compact.png`](theme/outboost/pix/logo-compact.png)
  - Browser Favicon: [`theme/outboost/pix/favicon.ico`](theme/outboost/pix/favicon.ico)
- **System Documentation**:
  - Unified Architecture & SRS: [`../../README.md`](../../README.md) & [`../../SRS-LMSOUT-UNIFIED.md`](../../SRS-LMSOUT-UNIFIED.md)
  - Institutional Customizations Log: [`OUT_MODIFICATIONS.md`](OUT_MODIFICATIONS.md)
  - Upgrade & Schema Maintenance Guide: [`UPGRADING.md`](UPGRADING.md)
  - Developer & Coding Standards: [`CONTRIBUTING.md`](CONTRIBUTING.md)

---

## Key Institutional Modules

| Component | Path | Purpose in OUT LMS (`LMSOUT`) |
| :--- | :--- | :--- |
| **OUT Boost Theme** | [`theme/outboost/`](theme/outboost/) | Child theme extending `theme_boost` with OUT visual tokens, login branding (`The Open University of Tanzania (OUT) — IEMT OER & Virtual Labs`), logo, and favicon |
| **Signed SSO Bridge** | [`local/outsso/`](local/outsso/) | Validates HMAC-SHA256 launch payloads from `LMSOUT`, auto-provisions/updates accounts, assigns role-aware context (`student` vs. `editingteacher`), and blocks open redirects |
| **RustFS Object Storage** | `admin/tool/objectfs` | Bundles pinned Catalyst `tool_objectfs` (`v2026102101`) preconfigured via [`docker/entrypoint.sh`](docker/entrypoint.sh) against private bucket `out-moodle-objects` in `out-rustfs` |
| **REST & Completion Sync** | [`docker/entrypoint.sh`](docker/entrypoint.sh) | Enables Moodle REST web services and feeds quiz/SCORM/H5P completion events back into `LMSOUT` (`EcosystemController`) |

---

## Community & Institutional Governance

**OUT Moodle** is governed and maintained internally for **The Open University of Tanzania (OUT — Institute of Educational and Management Technologies)** by **Wolinet Technology** (`* @author Renatus Bernardo`):

- **Portal Administration & Coordinator Workflows**: Course enrollments, admissions, GePG billing, timetables, and certificates are orchestrated from `LMSOUT` (`http://localhost:8080`).
- **Interactive Authoring & Quiz Banks**: Tutors import `.xml` / `.gift` banks or launch directly from the `LMSOUT` Course Builder into OUT Moodle as `editingteacher`.
- **Engineering & Security Inquiries**: Route internal enhancements, upgrades, and defect reports via **Wolinet Technology** following [`CONTRIBUTING.md`](CONTRIBUTING.md).

---

## Installation & Unified Container Hosting

**OUT Moodle** is pre-packaged in [`Dockerfile.out`](Dockerfile.out) (PHP 8.3 FPM + Redis MUC session cache + MariaDB `moodle_db` + `tool_objectfs`) and orchestrated over the internal `out-bridge` network via [`../../docker/docker-compose.yml`](../../docker/docker-compose.yml).

```bash
# Lint all institutional OUT Moodle files
php -l services/out-moodle/version.php
php -l services/out-moodle/local/outsso/launch.php
php -l services/out-moodle/theme/outboost/lib.php
php -l services/out-moodle/docker/config.docker.php

# Build & boot OUT Moodle with out-edge & out-db
docker compose --env-file docker/.env.docker -f docker/docker-compose.yml up --build -d out-moodle out-edge
```

- **Portal Entry**: `http://localhost:8080` (`LMSOUT`)
- **OUT Moodle Virtual Host**: `http://moodle.localhost:8080`

---

## License (`Wolinet Licence` & GNU GPL v3)

All institutional themes (`theme/outboost/`), SSO interoperability plugins (`local/outsso/`), container configurations (`docker/`, `Dockerfile.out`), OUT icons, and documentation are developed by **Wolinet Technology** (`* @author Renatus Bernardo`) and governed by the **[Wolinet Licence](../../LICENSE)** for **The Open University of Tanzania (OUT)**.

Derived Moodle `4.5.17` core and third-party GPL modules remain governed by the **GNU General Public License v3.0 or later** ([COPYING.txt](COPYING.txt)).
