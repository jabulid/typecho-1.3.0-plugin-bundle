# 📦 Typecho 1.3.0 插件优化整合包（开箱即用版）

> 基于原生 Typecho 1.3.0，预集成 **AdminBeautify 暗色后台 + netsuko 主题 + PicUp 图床** 等增强组件，并完成全量脱敏。上传服务器、填好数据库信息即可运行，省去逐个安装配置插件的繁琐。

**核心亮点**

- 🎨 **AdminBeautify 增强后台**：Material Design 3 风格暗色后台，概要页内置数据概览、快捷入口与「赞赏作者」卡片；写文章默认 Vditor / Editor.md 编辑器。
- 🌙 **netsuko 主题**：暗色模式、PJAX 无刷新、自定义 Banner，开箱即用。
- 🖼️ **PicUp 图床插件**：多存储驱动、多 Profile 切换，已彻底移除推广栏、打赏按钮与 AB Admin 推荐面板，界面干净。
- ✍️ **EditorOnline 在线增强编辑器**：OneNote 纯文本一键转排版 HTML，带访问密码保护。
- 🔌 **MCP 桥接入口**：预置 `mcp-bridge.php`，便于通过 MCP 工具管理站点（Token 需自行配置）。
- 🔒 **全量脱敏**：无真实域名、内网地址、数据库凭据、Token 或个人数据，可放心公开分发。

---

## 📸 效果预览

> 以下截图均为**本整合包本地实际搭建**后的效果，非官方示例图。

| | |
| --- | --- |
| **前台首页 · netsuko 暗色主题 + Banner** | **文章页 · Markdown 内容排版** |
| ![前台首页](docs/screenshots/01-home-netsuko.png) | ![文章页](docs/screenshots/02-post-page.png) |
| **后台概要 · 数据概览 + 赞赏作者卡片** | **插件管理 · 内置插件列表** |
| ![后台概要](docs/screenshots/03-admin-dashboard-donate-card.png) | ![插件管理](docs/screenshots/05-plugins-list.png) |
| **PicUp 设置 · 去广告后的干净界面** | **写文章 · Vditor 编辑器** |
| ![PicUp 设置](docs/screenshots/04-picup-clean-settings.png) | ![写文章](docs/screenshots/06-write-post-vditor.png) |

---

## ✨ 功能特性详解

### 1. netsuko 主题：暗色模式 + PJAX + 自定义 Banner

前台默认可切换至 `netsuko` 主题（见上方首页截图）：

- **暗色模式**：右上角太阳/月亮图标切换，主题色跟随 `--device-accent`。
- **PJAX 无刷新**：站内跳转局部更新， Banner、侧边栏站点概览常驻。
- **自定义 Banner**：支持首页标语、字体样式与深色模式独立配置。
- **评论头像**：博主与游客头像自动匹配，无需额外图床。

> 注：原主题 `img/` 目录含个人 logo，发布版已整体移除（详见「已知事项」）。

### 2. AdminBeautify 增强后台

后台整体替换为 Material Design 3 风格的暗色界面（见后台概要截图）：

- **数据概览**：文章数、评论数、分类数、近 30 天更新频率图、近期评论与文章。
- **快捷入口**：撰写新文章、更换外观、插件管理、系统设置、主题设置等一键直达。
- **赞赏作者卡片**：概要页内置卡片，内嵌微信赞赏二维码，可在插件设置中关闭。
- **Vditor 编辑器**：写文章页默认启用 Vditor / Editor.md，支持所见即所得、实时预览、分栏编辑（见写文章截图）。

### 3. PicUp 图床插件（已去广告）

PicUp 是多存储驱动的图片上传与管理插件（见 PicUp 设置截图）：

- 支持本地存储、远程图床等多种驱动，多 Profile 切换。
- 提供全局设置、方案规则、HTTPS 证书校验、自动备份等能力。
- **发布版已清理**：推广栏、打赏按钮、AB Admin 推荐卡、分享弹窗及相关 JS/CSS 逻辑全部移除，界面干净无广告。

### 4. 内置插件清单

| 插件 | 版本 | 说明 |
| --- | --- | --- |
| AdminBeautify | 2.1.68 | 后台美化、Vditor 编辑器、概要卡片 |
| PicUp | 1.3.4 | 图床上传与管理（已去广告） |
| IQapTcha | — | 评论人机验证（PJAX 兼容） |
| Tbeautify | — | 主题/前台美化扩展 |
| dashang | — | 文章打赏按钮（短代码 / 悬浮按钮） |

内置主题：`default`、`netsuko`。

> 第三方插件中保留的作者署名与官网链接属于上游作者正常署名，非本站敏感信息。

