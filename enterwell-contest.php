<?php
/**
 * Plugin Name: Enterwell Contest
 * Description: Contest application form with drag & drop upload, duplicate checks, admin panel with CSV export, and confirmation emails.
 * Author: Aleksandar Đukić
 * Version: 1.2.0
 * Text Domain: enterwell-contest
 */

if (!defined('ABSPATH')) { exit; }

define('EWC_PATH', plugin_dir_path(__FILE__));
define('EWC_URL', plugin_dir_url(__FILE__));
global $wpdb;
define('EWC_TABLE', $wpdb->prefix . 'ewc_entries');

require_once EWC_PATH.'includes/class-ewc-installer.php';
require_once EWC_PATH.'includes/class-ewc-validator.php';
require_once EWC_PATH.'includes/class-ewc-handler.php';
require_once EWC_PATH.'includes/class-ewc-admin.php';

register_activation_hook(__FILE__, ['EWC_Installer', 'activate']);
register_uninstall_hook(__FILE__, 'ewc_uninstall_hook');
function ewc_uninstall_hook(){ include EWC_PATH.'uninstall.php'; }

// Shortcode
add_shortcode('ewc_form', function(){
    wp_enqueue_style('ewc-form', EWC_URL.'public/css/ewc-form.css', [], '1.1.0');

    // Google Fonts: Catamaran + Raleway (Figma)
    wp_enqueue_style(
        'ewc-font-catamaran',
        'https://fonts.googleapis.com/css2?family=Catamaran:wght@300;400;500;600;700&display=swap',
        [],
        null
    );
    wp_enqueue_style(
        'ewc-font-raleway',
        'https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;700&display=swap',
        [],
        null
    );

    wp_enqueue_script('ewc-form', EWC_URL.'public/js/ewc-form.js', [], '1.1.0', true);

    
    $site_key = get_option('ewc_recaptcha_site', '');
    if ($site_key) {
        wp_enqueue_script('google-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . $site_key, [], null, true);
    }
    wp_localize_script('ewc-form', 'EWC', [
        'ajax' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ewc_submit'),
        'maxSize' => 5 * 1024 * 1024,
        'allowed' => ['image/jpeg','image/png','image/webp','image/heic','image/heif','application/pdf'],
        'siteKey' => $site_key,
        'baseUrl'  => EWC_URL,
    ]);

    ob_start();
    include EWC_PATH.'templates/form.php';
    return ob_get_clean();
});


// AJAX handlers
add_action('wp_ajax_nopriv_ewc_submit', ['EWC_Handler','submit']);
add_action('wp_ajax_ewc_submit', ['EWC_Handler','submit']);

// Admin
add_action('admin_menu', ['EWC_Admin','menu']);
add_action('admin_init', ['EWC_Admin', 'maybe_export_csv']);
