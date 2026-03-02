<?php
/**
 * Configuración de Insignias Verificadas
 * Panel de admin para personalizar el estilo de las insignias
 */

class UG_Badge_Settings {
    
    public static function init() {
        // Agregar página de configuración
        add_action('admin_menu', array(__CLASS__, 'add_settings_page'));
        
        // Registrar configuraciones
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        
        // Agregar estilos dinámicos en el frontend
        add_action('wp_head', array(__CLASS__, 'render_dynamic_styles'), 20);
    }
    
    /**
     * Agregar página de configuración al menú
     */
    public static function add_settings_page() {
        add_submenu_page(
            'user-gallery',  // ← Parent correcto
            'Configuración de Insignias',
            '💎 Insignias',
            'manage_options',
            'ug-badge-settings',
            array(__CLASS__, 'render_settings_page')
        );
    }
    
    /**
     * Registrar configuraciones
     */
    public static function register_settings() {
        register_setting('ug_badge_settings', 'ug_badge_style', array(
            'type' => 'string',
            'default' => 'blue'
        ));
        
        register_setting('ug_badge_settings', 'ug_badge_show_avatar_glow', array(
            'type' => 'boolean',
            'default' => true
        ));
        
        register_setting('ug_badge_settings', 'ug_badge_show_in_name', array(
            'type' => 'boolean',
            'default' => true
        ));
    }
    
    /**
     * Obtener el estilo actual
     */
    public static function get_badge_style() {
        return get_option('ug_badge_style', 'blue');
    }
    
    /**
     * Obtener SVG del diamante según estilo
     */
    public static function get_diamond_svg($style = null, $size = 24) {
        if (!$style) {
            $style = self::get_badge_style();
        }
        
        $colors = array(
            'blue' => array(
                'top' => '#93c5fd',
                'mid' => '#60a5fa',
                'bottom' => '#3b82f6',
                'shine' => '#dbeafe'
            ),
            'gold' => array(
                'top' => '#fef3c7',
                'mid' => '#fcd34d',
                'bottom' => '#fbbf24',
                'shine' => '#fffbeb'
            ),
            'platinum' => array(
                'top' => '#ffffff',
                'mid' => '#f3f4f6',
                'bottom' => '#e5e7eb',
                'shine' => '#fafafa'
            )
        );
        
        $c = $colors[$style];
        
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" style="vertical-align:middle;margin-left:6px;">
            <defs>
                <!-- Degradado principal -->
                <linearGradient id="diamondGrad' . $style . '" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" style="stop-color:' . $c['top'] . ';stop-opacity:1" />
                    <stop offset="50%" style="stop-color:' . $c['mid'] . ';stop-opacity:1" />
                    <stop offset="100%" style="stop-color:' . $c['bottom'] . ';stop-opacity:1" />
                </linearGradient>
                
                <!-- Brillo superior -->
                <linearGradient id="diamondShine' . $style . '" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style="stop-color:' . $c['shine'] . ';stop-opacity:0.8" />
                    <stop offset="100%" style="stop-color:' . $c['shine'] . ';stop-opacity:0" />
                </linearGradient>
            </defs>
            
            <!-- Forma del diamante -->
            <path d="M12 2L17 7L22 12L12 22L2 12L7 7Z" fill="url(#diamondGrad' . $style . ')" stroke="' . $c['bottom'] . '" stroke-width="1"/>
            
            <!-- Facetas del diamante (efecto 3D) -->
            <path d="M12 2L7 7L12 12L17 7Z" fill="url(#diamondShine' . $style . ')" opacity="0.6"/>
            <path d="M12 12L7 7L2 12Z" fill="' . $c['bottom'] . '" opacity="0.3"/>
            <path d="M12 12L17 7L22 12Z" fill="' . $c['bottom'] . '" opacity="0.3"/>
            
            <!-- Brillo superior -->
            <circle cx="12" cy="6" r="2" fill="white" opacity="0.7"/>
        </svg>';
    }
    
