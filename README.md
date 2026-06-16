# WPCopyRights

WordPress 网站版权保护插件，提供防复制、防调试提醒、水印覆盖、复制版权追加等能力。

- WordPress.org: [wpcopyrights](https://wordpress.org/plugins/wpcopyrights/)
- 插件介绍页: [lezaiyun.com/wpcopyrights.html](https://www.lezaiyun.com/wpcopyrights.html)
- 开发者：[老蒋](https://www.laojiang.me/)
- 当前版本: `6.10`
- 许可证: `GPL-2.0-or-later`

## 功能概览

- 内容保护：禁用右键、选中文本、图片拖拽、复制、剪切、全选、查看源码、打印、保存页面快捷键
- 开发者工具防护：F12 / Ctrl+Shift+I / Ctrl+Shift+J 限制 + 启发式停靠检测提醒
- 水印系统：游客/登录用户分别配置，支持 `@昵称` / `@用户名` / 自定义文案
- 复制版权：复制时自动附加文章来源、链接和版权声明
- 例外规则：可按页面 ID、文章 ID、分类 ID 排除
- 权限豁免：管理员、登录用户可按需豁免
- 国际化：支持 `zh_CN`、`zh_TW`、`en_US`

## 环境要求

- WordPress `>= 4.5`
- PHP `>= 7.4`

## 安装

1. 将插件目录上传至 `/wp-content/plugins/wpcopyrights`
2. 在 WordPress 后台启用插件
3. 进入 `工具 -> WPCopyRights Settings` 配置

## 使用建议

- 含表单输入的页面，不建议启用“禁止选择文本”
- “开发者工具检测”属于启发式方案，侧栏/垂直标签页可能造成误判
- 打印隐藏依赖主题正确输出 `body_class()`

## 多语言说明

插件采用 WordPress 标准 i18n 方案：

- Text Domain: `wpcopyrights`
- 语言目录: `languages/`
- 语言文件:
  - `wpcopyrights-zh_CN.po/.mo`
  - `wpcopyrights-zh_TW.po/.mo`
  - `wpcopyrights-en_US.po/.mo`

如更新 `.po` 翻译，请执行：

```bash
php wp-content/plugins/wpcopyrights/languages/compile-mo.php
```

## 开发与贡献

- 提交 issue：请使用仓库内的 issue 模板
- 提交 PR：请参考 `CONTRIBUTING.md`
- 安全问题：请参考 `SECURITY.md`

## 变更日志

详见 [`CHANGELOG.md`](./CHANGELOG.md) 或 WordPress `readme.txt`。

## License

本项目基于 GPL-2.0-or-later 发布，详见 [`LICENSE`](./LICENSE)。
