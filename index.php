<?php
/**
Plugin Name: WPCopyRights网站防复制插件
Plugin URI: https://www.lezaiyun.com/811.html
Description: 功能强大的WordPress网站防复制插件，支持多种防护方式。公众号：老蒋朋友圈
Version: 6.3
Author: 老蒋和他的小伙伴
Author URI: https://www.lezaiyun.com
*/

if (!defined('ABSPATH')) {
    exit;
}

class WPCopyRights {
    private static $instance = null;
    private $options;
    private $version = '6.2';
    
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
        // 初始化钩子
        register_activation_hook(__FILE__, array($this, 'activate'));
        add_action('wp_enqueue_scripts', array($this, 'enqueueAssets'));
        add_action('admin_menu', array($this, 'addSettingPage'));
        add_filter('plugin_action_links', array($this, 'addPluginLinks'), 10, 2);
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
                'disable_print'        => false,
                'disable_view_source'  => false,
                'disable_save_page'    => false,
                'disable_select_all'   => false,
                'disable_copy_content' => false,
                'disable_cut_content'  => false,
                'enable_adminer'       => false,
                'enable_loginer'       => false,
                'enable_endcopyrights' => false,
                'enable_watermark'     => false,
                'custom_message'       => '内容受保护，无法复制',
                'watermark_text'       => '',
                'exclude_pages'        => '',
                'exclude_posts'        => '',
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
            wp_localize_script('wp-copy-rights-script', 'wpCopyRightsSettings', array(
                'options' => array_merge(
                    array('switch' => isset($options['switch']) ? $options['switch'] : false),
                    isset($options['options']) ? $options['options'] : array(),
                    array(
                        'watermark_enabled' => !empty(isset($options['options']['watermark_text']) ? $options['options']['watermark_text'] : '') && !empty(isset($options['options']['enable_watermark']) ? $options['options']['enable_watermark'] : false)
                    )
                ),
                'messages' => array(
                    'copyWarning' => esc_html(isset($options['options']['custom_message']) ? $options['options']['custom_message'] : '内容受保护，无法复制'),
                ),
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
        
        // 检查管理员例外
        if (isset($options['options']['enable_adminer']) && $options['options']['enable_adminer'] && current_user_can('administrator')) {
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
            $excluded_pages = array_map('trim', explode(',', $options['options']['exclude_pages']));
            if (is_page() && in_array(get_the_ID(), $excluded_pages)) {
                return true;
            }
        }
        
        // 检查排除的文章
        if (isset($options['options']['exclude_posts']) && !empty($options['options']['exclude_posts'])) {
            $excluded_posts = array_map('trim', explode(',', $options['options']['exclude_posts']));
            if (is_single() && in_array(get_the_ID(), $excluded_posts)) {
                return true;
            }
        }
        
        return false;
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
        }
        return $this->options;
    }
    
    public function addSettingPage() {
        add_submenu_page(
            'tools.php',
            'WPCopyRights设置',
            'WPCopyRights设置',
            'manage_options',
            'wp-copy-rights',
            array($this, 'renderSettingPage')
        );
    }
    
    public function renderSettingPage() {
        if (!current_user_can('manage_options')) {
            wp_die(__('您没有足够的权限访问此页面。'));
        }
        
        require_once WP_COPY_RIGHTS_PATH . 'templates/admin-settings.php';
    }
    
    public function addPluginLinks($links, $file) {
        if (plugin_basename(__FILE__) === $file) {
            $settings_link = '<a href="' . admin_url('tools.php?page=wp-copy-rights') . '">设置</a>';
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