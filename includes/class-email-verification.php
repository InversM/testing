<?php
/**
 * Clase MEJORADA para verificación de email
 * 
 * MEJORAS IMPLEMENTADAS:
 * - Expiración de códigos (24 horas)
 * - Reenvío de código de verificación
 * - Emails HTML con mejor formato
 * - Validación más robusta
 * - Rate limiting para prevenir spam
 * - Limpieza automática de códigos expirados
 * - Logging de errores para debugging
 */

class UG_Email_Verification {
    
    // Tiempo de expiración del código (24 horas en segundos)
    const EXPIRATION_TIME = 24 * 60 * 60;
    
    // Máximo de intentos de reenvío por usuario
    const MAX_RESEND_ATTEMPTS = 3;
    
    // Tiempo mínimo entre reenvíos (5 minutos en segundos)
    const RESEND_COOLDOWN = 5 * 60;
    
    /**
     * Inicializar hooks
     */
    public static function init() {
        add_action('wp_ajax_nopriv_ug_resend_verification', array(__CLASS__, 'ajax_resend_verification'));
        
        // Limpiar códigos expirados diariamente
        add_action('ug_cleanup_expired_codes', array(__CLASS__, 'cleanup_expired_codes'));
        
        // Programar limpieza si no está programada
        if (!wp_next_scheduled('ug_cleanup_expired_codes')) {
            wp_schedule_event(time(), 'daily', 'ug_cleanup_expired_codes');
        }
    }
    
    /**
     * Enviar email de verificación con formato HTML mejorado
     */
    public static function send_verification_email($user_id, $email, $code) {
        $user = get_userdata($user_id);
        if (!$user) {
            self::log_error("Usuario no encontrado: ID {$user_id}");
            return false;
        }
        
        $verification_url = add_query_arg(
            array('code' => $code),
            home_url('/verificar-email/')
        );
        
        $site_name = get_bloginfo('name');
        $display_name = $user->display_name;
        
        $subject = "Verifica tu cuenta en {$site_name}";
        
        // Email HTML mejorado
        $message = self::get_email_template($display_name, $verification_url, $site_name);
        
        // Headers para email HTML
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $site_name . ' <' . get_option('admin_email') . '>'
        );
        
        $sent = wp_mail($email, $subject, $message, $headers);
        
        if (!$sent) {
            self::log_error("Error al enviar email de verificación a: {$email}");
        } else {
            self::log_info("Email de verificación enviado a: {$email}");
        }
        
