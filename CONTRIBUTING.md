# Contributing

感谢你对 WPCopyRights 的关注。

## 提交 Issue

- 使用仓库提供的 Issue 模板
- 说明 WordPress 版本、PHP 版本、插件版本
- 提供复现步骤、预期行为、实际行为
- 如有报错，请附关键日志或截图

## 提交 Pull Request

1. Fork 并创建分支（建议：`feature/...` 或 `fix/...`）
2. 保持改动聚焦，避免无关重构
3. 更新相关文档（`README.md` / `readme.txt` / `CHANGELOG.md`）
4. 提交 PR，并按模板填写背景、变更和测试结果

## 代码约定

- 遵循 WordPress 编码习惯
- 兼容 PHP `>= 7.4`
- 新增文案需支持 i18n（Text Domain: `wpcopyrights`）

## 测试建议

- 前台：复制/快捷键/水印/开发者工具提醒流程
- 后台：配置保存、权限豁免、排除规则
- 多语言：`zh_CN` / `zh_TW` / `en_US`
