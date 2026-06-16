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
            const wmText = (this.options.watermark_display_text || '').trim();
            if (this.options.watermark_enabled && wmText) {
                this.addWatermark();
            }
            if (this.options.enable_devtools_open_notice) {
                this._devtoolsModalVisible = false;
                this.startDevToolsOpenNotice();
            }
            this.bindEvents();
        }

        getDevtoolsDockSignal() {
            const threshold = 200;
            if (!window.outerWidth || !window.outerHeight) {
                return null;
            }
            if (window.innerWidth < 420 || window.innerHeight < 320) {
                return null;
            }
            if ('ontouchstart' in window && window.matchMedia('(max-width: 768px)').matches) {
                return null;
            }
            const wDiff = window.outerWidth - window.innerWidth;
            const hDiff = window.outerHeight - window.innerHeight;
            if (hDiff > threshold) {
                return 'bottom';
            }
            // 左右停靠与浏览器侧栏均会压缩 innerWidth，需单独开启，避免默认误报。
            if (this.options.enable_devtools_side_dock_notice && wDiff > threshold) {
                return 'side';
            }
            return null;
        }

        isDevtoolsSizeLooksOpen() {
            return this.getDevtoolsDockSignal() !== null;
        }

        getDevToolsNoticeHint(dockType) {
            const msgs = this.messages || {};
            if (dockType === 'bottom' && msgs.devtoolsOpenNoticeHintBottom) {
                return msgs.devtoolsOpenNoticeHintBottom;
            }
            if (dockType === 'side' && msgs.devtoolsOpenNoticeHintSide) {
                return msgs.devtoolsOpenNoticeHintSide;
            }
            return msgs.devtoolsOpenNoticeHint || '';
        }

        msg(key) {
            return (this.messages && this.messages[key]) ? this.messages[key] : '';
        }

        closeDevToolsModal() {
            $(document).off('keydown.wpCopyRightsDevtoolsModal');
            $('.wp-copy-rights-devtools-modal-backdrop').remove();
            this._devtoolsModalVisible = false;
        }

        showDevToolsModal(message, dockType) {
            if (this._devtoolsModalVisible) {
                return;
            }
            this._devtoolsModalVisible = true;

            const $backdrop = $('<div/>', { class: 'wp-copy-rights-devtools-modal-backdrop' });
            const $box = $('<div/>', { class: 'wp-copy-rights-devtools-modal' });
            const $title = $('<div/>', { class: 'wp-copy-rights-devtools-modal__title' }).text(this.msg('modalTitle'));
            const $text = $('<p/>', { class: 'wp-copy-rights-devtools-modal__text' }).text(message);
            const $hint = $('<p/>', { class: 'wp-copy-rights-devtools-modal__hint' }).text(
                this.getDevToolsNoticeHint(dockType)
            );
            const customThirdLine = (this.messages && this.messages.devtoolsOpenNoticeCustomLine ? this.messages.devtoolsOpenNoticeCustomLine : '').trim();
            const $danger = customThirdLine ? $('<p/>', { class: 'wp-copy-rights-devtools-modal__danger' }).text(customThirdLine) : null;
            const $btn = $('<button type="button" class="wp-copy-rights-devtools-modal__btn" />').text(this.msg('modalDismiss'));

            const finishDismiss = () => {
                this.closeDevToolsModal();
            };

            $btn.on('click', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                finishDismiss();
            });

            $backdrop.on('click', (ev) => {
                if (ev.target === $backdrop[0]) {
                    finishDismiss();
                }
            });

            $box.on('click', (ev) => ev.stopPropagation());
            $box.append($title).append($text).append($hint);
            if ($danger) {
                $box.append($danger);
            }
            $box.append($btn);
            $backdrop.append($box);
            $('body').append($backdrop);

            const onKeydown = (ev) => {
                if (ev.key === 'Escape' || ev.keyCode === 27) {
                    finishDismiss();
                }
            };
            $(document).on('keydown.wpCopyRightsDevtoolsModal', onKeydown);
        }

        startDevToolsOpenNotice() {
            const noticeText = this.msg('devtoolsOpenNotice');
            const intervalMs = 1200;

            const tick = () => {
                if (!this.options.enable_devtools_open_notice) {
                    return;
                }

                const dockType = this.getDevtoolsDockSignal();

                if (!dockType) {
                    if (this._devtoolsModalVisible) {
                        this.closeDevToolsModal();
                    }
                    return;
                }

                if (!this._devtoolsModalVisible) {
                    this.showDevToolsModal(noticeText, dockType);
                }
            };

            setInterval(tick, intervalMs);
            setTimeout(tick, 800);
        }

        addProtection() {
            // 只给内容区域添加保护，而不是整个body
            $('.entry-content, .post-content, article').addClass('wp-copy-protected');
        }

        addWatermark() {
            $('.wp-copy-rights-watermark-container').remove();

            const config = this.getWatermarkConfig();
            const watermarkText = (this.options.watermark_display_text || this.options.watermark_text || '').trim();
            if (!watermarkText) {
                return;
            }

            const tileSvg = this.buildWatermarkSvg(
                watermarkText,
                config.fontSize,
                config.color,
                config.opacity,
                config.angle,
                config.gapX,
                config.gapY
            );
            const tileSize = this.calculateTileSize(watermarkText, config.fontSize, config.angle, config.gapX, config.gapY);
            const tileUrl = `url("data:image/svg+xml;utf8,${encodeURIComponent(tileSvg)}")`;

            const watermarkContainer = $('<div/>', {
                class: 'wp-copy-rights-watermark-container',
                css: {
                    position: 'fixed',
                    inset: 0,
                    pointerEvents: 'none',
                    zIndex: 2147483000,
                    backgroundImage: tileUrl,
                    backgroundRepeat: 'repeat',
                    backgroundSize: `${tileSize.width}px ${tileSize.height}px`,
                    userSelect: 'none'
                }
            });

            $('body').prepend(watermarkContainer);

            $(window).off('resize.wpCopyRightsWatermark').on('resize.wpCopyRightsWatermark', () => {
                this.addWatermark();
            });
        }

        getWatermarkConfig() {
            const parseNumber = (value, defaultValue) => {
                const n = Number(value);
                return Number.isFinite(n) ? n : defaultValue;
            };
            return {
                fontSize: Math.min(72, Math.max(10, parseNumber(this.options.watermark_font_size, 24))),
                color: this.options.watermark_color || '#000000',
                angle: Math.min(90, Math.max(-90, parseNumber(this.options.watermark_angle, -30))),
                opacity: Math.min(1, Math.max(0.01, parseNumber(this.options.watermark_opacity, 0.1))),
                gapX: Math.min(600, Math.max(80, parseNumber(this.options.watermark_gap_x, 220))),
                gapY: Math.min(400, Math.max(60, parseNumber(this.options.watermark_gap_y, 140)))
            };
        }

        parseColorToRgb(color) {
            const v = String(color || '').trim();
            if (!v) {
                return null;
            }
            if (v.startsWith('#')) {
                let normalized = v.slice(1);
                if (normalized.length === 3) {
                    normalized = normalized.split('').map((char) => char + char).join('');
                }
                if (!/^[0-9a-fA-F]{6}$/.test(normalized)) {
                    return null;
                }
                const intValue = parseInt(normalized, 16);
                return {
                    r: (intValue >> 16) & 255,
                    g: (intValue >> 8) & 255,
                    b: intValue & 255,
                };
            }

            const m = v.match(/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|0?\.\d+|1(?:\.0+)?)\s*)?\)\s*$/i);
            if (!m) {
                return null;
            }
            return {
                r: Math.max(0, Math.min(255, parseInt(m[1], 10))),
                g: Math.max(0, Math.min(255, parseInt(m[2], 10))),
                b: Math.max(0, Math.min(255, parseInt(m[3], 10))),
            };
        }

        colorToRgba(color, alpha) {
            const rgb = this.parseColorToRgb(color) || { r: 0, g: 0, b: 0 };
            return `rgba(${rgb.r},${rgb.g},${rgb.b},${alpha})`;
        }

        buildWatermarkSvg(text, fontSize, color, opacity, angle, gapX, gapY) {
            const cleanText = String(text).replace(/[<>&"']/g, '');
            const tileSize = this.calculateTileSize(cleanText, fontSize, angle, gapX, gapY);
            const textWidth = this.measureTextWidth(cleanText, fontSize);
            const centerX = Math.max(10, Math.floor((tileSize.width - textWidth) / 2));
            const centerY = Math.floor(tileSize.height / 2);
            const fillColor = this.colorToRgba(color, opacity);
            return `<svg xmlns="http://www.w3.org/2000/svg" width="${tileSize.width}" height="${tileSize.height}" viewBox="0 0 ${tileSize.width} ${tileSize.height}"><text x="${centerX}" y="${centerY}" dominant-baseline="middle" fill="${fillColor}" font-size="${fontSize}" transform="rotate(${angle} ${centerX} ${centerY})">${cleanText}</text></svg>`;
        }

        measureTextWidth(text, fontSize) {
            if (!this.watermarkCanvas) {
                this.watermarkCanvas = document.createElement('canvas');
            }
            const ctx = this.watermarkCanvas.getContext('2d');
            ctx.font = `${fontSize}px sans-serif`;
            return Math.ceil(ctx.measureText(text).width);
        }

        calculateTileSize(text, fontSize, angle, gapX, gapY) {
            const textWidth = this.measureTextWidth(text || 'W', fontSize);
            const textHeight = Math.ceil(fontSize * 1.25);
            const radians = Math.abs(angle) * Math.PI / 180;
            const rotatedWidth = Math.ceil(Math.abs(textWidth * Math.cos(radians)) + Math.abs(textHeight * Math.sin(radians)));
            const rotatedHeight = Math.ceil(Math.abs(textWidth * Math.sin(radians)) + Math.abs(textHeight * Math.cos(radians)));
            const safePadding = Math.ceil(fontSize * 0.8);

            return {
                width: Math.max(gapX, rotatedWidth + safePadding),
                height: Math.max(gapY, rotatedHeight + safePadding)
            };
        }

        bindEvents() {
            // 只在启用相应功能时绑定事件
            if (this.options.disable_right_click) {
                $(document).on('contextmenu', (e) => {
                    if (!$(e.target).is('input, textarea')) {
                        e.preventDefault();
                        this.showMessage(this.msg('rightClickDisabled'));
                    }
                });
            }

            if (this.options.disable_select_text) {
                $(document).on('selectstart', (e) => {
                    if (!$(e.target).is('input, textarea')) {
                        e.preventDefault();
                        this.showMessage(this.msg('selectTextDisabled'));
                    }
                });
            }

            if (this.options.disable_drag_image) {
                $('img').on('dragstart', (e) => {
                    e.preventDefault();
                    this.showMessage(this.msg('dragImageDisabled'));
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
            if (this.options.disable_ctrl_shift_i) {
                const keyI = e.keyCode === 73 || e.code === 'KeyI' || (e.key && e.key.toLowerCase() === 'i');
                if (keyI && e.shiftKey && e.ctrlKey && !e.altKey && !e.metaKey) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.showMessage(this.msg('actionDisabled'));
                    return false;
                }
            }

            if (this.options.disable_ctrl_shift_j) {
                const keyJ = e.keyCode === 74 || e.code === 'KeyJ' || (e.key && e.key.toLowerCase() === 'j');
                if (keyJ && e.shiftKey && e.ctrlKey && !e.altKey && !e.metaKey) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.showMessage(this.msg('actionDisabled'));
                    return false;
                }
            }

            const shortcuts = {
                // F12
                123: () => this.options.disable_f12,
                // Ctrl + U (查看源码)
                85: () => e.ctrlKey && this.options.disable_view_source,
                // Ctrl + P (打印)
                80: () => e.ctrlKey && this.options.disable_print,
                // Ctrl + S / ⌘ + S（保存网页）
                83: () => (e.ctrlKey || e.metaKey) && this.options.disable_save_page,
                // Ctrl + A (全选)
                65: () => e.ctrlKey && this.options.disable_select_all,
                // Ctrl + C (复制)
                67: () => e.ctrlKey && this.options.disable_copy_content,
                // Ctrl + X (剪切)
                88: () => e.ctrlKey && this.options.disable_cut_content
            };

            if (shortcuts[e.keyCode] && shortcuts[e.keyCode]()) {
                e.preventDefault();
                this.showMessage(this.msg('actionDisabled'));
                return false;
            }
        }

        handleCopy(e) {
            // 如果复制功能被禁用
            if (this.options.disable_copy_content) {
                e.preventDefault();
                this.showMessage(this.msg('copyDisabled'));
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
                    this.showMessage(this.msg('copyLimitExceeded'));
                    return;
                }

                const pageTitle = document.title;
                const pageUrl = window.location.href;
                const pagelink = '\n\n' + this.msg('copyrightSourceLabel') + pageTitle +
                    '\n' + this.msg('copyrightLinkLabel') + pageUrl +
                    '\n' + this.msg('copyrightNotice');
                const copyText = selectedText + pagelink;
                
                e.preventDefault();
                const clipboardData = e.originalEvent && e.originalEvent.clipboardData;
                if (clipboardData) {
                    clipboardData.setData('text/plain', copyText);
                }

                this.showMessage(this.msg('copyWithCopyright'));
            }
        }

        showMessage(message) {
            const customTip = (this.messages && this.messages.copyWarning ? this.messages.copyWarning : '').trim();
            const text = customTip || (message || '').trim();
            if (!text) {
                return;
            }

            $('.wp-copy-rights-tooltip').remove();

            const $tooltip = $('<div/>', {
                class: 'wp-copy-rights-tooltip',
                text: text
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