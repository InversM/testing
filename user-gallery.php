<?php
/**
 * Plugin Name: User Gallery Pro
 * Plugin URI: https://tupagina.com
 * Description: Sistema completo con 3 estilos de insignias 3D personalizables desde admin
 * Version: 3.1.4
 * Author: Tu Nombre
 * Author URI: https://tupagina.com
 * License: GPL v2 or later
 * Text Domain: user-gallery
 */

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes del plugin
define('UG_VERSION', '3.1.4');
define('UG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('UG_PLUGIN_URL', plugin_dir_url(__FILE__));

// Incluir archivos necesarios
require_once UG_PLUGIN_DIR . 'includes/class-database.php';
require_once UG_PLUGIN_DIR . 'includes/class-user-management.php';
require_once UG_PLUGIN_DIR . 'includes/class-post-upload.php';
require_once UG_PLUGIN_DIR . 'includes/class-user-profile.php';
require_once UG_PLUGIN_DIR . 'includes/class-admin-moderation.php';
require_once UG_PLUGIN_DIR . 'includes/class-email-verification.php';
require_once UG_PLUGIN_DIR . 'includes/class-creator-verification.php';
require_once UG_PLUGIN_DIR . 'includes/class-user-dashboard.php';
require_once UG_PLUGIN_DIR . 'includes/class-user-menu.php';
require_once UG_PLUGIN_DIR . 'includes/class-badge-settings.php';
require_once UG_PLUGIN_DIR . 'includes/shortcodes.php';
require_once UG_PLUGIN_DIR . 'includes/upgrade-database.php';

// Inicializar clases que lo requieren
UG_User_Profile::init();
UG_Admin_Moderation::init();
UG_Email_Verification::init();
UG_User_Dashboard::init();
UG_User_Menu::init();
UG_Badge_Settings::init(); // ← ESTA ES LA IMPORTANTE
UG_Creator_Verification::init();

// Activación del plugin
register_activation_hook(__FILE__, 'ug_activate_plugin');
function ug_activate_plugin() {
    UG_Database::create_tables();
    UG_Database_Upgrade::run_upgrades(); // Actualizar estructura de BD
    ug_create_pages();
    flush_rewrite_rules();
}

// Desactivación del plugin
register_deactivation_hook(__FILE__, 'ug_deactivate_plugin');
function ug_deactivate_plugin() {
    flush_rewrite_rules();
}

// Crear páginas del plugin
function ug_create_pages() {
    // Página de registro
    if (!get_page_by_path('registro-usuario')) {
        wp_insert_post(array(
            'post_title' => 'Registro de Usuario',
            'post_content' => '[ug_register_form]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'registro-usuario'
        ));
    }
    
    // Página de login
    if (!get_page_by_path('iniciar-sesion')) {
        wp_insert_post(array(
            'post_title' => 'Iniciar Sesión',
            'post_content' => '[ug_login_form]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'iniciar-sesion'
        ));
    }
    
    // Página de crear publicación
    if (!get_page_by_path('crear-publicacion')) {
        wp_insert_post(array(
            'post_title' => 'Crear Publicación',
            'post_content' => '[ug_create_post_form]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'crear-publicacion'
        ));
    }
    
    // Página de editar perfil
    if (!get_page_by_path('editar-perfil')) {
        wp_insert_post(array(
            'post_title' => 'Editar Perfil',
            'post_content' => '[ug_edit_profile_form]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'editar-perfil'
        ));
    }
    
    // Página de mis publicaciones
    if (!get_page_by_path('mis-publicaciones')) {
        wp_insert_post(array(
            'post_title' => 'Mis Publicaciones',
            'post_content' => '[ug_my_publications]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'mis-publicaciones'
        ));
    }
    
    // Página del dashboard (NUEVA)
    if (!get_page_by_path('mi-dashboard')) {
        wp_insert_post(array(
            'post_title' => 'Mi Dashboard',
            'post_content' => '[ug_user_dashboard]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'mi-dashboard'
        ));
    }
    
    // Página de verificación de email
    if (!get_page_by_path('verificar-email')) {
        wp_insert_post(array(
            'post_title' => 'Verificar Email',
            'post_content' => '[ug_verify_email]',
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_name' => 'verificar-email'
        ));
    }
}

// Inicializar el plugin
add_action('init', 'ug_init');
function ug_init() {
    // Ya no necesitamos reglas personalizadas
    // El plugin usa la estructura /author/ nativa de WordPress
}

// Ocultar admin bar para subscribers
add_action('after_setup_theme', 'ug_hide_admin_bar');
function ug_hide_admin_bar() {
    if (current_user_can('subscriber')) {
        show_admin_bar(false);
    }
}

// Redirigir subscribers del wp-admin a su perfil personalizado
add_action('admin_init', 'ug_redirect_subscribers');
function ug_redirect_subscribers() {
    if (current_user_can('subscriber') && !wp_doing_ajax()) {
        wp_redirect(home_url('/editar-perfil/'));
        exit;
    }
}

// Encolar estilos y scripts
add_action('wp_enqueue_scripts', 'ug_enqueue_scripts');
function ug_enqueue_scripts() {
    wp_enqueue_style('ug-styles', UG_PLUGIN_URL . 'assets/css/styles.css', array(), UG_VERSION);
    wp_enqueue_script('ug-scripts', UG_PLUGIN_URL . 'assets/js/scripts.js', array('jquery'), UG_VERSION, true);
    wp_enqueue_script('ug-verification', UG_PLUGIN_URL . 'assets/js/verification-scripts.js', array('jquery'), UG_VERSION, true);
    
    wp_localize_script('ug-scripts', 'ugAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ug_nonce')
    ));
}

