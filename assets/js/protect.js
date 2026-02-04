/**
 * WPCopyRights Protection Script
 * 使用现代JavaScript实践的内容保护脚本
 */

(function($) {
    'use strict';

    class WPCopyRights {
        constructor() {
            // 获取设置
            this.options = window.wpCopyRightsSettings.options;
            this.messages = window.wpCopyRightsSettings.messages;
            this.copyCount = 0;
            this.maxCopyAttempts = 3;

            // 只在插件总开关打开时初始化
            if (this.options.switch) {
                this.init();
            }
        }

        init() {
            // 只在对应功能启用时添加保护
            if (this.options.disable_select_text) {
                this.addProtection();
            }
            if (this.options.watermark_enabled && this.options.watermark_text) {
                this.addWatermark();
            }
            this.bindEvents();
        }

        addProtection() {
            // 只给内容区域添加保护，而不是整个body
            $('.entry-content, .post-content, article').addClass('wp-copy-protected');
        }

        addWatermark() {
            // 移除现有水印
            $('.wp-copy-rights-watermark').remove();
            
            // 创建多个水印以覆盖整个页面
            const watermarkText = this.options.watermark_text;
            const watermarkContainer = $('<div/>', {
                class: 'wp-copy-rights-watermark-container',
                css: {
                    position: 'fixed',
                    top: 0,
                    left: 0,
                    width: '100%',
                    height: '100%',
                    pointerEvents: 'none',
                    zIndex: 9999,
                    overflow: 'hidden'
                }
            });

            // 计算需要的水印数量
            const screenWidth = window.innerWidth;
            const screenHeight = window.innerHeight;
            const watermarkWidth = 200; // 假设每个水印的宽度
            const watermarkHeight = 100; // 假设每个水印的高度
            const cols = Math.ceil(screenWidth / watermarkWidth) + 1;
            const rows = Math.ceil(screenHeight / watermarkHeight) + 1;

            // 创建水印网格
            for (let i = 0; i < rows; i++) {
                for (let j = 0; j < cols; j++) {
                    const watermark = $('<div/>', {
                        class: 'wp-copy-rights-watermark',
                        text: watermarkText,
                        css: {
                            position: 'absolute',
                            left: `${j * watermarkWidth}px`,
                            top: `${i * watermarkHeight}px`,
                            transform: 'rotate(-45deg)',
                            opacity: 0.1,
                            fontSize: '14px',
                            whiteSpace: 'nowrap',
                            userSelect: 'none',
                            color: '#000'
                        }
                    });
                    watermarkContainer.append(watermark);
                }
            }

            $('body').append(watermarkContainer);

            // 监听窗口大小变化，重新计算水印
            $(window).on('resize', () => {
                this.addWatermark();
            });
        }

        bindEvents() {
            // 只在启用相应功能时绑定事件
            if (this.options.disable_right_click) {
                $(document).on('contextmenu', (e) => {
                    if (!$(e.target).is('input, textarea')) {
                        e.preventDefault();
                        this.showMessage('右键功能已禁用');
                    }
                });
            }

            if (this.options.disable_select_text) {
                $(document).on('selectstart', (e) => {
                    if (!$(e.target).is('input, textarea')) {
                        e.preventDefault();
                        this.showMessage('文本选择功能已禁用');
                    }
                });
            }

            if (this.options.disable_drag_image) {
                $('img').on('dragstart', (e) => {
                    e.preventDefault();
                    this.showMessage('图片拖动功能已禁用');
                });
            }

            // 监听键盘快捷键
            $(document).on('keydown', (e) => {
                if (!$(e.target).is('input, textarea')) {
                    this.handleKeyboardShortcuts(e);
                }
            });

            // 监听复制事件
            $(document).on('copy', (e) => {
                if (!$(e.target).is('input, textarea')) {
                    this.handleCopy(e);
                }
            });
        }

        handleKeyboardShortcuts(e) {
            const shortcuts = {
                // F12
                123: () => this.options.disable_f12,
                // Ctrl + U (查看源码)
                85: () => e.ctrlKey && this.options.disable_view_source,
                // Ctrl + P (打印)
                80: () => e.ctrlKey && this.options.disable_print,
                // Ctrl + S (保存)
                83: () => e.ctrlKey && this.options.disable_save_page,
                // Ctrl + A (全选)
                65: () => e.ctrlKey && this.options.disable_select_all,
                // Ctrl + C (复制)
                67: () => e.ctrlKey && this.options.disable_copy_content,
                // Ctrl + X (剪切)
                88: () => e.ctrlKey && this.options.disable_cut_content
            };

            if (shortcuts[e.keyCode] && shortcuts[e.keyCode]()) {
                e.preventDefault();
                this.showMessage('该操作已被禁用');
                return false;
            }
        }

        handleCopy(e) {
            // 如果复制功能被禁用
            if (this.options.disable_copy_content) {
                e.preventDefault();
                this.showMessage('复制功能已禁用');
                return;
            }

            // 如果启用了版权信息
            if (this.options.enable_endcopyrights) {
                const selection = window.getSelection();
                const selectedText = selection.toString();

                // 如果没有选中文本，不处理
                if (!selectedText.trim()) {
                    return;
                }

                this.copyCount++;
                if (this.copyCount > this.maxCopyAttempts) {
                    e.preventDefault();
                    this.showMessage('已超过最大复制次数限制');
                    return;
                }

                const pageTitle = document.title;
                const pageUrl = window.location.href;
                const pagelink = `\n\n本文来源：${pageTitle}\n原文链接：${pageUrl}\n版权声明：本文为原创文章，转载请注明来源。`;
                const copyText = selectedText + pagelink;
                
                e.preventDefault();
                const clipboardData = e.originalEvent.clipboardData;
                clipboardData.setData('text/plain', copyText);
                
                this.showMessage('已复制内容并添加版权信息');
            }
        }

        showMessage(message) {
            // 移除现有的提示
            $('.wp-copy-rights-tooltip').remove();

            const $tooltip = $('<div/>', {
                class: 'wp-copy-rights-tooltip',
                text: message || this.messages.copyWarning
            });

            $('body').append($tooltip);

            // 2秒后自动移除提示
            setTimeout(() => {
                $tooltip.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 2000);
        }
    }

    // 当文档加载完成后初始化
    $(document).ready(() => {
        new WPCopyRights();
    });

})(jQuery); 