    /**
     * Renderizar página de configuración
     */
    public static function render_settings_page() {
        $current_style = self::get_badge_style();
        $show_glow = get_option('ug_badge_show_avatar_glow', true);
        $show_in_name = get_option('ug_badge_show_in_name', true);
        ?>
        <div class="wrap">
            <h1>💎 Configuración de Insignias Verificadas</h1>
            <p>Personaliza cómo se ven las insignias de los usuarios verificados.</p>
            
            <form method="post" action="options.php">
                <?php settings_fields('ug_badge_settings'); ?>
                
                <table class="form-table">
                    <!-- Estilo de Insignia -->
                    <tr>
                        <th scope="row">
                            <label>Estilo de Diamante</label>
                        </th>
                        <td>
                            <div class="ug-badge-style-selector">
                                
                                <!-- ESTILO AZUL -->
                                <label class="badge-option <?php echo $current_style === 'blue' ? 'selected' : ''; ?>">
                                    <input type="radio" name="ug_badge_style" value="blue" <?php checked($current_style, 'blue'); ?>>
                                    <div class="badge-preview">
                                        <div class="preview-avatar" data-style="blue">
                                            <img src="https://i.pravatar.cc/150?img=1" alt="Avatar">
                                        </div>
                                        <?php echo self::get_diamond_svg('blue', 32); ?>
                                        <span class="badge-name">💎 Azul Brillante</span>
                                        <small>Moderno, tech, Instagram</small>
                                    </div>
                                </label>
                                
                                <!-- ESTILO DORADO -->
                                <label class="badge-option <?php echo $current_style === 'gold' ? 'selected' : ''; ?>">
                                    <input type="radio" name="ug_badge_style" value="gold" <?php checked($current_style, 'gold'); ?>>
                                    <div class="badge-preview">
                                        <div class="preview-avatar" data-style="gold">
                                            <img src="https://i.pravatar.cc/150?img=2" alt="Avatar">
                                        </div>
                                        <?php echo self::get_diamond_svg('gold', 32); ?>
                                        <span class="badge-name">💎 Dorado Premium</span>
                                        <small>VIP, exclusivo, lujo</small>
                                    </div>
                                </label>
                                
                                <!-- ESTILO PLATINADO -->
                                <label class="badge-option <?php echo $current_style === 'platinum' ? 'selected' : ''; ?>">
                                    <input type="radio" name="ug_badge_style" value="platinum" <?php checked($current_style, 'platinum'); ?>>
                                    <div class="badge-preview">
                                        <div class="preview-avatar" data-style="platinum">
                                            <img src="https://i.pravatar.cc/150?img=3" alt="Avatar">
                                        </div>
                                        <?php echo self::get_diamond_svg('platinum', 32); ?>
                                        <span class="badge-name">💎 Platinado Elegante</span>
                                        <small>Sofisticado, premium, sutil</small>
                                    </div>
                                </label>
                                
                            </div>
                            <p class="description">Selecciona el estilo de diamante 3D que mejor represente tu marca.</p>
                        </td>
                    </tr>
                    
                    <!-- Opciones de Visualización -->
                    <tr>
                        <th scope="row">
                            <label>Efectos Visuales</label>
                        </th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" name="ug_badge_show_avatar_glow" value="1" <?php checked($show_glow); ?>>
                                    <strong>Resplandor en el avatar</strong>
                                    <p class="description">Muestra un resplandor vertical sobre el avatar de usuarios verificados (efecto de estatus elevado)</p>
                                </label>
                                <br><br>
                                <label>
                                    <input type="checkbox" name="ug_badge_show_in_name" value="1" <?php checked($show_in_name); ?>>
                                    <strong>Diamante junto al nombre</strong>
                                    <p class="description">Muestra el diamante 3D al lado del nombre del usuario</p>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    
                    <!-- Vista Previa -->
                    <tr>
                        <th scope="row">Vista Previa</th>
                        <td>
                            <div class="ug-preview-box">
                                <div class="preview-profile">
                                    <div class="preview-avatar-large <?php echo $show_glow ? 'has-glow' : ''; ?>" data-style="<?php echo esc_attr($current_style); ?>">
                                        <img src="https://i.pravatar.cc/150?img=10" alt="Avatar Preview">
                                    </div>
                                    <h3 class="preview-name">
                                        Usuario Verificado
                                        <?php if ($show_in_name): ?>
                                            <?php echo self::get_diamond_svg($current_style, 20); ?>
                                        <?php endif; ?>
                                    </h3>
                                    <p class="preview-username">@usuarioverificado</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Guardar Configuración'); ?>
            </form>
        </div>
        
        <style>
        .ug-badge-style-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .badge-option {
            border: 3px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .badge-option:hover {
            border-color: #3b82f6;
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
        }
        
        .badge-option.selected {
            border-color: #3b82f6;
            background: #eff6ff;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }
        
        .badge-option input[type="radio"] {
            display: none;
        }
        
        .badge-preview {
            text-align: center;
        }
        
        .preview-avatar {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            overflow: hidden;
            position: relative;
        }
        
        .preview-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Resplandor según estilo */
        .preview-avatar[data-style="blue"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(147, 197, 253, 0.6) 0%,
                rgba(96, 165, 250, 0.4) 30%,
                rgba(59, 130, 246, 0.2) 60%,
                transparent 100%
            );
            pointer-events: none;
            filter: blur(10px);
        }
        
        .preview-avatar[data-style="gold"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(254, 243, 199, 0.7) 0%,
                rgba(252, 211, 77, 0.5) 30%,
                rgba(251, 191, 36, 0.3) 60%,
                transparent 100%
            );
            pointer-events: none;
            filter: blur(10px);
        }
        
        .preview-avatar[data-style="platinum"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(255, 255, 255, 0.8) 0%,
                rgba(243, 244, 246, 0.5) 30%,
                rgba(229, 231, 235, 0.3) 60%,
                transparent 100%
            );
            pointer-events: none;
            filter: blur(10px);
        }
        
