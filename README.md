Typecho Blogging Platform
=========================

Typecho is a PHP-based blog software and is designed to be the most powerful blog engine in the world.
Typecho is released under the GNU General Public License 2.0.

## Main Features

* Multiple databases support (MariaDB, MySQL, SQLite, PostgreSQL)
* Markdown Support
* Plugin Support
* Theme Support
* Custom Fields
* Custom Pages

## Requirements

* PHP 7.4.0 or higher
* Database (MariaDB, MySQL, SQLite, PostgreSQL)
  * MariaDB or MySQL 5.5.3 or higher
  * SQLite 3.7.11 or higher
  * PostgreSQL 9.1 or higher

## Screenshots

![Typecho](https://typecho.org/usr/themes/bluecode/img/screenshot/st1.png)

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

---

## 📦 Typecho 1.3.0 插件优化整合包（开箱即用版）

这是一个 **开箱即用** 的 Typecho 1.3.0 整合包：在原生 Typecho 基础上，预集成经过挑选和打磨的增强后台、主题、常用插件与辅助工具，并完成敏感信息脱敏。上传服务器、填好数据库信息即可运行，省去逐个安装配置插件的繁琐。

### ✨ 开箱即用的亮点

- **增强后台 AdminBeautify**：Material Design 3 风格，后台首页内置「赞赏作者」卡片、数据概览、快捷入口；写文章默认启用 Vditor / Editor.md 编辑器。
- **PicUp 图床插件**：多种图床驱动，已移除推广栏、打赏按钮和 AB Admin 推荐面板，界面干净。
- **netsuko 主题**：暗色模式、PJAX、自定义 Banner，开箱即用。
- **增强在线编辑器 EditorOnline**：OneNote 纯文本一键转排版 HTML，粘贴进编辑器即可，带访问密码保护。
- **MCP 桥接入口**：预置 `mcp-bridge.php`，便于通过 MCP 工具管理站点（Token 需自行配置）。
- **全量脱敏**：无任何真实域名、内网地址、数据库凭据、Token 或个人数据，可放心公开分发。

### 🚀 快速开始

1. 把本仓库文件全部上传到站点根目录。
2. 编辑 `config.inc.php`，填写你的数据库地址 / 库名 / 账号 / 密码 / 表前缀（占位符见下表）。
3. 浏览器访问 `/install.php` 完成安装；后台入口为 `/admin/`。
4. 安装完成后，到「插件」页按需启用内置插件（AdminBeautify 等默认需手动启用一次）。

> 若使用 PHP 内置服务器或本地环境测试，可用 SQLite：把 `config.inc.php` 中的数据库适配器改为 `Pdo_SQLite` 并指定 `.db` 文件路径即可走通安装。

### 部署前必改

| 文件 | 占位符 | 说明 |
| --- | --- | --- |
| `config.inc.php` | `CHANGE_ME` / `localhost` / `typecho` | 数据库地址、库名、账号、密码、表前缀，按实际环境填写 |
| `EditorOnline/config.php` | `CHANGE_ME` / `CHANGE_ME_RANDOM_64_HEX` | 工具登录密码与 cookie 签名密钥；如叠加 Web 服务器层 Basic Auth，两层须一致 |
| `mcp-bridge.php` | `CHANGE_ME_SET_BLOG_MCP_TOKEN_ENV` | 桥接 Bearer Token；建议改用环境变量 `BLOG_MCP_TOKEN` 覆盖 |

后台目录已由定制路径统一改为 `/admin/`（见 `config.inc.php` 的 `__TYPECHO_ADMIN_DIR__`、`install.php` 与 `usr/themes/netsuko/functions.php` 的默认排除路径）。

### 脱敏清单

- 数据库账号 / 密码 / 库名 / 表前缀 / 内网地址 → 示例值
- EditorOnline 登录密码、签名密钥、Basic Auth 用户名 → 占位符 / 示例
- MCP Bridge Token → 占位符
- 个人域名、自定义后台路径、个人站点链接 → `example.com` / `/admin/`
- PicUp 插件已移除推广栏（分享 / 打赏作者）、AB Admin 推荐卡与图文推广面板（含对应 JS/CSS 逻辑）
- 未包含任何真实访问日志、缓存数据或收款码图片

### 内置组件

- 主题：`default`、`netsuko`
- 插件：`AdminBeautify`、`IQapTcha`、`PicUp`、`Tbeautify`、`dashang`
- 工具：`EditorOnline/`、`mcp-bridge.php`
- AdminBeautify 后台概要页内置「赞赏作者」卡片，二维码图片为 `usr/plugins/AdminBeautify/assets/img/donate-wechat.jpg`；可在「插件 → AB Admin → 概要页卡片设置」里的「「赞赏作者」卡片」开关隐藏

> 第三方插件中保留的作者署名与官网链接属于上游作者的正常署名，不属于本站敏感信息。

## ☕ 赞赏作者

如果这个工具帮你省下了排版时间，不妨请作者喝杯咖啡 ☕。你的每一份支持，都是我持续维护与更新的动力。

![微信赞赏码](docs/donate-wechat.jpg)
