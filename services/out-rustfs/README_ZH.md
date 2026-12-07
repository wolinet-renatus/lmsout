<p align="center">
  <img src="branding/out-logo.png" alt="OUT 主权对象存储库 — 坦桑尼亚开放大学" width="110" />
</p>

<h1 align="center">OUT RustFS — OUT LMS 主权 S3 对象存储与流媒体仓库</h1>

<p align="center">
  <strong>坦桑尼亚开放大学 (The Open University of Tanzania, OUT — IEMT) 统一教学平台存储引擎</strong><br/>
  <em>由 <strong>Wolinet Technology</strong> 开发定制 · <code>* @author Renatus Bernardo</code> · 遵循 <a href="LICENSE">Wolinet Licence</a></em>
</p>

<p align="center">
  <a href="README.md">English</a> |
  <a href="README_ZH.md">中文说明</a> |
  <a href="OUT_MODIFICATIONS.md">OUT 定制说明</a> |
  <a href="../../README.md">LMSOUT 统一主仓库</a> |
  <a href="LICENSE">Wolinet 授权协议</a>
</p>

---

## 项目概述

**OUT RustFS (`out-rustfs`)** 是集成于 **LMSOUT (`OUT LMS`)** 统一架构中的 S3 兼容主权对象存储服务，由 **Wolinet Technology**（主创开发者：**Renatus Bernardo**）专为 **坦桑尼亚开放大学 (OUT — IEMT)** 设计与定制。

该服务取代外部公共云或第三方视频托管依赖，在机构可控的私有化网络 (`out-bridge`) 内安全托管教学媒体、Moodle 实验资源与灾难恢复备份。

---

## 核心存储桶架构 (`bootstrap/`)

容器启动时由 [entrypoint.sh](entrypoint.sh) 自动创建以下私有存储桶，并强制应用 [public-access-block.json](bootstrap/public-access-block.json) 拒绝公共未授权访问：

| 存储桶名称 | 访问策略 | 版本控制 | 在 OUT LMS 中的职责 |
| :--- | :--- | :--- | :--- |
| **`out-media-raw`** | 私有 | 关闭 | 课程原始高清视频上传存储 (`RustFsMediaService`) |
| **`out-media-hls`** | 私有 | 关闭 | 由 `lmsout-worker` FFmpeg 转码生成的 `360p` / `480p` / `720p` 自适应 HLS 切片与播放列表，通过 Nginx `X-Accel-Redirect` 内部加速分发 |
| **`out-moodle-objects`** | 私有 | 关闭 | `out-moodle` (`tool_objectfs`) 的 OER、H5P、SCORM 二进制对象卸载存储 |
| **`out-backups`** | 私有 | **已开启** | 每日自动数据库快照与系统压缩备份归档 (`SystemBackupService::mirrorToRustFs()`) |

---

## OUT 品牌化与图标规范 (`branding/`)

- 机构主色调：**OUT Navy `#013BA6`** · **OUT Sky `#228DDD`** · **OUT Gold `#F4ED2D`**
- 统一图标资源：[`branding/out-logo.png`](branding/out-logo.png)、[`branding/favicon.ico`](branding/favicon.ico)、[`branding/apple-icon.png`](branding/apple-icon.png)
- 控制台品牌注入脚本：[`branding/apply_out_branding.py`](branding/apply_out_branding.py)

---

## 版权与授权 (`Wolinet Licence`)

- **研发机构：** Wolinet Technology
- **作者：** Renatus Bernardo (`* @author Renatus Bernardo`)
- **授权主体：** The Open University of Tanzania (OUT) — IEMT
- **授权条款：** 受 [LICENSE](LICENSE) 与主仓库 [Wolinet Licence](../../LICENSE) 约束；底层 RustFS 组件保留 **Apache License 2.0** 开源声明。
