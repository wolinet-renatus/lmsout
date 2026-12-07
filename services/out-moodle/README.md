<p align="center">
  <img src="theme/outboost/pix/logo.png" alt="OUT Moodle — The Open University of Tanzania" width="110" />
</p>

<h1 align="center">OUT Moodle — Interactive OER, H5P, SCORM &amp; LTI 1.3 Engine</h1>

<p align="center">
  <strong>Open University of Tanzania (OUT) — IEMT Institutional Learning Activity Runtime</strong><br/>
  <em>Developed &amp; Integrated by <strong>Wolinet Technology</strong> · <code>* @author Renatus Bernardo</code> · Governed by the <a href="COPYING.txt">Wolinet Licence</a> &amp; GNU GPL v3</em>
</p>

<p align="center">
  <a href="OUT_MODIFICATIONS.md">OUT Modifications</a> |
  <a href="UPGRADING.md">Upgrading Guide</a> |
  <a href="CONTRIBUTING.md">Contributing &amp; Standards</a> |
  <a href="version.php">Release Version</a> |
  <a href="../../README.md">LMSOUT Root Monorepo</a> |
  <a href="COPYING.txt">License (Wolinet / GPL-3.0)</a>
</p>

---

## Overview

**OUT Moodle (`out-moodle`)** is the customized **Moodle 4.5.17** interactive activity, OER, SCORM 1.2/2004, H5P, quiz-bank, and LTI 1.3 execution engine embedded inside the **LMSOUT (`OUT LMS`)** monorepo for **The Open University of Tanzania (OUT — IEMT)** and engineered by **Wolinet Technology** (`* @author Renatus Bernardo`).

Rather than duplicating mature SCORM/H5P/Moodle XML engines inside Laravel, **LMSOUT** serves as the institutional portal, admission/GePG billing ledger, branch governance layer, and student UI, while seamlessly launching students and tutors into **OUT Moodle** over signed **HMAC-SHA256 SSO** (`local_outsso`) and offloading binary course assets into **OUT RustFS** (`out-moodle-objects`).

---

## Institutional Architecture & Custom Modules

| Component | Path | Responsibility |
| :--- | :--- | :--- |
| **OUT Boost Theme** | [`theme/outboost/`](theme/outboost/) | Institutional child theme enforcing OUT Navy (`#013BA6`), Sky (`#228DDD`), Gold (`#F4ED2D`), OUT logo (`pix/logo.png`), and OUT favicon (`pix/favicon.ico`) |
| **Signed SSO Plugin** | [`local/outsso/`](local/outsso/) | Validates signed HMAC-SHA256 launch tokens from `LMSOUT`, provisions/synchronizes user profiles, enforces role-aware enrolment (`student` vs. `editingteacher`), and prevents open-redirect vulnerabilities |
| **Sovereign S3 Storage** | `admin/tool/objectfs` | Pinned Catalyst `tool_objectfs` (`v2026102101`) preconfigured via [`docker/entrypoint.sh`](docker/entrypoint.sh) against private bucket `out-moodle-objects` inside `out-rustfs` |
| **REST & Completion Sync** | [`docker/entrypoint.sh`](docker/entrypoint.sh) | Enables Moodle REST web services (`core_course_get_courses`, `core_course_get_contents`, quiz/grade sync) and pushes signed completion webhooks back to `LMSOUT` |
| **Container Runtime** | [`Dockerfile.out`](Dockerfile.out) | PHP 8.3 FPM + Redis MUC session/application caching + MariaDB `moodle_db` + automated cron container packaging |

---

## Quick Verification & Stack Integration

```bash
# Syntax-verify OUT theme, SSO plugin, version metadata, and Docker configuration
php -l services/out-moodle/version.php
php -l services/out-moodle/local/outsso/launch.php
php -l services/out-moodle/theme/outboost/lib.php
php -l services/out-moodle/docker/config.docker.php

# Rebuild and start out-moodle alongside out-edge & out-rustfs
docker compose --env-file docker/.env.docker -f docker/docker-compose.yml up --build -d out-moodle out-edge
```

Access via `out-edge`:
- **LMSOUT Portal:** `http://localhost:8080`
- **OUT Moodle Runtime:** `http://moodle.localhost:8080`

---

## Authorship & Licensing (`Wolinet Licence`)

- **Developed & Maintained By:** **Wolinet Technology**
- **Lead Author:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Institutional Beneficiary:** The Open University of Tanzania (OUT) — IEMT
- **License Terms:** Governed by the **Wolinet Licence** for custom themes (`theme/outboost`), SSO integration (`local/outsso`), and unified stack configuration ([root LICENSE](../../LICENSE)), with Moodle core and derivative PHP modules licensed under the **GNU General Public License v3.0 or later** ([COPYING.txt](COPYING.txt)).
