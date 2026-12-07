# OUT Sovereign Object Vault (`out-rustfs`) — Modifications & Branding Log

- **Developed & Maintained By:** Wolinet Technology
- **Lead Author:** Renatus Bernardo (`* @author Renatus Bernardo`)
- **Client Institution:** The Open University of Tanzania (OUT) — IEMT
- **License:** Governed by the **Wolinet Licence** ([LICENSE](LICENSE) · [Root LICENSE](../../LICENSE)), retaining Apache License 2.0 notices for upstream RustFS core crates.

---

## Institutional Modifications

1. **OUT Console Branding & Icon Synchronization (`branding/`)**:
   - Unified institutional visual identity across console templates and assets:
     - Palette: **OUT Navy `#013BA6`**, **OUT Sky `#228DDD`**, **OUT Gold `#F4ED2D`**
     - Icons & Logos: `branding/out-logo.png`, `branding/favicon.ico`, `branding/apple-icon.png` synchronized into `rustfs/static/` and `rustfs/static/rustfs/console/`.
     - Metadata & Header Banner: `branding/apply_out_branding.py` normalizes console titles to `OUT Sovereign Object Vault` and injects the OUT IEMT institutional header banner and Wolinet Vault badge.
2. **Declarative Sovereign Bucket Bootstrap (`bootstrap/`)**:
   - Auto-provisions all four private buckets at container boot (`entrypoint.sh`):
     - `out-media-raw` — Raw instructional video uploads (`RustFsMediaService`)
     - `out-media-hls` — Adaptive `360p`/`480p`/`720p` HLS `.m3u8`/`.ts` streams (`TranscodeLessonVideoToHlsJob`)
     - `out-moodle-objects` — OUT Moodle `tool_objectfs` shared OER/H5P/SCORM store
     - `out-backups` — Versioned database and system backup mirror (`SystemBackupService`)
   - Enforces `bootstrap/public-access-block.json` across every bucket and versioning via `bootstrap/versioning/out-backups.json`.
3. **Hardened Multi-Mode Container Packaging (`Dockerfile.out`)**:
   - Supports fast verified `RUSTFS_BUILD_MODE=prebuilt` default builds and opt-in full `RUSTFS_BUILD_MODE=source` builds.
   - Runs as non-root `rustfs:rustfs` (`10001:10001`), configured for `af-east-tz-1`, S3 port `:9000`, and Console port `:9001` behind the unified `out-edge` Nginx reverse proxy.