### 5. EditorOnline 在线增强编辑器

`EditorOnline/` 是自研的所见即所得排版工具：

- 将 OneNote 纯文本按空行分段，一键转成排版 HTML，粘贴进 Vditor / KindEditor 即可。
- 提供多套模板、字体切换、图片锚点标记与独立调宽高。
- 带访问密码保护（配置见下表），支持与后台编辑器联动注入。

### 6. MCP 桥接入口

`mcp-bridge.php` 提供 Bearer Token 鉴权的 MCP 接口，便于通过 MCP 工具读取/管理站点内容。Token 需自行配置（见下表），生产环境建议改用环境变量覆盖。

---

## 🚀 快速开始

1. 把本仓库文件全部上传到站点根目录（确保 `index.php`、`config.inc.php` 等位于根目录）。
2. 编辑 `config.inc.php`，填写你的数据库地址 / 库名 / 账号 / 密码 / 表前缀（占位符见下表）。
3. 浏览器访问 `/install.php` 完成安装；**后台入口为 `/admin/`**。
4. 安装完成后，到「插件」页按需启用内置插件（AdminBeautify、PicUp 等默认需手动启用一次）。
5. 到「外观」页启用 `netsuko` 主题，即可获得截图中的前台效果。

> 本地 / 测试环境可用 SQLite：把 `config.inc.php` 的数据库适配器改为 `Pdo_SQLite` 并指定 `.db` 文件路径即可跑通安装（本仓库截图即以本地 SQLite 环境搭建）。

---

## ⚠️ 部署前必改

| 文件 | 占位符 | 说明 |
| --- | --- | --- |
| `config.inc.php` | `CHANGE_ME` / `localhost` / `typecho` | 数据库地址、库名、账号、密码、表前缀，按实际环境填写 |
| `EditorOnline/config.php` | `CHANGE_ME` / `CHANGE_ME_RANDOM_64_HEX` | 工具登录密码与 cookie 签名密钥；若叠加 Web 服务器层 Basic Auth，两层须一致 |
| `mcp-bridge.php` | `CHANGE_ME_SET_BLOG_MCP_TOKEN_ENV` | 桥接 Bearer Token；建议改用环境变量 `BLOG_MCP_TOKEN` 覆盖 |

后台目录已由定制路径统一改为 `/admin/`（见 `config.inc.php` 的 `__TYPECHO_ADMIN_DIR__`、`install.php` 及 `usr/themes/netsuko/functions.php` 的默认排除路径）。**物理目录名也须保持为 `admin/`**，与常量一致，否则后台 404。

---

## 📝 注意事项

- **插件需手动启用**：内置插件已随包分发，但出于安全默认处于停用状态。安装后请到「插件」页逐一启用；停用状态下相关功能（如后台美化）不会生效。
- **占位符必须修改**：上表中的 `CHANGE_ME` 等占位符未填写前，EditorOnline 与 MCP 桥接会拒绝访问（这是预期的安全行为，非故障）。
- **`config.inc.php` 为脱敏模板**：其中为示例占位值，部署时务必替换为真实配置。
- **主题切换**：安装完成后默认为 `default` 主题，需在「外观」页手动切换到 `netsuko` 才是截图中的效果。

### 已知事项

- `usr/themes/netsuko/img/` 目录已整体移除（原含个人 logo）。主题代码中仍引用 `img/avatars/avatar-N.svg`（游客评论头像）、`img/bg_watermark.jpg`（无封面缩略图）、`img/favicon-*.png`（站点图标）。如需这些功能，请自行放入同名文件、改用其他主题，或接受浏览器默认占位图。
- 配置里的占位符均为示例值，未修改前请勿直接对外开放访问。

---

## 🔒 脱敏清单

- 数据库账号 / 密码 / 库名 / 表前缀 / 内网地址 → 示例值
- EditorOnline 登录密码、签名密钥、Basic Auth 用户名 → 占位符 / 示例
- MCP Bridge Token → 占位符
- 个人域名、自定义后台路径、个人站点链接 → `example.com` / `/admin/`
- PicUp 推广栏（分享 / 打赏作者）、AB Admin 推荐卡与图文推广面板（含对应 JS/CSS）已移除
- 未包含任何真实访问日志、缓存数据或收款码图片

---

## 📄 许可证

本项目基于 Typecho 1.3.0（GNU GPL v2）进行集成与定制，依赖的第三方插件保留其各自上游许可与作者署名。

---

## ☕ 赞赏作者

如果这个工具帮你省下了排版时间，不妨请作者喝杯咖啡 ☕。你的每一份支持，都是我持续维护与更新的动力。

![微信赞赏码](docs/donate-wechat.jpg)
