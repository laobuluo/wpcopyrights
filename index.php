<?php
/**
Plugin Name: WPCopyRights Anti-Copy Protection
Plugin URI: https://www.laojiang.me/5931.html
Description: Powerful WordPress anti-copy plugin with multiple protection methods.
Version: 6.10
Author: LaoJiang
Author URI: https://www.laojiang.me
Text Domain: wpcopyrights
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

class WPCopyRights {
    private static $instance = null;
    private $options;
    private $version = '6.10';
    
    public static function getInstance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->defineConstants();
        $this->initHooks();
    }
    
    private function defineConstants() {
        define('WP_COPY_RIGHTS_VERSION', $this->version);
        define('WP_COPY_RIGHTS_PATH', plugin_dir_path(__FILE__));
        define('WP_COPY_RIGHTS_URL', plugin_dir_url(__FILE__));
        define('WP_COPY_RIGHTS_BASE_FOLDER', plugin_basename(dirname(__FILE__)));
    }
    
    private function initHooks() {
        add_action('plugins_loaded', array($this, 'loadTextdomain'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        add_action('wp_enqueue_scripts', array($this, 'enqueueAssets'));
        add_filter('body_class', array($this, 'filterBodyClass'));
        add_action('admin_menu', array($this, 'addSettingPage'));
        add_filter('plugin_action_links', array($this, 'addPluginLinks'), 10, 2);
    }

    public function loadTextdomain() {
        load_plugin_textdomain(
            'wpcopyrights',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }

    /**
     * Frontend strings passed to protect.js via wp_localize_script.
     *
     * @return array<string, string>
     */
    private function getFrontendMessages(array $opts) {
        return array(
            'copyWarning'                    => esc_html(isset($opts['custom_message']) ? $opts['custom_message'] : ''),
            'devtoolsOpenNotice'             => esc_html__('Developer tools may be open. Please close them to continue browsing. This site\'s content is protected.', 'wpcopyrights'),
            'devtoolsOpenNoticeHint'         => esc_html__('This site cannot close developer tools for you. Please close them manually to continue.', 'wpcopyrights'),
            'devtoolsOpenNoticeHintBottom'   => esc_html__('Detection: the visible page height shrank significantly, which may indicate developer tools docked at the bottom. Close the panel or switch to a detached window, then continue browsing.', 'wpcopyrights'),
            'devtoolsOpenNoticeHintSide'     => esc_html__('Detection: the visible page width shrank significantly, which may indicate developer tools docked on the side. If you only opened a browser sidebar, vertical tabs, or bookmarks—not developer tools—close the sidebar and click "Got it".', 'wpcopyrights'),
            'devtoolsOpenNoticeCustomLine'   => esc_html(isset($opts['devtools_notice_custom_line']) ? $opts['devtools_notice_custom_line'] : ''),
            'modalTitle'                     => esc_html__('Notice', 'wpcopyrights'),
            'modalDismiss'                   => esc_html__('Got it', 'wpcopyrights'),
            'rightClickDisabled'             => esc_html__('Right-click is disabled.', 'wpcopyrights'),
            'selectTextDisabled'             => esc_html__('Text selection is disabled.', 'wpcopyrights'),
            'dragImageDisabled'              => esc_html__('Image dragging is disabled.', 'wpcopyrights'),
            'actionDisabled'                 => esc_html__('This action has been disabled.', 'wpcopyrights'),
            'copyDisabled'                   => esc_html__('Copying is disabled.', 'wpcopyrights'),
            'copyLimitExceeded'              => esc_html__('Maximum copy attempts exceeded.', 'wpcopyrights'),
            'copyWithCopyright'              => esc_html__('Content copied with copyright notice.', 'wpcopyrights'),
            'copyrightSourceLabel'           => esc_html__('Source:', 'wpcopyrights'),
            'copyrightLinkLabel'             => esc_html__('Original URL:', 'wpcopyrights'),
            'copyrightNotice'                => esc_html__('Copyright notice: This is an original article. Please credit the source when republishing.', 'wpcopyrights'),
        );
    }

    /**
     * 仅在勾选「禁用打印」时为 body 增加类名，供 protect.css 中打印样式限定作用范围。
     */
    public function filterBodyClass(array $classes) {
        if (!$this->shouldProtectContent()) {
            return $classes;
        }
        $opts = $this->getOptions();
        $o    = isset($opts['options']) && is_array($opts['options']) ? $opts['options'] : array();
        if (!empty($o['disable_print'])) {
            $classes[] = 'wp-copy-rights-disable-print';
        }
        return $classes;
    }
    
    public function activate() {
        $default_options = array(
            'version' => WP_COPY_RIGHTS_VERSION,
            'switch'  => false,
            'options' => array(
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
                'enable_watermark_member'   => false,
                'watermark_member_mode'     => 'nickname',
                'watermark_member_custom'   => '',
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
            ),
        );
        
        if (!get_option('wp_copy_rights_options')) {
            add_option('wp_copy_rights_options', $default_options);
        }
    }
    
    public function enqueueAssets() {
        if ($this->shouldProtectContent()) {
            wp_enqueue_style(
                'wp-copy-rights-style',
                WP_COPY_RIGHTS_URL . 'assets/css/protect.css',
                array(),
                WP_COPY_RIGHTS_VERSION
            );
            
            wp_enqueue_script(
                'wp-copy-rights-script',
                WP_COPY_RIGHTS_URL . 'assets/js/protect.js',
                array('jquery'),
                WP_COPY_RIGHTS_VERSION,
                true
            );
            
            $options = $this->getOptions();
            $opts    = isset($options['options']) && is_array($options['options']) ? $options['options'] : array();
            $resolved_watermark = $this->resolve_watermark_display_text($opts);
            wp_localize_script('wp-copy-rights-script', 'wpCopyRightsSettings', array(
                'options' => array_merge(
                    array('switch' => isset($options['switch']) ? $options['switch'] : false),
                    $opts,
                    array(
                        'watermark_display_text' => $resolved_watermark,
                        'watermark_enabled'      => $resolved_watermark !== '',
                    )
                ),
                'messages' => $this->getFrontendMessages($opts),
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wp_copy_rights_nonce')
            ));
        }
    }
    
    private function shouldProtectContent() {
        $options = $this->getOptions();
        
        if (!isset($options['switch']) || !$options['switch']) {
            return false;
        }
        
        // 检查管理员例外（须按「能力」判断；administrator 为角色名，不能用于 current_user_can）
        if (isset($options['options']['enable_adminer']) && $options['options']['enable_adminer'] && current_user_can('manage_options')) {
            return false;
        }
        
        // 检查登录用户例外
        if (isset($options['options']['enable_loginer']) && $options['options']['enable_loginer'] && is_user_logged_in()) {
            return false;
        }
        
        // 检查特定页面例外
        if ($this->isExcludedPage()) {
            return false;
        }
        
        return true;
    }
    
    private function isExcludedPage() {
        $options = $this->getOptions();
        
        // 检查排除的页面
        if (isset($options['options']['exclude_pages']) && !empty($options['options']['exclude_pages'])) {
            $excluded_pages = array_filter(array_map('intval', array_map('trim', explode(',', $options['options']['exclude_pages']))));
            if (is_page() && in_array((int) get_the_ID(), $excluded_pages, true)) {
                return true;
            }
        }
        
        // 检查排除的文章
        if (isset($options['options']['exclude_posts']) && !empty($options['options']['exclude_posts'])) {
            $excluded_posts = array_filter(array_map('intval', array_map('trim', explode(',', $options['options']['exclude_posts']))));
            if (is_single() && in_array((int) get_the_ID(), $excluded_posts, true)) {
                return true;
            }
        }

        // 检查排除的分类
        if (isset($options['options']['exclude_categories']) && !empty($options['options']['exclude_categories'])) {
            $excluded_categories = array_filter(array_map('intval', array_map('trim', explode(',', $options['options']['exclude_categories']))));

            // 分类归档页排除
            if (is_category()) {
                $current_category_id = (int) get_queried_object_id();
                if (in_array($current_category_id, $excluded_categories, true)) {
                    return true;
                }
            }

            // 文章属于指定分类时排除
            if (is_single() && has_category($excluded_categories)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * 根据当前访问者（游客 / 已登录）解析应显示的水印文案。
     *
     * @param array $opts 已合并默认值的 options['options']。
     * @return string 非空则显示水印。
     */
    private function resolve_watermark_display_text(array $opts) {
        if (!is_user_logged_in()) {
            if (empty($opts['enable_watermark'])) {
                return '';
            }
            $text = isset($opts['watermark_text']) ? trim((string) $opts['watermark_text']) : '';
            return $text;
        }

        if (empty($opts['enable_watermark_member'])) {
            return '';
        }

        $mode = isset($opts['watermark_member_mode']) ? $opts['watermark_member_mode'] : 'nickname';
        if (!in_array($mode, array('nickname', 'username', 'custom'), true)) {
            $mode = 'nickname';
        }

        $user = wp_get_current_user();
        if (!$user || !$user->exists()) {
            return '';
        }

        if ($mode === 'username') {
            return '@' . $user->user_login;
        }

        if ($mode === 'nickname') {
            $nick = get_user_meta($user->ID, 'nickname', true);
            if ($nick === '' || $nick === null) {
                $nick = $user->display_name;
            }
            if ($nick === '' || $nick === null) {
                $nick = $user->user_login;
            }
            return '@' . $nick;
        }

        return isset($opts['watermark_member_custom']) ? trim((string) $opts['watermark_member_custom']) : '';
    }
    
    public function getOptions() {
        if (null === $this->options) {
            $this->options = get_option('wp_copy_rights_options');
            
            // 确保options数组结构完整，兼容PHP 8+
            if (!is_array($this->options)) {
                $this->options = array();
            }
            if (!isset($this->options['options']) || !is_array($this->options['options'])) {
                $this->options['options'] = array();
            }

            $default_options = array(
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
                'enable_watermark_member'   => false,
                'watermark_member_mode'     => 'nickname',
                'watermark_member_custom'   => '',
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
            );
            $this->options['options'] = wp_parse_args($this->options['options'], $default_options);
            if (!isset($this->options['switch'])) {
                $this->options['switch'] = false;
            }
        }
        return $this->options;
    }
    
    public function addSettingPage() {
        add_submenu_page(
            'tools.php',
            __('WPCopyRights Settings', 'wpcopyrights'),
            __('WPCopyRights Settings', 'wpcopyrights'),
            'manage_options',
            'wp-copy-rights',
            array($this, 'renderSettingPage')
        );
    }
    
    public function renderSettingPage() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wpcopyrights'));
        }
        
        require_once WP_COPY_RIGHTS_PATH . 'templates/admin-settings.php';
    }
    
    public function addPluginLinks($links, $file) {
        if (plugin_basename(__FILE__) === $file) {
            $settings_link = '<a href="' . admin_url('tools.php?page=wp-copy-rights') . '">' . esc_html__('Settings', 'wpcopyrights') . '</a>';
            array_unshift($links, $settings_link);
        }
        return $links;
    }
}

// 初始化插件
function wp_copy_rights_init() {
    return WPCopyRights::getInstance();
}

wp_copy_rights_init();