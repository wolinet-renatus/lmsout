# OUT Moodle (`out-moodle`) — Modifications & Branding Log

- **Developed & Maintained By:** Wolinet Technology
- **Lead Author:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Client Institution:** The Open University of Tanzania (OUT) — IEMT
- **License:** **Wolinet Licence** ([Root LICENSE](../../LICENSE) & [COPYING.txt](COPYING.txt)), preserving GNU GPL v3.0+ for derived Moodle core components.

---

## Institutional Modifications

1. **OUT Boost Child Theme (`theme/outboost/`)**:
   - Enforces OUT visual tokens (`#013BA6` navy, `#228DDD` sky blue, `#F4ED2D` gold accent), institutional header, login framing, and synchronized OUT brand assets (`pix/logo.png`, `pix/logo-compact.png`, `pix/favicon.ico`).
2. **Role-Aware Signed SSO Plugin (`local/outsso/`)**:
   - Validates timestamped HMAC-SHA256 SSO payloads signed by `LMSOUT` (`MoodleBridgeService`).
   - Maps learners to `student` and tutors/admins to `editingteacher`, auto-synchronizes names/emails, enrolls into target Moodle courses, and enforces safe redirect validation.
3. **Sovereign RustFS & Unified Docker Bridge Packaging (`Dockerfile.out`, `docker/`)**:
   - Pre-bundles pinned Catalyst `tool_objectfs` (`v2026102101`) targeting `out-rustfs` (`http://out-rustfs:9000`, bucket `out-moodle-objects`), MariaDB `moodle_db`, Redis MUC session cache, and automated REST Web Service provisioning via [`docker/entrypoint.sh`](docker/entrypoint.sh).
4. **Institutional Version & Authorship Metadata (`version.php`)**:
   - Tracks `OUT LMS` distribution release string alongside Moodle `4.5.17` (`$branch = '405'`, `$version = 2024100717.00`).
