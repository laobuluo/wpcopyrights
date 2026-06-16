<?php
if (!defined('ABSPATH')) {
    exit;
}

$options = get_option('wp_copy_rights_options');

if (!function_exists('wp_copy_rights_sanitize_color')) {
    /**
     * 支持 #RGB/#RRGGBB 以及 rgb()/rgba() 的颜色值保存。
     *
     * @param mixed  $raw
     * @param string $fallback
     * @return string
     */
    function wp_copy_rights_sanitize_color($raw, $fallback = '#000000') {
        $value = trim((string) $raw);
        if ($value === '') {
            return $fallback;
        }

        $hex = sanitize_hex_color($value);
        if ($hex) {
            return $hex;
        }

        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|0?\.\d+|1(?:\.0+)?)\s*)?\)\s*$/i', $value, $m)) {
            $r = max(0, min(255, intval($m[1])));
            $g = max(0, min(255, intval($m[2])));
            $b = max(0, min(255, intval($m[3])));
            if (isset($m[4]) && $m[4] !== '') {
                $a = floatval($m[4]);
                $a = max(0.0, min(1.0, $a));
                return sprintf('rgba(%d,%d,%d,%s)', $r, $g, $b, rtrim(rtrim(sprintf('%.3F', $a), '0'), '.'));
            }
            return sprintf('rgb(%d,%d,%d)', $r, $g, $b);
        }

        return $fallback;
    }
}

if (!function_exists('wp_copy_rights_color_to_hex')) {
    /**
     * 将已保存的颜色值转换为 #RRGGBB 供 <input type="color"> 使用。
     *
     * @param mixed  $raw
     * @param string $fallbackHex
     * @return string
     */
    function wp_copy_rights_color_to_hex($raw, $fallbackHex = '#000000') {
        $value = trim((string) $raw);
        $hex   = sanitize_hex_color($value);
        if ($hex) {
            return $hex;
        }
        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|0?\.\d+|1(?:\.0+)?)\s*)?\)\s*$/i', $value, $m)) {
            $r = max(0, min(255, intval($m[1])));
            $g = max(0, min(255, intval($m[2])));
            $b = max(0, min(255, intval($m[3])));
            return sprintf('#%02x%02x%02x', $r, $g, $b);
        }
        return $fallbackHex;
    }
}

// 确保options数组结构完整
if (!is_array($options)) {
    $options = array();
}
if (!isset($options['options']) || !is_array($options['options'])) {
    $options['options'] = array();
}

$options['options'] = wp_parse_args($options['options'], array(
    'disable_right_click'  => false,
    'disable_select_text'  => false,
    'disable_drag_image'   => false,
    'disable_f12'          => false,
    'disable_ctrl_shift_i' => false,
    'disable_ctrl_shift_j' => false,
    'disable_print'        => false,
    'disable_view_source'  => false,
    'disable_save_page'    => false,
    'disable_select_all'   => false,
    'disable_copy_content' => false,
    'disable_cut_content'  => false,
    'enable_adminer'       => false,
    'enable_loginer'              => false,
    'enable_devtools_open_notice' => false,
    'enable_devtools_side_dock_notice' => false,
    'devtools_notice_custom_line' => '',
    'enable_endcopyrights' => false,
    'enable_watermark'          => false,
    'enable_watermark_member' => false,
    'watermark_member_mode'   => 'nickname',
    'watermark_member_custom' => '',
    'custom_message'       => '',
    'watermark_text'       => '',
    'watermark_font_size'  => 24,
    'watermark_color'      => '#000000',
    'watermark_angle'      => -30,
    'watermark_opacity'    => 0.10,
    'watermark_gap_x'      => 220,
    'watermark_gap_y'      => 140,
    'exclude_pages'        => '',
    'exclude_posts'        => '',
    'exclude_categories'   => '',
));

