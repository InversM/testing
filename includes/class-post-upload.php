<?php
/**
 * Clase para manejar la creación de publicaciones
 */

class UG_Post_Upload {
    
    public static function init() {
        add_action('wp_ajax_ug_create_post', array(__CLASS__, 'ajax_create_post'));
    }
    
    public static function ajax_create_post() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Debes iniciar sesión'));
        }
        
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
        
        // Validar que haya archivos
        if (empty($_FILES['files'])) {
            wp_send_json_error(array('message' => 'Debes subir al menos un archivo'));
        }
        
        $files = $_FILES['files'];
        $file_count = count($files['name']);
        
        // Validar número de archivos (máximo 5)
        if ($file_count > 5) {
            wp_send_json_error(array('message' => 'Máximo 5 archivos por publicación'));
        }
        
        if ($file_count < 1) {
            wp_send_json_error(array('message' => 'Debes subir al menos un archivo'));
        }
        
        // Validar tipos de archivos y contar videos
        $video_count = 0;
        $allowed_image_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
        $allowed_video_types = array('video/mp4', 'video/webm', 'video/ogg', 'video/quicktime');
        
        for ($i = 0; $i < $file_count; $i++) {
            $file_type = $files['type'][$i];
            
            if (in_array($file_type, $allowed_video_types)) {
                $video_count++;
            } elseif (!in_array($file_type, $allowed_image_types)) {
                wp_send_json_error(array('message' => 'Tipo de archivo no permitido: ' . $files['name'][$i]));
            }
        }
        
        // Validar máximo 2 videos
        if ($video_count > 2) {
            wp_send_json_error(array('message' => 'Máximo 2 videos por publicación'));
        }
        
        // Crear la publicación
        $user_id = get_current_user_id();
        $post_id = UG_Database::insert_post($user_id, $title, $description);
        
        if (!$post_id) {
            wp_send_json_error(array('message' => 'Error al crear la publicación'));
        }
        
        // Subir archivos
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        
        $uploaded_files = array();
        $upload_overrides = array('test_form' => false, 'test_type' => true);
        
        for ($i = 0; $i < $file_count; $i++) {
            // Crear array de archivo individual
            $file = array(
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            );
            
            // Validar tamaño
            $max_size = in_array($file['type'], $allowed_video_types) ? 50 * 1024 * 1024 : 5 * 1024 * 1024; // 50MB para videos, 5MB para imágenes
            
            if ($file['size'] > $max_size) {
                UG_Database::delete_post($post_id);
                wp_send_json_error(array('message' => 'Archivo muy grande: ' . $file['name'] . '. Máximo ' . ($max_size / 1024 / 1024) . 'MB'));
            }
            
            // Subir archivo
            $uploaded_file = wp_handle_upload($file, $upload_overrides);
            
            if (isset($uploaded_file['error'])) {
                UG_Database::delete_post($post_id);
                wp_send_json_error(array('message' => 'Error al subir: ' . $file['name']));
            }
            
            // Determinar tipo de archivo
            $file_type = in_array($files['type'][$i], $allowed_video_types) ? 'video' : 'image';
            
            // Guardar en la base de datos
            UG_Database::insert_post_file($post_id, $uploaded_file['url'], $file_type, $i);
            
            $uploaded_files[] = array(
                'url' => $uploaded_file['url'],
                'type' => $file_type
            );
        }
        
        wp_send_json_success(array(
            'message' => 'Publicación creada exitosamente. Está pendiente de aprobación.',
            'files' => $uploaded_files
        ));
    }
    
    public static function render_create_post_form() {
        if (!is_user_logged_in()) {
            return '<p>Debes <a href="' . home_url('/iniciar-sesion/') . '">iniciar sesión</a> para crear publicaciones.</p>';
        }
        
        $current_user = wp_get_current_user();
        $user_type = get_user_meta($current_user->ID, 'ug_user_type', true) ?: 'normal';
        $is_verified = get_user_meta($current_user->ID, 'ug_creator_verified', true) === 'yes';
        $verification_status = get_user_meta($current_user->ID, 'ug_verification_status', true);
        
        // Restricción: Solo creadores verificados pueden subir
        if ($user_type === 'normal' || ($user_type === 'creator' && !$is_verified)) {
            ob_start();
            ?>
            <div class="ug-access-denied">
                <div class="denied-icon">🔒</div>
                <h2>Acceso Restringido</h2>
                
                <?php if ($user_type === 'normal'): ?>
                    <p>Solo los <strong>Creadores Verificados</strong> pueden subir publicaciones.</p>
                    <div class="access-info">
                        <h3>¿Quieres convertirte en Creador?</h3>
                        <p>Como creador verificado podrás:</p>
                        <ul>
                            <li>✅ Subir tus propias publicaciones</li>
                            <li>✅ Tener una insignia verificada en tu perfil</li>
                            <li>✅ Aparecer en la sección de creadores</li>
                        </ul>
                        <a href="<?php echo home_url('/mi-dashboard/'); ?>" class="ug-button ug-button-primary">
                            ⭐ Convertirme en Creador
                        </a>
                    </div>
                <?php elseif ($verification_status === 'pending'): ?>
                    <p>Tu solicitud de verificación está <strong>pendiente de revisión</strong>.</p>
                    <div class="access-info">
                        <p>⏳ El equipo está revisando tus fotos de verificación. Te notificaremos pronto.</p>
                        <p>Mientras tanto, puedes:</p>
                        <ul>
                            <li>Comentar en publicaciones</li>
                            <li>Dar like a contenido</li>
                            <li>Explorar la comunidad</li>
                        </ul>
                        <a href="<?php echo home_url('/mi-dashboard/'); ?>" class="ug-button">
                            Ver Mi Dashboard
                        </a>
                    </div>
                <?php elseif ($verification_status === 'rejected'): ?>
                    <?php $rejection_reason = get_user_meta($current_user->ID, 'ug_verification_rejection_reason', true); ?>
                    <p>Tu solicitud de verificación fue <strong>rechazada</strong>.</p>
                    <div class="access-info access-error">
                        <h3>❌ Motivo del rechazo:</h3>
                        <p><?php echo esc_html($rejection_reason); ?></p>
                        <p>Puedes intentar de nuevo corrigiendo los problemas mencionados.</p>
                        <a href="<?php echo home_url('/mi-dashboard/'); ?>" class="ug-button ug-button-primary">
                            Intentar de Nuevo
                        </a>
                    </div>
                <?php else: ?>
                    <p>Necesitas <strong>completar tu verificación</strong> para poder subir contenido.</p>
                    <div class="access-info">
                        <h3>Completa tu Verificación</h3>
                        <p>Necesitas subir 2 fotos para verificar tu identidad:</p>
                        <ul>
                            <li>📷 Foto 1: Sosteniendo papel con "AportesCaseros.com" + tu username</li>
                            <li>📷 Foto 2: Misma información, pose diferente</li>
                        </ul>
                        <a href="<?php echo home_url('/mi-dashboard/'); ?>" class="ug-button ug-button-primary">
                            Completar Verificación
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <style>
            .ug-access-denied {
                max-width: 600px;
                margin: 50px auto;
                text-align: center;
                padding: 40px;
                background: white;
                border-radius: 15px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            }
            
            .denied-icon {
                font-size: 80px;
                margin-bottom: 20px;
            }
            
            .ug-access-denied h2 {
                color: #333;
                margin-bottom: 15px;
            }
            
            .access-info {
                background: #f5f5f5;
                padding: 25px;
                border-radius: 10px;
                margin: 25px 0;
                text-align: left;
            }
            
            .access-error {
                background: #ffebee;
                border-left: 4px solid #f44336;
            }
            
            .access-info h3 {
                margin-top: 0;
                color: #667eea;
            }
            
            .access-info ul {
                margin: 15px 0;
                padding-left: 20px;
            }
            
            .access-info li {
                margin: 10px 0;
            }
            
            .ug-button {
                display: inline-block;
                padding: 15px 30px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 10px;
                font-weight: bold;
                margin-top: 15px;
                transition: all 0.3s;
            }
            
            .ug-button:hover {
                background: #5568d3;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(102,126,234,0.3);
            }
            
            .ug-button-primary {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }
            </style>
            <?php
            return ob_get_clean();
        }
        
        // Si es creador verificado, mostrar el formulario
        $stats = UG_Database::get_user_post_stats($current_user->ID);
        
        ob_start();
        ?>
        <div class="ug-upload-wrapper">
            <div class="ug-user-info">
                <h3>
                    Bienvenido, <?php echo esc_html($current_user->display_name); ?>!
                    <span class="verified-badge-inline">✨ Verificado</span>
                </h3>
                <p>
                    <a href="<?php echo home_url('/mi-dashboard/'); ?>">Mi Dashboard</a> | 
                    <a href="<?php echo get_author_posts_url($current_user->ID); ?>">Ver mi perfil</a> | 
                    <a href="#" id="ug-logout-link">Cerrar sesión</a>
                </p>
                
                <?php if ($stats): ?>
                <div class="ug-stats">
                    <p><strong>Tus estadísticas:</strong></p>
                    <ul>
                        <li>Publicaciones aprobadas: <?php echo $stats->approved_posts; ?></li>
                        <li>Publicaciones pendientes: <?php echo $stats->pending_posts; ?></li>
                        <li>Total: <?php echo $stats->total_posts; ?></li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            
            <form id="ug-create-post-form" class="ug-form" enctype="multipart/form-data">
                <h2>Crear Nueva Publicación</h2>
                
                <div class="ug-form-group">
                    <label for="post_files">Seleccionar Archivos *</label>
                    <input type="file" id="post_files" name="files[]" accept="image/*,video/*" multiple required>
                    <small>
                        • Máximo 5 archivos<br>
                        • Máximo 2 videos (resto serán fotos)<br>
                        • Imágenes: JPG, PNG, GIF, WEBP (máx 5MB c/u)<br>
                        • Videos: MP4, WEBM (máx 50MB c/u)
                    </small>
                </div>
                
                <div class="ug-files-preview"></div>
                
                <div class="ug-form-group">
                    <label for="post_title">Título</label>
                    <input type="text" id="post_title" name="title" maxlength="200">
                </div>
                
                <div class="ug-form-group">
                    <label for="post_description">Descripción</label>
                    <textarea id="post_description" name="description" rows="4"></textarea>
                </div>
                
                <div class="ug-form-message"></div>
                
                <button type="submit" class="ug-button">Crear Publicación</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Inicializar
UG_Post_Upload::init();
