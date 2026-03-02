<?php
/**
 * Menú de Usuario Dinámico - VERSIÓN SIMPLE
 * Botón Login (azul) o Logout (rojo) según estado de sesión
 */

class UG_User_Menu {
    
    public static function init() {
        // Filtrar items del menú
        add_filter('wp_nav_menu_objects', array(__CLASS__, 'replace_menu_placeholders'), 10, 2);
        
        // Agregar estilos
        add_action('wp_head', array(__CLASS__, 'add_menu_styles'));
        
        // Agregar instrucciones en el admin
        add_action('admin_notices', array(__CLASS__, 'admin_menu_instructions'));
    }
    
    /**
     * Reemplazar placeholders en el menú
     */
    public static function replace_menu_placeholders($items, $args) {
        
        if (!is_array($items) || empty($items)) {
            return $items;
        }
        
        foreach ($items as $key => $item) {
            // Buscar items con URL especial
            if (
                strpos($item->url, '#ug-login') !== false || 
                strpos($item->url, '#user-menu') !== false ||
                strpos($item->title, '[ug_user_menu]') !== false
            ) {
                
                if (is_user_logged_in()) {
                    // ========== USUARIO CON SESIÓN - BOTÓN ROJO CERRAR SESIÓN ==========
                    $item->classes[] = 'ug-logout-menu-item';
                    $item->url = wp_logout_url(home_url());
                    $item->title = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:middle;margin-right:6px;">
                                    <path d="M8 0a8 8 0 100 16A8 8 0 008 0zM4.5 7.5a.5.5 0 000 1h5.793l-2.147 2.146a.5.5 0 00.708.708l3-3a.5.5 0 000-.708l-3-3a.5.5 0 00-.708.708L10.293 7.5H4.5z"/>
                                </svg>Cerrar Sesión';
                    
                } else {
                    // ========== USUARIO SIN SESIÓN - BOTÓN AZUL INICIAR SESIÓN ==========
                    $item->classes[] = 'ug-login-menu-item';
                    $item->url = home_url('/iniciar-sesion/');
                    $item->title = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:middle;margin-right:6px;">
                                    <path d="M8 8a3 3 0 100-6 3 3 0 000 6zM2 14s-1 0-1-1 1-4 7-4 7 3 7 4-1 1-1 1H2z"/>
                                </svg>Iniciar Sesión';
                }
            }
        }
        
        return $items;
    }
    
    /**
     * Mostrar instrucciones en el admin
     */
    public static function admin_menu_instructions() {
        $screen = get_current_screen();
        
        if ($screen && $screen->id === 'nav-menus') {
            ?>
            <div class="notice notice-info is-dismissible">
                <h3>🎯 Cómo agregar el botón Login/Logout al menú:</h3>
                <ol style="margin-left: 20px;">
                    <li><strong>Ve a "Enlaces personalizados"</strong></li>
                    <li><strong>URL:</strong> <code>#user-menu</code></li>
                    <li><strong>Texto:</strong> <code>[ug_user_menu]</code></li>
                    <li><strong>Añadir al menú</strong> → Ordenar → Guardar</li>
                </ol>
                <p><strong>✨ Se mostrará como:</strong></p>
                <ul style="margin-left: 20px;">
                    <li>🔵 <strong>"Iniciar Sesión"</strong> (azul) → Si no hay sesión</li>
                    <li>🔴 <strong>"Cerrar Sesión"</strong> (rojo) → Si hay sesión activa</li>
                </ul>
            </div>
            <?php
        }
    }
    
    /**
     * Estilos minimalistas del menú
     */
    public static function add_menu_styles() {
        ?>
        <style>
        /* ===== BOTONES DE LOGIN/LOGOUT MINIMALISTAS ===== */
        
        /* Botón Iniciar Sesión (AZUL) */
        .ug-login-menu-item a {
            display: inline-flex !important;
            align-items: center;
            padding: 8px 18px !important;
            background: transparent !important;
            border: 2px solid #3b82f6 !important;
            color: #3b82f6 !important;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .ug-login-menu-item a:hover {
            background: #3b82f6 !important;
            color: white !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        /* Botón Cerrar Sesión (ROJO) */
        .ug-logout-menu-item a {
            display: inline-flex !important;
            align-items: center;
            padding: 8px 18px !important;
            background: transparent !important;
            border: 2px solid #ef4444 !important;
            color: #ef4444 !important;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .ug-logout-menu-item a:hover {
            background: #ef4444 !important;
            color: white !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }
        
        /* Iconos más pequeños */
        .ug-login-menu-item a svg,
        .ug-logout-menu-item a svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        
        /* Responsive Mobile */
        @media (max-width: 768px) {
            .ug-login-menu-item a,
            .ug-logout-menu-item a {
                padding: 6px 14px !important;
                font-size: 13px;
            }
        }
        
        /* Versión súper compacta (solo icono) */
        @media (max-width: 480px) {
            .ug-login-menu-item a,
            .ug-logout-menu-item a {
                padding: 8px !important;
                min-width: 38px;
                justify-content: center;
            }
            
            /* Ocultar texto, solo mostrar icono */
            .ug-login-menu-item a svg + *,
            .ug-logout-menu-item a svg + * {
                display: none;
            }
            
            .ug-login-menu-item a svg,
            .ug-logout-menu-item a svg {
                margin: 0 !important;
                width: 18px;
                height: 18px;
            }
        }
        
        /* Asegurar que se vea en todos los temas */
        nav .ug-login-menu-item a,
        nav .ug-logout-menu-item a,
        .navigation .ug-login-menu-item a,
        .navigation .ug-logout-menu-item a {
            text-decoration: none !important;
        }
        </style>
        <?php
    }
}

UG_User_Menu::init();