// 保存设置
if (isset($_POST['submit']) && check_admin_referer('wp_copy_rights_settings')) {
    $options['switch'] = isset($_POST['switch']);

    $checkbox_fields = array(
        'disable_right_click',
        'disable_select_text',
        'disable_drag_image',
        'disable_f12',
        'disable_ctrl_shift_i',
        'disable_ctrl_shift_j',
        'disable_print',
        'disable_view_source',
        'disable_save_page',
        'disable_select_all',
        'disable_copy_content',
        'disable_cut_content',
        'enable_adminer',
        'enable_loginer',
        'enable_devtools_open_notice',
        'enable_devtools_side_dock_notice',
        'enable_endcopyrights',
        'enable_watermark',
        'enable_watermark_member',
    );
    foreach ($checkbox_fields as $field) {
        $options['options'][$field] = isset($_POST[$field]);
    }

    $text_fields = array('exclude_pages', 'exclude_posts', 'exclude_categories', 'custom_message', 'watermark_text', 'watermark_member_custom', 'devtools_notice_custom_line');
    foreach ($text_fields as $field) {
        $options['options'][$field] = sanitize_text_field(wp_unslash($_POST[$field] ?? ''));
    }

    $options['options']['watermark_font_size'] = max(10, min(72, absint($_POST['watermark_font_size'] ?? 24)));
    $options['options']['watermark_angle'] = max(-90, min(90, intval($_POST['watermark_angle'] ?? -30)));

    $opacity = floatval($_POST['watermark_opacity'] ?? 0.10);
    $options['options']['watermark_opacity'] = max(0.01, min(1.00, $opacity));

    $options['options']['watermark_gap_x'] = max(80, min(600, absint($_POST['watermark_gap_x'] ?? 220)));
    $options['options']['watermark_gap_y'] = max(60, min(400, absint($_POST['watermark_gap_y'] ?? 140)));

    $options['options']['watermark_color'] = wp_copy_rights_sanitize_color(wp_unslash($_POST['watermark_color'] ?? '#000000'), '#000000');

    $allowed_member_modes = array('nickname', 'username', 'custom');
    $member_mode = sanitize_key(wp_unslash($_POST['watermark_member_mode'] ?? 'nickname'));
    $options['options']['watermark_member_mode'] = in_array($member_mode, $allowed_member_modes, true) ? $member_mode : 'nickname';
    
    update_option('wp_copy_rights_options', $options);
    add_settings_error(
        'wp_copy_rights_messages',
        'wp_copy_rights_message',
        esc_html__('Settings saved.', 'wpcopyrights'),
        'updated'
    );
}

