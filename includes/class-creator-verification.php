<?php
/**
 * Sistema de Verificación de Creadores
 */

class UG_Creator_Verification {
    
    public static function init() {
        // AJAX para enviar verificación
        add_action('wp_ajax_ug_submit_verification', array(__CLASS__, 'ajax_submit_verification'));
        
        // AJAX admin para aprobar/rechazar
        add_action('wp_ajax_ug_approve_creator', array(__CLASS__, 'ajax_approve_creator'));
        add_action('wp_ajax_ug_reject_creator', array(__CLASS__, 'ajax_reject_creator'));
    }
    
    /**
     * Usuario envía fotos de verificación
     */
    public static function ajax_submit_verification() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Debes iniciar sesión'));
        }
        
        $user_id = get_current_user_id();
        
        // Verificar que no tenga una solicitud pendiente
        global $wpdb;
        $table = $wpdb->prefix . 'ug_creator_verification';
        
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d",
            $user_id
        ));
        
        if ($existing && $existing->status === 'pending') {
            wp_send_json_error(array('message' => 'Ya tienes una solicitud pendiente de revisión'));
        }
        
        // Validar archivos
        if (empty($_FILES['photo1']) || empty($_FILES['photo2'])) {
            wp_send_json_error(array('message' => 'Debes subir ambas fotos'));
        }
        
        $photo1 = $_FILES['photo1'];
        $photo2 = $_FILES['photo2'];
        
        // Validar tipos de archivo
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png');
        
        if (!in_array($photo1['type'], $allowed_types) || !in_array($photo2['type'], $allowed_types)) {
            wp_send_json_error(array('message' => 'Solo se permiten imágenes JPG o PNG'));
        }
        
        // Validar tamaño (máximo 5MB por foto)
        if ($photo1['size'] > 5000000 || $photo2['size'] > 5000000) {
            wp_send_json_error(array('message' => 'Las fotos no deben pesar más de 5MB'));
        }
        
        // Subir fotos
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        
        $upload_overrides = array('test_form' => false);
        
        $photo1_upload = wp_handle_upload($photo1, $upload_overrides);
        if (isset($photo1_upload['error'])) {
            wp_send_json_error(array('message' => 'Error al subir foto 1: ' . $photo1_upload['error']));
        }
        
        $photo2_upload = wp_handle_upload($photo2, $upload_overrides);
        if (isset($photo2_upload['error'])) {
            // Eliminar la primera foto si la segunda falla
            @unlink($photo1_upload['file']);
            wp_send_json_error(array('message' => 'Error al subir foto 2: ' . $photo2_upload['error']));
        }
        
        // Generar código de verificación único
        $verification_code = 'VERIFY_' . $user_id . '_' . time();
        
        // Guardar en base de datos
        if ($existing) {
            // Actualizar solicitud existente
            $wpdb->update(
                $table,
                array(
                    'photo1_url' => $photo1_upload['url'],
                    'photo2_url' => $photo2_upload['url'],
                    'verification_code' => $verification_code,
                    'status' => 'pending',
                    'rejection_reason' => NULL,
                    'submitted_date' => current_time('mysql'),
                    'reviewed_date' => NULL,
                    'reviewed_by' => NULL
                ),
                array('user_id' => $user_id),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d'),
                array('%d')
            );
        } else {
            // Crear nueva solicitud
            $wpdb->insert(
                $table,
                array(
                    'user_id' => $user_id,
                    'photo1_url' => $photo1_upload['url'],
                    'photo2_url' => $photo2_upload['url'],
                    'verification_code' => $verification_code,
                    'status' => 'pending',
                    'submitted_date' => current_time('mysql')
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s')
            );
        }
        
        // Actualizar tipo de usuario y estado de verificación
        update_user_meta($user_id, 'ug_user_type', 'creator');
        update_user_meta($user_id, 'ug_verification_status', 'pending');
        update_user_meta($user_id, 'ug_creator_verified', 'no');
        
        wp_send_json_success(array(
            'message' => '¡Solicitud enviada! Te notificaremos cuando sea revisada.'
        ));
    }
    
    /**
     * Admin aprueba verificación
     */
    public static function ajax_approve_creator() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $verification_id = intval($_POST['verification_id']);
        
        global $wpdb;
        $table = $wpdb->prefix . 'ug_creator_verification';
        
        // Obtener datos de verificación
        $verification = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $verification_id
        ));
        
        if (!$verification) {
            wp_send_json_error(array('message' => 'Verificación no encontrada'));
        }
        
        // Actualizar estado en la tabla
        $wpdb->update(
            $table,
            array(
                'status' => 'approved',
                'reviewed_date' => current_time('mysql'),
                'reviewed_by' => get_current_user_id()
            ),
            array('id' => $verification_id),
            array('%s', '%s', '%d'),
            array('%d')
        );
        
        // Actualizar meta del usuario
        update_user_meta($verification->user_id, 'ug_creator_verified', 'yes');
        update_user_meta($verification->user_id, 'ug_verification_status', 'approved');
        delete_user_meta($verification->user_id, 'ug_verification_rejection_reason');
        
        wp_send_json_success(array('message' => 'Creador verificado exitosamente'));
    }
    
    /**
     * Admin rechaza verificación
     */
    public static function ajax_reject_creator() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $verification_id = intval($_POST['verification_id']);
        $reason = sanitize_textarea_field($_POST['reason']);
        
        if (empty($reason)) {
            wp_send_json_error(array('message' => 'Debes escribir un motivo'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'ug_creator_verification';
        
        // Obtener datos de verificación
        $verification = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $verification_id
        ));
        
        if (!$verification) {
            wp_send_json_error(array('message' => 'Verificación no encontrada'));
        }
        
        // Actualizar estado en la tabla
        $wpdb->update(
            $table,
            array(
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_date' => current_time('mysql'),
                'reviewed_by' => get_current_user_id()
            ),
            array('id' => $verification_id),
            array('%s', '%s', '%s', '%d'),
            array('%d')
        );
        
        // Actualizar meta del usuario
        update_user_meta($verification->user_id, 'ug_creator_verified', 'no');
        update_user_meta($verification->user_id, 'ug_verification_status', 'rejected');
        update_user_meta($verification->user_id, 'ug_verification_rejection_reason', $reason);
        
        wp_send_json_success(array('message' => 'Verificación rechazada'));
    }
    
    /**
     * Renderizar página de admin para verificaciones pendientes
     */
    public static function render_admin_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_creator_verification';
        
        $pending_verifications = $wpdb->get_results(
            "SELECT v.*, u.display_name, u.user_email, u.user_login 
             FROM $table v
             LEFT JOIN {$wpdb->users} u ON v.user_id = u.ID
             WHERE v.status = 'pending'
             ORDER BY v.submitted_date DESC"
        );
        
        ?>
        <div class="wrap">
            <h1>🌟 Verificaciones de Creadores Pendientes</h1>
            
            <?php if ($pending_verifications && count($pending_verifications) > 0): ?>
                <div class="ug-verifications-grid">
                    <?php foreach ($pending_verifications as $verification): ?>
                        <div class="ug-verification-card" data-verification-id="<?php echo $verification->id; ?>">
                            <div class="verification-header">
                                <h3><?php echo esc_html($verification->display_name); ?></h3>
                                <p class="username">@<?php echo esc_html($verification->user_login); ?></p>
                                <p class="email"><?php echo esc_html($verification->user_email); ?></p>
                                <p class="date">📅 <?php echo date('d/m/Y H:i', strtotime($verification->submitted_date)); ?></p>
                            </div>
                            
                            <div class="verification-photos">
                                <div class="photo-box">
                                    <label>📷 Foto 1</label>
                                    <a href="<?php echo esc_url($verification->photo1_url); ?>" target="_blank">
                                        <img src="<?php echo esc_url($verification->photo1_url); ?>" alt="Foto 1">
                                    </a>
                                </div>
                                
                                <div class="photo-box">
                                    <label>📷 Foto 2</label>
                                    <a href="<?php echo esc_url($verification->photo2_url); ?>" target="_blank">
                                        <img src="<?php echo esc_url($verification->photo2_url); ?>" alt="Foto 2">
                                    </a>
                                </div>
                            </div>
                            
                            <div class="verification-requirements">
                                <strong>✅ Verificar que las fotos contengan:</strong>
                                <ul>
                                    <li>Rostro visible claramente</li>
                                    <li>Papel con: "AportesCaseros.com"</li>
                                    <li>Username: @<?php echo esc_html($verification->user_login); ?></li>
                                    <li>Dos poses diferentes</li>
                                </ul>
                            </div>
                            
                            <div class="verification-actions">
                                <button class="button button-primary button-large ug-approve-creator" 
                                        data-verification-id="<?php echo $verification->id; ?>"
                                        style="background: #4caf50; border-color: #4caf50;">
                                    ✓ Aprobar Verificación
                                </button>
                                
                                <div class="rejection-box" style="margin-top: 15px;">
                                    <label><strong>Rechazar con motivo:</strong></label>
                                    <textarea class="rejection-reason" placeholder="Ej: Las fotos están borrosas, no se ve el papel claramente..." style="width: 100%; height: 80px; margin: 10px 0;"></textarea>
                                    <button class="button button-secondary ug-reject-creator" 
                                            data-verification-id="<?php echo $verification->id; ?>"
                                            style="background: #f44336; color: white; border-color: #f44336;">
                                        ✗ Rechazar
                                    </button>
                                </div>
                            </div>
                            
                            <div class="verification-message"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="notice notice-info">
                    <p>No hay verificaciones pendientes en este momento.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <style>
        .ug-verifications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        
        .ug-verification-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .verification-header {
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .verification-header h3 {
            margin: 0 0 5px;
            color: #333;
        }
        
        .username {
            font-size: 16px;
            color: #667eea;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .email, .date {
            font-size: 14px;
            color: #666;
            margin: 3px 0;
        }
        
        .verification-photos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        
        .photo-box {
            border: 2px solid #eee;
            border-radius: 10px;
            padding: 10px;
        }
        
        .photo-box label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
            color: #667eea;
        }
        
        .photo-box img {
            width: 100%;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .photo-box img:hover {
            transform: scale(1.05);
        }
        
        .verification-requirements {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .verification-requirements ul {
            margin: 10px 0 0 20px;
        }
        
        .verification-requirements li {
            margin: 5px 0;
        }
        
        .verification-actions button {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .rejection-box {
            border-top: 2px solid #eee;
            padding-top: 15px;
        }
        
        .verification-message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 5px;
            display: none;
        }
        
        .verification-message.success {
            background: #d4edda;
            color: #155724;
            display: block;
        }
        
        .verification-message.error {
            background: #f8d7da;
            color: #721c24;
            display: block;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Aprobar verificación
            $('.ug-approve-creator').click(function() {
                var $btn = $(this);
                var verificationId = $btn.data('verification-id');
                var $card = $btn.closest('.ug-verification-card');
                var $message = $card.find('.verification-message');
                
                if (!confirm('¿Aprobar a este usuario como Creador Verificado?')) {
                    return;
                }
                
                $btn.prop('disabled', true).text('⏳ Aprobando...');
                
                $.ajax({
                    url: ugAdminAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ug_approve_creator',
                        nonce: ugAdminAjax.nonce,
                        verification_id: verificationId
                    },
                    success: function(response) {
                        if (response.success) {
                            $message.removeClass('error').addClass('success')
                                .text('✅ ' + response.data.message).show();
                            setTimeout(function() {
                                $card.fadeOut(400, function() { $(this).remove(); });
                            }, 2000);
                        } else {
                            $message.removeClass('success').addClass('error')
                                .text('❌ ' + response.data.message).show();
                            $btn.prop('disabled', false).text('✓ Aprobar Verificación');
                        }
                    }
                });
            });
            
            // Rechazar verificación
            $('.ug-reject-creator').click(function() {
                var $btn = $(this);
                var verificationId = $btn.data('verification-id');
                var $card = $btn.closest('.ug-verification-card');
                var $message = $card.find('.verification-message');
                var reason = $card.find('.rejection-reason').val().trim();
                
                if (!reason) {
                    alert('Debes escribir un motivo de rechazo');
                    return;
                }
                
                if (!confirm('¿Rechazar esta verificación?')) {
                    return;
                }
                
                $btn.prop('disabled', true).text('⏳ Rechazando...');
                
                $.ajax({
                    url: ugAdminAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ug_reject_creator',
                        nonce: ugAdminAjax.nonce,
                        verification_id: verificationId,
                        reason: reason
                    },
                    success: function(response) {
                        if (response.success) {
                            $message.removeClass('error').addClass('success')
                                .text('✅ ' + response.data.message).show();
                            setTimeout(function() {
                                $card.fadeOut(400, function() { $(this).remove(); });
                            }, 2000);
                        } else {
                            $message.removeClass('success').addClass('error')
                                .text('❌ ' + response.data.message).show();
                            $btn.prop('disabled', false).text('✗ Rechazar');
                        }
                    }
                });
            });
        });
        </script>
        <?php
    }
}

UG_Creator_Verification::init();