// Agregar menú de administración
add_action('admin_menu', 'ug_add_admin_menu');
function ug_add_admin_menu() {
    add_menu_page(
        'User Gallery',
        'User Gallery',
        'manage_options',
        'user-gallery',
        'ug_admin_posts_page',
        'dashicons-images-alt2',
        26
    );
    
    add_submenu_page(
        'user-gallery',
        'Publicaciones',
        'Publicaciones',
        'manage_options',
        'user-gallery',
        'ug_admin_posts_page'
    );
    
    add_submenu_page(
        'user-gallery',
        'Verificaciones de Creadores',
        '🌟 Verificaciones',
        'manage_options',
        'user-gallery-verifications',
        'ug_admin_verifications_page'
    );
    
    add_submenu_page(
        'user-gallery',
        'Publicaciones Pendientes',
        'Publicaciones',
        'manage_options',
        'user-gallery',
        'ug_admin_posts_page'
    );
    
    add_submenu_page(
        'user-gallery',
        'Fotos de Perfil Pendientes',
        'Fotos de Perfil',
        'manage_options',
        'user-gallery-avatars',
        'ug_admin_avatars_page'
    );
}

function ug_admin_posts_page() {
    UG_Admin_Moderation::render_posts_page();
}

function ug_admin_avatars_page() {
    UG_Admin_Moderation::render_avatars_page();
}

function ug_admin_verifications_page() {
    UG_Creator_Verification::render_admin_page();
}

// Encolar estilos de admin
add_action('admin_enqueue_scripts', 'ug_admin_enqueue_scripts');
function ug_admin_enqueue_scripts($hook) {
    if (strpos($hook, 'user-gallery') !== false) {
        wp_enqueue_media();
        wp_enqueue_style('ug-admin-styles', UG_PLUGIN_URL . 'assets/css/admin-styles.css', array(), UG_VERSION);
        wp_enqueue_script('ug-admin-scripts', UG_PLUGIN_URL . 'assets/js/admin-scripts.js', array('jquery'), UG_VERSION, true);
        
        wp_localize_script('ug-admin-scripts', 'ugAdminAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ug_admin_nonce')
        ));
    }
}