// 显示设置消息
settings_errors('wp_copy_rights_messages');
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <p><?php
        printf(
            /* translators: %s: plugin introduction page URL */
            esc_html__('Configure copyright protection here. %s', 'wpcopyrights'),
            '<a href="https://www.lezaiyun.com/wpcopyrights.html" target="_blank" rel="noopener noreferrer">' . esc_html__('Plugin introduction', 'wpcopyrights') . '</a>'
        );
    ?> <?php echo esc_html__('Follow WeChat:', 'wpcopyrights'); ?> <span style="color: red;">lezaiyun</span></p>
    <div id="poststuff">
        <div id="post-body" class="metabox-holder columns-2">
            <div id="post-body-content">
                <form method="post" action="">
                    <?php wp_nonce_field('wp_copy_rights_settings'); ?>
                    
                    <div class="postbox">
                        <h2 class="hndle"><span><?php esc_html_e('General Settings', 'wpcopyrights'); ?></span></h2>
                        
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Enable Protection', 'wpcopyrights'); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="switch" <?php checked(isset($options['switch']) ? $options['switch'] : false); ?>>
                                            <?php esc_html_e('Enable content protection', 'wpcopyrights'); ?>
                                        </label>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span><?php esc_html_e('Protection Features', 'wpcopyrights'); ?></span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Basic Protection', 'wpcopyrights'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="disable_right_click" <?php checked(isset($options['options']['disable_right_click']) ? $options['options']['disable_right_click'] : false); ?>>
                                                <?php esc_html_e('Disable right-click menu', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_select_text" <?php checked(isset($options['options']['disable_select_text']) ? $options['options']['disable_select_text'] : false); ?>>
                                                <?php esc_html_e('Disable text selection', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_drag_image" <?php checked(isset($options['options']['disable_drag_image']) ? $options['options']['disable_drag_image'] : false); ?>>
                                                <?php esc_html_e('Disable image dragging', 'wpcopyrights'); ?>
                                            </label><br>

                                            <label>
                                                <input type="checkbox" name="disable_save_page" <?php checked(isset($options['options']['disable_save_page']) ? $options['options']['disable_save_page'] : false); ?>>
                                                <?php esc_html_e('Block Save Page shortcuts', 'wpcopyrights'); ?>
                                            </label>
                                            <p class="description" style="max-width: 46rem; margin-top: 6px;"><?php esc_html_e('Blocks keyboard shortcuts such as Ctrl+S and ⌘+S. Browser menu "Save As" cannot be fully prevented from the page.', 'wpcopyrights'); ?></p>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Shortcut Protection', 'wpcopyrights'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="disable_f12" <?php checked(isset($options['options']['disable_f12']) ? $options['options']['disable_f12'] : false); ?>>
                                                <?php esc_html_e('Disable F12 (Developer Tools)', 'wpcopyrights'); ?>
                                            </label><br>

                                            <label>
                                                <input type="checkbox" name="disable_ctrl_shift_i" <?php checked(isset($options['options']['disable_ctrl_shift_i']) ? $options['options']['disable_ctrl_shift_i'] : false); ?>>
                                                <?php esc_html_e('Disable Ctrl+Shift+I (Developer Tools)', 'wpcopyrights'); ?>
                                            </label><br>

                                            <label>
                                                <input type="checkbox" name="disable_ctrl_shift_j" <?php checked(isset($options['options']['disable_ctrl_shift_j']) ? $options['options']['disable_ctrl_shift_j'] : false); ?>>
                                                <?php esc_html_e('Disable Ctrl+Shift+J (Console)', 'wpcopyrights'); ?>
                                            </label><br>

                                            <label>
                                                <input type="checkbox" name="enable_devtools_open_notice" <?php checked(isset($options['options']['enable_devtools_open_notice']) ? $options['options']['enable_devtools_open_notice'] : false); ?>>
                                                <?php esc_html_e('Detect open developer tools and show a notice (heuristic)', 'wpcopyrights'); ?>
                                            </label>
                                            <p class="description" style="max-width: 46rem;"><?php esc_html_e('Cannot detect whether the user opened tools from the browser menu. When enabled, uses window size heuristics to guess that the console/elements panel may be docked, then shows a dismissible notice. Bottom docking is detected by default. If tools stay open, the notice reappears after "Got it". The page cannot close developer tools for the user. Detached windows, some browsers, or mobile may not be detected or may trigger false positives.', 'wpcopyrights'); ?></p>
                                            <label style="display: block; margin: 8px 0 0 1.5em;">
                                                <input type="checkbox" name="enable_devtools_side_dock_notice" <?php checked(isset($options['options']['enable_devtools_side_dock_notice']) ? $options['options']['enable_devtools_side_dock_notice'] : false); ?>>
                                                <?php esc_html_e('Also detect left/right docking (width difference; may false-positive on browser sidebars)', 'wpcopyrights'); ?>
                                            </label>
                                            <p class="description" style="max-width: 46rem; margin-left: 1.5em;"><?php esc_html_e('Requires the option above. Browser sidebars, vertical tabs, and bookmarks also shrink page width and may trigger false notices. Enable only if needed.', 'wpcopyrights'); ?></p>
                                            <label for="devtools_notice_custom_line" style="display: inline-block; margin-top: 8px;"><?php esc_html_e('Notice third line (red, custom)', 'wpcopyrights'); ?></label><br>
                                            <input type="text" id="devtools_notice_custom_line" name="devtools_notice_custom_line" class="regular-text"
                                                value="<?php echo esc_attr(isset($options['options']['devtools_notice_custom_line']) ? $options['options']['devtools_notice_custom_line'] : ''); ?>"
                                                placeholder="<?php echo esc_attr__('e.g. Please close developer tools before continuing', 'wpcopyrights'); ?>">
                                            <p class="description" style="max-width: 46rem; color: #b32d2e;"><?php esc_html_e('Leave empty to hide the red third line. The second line switches automatically by dock position: bottom docking suggests closing the panel or using a detached window; side docking explains possible browser sidebar false positives.', 'wpcopyrights'); ?></p>
                                            <br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_print" <?php checked(isset($options['options']['disable_print']) ? $options['options']['disable_print'] : false); ?>>
                                                <?php esc_html_e('Disable print (Ctrl+P)', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_view_source" <?php checked(isset($options['options']['disable_view_source']) ? $options['options']['disable_view_source'] : false); ?>>
                                                <?php esc_html_e('Disable view source (Ctrl+U)', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_select_all" <?php checked(isset($options['options']['disable_select_all']) ? $options['options']['disable_select_all'] : false); ?>>
                                                <?php esc_html_e('Disable select all (Ctrl+A)', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_copy_content" <?php checked(isset($options['options']['disable_copy_content']) ? $options['options']['disable_copy_content'] : false); ?>>
                                                <?php esc_html_e('Disable copy (Ctrl+C)', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="disable_cut_content" <?php checked(isset($options['options']['disable_cut_content']) ? $options['options']['disable_cut_content'] : false); ?>>
                                                <?php esc_html_e('Disable cut (Ctrl+X)', 'wpcopyrights'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span><?php esc_html_e('Permissions', 'wpcopyrights'); ?></span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row"><?php esc_html_e('User Permissions', 'wpcopyrights'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_adminer" <?php checked(isset($options['options']['enable_adminer']) ? $options['options']['enable_adminer'] : false); ?>>
                                                <?php esc_html_e('Administrators are exempt', 'wpcopyrights'); ?>
                                            </label><br>
                                            
                                            <label>
                                                <input type="checkbox" name="enable_loginer" <?php checked(isset($options['options']['enable_loginer']) ? $options['options']['enable_loginer'] : false); ?>>
                                                <?php esc_html_e('Logged-in users are exempt', 'wpcopyrights'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Copyright', 'wpcopyrights'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_endcopyrights" <?php checked(isset($options['options']['enable_endcopyrights']) ? $options['options']['enable_endcopyrights'] : false); ?>>
                                                <?php esc_html_e('Append copyright notice when copying', 'wpcopyrights'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="postbox">
                        <h2 class="hndle"><span><?php esc_html_e('Customization', 'wpcopyrights'); ?></span></h2>
                        <div class="inside">
                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">
                                        <label for="custom_message"><?php esc_html_e('Custom notice', 'wpcopyrights'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="custom_message" name="custom_message" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['custom_message']) ? $options['options']['custom_message'] : ''); ?>" 
                                            placeholder="<?php echo esc_attr__('Enter a custom notice message', 'wpcopyrights'); ?>">
                                        <p class="description"><?php esc_html_e('Leave empty for no notice. When filled, visitors see this message when a blocked action is triggered.', 'wpcopyrights'); ?></p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="watermark_text"><?php esc_html_e('Watermark text', 'wpcopyrights'); ?></label>
                                    </th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enable_watermark" <?php checked(isset($options['options']['enable_watermark']) ? $options['options']['enable_watermark'] : false); ?>>
                                                <?php esc_html_e('Enable guest watermark (logged-out users)', 'wpcopyrights'); ?>
                                            </label>
                                            <p class="description" style="margin: 4px 0 0;"><?php esc_html_e('Guests see the guest watermark text below. Style settings are shared with member watermarks.', 'wpcopyrights'); ?></p>
                                            <br>
                                            <label>
                                                <input type="checkbox" name="enable_watermark_member" <?php checked(isset($options['options']['enable_watermark_member']) ? $options['options']['enable_watermark_member'] : false); ?>>
                                                <?php esc_html_e('Enable logged-in user watermark', 'wpcopyrights'); ?>
                                            </label>
                                            <p id="watermark_hint" class="description" style="margin: 8px 0 0; color: #777;"><?php esc_html_e('Enable guest or member watermark to expand style and content options.', 'wpcopyrights'); ?></p>
                                            <br>
                                            <div id="watermark_options" style="display:none;">
                                                <strong><?php esc_html_e('Guest watermark text', 'wpcopyrights'); ?></strong><br>
                                                <input type="text" id="watermark_text" name="watermark_text" class="regular-text" 
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_text']) ? $options['options']['watermark_text'] : ''); ?>" 
                                                    placeholder="<?php echo esc_attr__('e.g. Copyright © example.com', 'wpcopyrights'); ?>">
                                                <p class="description"><?php esc_html_e('Applies to guests only. If empty and member watermark is off, guests see no watermark.', 'wpcopyrights'); ?></p><br>

                                                <strong><?php esc_html_e('Logged-in user watermark', 'wpcopyrights'); ?></strong><br>
                                                <fieldset style="margin-top: 6px;">
                                                    <label>
                                                        <input type="radio" name="watermark_member_mode" value="nickname" <?php checked(isset($options['options']['watermark_member_mode']) ? $options['options']['watermark_member_mode'] : 'nickname', 'nickname'); ?>>
                                                        <?php esc_html_e('Nickname (shown as @nickname; profile nickname first, else display name)', 'wpcopyrights'); ?>
                                                    </label><br>
                                                    <label>
                                                        <input type="radio" name="watermark_member_mode" value="username" <?php checked(isset($options['options']['watermark_member_mode']) ? $options['options']['watermark_member_mode'] : 'nickname', 'username'); ?>>
                                                        <?php esc_html_e('Username (shown as @username)', 'wpcopyrights'); ?>
                                                    </label><br>
                                                    <label>
                                                        <input type="radio" name="watermark_member_mode" value="custom" <?php checked(isset($options['options']['watermark_member_mode']) ? $options['options']['watermark_member_mode'] : 'nickname', 'custom'); ?>>
                                                        <?php esc_html_e('Custom watermark', 'wpcopyrights'); ?>
                                                    </label>
                                                </fieldset>
                                                <?php
                                                $wm_member_mode = isset($options['options']['watermark_member_mode']) ? $options['options']['watermark_member_mode'] : 'nickname';
                                                $wm_custom_wrap_style = ($wm_member_mode === 'custom') ? 'margin-top: 8px;' : 'margin-top: 8px; display: none;';
                                                ?>
                                                <div id="watermark_member_custom_wrap" style="<?php echo esc_attr($wm_custom_wrap_style); ?>">
                                                    <label for="watermark_member_custom"><?php esc_html_e('Custom member watermark text', 'wpcopyrights'); ?></label><br>
                                                    <input type="text" id="watermark_member_custom" name="watermark_member_custom" class="regular-text" 
                                                        value="<?php echo esc_attr(isset($options['options']['watermark_member_custom']) ? $options['options']['watermark_member_custom'] : ''); ?>" 
                                                        placeholder="<?php echo esc_attr__('e.g. Members only', 'wpcopyrights'); ?>">
                                                    <p class="description"><?php esc_html_e('Used only when "Custom watermark" is selected and the user is logged in.', 'wpcopyrights'); ?></p>
                                                </div>
                                                <br>

                                                <label for="watermark_font_size"><?php esc_html_e('Font size (px)', 'wpcopyrights'); ?></label>
                                                <input type="number" id="watermark_font_size" name="watermark_font_size" class="small-text"
                                                    min="10" max="72"
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_font_size']) ? $options['options']['watermark_font_size'] : 24); ?>">
                                                <br><br>

                                                <?php
                                                $wm_color_saved = isset($options['options']['watermark_color']) ? $options['options']['watermark_color'] : '#000000';
                                                $wm_color_hex   = wp_copy_rights_color_to_hex($wm_color_saved, '#000000');
                                                ?>
                                                <label for="watermark_color_picker"><?php esc_html_e('Font color', 'wpcopyrights'); ?></label>
                                                <input type="color" id="watermark_color_picker" value="<?php echo esc_attr($wm_color_hex); ?>">
                                                <input type="text" id="watermark_color" name="watermark_color" class="regular-text"
                                                    value="<?php echo esc_attr($wm_color_saved); ?>"
                                                    placeholder="<?php echo esc_attr__('e.g. rgb(0,0,0) or #000000', 'wpcopyrights'); ?>"
                                                    style="max-width: 18rem; margin-left: 8px;">
                                                <p class="description" style="margin: 6px 0 0;"><?php esc_html_e('Supports HEX (#RRGGBB) and RGB (rgb(r,g,b) / rgba(r,g,b,a)).', 'wpcopyrights'); ?></p>
                                                <br><br>

                                                <label for="watermark_angle"><?php esc_html_e('Rotation angle (-90 to 90)', 'wpcopyrights'); ?></label>
                                                <input type="number" id="watermark_angle" name="watermark_angle" class="small-text"
                                                    min="-90" max="90"
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_angle']) ? $options['options']['watermark_angle'] : -30); ?>">
                                                <br><br>

                                                <label for="watermark_opacity"><?php esc_html_e('Opacity (0.01 - 1)', 'wpcopyrights'); ?></label>
                                                <input type="number" id="watermark_opacity" name="watermark_opacity" class="small-text"
                                                    min="0.01" max="1" step="0.01"
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_opacity']) ? $options['options']['watermark_opacity'] : 0.10); ?>">
                                                <br><br>

                                                <label for="watermark_gap_x"><?php esc_html_e('Horizontal spacing (px)', 'wpcopyrights'); ?></label>
                                                <input type="number" id="watermark_gap_x" name="watermark_gap_x" class="small-text"
                                                    min="80" max="600"
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_gap_x']) ? $options['options']['watermark_gap_x'] : 220); ?>">
                                                <br><br>

                                                <label for="watermark_gap_y"><?php esc_html_e('Vertical spacing (px)', 'wpcopyrights'); ?></label>
                                                <input type="number" id="watermark_gap_y" name="watermark_gap_y" class="small-text"
                                                    min="60" max="400"
                                                    value="<?php echo esc_attr(isset($options['options']['watermark_gap_y']) ? $options['options']['watermark_gap_y'] : 140); ?>">
                                                
                                                <div id="watermark_preview" style="position: relative; width: 100%; height: 200px; border: 1px solid #ddd; margin-top: 10px; overflow: hidden; background: #fff;">
                                                    <div style="position: absolute; inset: 0; pointer-events: none;"></div>
                                                </div>
                                                <p class="description"><?php esc_html_e('Watermark preview (smaller spacing = denser pattern)', 'wpcopyrights'); ?></p>
                                            </div>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="exclude_pages"><?php esc_html_e('Exclude pages', 'wpcopyrights'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_pages" name="exclude_pages" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['exclude_pages']) ? $options['options']['exclude_pages'] : ''); ?>" 
                                            placeholder="<?php echo esc_attr__('Page IDs, comma-separated', 'wpcopyrights'); ?>">
                                        <p class="description"><?php esc_html_e('Protection is disabled on these pages. Enter page IDs separated by commas, e.g. 1,2,3', 'wpcopyrights'); ?></p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="exclude_posts"><?php esc_html_e('Exclude posts', 'wpcopyrights'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_posts" name="exclude_posts" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['exclude_posts']) ? $options['options']['exclude_posts'] : ''); ?>" 
                                            placeholder="<?php echo esc_attr__('Post IDs, comma-separated', 'wpcopyrights'); ?>">
                                        <p class="description"><?php esc_html_e('Protection is disabled on these posts. Enter post IDs separated by commas, e.g. 1,2,3', 'wpcopyrights'); ?></p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="exclude_categories"><?php esc_html_e('Exclude categories', 'wpcopyrights'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_categories" name="exclude_categories" class="regular-text" 
                                            value="<?php echo esc_attr(isset($options['options']['exclude_categories']) ? $options['options']['exclude_categories'] : ''); ?>" 
                                            placeholder="<?php echo esc_attr__('Category IDs, comma-separated', 'wpcopyrights'); ?>">
                                        <p class="description"><?php esc_html_e('Protection is disabled for these categories. Enter category IDs separated by commas, e.g. 1,2,3', 'wpcopyrights'); ?></p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <?php submit_button(); ?>
                </form>
            </div>

            <div id="postbox-container-1" class="postbox-container">
                <div id="side-sortables" class="meta-box-sortables">
                    <div class="postbox wp-copy-rights-admin-sidebar-box">
                        <h2 class="hndle"><span><?php esc_html_e('Follow Us', 'wpcopyrights'); ?></span></h2>
                        <div class="inside wp-copy-rights-admin-sidebar">
                            <img
                                src="<?php echo esc_url(WP_COPY_RIGHTS_URL . 'assets/images/wechat.png'); ?>"
                                alt="<?php echo esc_attr__('Lezaiyun WeChat QR code', 'wpcopyrights'); ?>"
                                class="wp-copy-rights-admin-sidebar__qrcode"
                                width="160"
                                height="160"
                            />
                            <p class="wp-copy-rights-admin-sidebar__tagline"><?php esc_html_e('Follow Lezaiyun for tutorials and update notices.', 'wpcopyrights'); ?></p>
                            <p class="wp-copy-rights-admin-sidebar__credit">2026 ©
                                <a href="https://www.lezaiyun.com/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Lezaiyun Studio', 'wpcopyrights'); ?></a>
                                <span class="wp-copy-rights-admin-sidebar__sep" aria-hidden="true">·</span>
                                <span><?php esc_html_e('By', 'wpcopyrights'); ?> <a href="https://www.laojiang.me/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Laojiang', 'wpcopyrights'); ?></a></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.wp-copy-rights-admin-sidebar-box {
    position: sticky;
    top: 32px;
}

.wp-copy-rights-admin-sidebar {
    text-align: center;
    padding: 4px 8px 12px;
}

.wp-copy-rights-admin-sidebar__qrcode {
    display: block;
    width: 160px;
    height: 160px;
    max-width: 100%;
    margin: 0 auto 12px;
    padding: 6px;
    border: 1px solid #dcdcde;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}

.wp-copy-rights-admin-sidebar__tagline {
    margin: 0 0 10px;
    color: #1d2327;
    font-size: 13px;
    line-height: 1.6;
}

.wp-copy-rights-admin-sidebar__credit {
    margin: 0;
    color: #646970;
    font-size: 12px;
    line-height: 1.6;
}

.wp-copy-rights-admin-sidebar__credit a {
    color: #2271b1;
    text-decoration: none;
}

.wp-copy-rights-admin-sidebar__credit a:hover,
.wp-copy-rights-admin-sidebar__credit a:focus {
    color: #135e96;
    text-decoration: underline;
}

.wp-copy-rights-admin-sidebar__sep {
    margin: 0 0.35em;
    color: #a7aaad;
}

@media screen and (max-width: 850px) {
    .wp-copy-rights-admin-sidebar-box {
        position: static;
    }
}
</style>

<script>
var wpCopyRightsAdminI18n = <?php echo wp_json_encode(array(
    'watermarkPreviewUsername' => __('@username', 'wpcopyrights'),
    'watermarkPreviewNickname' => __('@nickname', 'wpcopyrights'),
)); ?>;
</script>

<script>
jQuery(document).ready(function($) {
    function toggleWatermarkOptions() {
        var show = $('input[name="enable_watermark"]').is(':checked') || $('input[name="enable_watermark_member"]').is(':checked');
        if (show) {
            $('#watermark_hint').hide();
            $('#watermark_options').stop(true, true).slideDown(150);
        } else {
            $('#watermark_hint').show();
            $('#watermark_options').stop(true, true).slideUp(150);
        }
    }

    function toggleMemberCustomField() {
        if ($('input[name="watermark_member_mode"]:checked').val() === 'custom') {
            $('#watermark_member_custom_wrap').show();
        } else {
            $('#watermark_member_custom_wrap').hide();
        }
    }

    function getPreviewWatermarkText() {
        var guestOn = $('input[name="enable_watermark"]').is(':checked');
        var guestText = ($('#watermark_text').val() || '').trim();
        var memberOn = $('input[name="enable_watermark_member"]').is(':checked');
        var mode = $('input[name="watermark_member_mode"]:checked').val() || 'nickname';
        var custom = ($('#watermark_member_custom').val() || '').trim();

        if (guestOn && guestText) {
            return guestText;
        }
        if (memberOn) {
            if (mode === 'username') {
                return wpCopyRightsAdminI18n.watermarkPreviewUsername;
            }
            if (mode === 'nickname') {
                return wpCopyRightsAdminI18n.watermarkPreviewNickname;
            }
            return custom;
        }
        return '';
    }

    function parseColorToRgb(value) {
        var v = String(value || '').trim();
        if (!v) return null;
        if (v[0] === '#') {
            var clean = v.slice(1);
            if (clean.length === 3) {
                clean = clean.split('').map(function(c) { return c + c; }).join('');
            }
            if (/^[0-9a-fA-F]{6}$/.test(clean)) {
                var bigint = parseInt(clean, 16);
                return { r: (bigint >> 16) & 255, g: (bigint >> 8) & 255, b: bigint & 255 };
            }
            return null;
        }
        var m = v.match(/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|0?\.\d+|1(?:\.0+)?)\s*)?\)\s*$/i);
        if (m) {
            return {
                r: Math.max(0, Math.min(255, parseInt(m[1], 10))),
                g: Math.max(0, Math.min(255, parseInt(m[2], 10))),
                b: Math.max(0, Math.min(255, parseInt(m[3], 10)))
            };
        }
        return null;
    }

    function rgbToHex(rgb) {
        if (!rgb) return '#000000';
        var to2 = function(n) { return ('0' + n.toString(16)).slice(-2); };
        return '#' + to2(rgb.r) + to2(rgb.g) + to2(rgb.b);
    }

    // 水印预览功能
    function updateWatermarkPreview() {
        var watermarkText = getPreviewWatermarkText();
        var showPanel = $('input[name="enable_watermark"]').is(':checked') || $('input[name="enable_watermark_member"]').is(':checked');
        var isEnabled = showPanel && watermarkText.length > 0;
        var fontSize = parseInt($('#watermark_font_size').val(), 10) || 24;
        var color = ($('#watermark_color').val() || '').trim() || '#000000';
        var angle = parseInt($('#watermark_angle').val(), 10) || -30;
        var opacity = parseFloat($('#watermark_opacity').val());
        if (isNaN(opacity)) {
            opacity = 0.1;
        }
        opacity = Math.min(1, Math.max(0.01, opacity));
        var gapX = parseInt($('#watermark_gap_x').val(), 10) || 220;
        var gapY = parseInt($('#watermark_gap_y').val(), 10) || 140;
        var previewLayer = $('#watermark_preview div');

        function colorToRgba(colorValue, alpha) {
            var rgb = parseColorToRgb(colorValue) || { r: 0, g: 0, b: 0 };
            return 'rgba(' + rgb.r + ',' + rgb.g + ',' + rgb.b + ',' + alpha + ')';
        }

        function measureTextWidth(text, fontSize) {
            var canvas = updateWatermarkPreview._canvas || document.createElement('canvas');
            updateWatermarkPreview._canvas = canvas;
            var ctx = canvas.getContext('2d');
            ctx.font = fontSize + 'px sans-serif';
            return Math.ceil(ctx.measureText(text || 'W').width);
        }

        function calculateTileSize(text, fontSize, angle, gapX, gapY) {
            var textWidth = measureTextWidth(text, fontSize);
            var textHeight = Math.ceil(fontSize * 1.25);
            var radians = Math.abs(angle) * Math.PI / 180;
            var rotatedWidth = Math.ceil(Math.abs(textWidth * Math.cos(radians)) + Math.abs(textHeight * Math.sin(radians)));
            var rotatedHeight = Math.ceil(Math.abs(textWidth * Math.sin(radians)) + Math.abs(textHeight * Math.cos(radians)));
            var safePadding = Math.ceil(fontSize * 0.8);

            return {
                width: Math.max(gapX, rotatedWidth + safePadding),
                height: Math.max(gapY, rotatedHeight + safePadding)
            };
        }
        
        if (isEnabled && watermarkText) {
            var tileSize = calculateTileSize(watermarkText, fontSize, angle, gapX, gapY);
            var textWidth = measureTextWidth(watermarkText, fontSize);
            var centerX = Math.max(10, Math.floor((tileSize.width - textWidth) / 2));
            var centerY = Math.floor(tileSize.height / 2);
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + tileSize.width + '" height="' + tileSize.height + '">' +
                '<text x="' + centerX + '" y="' + centerY + '" dominant-baseline="middle" fill="' + colorToRgba(color, opacity) + '"' +
                ' font-size="' + fontSize + '" transform="rotate(' + angle + ' ' + centerX + ' ' + centerY + ')">' +
                watermarkText.replace(/[<>&"']/g, '') + '</text></svg>';
            var encoded = 'url("data:image/svg+xml;utf8,' + encodeURIComponent(svg) + '")';
            previewLayer.css({
                backgroundImage: encoded,
                backgroundRepeat: 'repeat',
                backgroundSize: tileSize.width + 'px ' + tileSize.height + 'px'
            }).parent().show();
        } else {
            previewLayer.css({
                backgroundImage: 'none'
            }).parent().hide();
        }
    }

    function syncColorPickerFromRgbInput() {
        var val = ($('#watermark_color').val() || '').trim();
        var rgb = parseColorToRgb(val);
        if (rgb) {
            $('#watermark_color_picker').val(rgbToHex(rgb));
        }
    }

    function syncRgbInputFromPicker() {
        var hex = ($('#watermark_color_picker').val() || '').trim();
        var rgb = parseColorToRgb(hex);
        if (rgb) {
            $('#watermark_color').val('rgb(' + rgb.r + ',' + rgb.g + ',' + rgb.b + ')');
        }
    }

    $('#watermark_color_picker').on('input change', function() {
        syncRgbInputFromPicker();
        updateWatermarkPreview();
    });

    $('#watermark_text, #watermark_font_size, #watermark_color, #watermark_angle, #watermark_opacity, #watermark_gap_x, #watermark_gap_y, #watermark_member_custom').on('input change', function() {
        syncColorPickerFromRgbInput();
        updateWatermarkPreview();
    });
    $('input[name="enable_watermark"], input[name="enable_watermark_member"]').on('change', function() {
        toggleWatermarkOptions();
        updateWatermarkPreview();
    });
    $('input[name="watermark_member_mode"]').on('change', function() {
        toggleMemberCustomField();
        updateWatermarkPreview();
    });
    
    // 初始化预览
    syncColorPickerFromRgbInput();
    toggleWatermarkOptions();
    toggleMemberCustomField();
    updateWatermarkPreview();
});
</script> 