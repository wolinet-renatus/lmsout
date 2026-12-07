# Contributing & Engineering Standards — OUT LMS / OUT Moodle

- **Organization:** Wolinet Technology
- **Lead Author & Maintainer:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Institutional Client:** The Open University of Tanzania (OUT) — IEMT
- **License:** Governed by the **Wolinet Licence** ([Root LICENSE](../../LICENSE) & [COPYING.txt](COPYING.txt))

---

## 1. Repository Ownership & Header Policy

All customizations under [`services/out-moodle/`](.) — including [`theme/outboost/`](theme/outboost/), [`local/outsso/`](local/outsso/), [`docker/`](docker/), [`Dockerfile.out`](Dockerfile.out), [`version.php`](version.php), and [`OUT_MODIFICATIONS.md`](OUT_MODIFICATIONS.md) — are maintained by **Wolinet Technology** (`* @author Renatus Bernardo`) as part of the unified **`lmsout`** monorepo.

Every new or modified OUT PHP/module file must include clear institutional metadata in its docblock:

```php
/**
 * OUT LMS — Module Description
 *
 * @package    local_outsso
 * @copyright  2026 Wolinet Technology (for The Open University of Tanzania - OUT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */
```

---

## 2. Change & Pull Request Workflow

1. **Scope Changes Appropriately**:
   - **Portal UI, Billing, Certificates, RBAC, FFmpeg HLS & REST API**: Implement inside the Laravel root (`app/`, `resources/views/`, `routes/`, `tests/`).
   - **H5P, SCORM, LTI 1.3, Quiz Bank Runtime & Theme**: Implement inside [`services/out-moodle/theme/outboost/`](theme/outboost/) or [`services/out-moodle/local/outsso/`](local/outsso/) without mutating core Moodle libraries unnecessarily.
2. **Pre-Commit Verification Checklist**:
   - Lint modified PHP files: `php -l <file>`
   - Verify OUT theme colors (`#013BA6`, `#228DDD`, `#F4ED2D`), logos (`pix/logo.png`), and favicons (`pix/favicon.ico`) remain intact.
   - Verify no secrets, private keys, or `.env` credentials are hardcoded into images or committed files.
   - Execute the Laravel integration test suite including `EcosystemIntegrationTest.php`.
   - Test container builds cleanly via `docker compose --env-file docker/.env.docker -f docker/docker-compose.yml build out-moodle out-edge`.

---

## 3. Reporting Bugs & Security Vulnerabilities

Do not file public upstream issues with client-specific configurations, HMAC secrets (`MOODLE_SSO_SECRET`), or database dumps. Report security issues or deployment defects directly to **Wolinet Technology** engineering leadership (`Renatus Bernardo`) and OUT IEMT Systems Administration.
