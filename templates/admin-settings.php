<?php
if (!defined('ABSPATH')) {
    exit;
}

$options = get_option('wp_copy_rights_options');

// 确保options数组结构完整
if (!is_array($options)) {
    $options = array();
}
if (!isset($options['options']) || !is_array($options['options'])) {
    $options['options'] = array();
}

// 保存设置
if (isset($_POST['submit']) && check_admin_referer('wp_copy_rights_settings')) {
    $options['switch'] = isset($_POST['switch']);
    
    foreach ($options['options'] as $key => $value) {
        if (in_array($key, ['exclude_pages', 'exclude_posts', 'custom_message', 'watermark_text'])) {
            $options['options'][$key] = sanitize_text_field(wp_unslash($_POST[$key] ?? ''));
        } else {
            $options['options'][$key] = isset($_POST[$key]);
        }
    }
    
    update_option('wp_copy_rights_options', $options);
    add_settings_error(
        'wp_copy_rights_messages',
        'wp_copy_rights_message',
        '设置已保存',
        'updated'
    );
}

// 显示设置消息
settings_errors('wp_copy_rights_messages');
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <p>在这里，定义版权保护的设置机制。<a href="https://www.lezaiyun.com/811.html" target="_blank">插件介绍</a>（关注公众号：<span style="color: red;">老蒋朋友圈</span>）</p>
    <div id="poststuff">
        <div id="post-body" class="metabox-holder columns-2">
            <div id="post-body-content">
                <form method="post" action="">
                    <?php wp_nonce_field('wp_copy_rights_settings'); ?>
                    
                    <div class="postbox">
                        <h2 class="hndle"><span>基本设置</span></h2>
                        
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">启用保护</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="switch" <?php checked(isset($options['switch']) ? $options['switch'] : false); ?>>
                                            启用内容保护功能
                                        </label>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span>保护功能</span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">基本保护</th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="disable_right_click" <?php checked(isset($options['options']['disable_right_click']) ? $options['options']['disable_right_click'] : false); ?>>
                                                禁用右键菜单
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_select_text" <?php checked(isset($options['options']['disable_select_text']) ? $options['options']['disable_select_text'] : false); ?>>
                                                禁止选择文本
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_drag_image" <?php checked(isset($options['options']['disable_drag_image']) ? $options['options']['disable_drag_image'] : false); ?>>
                                                禁止拖拽图片
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">快捷键保护</th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="disable_f12" <?php checked(isset($options['options']['disable_f12']) ? $options['options']['disable_f12'] : false); ?>>
                                                禁用 F12 开发者工具
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_print" <?php checked(isset($options['options']['disable_print']) ? $options['options']['disable_print'] : false); ?>>
                                                禁用打印 (Ctrl+P)
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_view_source" <?php checked(isset($options['options']['disable_view_source']) ? $options['options']['disable_view_source'] : false); ?>>
                                                禁用查看源码 (Ctrl+U)
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_save_page" <?php checked(isset($options['options']['disable_save_page']) ? $options['options']['disable_save_page'] : false); ?>>
                                                禁用页面保存 (Ctrl+S)
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_select_all" <?php checked(isset($options['options']['disable_select_all']) ? $options['options']['disable_select_all'] : false); ?>>
                                                禁用全选 (Ctrl+A)
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_copy_content" <?php checked(isset($options['options']['disable_copy_content']) ? $options['options']['disable_copy_content'] : false); ?>>
                                                禁用复制 (Ctrl+C)
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_cut_content" <?php checked(isset($options['options']['disable_cut_content']) ? $options['options']['disable_cut_content'] : false); ?>>
                                                禁用剪切 (Ctrl+X)
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span>权限设置</span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">用户权限</th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_adminer" <?php checked(isset($options['options']['enable_adminer']) ? $options['options']['enable_adminer'] : false); ?>>
                                                管理员不受限制
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="enable_loginer" <?php checked(isset($options['options']['enable_loginer']) ? $options['options']['enable_loginer'] : false); ?>>
                                                登录用户不受限制
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">版权设置</th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_endcopyrights" <?php checked(isset($options['options']['enable_endcopyrights']) ? $options['options']['enable_endcopyrights'] : false); ?>>
                                                复制时添加版权信息
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span>自定义设置</span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">
                                        <label for="custom_message">自定义提示</label>
                                    </th>
                                    <td>
                                        <input type="text" id="custom_message" name="custom_message" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['custom_message']) ? $options['options']['custom_message'] : '内容受保护，无法复制'); ?>" 
                                            placeholder="输入自定义提示信息">
                                        <p class="description">当用户尝试执行被禁止的操作时显示的提示信息</p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="watermark_text">水印文字</label>
                                    </th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_watermark" <?php checked(!empty(isset($options['options']['watermark_text']) ? $options['options']['watermark_text'] : '')); ?>>
                                                启用页面水印
                                            </label><br><br>
                                            
                                            <input type="text" id="watermark_text" name="watermark_text" class="regular-text" 
                                                value="<?php echo esc_attr(isset($options['options']['watermark_text']) ? $options['options']['watermark_text'] : ''); ?>" 
                                                placeholder="输入水印文字，例如：版权所有 © example.com">
                                            <p class="description">水印文字将以半透明方式显示在页面上（留空则不显示水印）</p>
                                            
                                            <div id="watermark_preview" style="position: relative; width: 100%; height: 200px; border: 1px solid #ddd; margin-top: 10px; overflow: hidden; background: #fff;">
                                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); opacity: 0.1; font-size: 20px; white-space: nowrap;"></div>
                                            </div>
                                            <p class="description">水印预览效果</p>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="exclude_pages">排除页面</label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_pages" name="exclude_pages" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['exclude_pages']) ? $options['options']['exclude_pages'] : ''); ?>" 
                                            placeholder="输入页面ID，用逗号分隔">
                                        <p class="description">这些页面将不会启用保护功能，输入页面ID并用英文逗号分隔，如：1,2,3</p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="exclude_posts">排除文章</label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_posts" name="exclude_posts" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['exclude_posts']) ? $options['options']['exclude_posts'] : ''); ?>" 
                                            placeholder="输入文章ID，用逗号分隔">
                                        <p class="description">这些文章将不会启用保护功能，输入文章ID并用英文逗号分隔，如：1,2,3</p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <?php submit_button(); ?>
                </form>
            </div>

            <div id="postbox-container-1" class="postbox-container">
                <div class="postbox">
                    <h2 class="hndle"><span>扫码关注我们</span></h2>
                    <div class="inside">
                    <p><img width="150" height="150" src="<?php echo plugins_url('../assets/images/wechat.png', __FILE__); ?>" alt="扫码关注公众号" /></p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // 水印预览功能
    function updateWatermarkPreview() {
        var watermarkText = $('#watermark_text').val();
        var isEnabled = $('input[name="enable_watermark"]').is(':checked');
        
        if (isEnabled && watermarkText) {
            $('#watermark_preview div').text(watermarkText).parent().show();
        } else {
            $('#watermark_preview div').text('').parent().hide();
        }
    }

    $('#watermark_text').on('input', updateWatermarkPreview);
    $('input[name="enable_watermark"]').on('change', updateWatermarkPreview);
    
    // 初始化预览
    updateWatermarkPreview();
});
</script> 