<?php
/**
 * Dashboard del Usuario - Diseño Moderno Elegante
 */

class UG_User_Dashboard {
    
    public static function init() {
        add_shortcode('ug_user_dashboard', array(__CLASS__, 'render_dashboard'));
    }
    
    public static function render_dashboard() {
        if (!is_user_logged_in()) {
            return '<p>Debes <a href="' . home_url('/iniciar-sesion/') . '">iniciar sesión</a> para ver tu dashboard.</p>';
        }
        
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        
        // Obtener tipo de usuario
        $user_type = get_user_meta($user_id, 'ug_user_type', true) ?: 'normal';
        $is_verified = get_user_meta($user_id, 'ug_creator_verified', true) === 'yes';
        $verification_status = get_user_meta($user_id, 'ug_verification_status', true);
        
        // Obtener estadísticas
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        $stats = array(
            'published' => 0,
            'pending' => 0,
            'rejected' => 0
        );
        
        if ($user_type === 'creator') {
            $stats['published'] = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE user_id = %d AND status = 'approved'",
                $user_id
            ));
            $stats['pending'] = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE user_id = %d AND status = 'pending'",
                $user_id
            ));
            $stats['rejected'] = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE user_id = %d AND status = 'rejected'",
                $user_id
            ));
        }
        
        $avatar_url = UG_User_Profile::get_user_avatar_url($user_id);
        $description = get_user_meta($user_id, 'ug_user_description', true);
        
        ob_start();
        ?>
        <div class="ug-dashboard-modern">
            <!-- Header con Degradado Negro Elegante -->
            <div class="ug-dash-header-elegant">
                <!-- Avatar Grande Centrado -->
                <div class="ug-dash-avatar-section">
                    <div class="ug-avatar-ring">
                        <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($user->display_name); ?>">
                        <?php if ($is_verified): ?>
                            <span class="ug-verified-ring">
                                <svg width="34" height="34" viewBox="0 0 34 34" fill="none">
                                    <circle cx="17" cy="17" r="16" fill="white"/>
                                    <circle cx="17" cy="17" r="14" fill="url(#verGrad)" stroke="url(#verStroke)" stroke-width="2"/>
                                    <path d="M11 17L15 21L23 13" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <defs>
                                        <linearGradient id="verGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#2563EB"/>
                                            <stop offset="50%" style="stop-color:#7C3AED"/>
                                            <stop offset="100%" style="stop-color:#2563EB"/>
                                        </linearGradient>
                                        <linearGradient id="verStroke">
                                            <stop offset="0%" style="stop-color:#1E40AF"/>
                                            <stop offset="100%" style="stop-color:#5B21B6"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Info del Usuario -->
                <div class="ug-dash-user-info">
                    <h1 class="ug-dash-display-name">
                        <?php echo esc_html($user->display_name); ?>
                        <?php if ($is_verified): ?>
                            <svg width="22" height="22" viewBox="0 0 22 22" style="vertical-align: middle; margin-left: 6px;">
                                <circle cx="11" cy="11" r="10" fill="url(#nameGrad)" stroke="url(#nameStroke)" stroke-width="1"/>
                                <path d="M7 11L10 14L15 9" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
                                <defs>
                                    <linearGradient id="nameGrad">
                                        <stop offset="0%" style="stop-color:#2563EB"/>
                                        <stop offset="50%" style="stop-color:#7C3AED"/>
                                        <stop offset="100%" style="stop-color:#2563EB"/>
                                    </linearGradient>
                                    <linearGradient id="nameStroke">
                                        <stop offset="0%" style="stop-color:#1E40AF"/>
                                        <stop offset="100%" style="stop-color:#5B21B6"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        <?php endif; ?>
                    </h1>
                    <p class="ug-dash-handle">@<?php echo esc_html($user->user_login); ?></p>
                    <?php if ($description): ?>
                        <p class="ug-dash-description"><?php echo esc_html($description); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Navegación con 3 Botones Grandes -->
            <nav class="ug-dash-navigation">
                <button class="ug-nav-btn active" data-panel="resumen">
                    <div class="nav-btn-icon">
                        <svg width="28" height="28" viewBox="0 0 28 28" fill="none" stroke="currentColor">
                            <rect x="4" y="4" width="8" height="8" rx="1.5" stroke-width="2"/>
                            <rect x="16" y="4" width="8" height="8" rx="1.5" stroke-width="2"/>
                            <rect x="4" y="16" width="8" height="8" rx="1.5" stroke-width="2"/>
                            <rect x="16" y="16" width="8" height="8" rx="1.5" stroke-width="2"/>
                        </svg>
                    </div>
                    <span class="nav-btn-label">Resumen</span>
                </button>
                
                <button class="ug-nav-btn" data-panel="configuracion">
                    <div class="nav-btn-icon">
                        <svg width="28" height="28" viewBox="0 0 28 28" fill="none" stroke="currentColor">
                            <circle cx="14" cy="14" r="4" stroke-width="2"/>
                            <path d="M14 2v6m0 8v8M26 14h-6m-8 0H2" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <span class="nav-btn-label">Configuración</span>
                </button>
                
                <?php if ($user_type === 'normal' || ($user_type === 'creator' && !$is_verified)): ?>
                    <button class="ug-nav-btn nav-btn-special" data-panel="verificacion">
                        <div class="nav-btn-icon">
                            <svg width="28" height="28" viewBox="0 0 28 28" fill="currentColor">
                                <path d="M14 2L17.09 10.26L26 11.27L20 17.14L21.18 26.02L14 21.77L6.82 26.02L8 17.14L2 11.27L10.91 10.26L14 2Z"/>
                            </svg>
                        </div>
                        <span class="nav-btn-label">Ser Creador</span>
                    </button>
                <?php elseif ($user_type === 'creator' && $is_verified): ?>
                    <button class="ug-nav-btn" data-panel="publicaciones">
                        <div class="nav-btn-icon">
                            <svg width="28" height="28" viewBox="0 0 28 28" fill="none" stroke="currentColor">
                                <rect x="4" y="6" width="20" height="16" rx="2" stroke-width="2"/>
                                <path d="M4 11h20M14 6v16" stroke-width="2"/>
                            </svg>
                        </div>
                        <span class="nav-btn-label">Publicaciones</span>
                    </button>
                <?php endif; ?>
            </nav>
            
            <!-- Contenido de los Paneles -->
            <div class="ug-dash-panels">
                
                <!-- PANEL: Resumen -->
                <div class="ug-dash-panel active" id="panel-resumen">
                    <?php if ($user_type === 'creator' && $is_verified): ?>
                        <!-- Estadísticas para Creadores Verificados -->
                        <div class="ug-stats-cards">
                            <div class="stat-card card-success">
                                <div class="stat-icon">✅</div>
                                <div class="stat-value"><?php echo $stats['published']; ?></div>
                                <div class="stat-label">Publicadas</div>
                            </div>
                            <div class="stat-card card-warning">
                                <div class="stat-icon">⏳</div>
                                <div class="stat-value"><?php echo $stats['pending']; ?></div>
                                <div class="stat-label">Pendientes</div>
                            </div>
                            <div class="stat-card card-error">
                                <div class="stat-icon">❌</div>
                                <div class="stat-value"><?php echo $stats['rejected']; ?></div>
                                <div class="stat-label">Rechazadas</div>
                            </div>
                        </div>
                        
                        <div class="ug-actions-row">
                            <a href="<?php echo home_url('/crear-publicacion/'); ?>" class="ug-btn-primary">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                    <path d="M10 4v12M4 10h12" stroke="white" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                                Crear Nueva Publicación
                            </a>
                            <a href="<?php echo get_author_posts_url($user_id); ?>" class="ug-btn-secondary">
                                👁️ Ver Mi Perfil Público
                            </a>
                        </div>
                        
                    <?php elseif ($user_type === 'creator' && $verification_status === 'pending'): ?>
                        <div class="ug-alert alert-warning">
                            <div class="alert-icon">⏳</div>
                            <div class="alert-content">
                                <h3>Verificación Pendiente</h3>
                                <p>Tu solicitud está siendo revisada. Te notificaremos pronto.</p>
                            </div>
                        </div>
                        
                    <?php elseif ($user_type === 'creator' && $verification_status === 'rejected'): ?>
                        <?php $rejection_reason = get_user_meta($user_id, 'ug_verification_rejection_reason', true); ?>
                        <div class="ug-alert alert-error">
                            <div class="alert-icon">❌</div>
                            <div class="alert-content">
                                <h3>Verificación Rechazada</h3>
                                <p><strong>Motivo:</strong> <?php echo esc_html($rejection_reason); ?></p>
                                <button class="ug-btn-primary" style="margin-top: 12px;" onclick="document.querySelector('[data-panel=verificacion]').click();">
                                    Intentar de Nuevo
                                </button>
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <!-- Usuario Normal -->
                        <div class="ug-welcome-box">
                            <h2>👋 Bienvenido, <?php echo esc_html($user->display_name); ?>!</h2>
                            <p>Tienes una cuenta de Usuario Normal. Puedes comentar y dar like.</p>
                            <div class="upgrade-cta">
                                <h3>¿Quieres subir tu propio contenido?</h3>
                                <p>Conviértete en Creador Verificado y desbloquea:</p>
                                <ul>
                                    <li>✅ Subir tus propias publicaciones</li>
                                    <li>✅ Insignia verificada en tu perfil</li>
                                    <li>✅ Estadísticas de tus contenidos</li>
                                </ul>
                                <button class="ug-btn-primary" onclick="document.querySelector('[data-panel=verificacion]').click();" style="margin-top: 16px;">
                                    ⭐ Convertirme en Creador
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- PANEL: Configuración -->
                <div class="ug-dash-panel" id="panel-configuracion">
                    <h2 style="margin-bottom: 20px;">⚙️ Configuración de Perfil</h2>
                    <?php echo do_shortcode('[ug_edit_profile_form]'); ?>
                </div>
                
                <!-- PANEL: Publicaciones (solo creadores verificados) -->
                <?php if ($user_type === 'creator' && $is_verified): ?>
                <div class="ug-dash-panel" id="panel-publicaciones">
                    <h2 style="margin-bottom: 20px;">📝 Mis Publicaciones</h2>
                    <?php echo do_shortcode('[ug_my_publications]'); ?>
                </div>
                <?php endif; ?>
                
                <!-- PANEL: Verificación -->
                <?php if ($user_type === 'normal' || ($user_type === 'creator' && !$is_verified)): ?>
                <div class="ug-dash-panel" id="panel-verificacion">
                    <?php echo self::render_creator_upgrade_form($user_id, $user_type, $verification_status); ?>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
        
        <style>
        <?php echo file_get_contents(UG_PLUGIN_DIR . 'assets/css/dashboard-elegant.css'); ?>
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Sistema de navegación por tabs
            $('.ug-nav-btn').click(function() {
                var panel = $(this).data('panel');
                
                // Actualizar botones
                $('.ug-nav-btn').removeClass('active');
                $(this).addClass('active');
                
                // Actualizar paneles
                $('.ug-dash-panel').removeClass('active');
                $('#panel-' + panel).addClass('active');
            });
        });
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    public static function render_creator_upgrade_form($user_id, $user_type, $verification_status) {
        ob_start();
        ?>
        <div class="ug-upgrade-section">
            <h2>⭐ Conviértete en Creador Verificado</h2>
            
            <?php if ($verification_status === 'pending'): ?>
                <div class="ug-alert alert-warning">
                    <div class="alert-icon">⏳</div>
                    <div class="alert-content">
                        <h3>Tu solicitud está siendo revisada</h3>
                        <p>Hemos recibido tus fotos de verificación. El equipo las revisará pronto y te notificaremos.</p>
                    </div>
                </div>
            <?php elseif ($verification_status === 'rejected'): ?>
                <?php 
                $rejection_reason = get_user_meta($user_id, 'ug_verification_rejection_reason', true);
                ?>
                <div class="ug-alert alert-error">
                    <div class="alert-icon">❌</div>
                    <div class="alert-content">
                        <h3>Verificación Rechazada</h3>
                        <p><strong>Motivo:</strong> <?php echo esc_html($rejection_reason); ?></p>
                        <p style="margin-top: 8px;">Puedes intentar de nuevo corrigiendo los problemas mencionados.</p>
                    </div>
                </div>
                <hr style="margin: 24px 0; border: none; border-top: 1px solid #e5e7eb;">
                <h3>Inténtalo de Nuevo</h3>
            <?php endif; ?>
            
            <div class="verification-requirements">
                <h3>📸 Requisitos de Verificación</h3>
                <p>Para verificar tu identidad, necesitamos que subas <strong>2 fotos diferentes</strong>:</p>
                
                <div class="requirement-grid">
                    <div class="req-card">
                        <div class="req-number">1</div>
                        <h4>Primera Foto</h4>
                        <ul>
                            <li>Tu rostro visible claramente</li>
                            <li>Papel con: <strong>"AportesCaseros.com"</strong></li>
                            <li>Tu username: <strong>@<?php echo esc_html(wp_get_current_user()->user_login); ?></strong></li>
                            <li>Pose 1</li>
                        </ul>
                    </div>
                    
                    <div class="req-card">
                        <div class="req-number">2</div>
                        <h4>Segunda Foto</h4>
                        <ul>
                            <li>Tu rostro visible claramente</li>
                            <li>Mismo papel: <strong>"AportesCaseros.com"</strong></li>
                            <li>Tu username: <strong>@<?php echo esc_html(wp_get_current_user()->user_login); ?></strong></li>
                            <li>Pose 2 DIFERENTE</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <form id="ug-verification-form" class="verification-form" enctype="multipart/form-data">
                <div class="upload-grid">
                    <div class="upload-box">
                        <label>📷 Primera Foto</label>
                        <input type="file" name="photo1" accept="image/*" required>
                        <div class="preview" id="preview1"></div>
                    </div>
                    
                    <div class="upload-box">
                        <label>📷 Segunda Foto</label>
                        <input type="file" name="photo2" accept="image/*" required>
                        <div class="preview" id="preview2"></div>
                    </div>
                </div>
                
                <button type="submit" class="ug-btn-primary" style="width: 100%; margin-top: 20px;">
                    ✨ Enviar Verificación
                </button>
                
                <div class="form-message"></div>
            </form>
        </div>
        
        <style>
        .ug-upgrade-section {
            max-width: 700px;
            margin: 0 auto;
        }
        
        .verification-requirements {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin: 24px 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .requirement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        
        .req-card {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }
        
        .req-number {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #2563EB, #7C3AED);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-bottom: 12px;
        }
        
        .req-card h4 {
            margin: 0 0 12px;
            color: #111827;
        }
        
        .req-card ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .req-card li {
            padding: 6px 0;
            font-size: 14px;
            color: #6b7280;
        }
        
        .upload-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin: 24px 0;
        }
        
        .upload-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 2px dashed #d1d5db;
        }
        
        .upload-box label {
            display: block;
            font-weight: 600;
            margin-bottom: 12px;
            color: #374151;
        }
        
        .upload-box input[type="file"] {
            width: 100%;
        }
        
        .preview img {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 12px;
        }
        
        .form-message {
            margin-top: 16px;
            padding: 12px;
            border-radius: 8px;
            display: none;
        }
        
        .form-message.success {
            background: #d1fae5;
            color: #065f46;
            display: block;
        }
        
        .form-message.error {
            background: #fee2e2;
            color: #991b1b;
            display: block;
        }
        
        .ug-welcome-box {
            background: white;
            padding: 32px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .ug-welcome-box h2 {
            margin: 0 0 16px;
            color: #111827;
        }
        
        .upgrade-cta {
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            padding: 24px;
            border-radius: 12px;
            margin-top: 24px;
        }
        
        .upgrade-cta h3 {
            margin: 0 0 12px;
            color: #1e40af;
        }
        
        .upgrade-cta ul {
            list-style: none;
            padding: 0;
            margin: 16px 0;
            text-align: left;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .upgrade-cta li {
            padding: 8px 0;
            font-size: 15px;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Preview de imágenes
            $('input[type="file"]').change(function() {
                var input = this;
                var previewId = $(this).attr('name') === 'photo1' ? '#preview1' : '#preview2';
                
                if (input.files && input.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $(previewId).html('<img src="' + e.target.result + '">');
                    }
                    reader.readAsDataURL(input.files[0]);
                }
            });
            
            // Envío del formulario
            $('#ug-verification-form').submit(function(e) {
                e.preventDefault();
                
                var formData = new FormData(this);
                formData.append('action', 'ug_submit_verification');
                formData.append('nonce', ugAjax.nonce);
                
                var $btn = $(this).find('button[type="submit"]');
                var $message = $('.form-message');
                
                $btn.prop('disabled', true).text('⏳ Enviando...');
                $message.hide();
                
                $.ajax({
                    url: ugAjax.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $message.removeClass('error').addClass('success')
                                .html('✅ ' + response.data.message).show();
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        } else {
                            $message.removeClass('success').addClass('error')
                                .html('❌ ' + response.data.message).show();
                            $btn.prop('disabled', false).text('✨ Enviar Verificación');
                        }
                    },
                    error: function() {
                        $message.removeClass('success').addClass('error')
                            .html('❌ Error de conexión').show();
                        $btn.prop('disabled', false).text('✨ Enviar Verificación');
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
}

UG_User_Dashboard::init();