        return $sent;
    }
    
    /**
     * Template HTML para el email de verificación
     */
    private static function get_email_template($display_name, $verification_url, $site_name) {
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Verificación de Email</title>
        </head>
        <body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px;">
                <tr>
                    <td align="center">
                        <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <!-- Header -->
                            <tr>
                                <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                                    <h1 style="color: #ffffff; margin: 0; font-size: 28px;">¡Bienvenido a <?php echo esc_html($site_name); ?>!</h1>
                                </td>
                            </tr>
                            
                            <!-- Body -->
                            <tr>
                                <td style="padding: 40px 30px;">
                                    <p style="font-size: 16px; color: #333333; margin: 0 0 20px;">
                                        Hola <strong><?php echo esc_html($display_name); ?></strong>,
                                    </p>
                                    
                                    <p style="font-size: 16px; color: #333333; margin: 0 0 20px;">
                                        Gracias por registrarte en <strong><?php echo esc_html($site_name); ?></strong>. 
                                        Para completar tu registro y comenzar a usar tu cuenta, necesitas verificar tu dirección de email.
                                    </p>
                                    
                                    <p style="font-size: 16px; color: #333333; margin: 0 0 30px;">
                                        Haz clic en el botón de abajo para verificar tu cuenta:
                                    </p>
                                    
                                    <!-- Button -->
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td align="center" style="padding: 10px 0;">
                                                <a href="<?php echo esc_url($verification_url); ?>" 
                                                   style="display: inline-block; 
                                                          padding: 15px 40px; 
                                                          background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                                          color: #ffffff; 
                                                          text-decoration: none; 
                                                          border-radius: 5px; 
                                                          font-size: 18px; 
                                                          font-weight: bold;
                                                          box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                                    Verificar mi Cuenta
                                                </a>
                                            </td>
                                        </tr>
                                    </table>
                                    
                                    <p style="font-size: 14px; color: #666666; margin: 30px 0 0; padding-top: 20px; border-top: 1px solid #eeeeee;">
                                        <strong>¿El botón no funciona?</strong><br>
                                        Copia y pega este enlace en tu navegador:<br>
                                        <a href="<?php echo esc_url($verification_url); ?>" style="color: #667eea; word-break: break-all;">
                                            <?php echo esc_url($verification_url); ?>
                                        </a>
                                    </p>
                                    
                                    <p style="font-size: 14px; color: #999999; margin: 20px 0 0;">
                                        <strong>⏰ Este enlace expira en 24 horas</strong>
                                    </p>
                                    
                                    <p style="font-size: 14px; color: #999999; margin: 20px 0 0;">
                                        Si no creaste esta cuenta, puedes ignorar este email de forma segura.
                                    </p>
                                </td>
                            </tr>
                            
                            <!-- Footer -->
                            <tr>
                                <td style="background-color: #f8f8f8; padding: 20px 30px; text-align: center; border-radius: 0 0 8px 8px;">
                                    <p style="margin: 0; font-size: 14px; color: #999999;">
                                        © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. Todos los derechos reservados.
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Reenviar código de verificación (AJAX)
     */
    public static function ajax_resend_verification() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        $email = sanitize_email($_POST['email']);
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array('message' => 'Email inválido'));
        }
        
        // Verificar que el email existe
        $user = get_user_by('email', $email);
        if (!$user) {
            // No revelar si el email existe o no (seguridad)
            wp_send_json_error(array('message' => 'Si el email existe, recibirás un nuevo código de verificación'));
        }
        
        // Verificar si ya está verificado
        if (UG_Database::is_email_verified($user->ID)) {
            wp_send_json_error(array('message' => 'Esta cuenta ya está verificada. Puedes iniciar sesión.'));
        }
        
        // Verificar rate limiting
        $last_resend = get_user_meta($user->ID, 'ug_last_verification_resend', true);
        if ($last_resend && (time() - $last_resend) < self::RESEND_COOLDOWN) {
            $time_left = self::RESEND_COOLDOWN - (time() - $last_resend);
            $minutes = ceil($time_left / 60);
            wp_send_json_error(array(
                'message' => "Debes esperar {$minutes} minutos antes de solicitar otro código."
            ));
        }
        
        // Verificar máximo de reenvíos
        $resend_count = get_user_meta($user->ID, 'ug_verification_resend_count', true);
        $resend_count = $resend_count ? intval($resend_count) : 0;
        
        if ($resend_count >= self::MAX_RESEND_ATTEMPTS) {
            wp_send_json_error(array(
                'message' => 'Has excedido el máximo de reenvíos. Contacta al administrador.'
            ));
        }
        
        // Generar nuevo código
        $verification_code = wp_hash($user->ID . time() . wp_rand());
        
        // Actualizar código en la base de datos
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        $updated = $wpdb->update(
            $table,
            array(
                'verification_code' => $verification_code,
                'created_date' => current_time('mysql')
            ),
            array('user_id' => $user->ID),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($updated === false) {
            wp_send_json_error(array('message' => 'Error al generar nuevo código'));
        }
        
        // Enviar email
        $sent = self::send_verification_email($user->ID, $email, $verification_code);
        
        if (!$sent) {
            wp_send_json_error(array('message' => 'Error al enviar el email. Intenta más tarde.'));
        }
        
        // Actualizar meta de rate limiting
        update_user_meta($user->ID, 'ug_last_verification_resend', time());
        update_user_meta($user->ID, 'ug_verification_resend_count', $resend_count + 1);
        
        wp_send_json_success(array(
            'message' => 'Nuevo código de verificación enviado. Revisa tu email.'
        ));
    }
    
    /**
     * Renderizar página de verificación MEJORADA
     */
    public static function render_verification_page() {
        $message = '';
        $success = false;
        $expired = false;
        $code = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';
        
        if (!empty($code)) {
            // Validar formato del código
            if (strlen($code) < 20) {
                $message = 'Código de verificación inválido.';
            } else {
                // Verificar el código
                $result = self::verify_email_code($code);
                
                if ($result === 'success') {
                    $message = '¡Email verificado exitosamente! Ya puedes iniciar sesión.';
                    $success = true;
                } elseif ($result === 'expired') {
                    $message = 'Este código de verificación ha expirado.';
                    $expired = true;
                } elseif ($result === 'already_verified') {
                    $message = 'Esta cuenta ya está verificada. Puedes iniciar sesión.';
                    $success = true;
                } else {
                    $message = 'Código de verificación inválido o ya utilizado.';
                }
            }
        } else {
            $message = 'No se proporcionó código de verificación.';
        }
        
        ob_start();
        ?>
        <div class="ug-verification-wrapper">
            <div class="ug-form" style="max-width: 500px; margin: 0 auto;">
                <h2>Verificación de Email</h2>
                
                <?php if ($success): ?>
                    <div class="ug-form-message success" style="display: block; background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p style="margin: 0;">✓ <?php echo esc_html($message); ?></p>
                    </div>
                    <a href="<?php echo home_url('/iniciar-sesion/'); ?>" class="ug-button" style="margin-top: 20px; display: inline-block; text-decoration: none; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 5px;">
                        Iniciar Sesión
                    </a>
                    
                <?php elseif ($expired): ?>
                    <div class="ug-form-message error" style="display: block; background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p style="margin: 0;">⏰ <?php echo esc_html($message); ?></p>
                    </div>
                    
                    <p>No te preocupes, puedes solicitar un nuevo código de verificación:</p>
                    
                    <form id="ug-resend-verification-form" style="margin-top: 20px;">
                        <div class="ug-form-group">
                            <label for="resend_email">Tu Email:</label>
                            <input type="email" id="resend_email" name="email" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="ug-form-message" style="margin: 15px 0;"></div>
                        
                        <button type="submit" class="ug-button" style="padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 5px; cursor: pointer;">
                            Enviar Nuevo Código
                        </button>
                    </form>
                    
                <?php else: ?>
                    <div class="ug-form-message error" style="display: block; background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p style="margin: 0;">✗ <?php echo esc_html($message); ?></p>
                    </div>
                    
                    <p>¿No recibiste el email de verificación?</p>
                    
                    <form id="ug-resend-verification-form" style="margin-top: 20px;">
                        <div class="ug-form-group">
                            <label for="resend_email">Tu Email:</label>
                            <input type="email" id="resend_email" name="email" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="ug-form-message" style="margin: 15px 0;"></div>
                        
                        <button type="submit" class="ug-button" style="padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 5px; cursor: pointer;">
                            Reenviar Código de Verificación
                        </button>
                    </form>
                    
                    <p class="ug-form-footer" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                        <a href="<?php echo home_url('/registro-usuario/'); ?>">Volver a registrarse</a> | 
                        <a href="<?php echo home_url('/iniciar-sesion/'); ?>">Iniciar sesión</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!$success): ?>
        <script>
        jQuery(document).ready(function($) {
            $('#ug-resend-verification-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $message = $form.find('.ug-form-message');
                var $button = $form.find('button[type="submit"]');
                
                $message.hide();
                $button.prop('disabled', true).text('Enviando...');
                
                $.ajax({
                    url: ugAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ug_resend_verification',
                        nonce: ugAjax.nonce,
                        email: $('#resend_email').val()
                    },
                    success: function(response) {
                        if (response.success) {
                            $message.html('<p style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px;">✓ ' + response.data.message + '</p>').show();
                            $form[0].reset();
                        } else {
                            $message.html('<p style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px;">✗ ' + response.data.message + '</p>').show();
                        }
                    },
                    error: function() {
                        $message.html('<p style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px;">✗ Error de conexión. Intenta de nuevo.</p>').show();
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('Reenviar Código de Verificación');
                    }
                });
            });
        });
        </script>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Verificar código de email con validación de expiración
     */
    private static function verify_email_code($code) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        
        $record = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE verification_code = %s",
                $code
            )
        );
        
        if (!$record) {
            self::log_error("Código de verificación no encontrado: {$code}");
            return 'invalid';
        }
        
        // Si ya está verificado
        if ($record->verified == 1) {
            return 'already_verified';
        }
        
        // Verificar expiración
        $created_timestamp = strtotime($record->created_date);
        $current_timestamp = current_time('timestamp');
        $time_diff = $current_timestamp - $created_timestamp;
        
        if ($time_diff > self::EXPIRATION_TIME) {
            self::log_info("Código expirado para usuario ID: {$record->user_id}");
            return 'expired';
        }
        
        // Marcar como verificado
        $updated = $wpdb->update(
            $table,
            array(
                'verified' => 1,
                'verified_date' => current_time('mysql')
            ),
            array('id' => $record->id),
            array('%d', '%s'),
            array('%d')
        );
        
        if ($updated !== false) {
            self::log_info("Email verificado exitosamente para usuario ID: {$record->user_id}");
            
            // Limpiar meta de reenvíos
            delete_user_meta($record->user_id, 'ug_last_verification_resend');
            delete_user_meta($record->user_id, 'ug_verification_resend_count');
            
            return 'success';
        }
        
        return 'error';
    }
    
    /**
     * Limpiar códigos expirados (ejecutado diariamente por cron)
     */
    public static function cleanup_expired_codes() {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        
        $expiration_date = date('Y-m-d H:i:s', current_time('timestamp') - self::EXPIRATION_TIME);
        
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM $table WHERE verified = 0 AND created_date < %s",
                $expiration_date
            )
        );
        
        if ($deleted > 0) {
            self::log_info("Limpieza automática: {$deleted} códigos expirados eliminados");
        }
    }
    
    /**
     * Logging de errores
     */
    private static function log_error($message) {
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            error_log('[UG Email Verification ERROR] ' . $message);
        }
    }
    
    /**
     * Logging de información
     */
    private static function log_info($message) {
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG === true) {
            error_log('[UG Email Verification INFO] ' . $message);
        }
    }
}

// Inicializar
UG_Email_Verification::init();