        .badge-name {
            display: block;
            font-weight: 600;
            margin: 10px 0 5px;
            color: #111827;
        }
        
        .badge-preview small {
            color: #6b7280;
            font-size: 12px;
        }
        
        /* Vista Previa Grande */
        .ug-preview-box {
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.95) 100%);
            padding: 60px 40px 40px;
            border-radius: 16px;
            text-align: center;
        }
        
        .preview-avatar-large {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            border-radius: 50%;
            overflow: hidden;
            position: relative;
            border: 4px solid white;
        }
        
        .preview-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .preview-avatar-large.has-glow[data-style="blue"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(147, 197, 253, 0.8) 0%,
                rgba(96, 165, 250, 0.5) 30%,
                rgba(59, 130, 246, 0.3) 60%,
                transparent 100%
            );
            filter: blur(15px);
            animation: glow-pulse 3s ease-in-out infinite;
        }
        
        .preview-avatar-large.has-glow[data-style="gold"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(254, 243, 199, 0.9) 0%,
                rgba(252, 211, 77, 0.6) 30%,
                rgba(251, 191, 36, 0.4) 60%,
                transparent 100%
            );
            filter: blur(15px);
            animation: glow-pulse 3s ease-in-out infinite;
        }
        
        .preview-avatar-large.has-glow[data-style="platinum"]::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                rgba(255, 255, 255, 0.9) 0%,
                rgba(243, 244, 246, 0.6) 30%,
                rgba(229, 231, 235, 0.4) 60%,
                transparent 100%
            );
            filter: blur(15px);
            animation: glow-pulse 3s ease-in-out infinite;
        }
        
        @keyframes glow-pulse {
            0%, 100% {
                opacity: 0.6;
                transform: translateX(-50%) scaleY(1);
            }
            50% {
                opacity: 1;
                transform: translateX(-50%) scaleY(1.1);
            }
        }
        
        .preview-name {
            color: white;
            font-size: 24px;
            margin: 0 0 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .preview-username {
            color: rgba(255,255,255,0.7);
            margin: 0;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Actualizar vista previa al cambiar estilo
            $('input[name="ug_badge_style"]').change(function() {
                var style = $(this).val();
                $('.preview-avatar-large').attr('data-style', style);
                
                // Actualizar diamante en vista previa
                var diamond = '';
                if ($('input[name="ug_badge_show_in_name"]').is(':checked')) {
                    // Aquí se actualizaría el SVG dinámicamente
                    location.reload(); // Por ahora recargamos
                }
            });
            
            // Actualizar vista previa del glow
            $('input[name="ug_badge_show_avatar_glow"]').change(function() {
                if ($(this).is(':checked')) {
                    $('.preview-avatar-large').addClass('has-glow');
                } else {
                    $('.preview-avatar-large').removeClass('has-glow');
                }
            });
            
            // Actualizar vista previa del diamante
            $('input[name="ug_badge_show_in_name"]').change(function() {
                location.reload(); // Recargar para ver cambios
            });
        });
        </script>
        <?php
    }
    
    /**
     * Renderizar estilos dinámicos en el frontend
     */
    public static function render_dynamic_styles() {
        $style = self::get_badge_style();
        $show_glow = get_option('ug_badge_show_avatar_glow', true);
        
        if (!$show_glow) {
            return;
        }
        
        $glow_colors = array(
            'blue' => 'rgba(147, 197, 253, 0.8), rgba(96, 165, 250, 0.5), rgba(59, 130, 246, 0.3)',
            'gold' => 'rgba(254, 243, 199, 0.9), rgba(252, 211, 77, 0.6), rgba(251, 191, 36, 0.4)',
            'platinum' => 'rgba(255, 255, 255, 0.9), rgba(243, 244, 246, 0.6), rgba(229, 231, 235, 0.4)'
        );
        
        $colors = $glow_colors[$style];
        
        ?>
        <style>
        /* Resplandor del Avatar para Usuarios Verificados */
        .ug-avatar-ring.verified::before {
            content: '';
            position: absolute;
            top: -50%;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 150%;
            background: linear-gradient(180deg, 
                <?php echo $colors; ?>,
                transparent 100%
            );
            filter: blur(15px);
            animation: ug-verified-glow 3s ease-in-out infinite;
            pointer-events: none;
            z-index: -1;
        }
        
        @keyframes ug-verified-glow {
            0%, 100% {
                opacity: 0.6;
                transform: translateX(-50%) scaleY(1);
            }
            50% {
                opacity: 1;
                transform: translateX(-50%) scaleY(1.1);
            }
        }
        </style>
        <?php
    }
}

UG_Badge_Settings::init();
