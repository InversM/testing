<?php
/**
 * Clase para la moderación en el admin
 */

class UG_Admin_Moderation {
    
    public static function init() {
        add_action('wp_ajax_ug_approve_post', array(__CLASS__, 'ajax_approve_post'));
        add_action('wp_ajax_ug_reject_post', array(__CLASS__, 'ajax_reject_post'));
        add_action('wp_ajax_ug_reject_with_reason', array(__CLASS__, 'ajax_reject_with_reason'));
        add_action('wp_ajax_ug_create_draft', array(__CLASS__, 'ajax_create_draft'));
        add_action('wp_ajax_ug_approve_avatar', array(__CLASS__, 'ajax_approve_avatar'));
        add_action('wp_ajax_ug_reject_avatar', array(__CLASS__, 'ajax_reject_avatar'));
        add_action('wp_ajax_ug_download_post_files', array(__CLASS__, 'ajax_download_post_files'));
    }
    
    // ========== PUBLICACIONES ==========
    
    public static function ajax_approve_post() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $post_id = intval($_POST['post_id']);
        
        if (UG_Database::update_post_status($post_id, 'approved')) {
            wp_send_json_success(array('message' => 'Publicación aprobada'));
        } else {
            wp_send_json_error(array('message' => 'Error al aprobar la publicación'));
        }
    }
    
    public static function ajax_reject_post() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $post_id = intval($_POST['post_id']);
        
        if (UG_Database::delete_post($post_id)) {
            wp_send_json_success(array('message' => 'Publicación rechazada y eliminada'));
        } else {
            wp_send_json_error(array('message' => 'Error al rechazar la publicación'));
        }
    }
    
    /**
     * Rechazar publicación CON motivo (nuevo)
     */
    public static function ajax_reject_with_reason() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $post_id = intval($_POST['post_id']);
        $reason = sanitize_textarea_field($_POST['reason']);
        
        if (empty($reason)) {
            wp_send_json_error(array('message' => 'Debes escribir un motivo de rechazo'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        $updated = $wpdb->update(
            $table,
            array(
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'rejected_date' => current_time('mysql')
            ),
            array('id' => $post_id),
            array('%s', '%s', '%s'),
            array('%d')
        );
        
        if ($updated !== false) {
            // Notificar al usuario (opcional: puedes agregar email)
            wp_send_json_success(array('message' => 'Publicación rechazada. El usuario verá el motivo.'));
        } else {
            wp_send_json_error(array('message' => 'Error al rechazar la publicación'));
        }
    }
    
    /**
     * Crear borrador automático en WordPress (nuevo)
     */
    public static function ajax_create_draft() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $post_id = intval($_POST['post_id']);
        
        // Obtener datos de la publicación
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        $post_data = $wpdb->get_row($wpdb->prepare(
            "SELECT p.*, u.user_login, u.display_name 
             FROM $table p 
             LEFT JOIN {$wpdb->users} u ON p.user_id = u.ID 
             WHERE p.id = %d",
            $post_id
        ));
        
        if (!$post_data) {
            wp_send_json_error(array('message' => 'Publicación no encontrada'));
        }
        
        // Obtener archivos
        $files = UG_Database::get_post_files($post_id);
        
        if (!$files || count($files) === 0) {
            wp_send_json_error(array('message' => 'La publicación no tiene archivos'));
        }
        
        // Crear contenido del post
        $content = '';
        
        // Agregar descripción si existe
        if (!empty($post_data->description)) {
            $content .= wpautop($post_data->description) . "\n\n";
        }
        
        // Agregar imágenes al contenido
        $upload_dir = wp_upload_dir();
        $featured_image_id = null;
        
        foreach ($files as $index => $file) {
            if ($file->file_type === 'image') {
                // Convertir URL a path
                $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file->file_url);
                
                if (file_exists($file_path)) {
                    // Agregar imagen a la biblioteca de medios
                    $attachment = array(
                        'post_mime_type' => mime_content_type($file_path),
                        'post_title' => basename($file_path),
                        'post_content' => '',
                        'post_status' => 'inherit'
                    );
                    
                    $attach_id = wp_insert_attachment($attachment, $file_path);
                    require_once(ABSPATH . 'wp-admin/includes/image.php');
                    $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
                    wp_update_attachment_metadata($attach_id, $attach_data);
                    
                    // Primera imagen como destacada
                    if ($index === 0) {
                        $featured_image_id = $attach_id;
                    }
                    
                    // Agregar imagen al contenido
                    $content .= wp_get_attachment_image($attach_id, 'large') . "\n\n";
                }
            }
        }
        
        // Agregar crédito al usuario
        $content .= '<!-- wp:quote -->' . "\n";
        $content .= '<blockquote class="wp-block-quote">' . "\n";
        $content .= '  <cite><strong>Aporte de</strong>: [ug_author username="' . $post_data->user_login . '"]</cite>' . "\n";
        $content .= '</blockquote>' . "\n";
        $content .= '<!-- /wp:quote -->';
        
        // Crear el post en WordPress
        $wp_post_id = wp_insert_post(array(
            'post_title' => $post_data->title ?: 'Publicación de ' . $post_data->display_name,
            'post_content' => $content,
            'post_status' => 'draft',
            'post_author' => get_current_user_id(), // El admin es el autor
            'post_type' => 'post'
        ));
        
        if (is_wp_error($wp_post_id)) {
            wp_send_json_error(array('message' => 'Error al crear el borrador: ' . $wp_post_id->get_error_message()));
        }
        
        // Asignar imagen destacada
        if ($featured_image_id) {
            set_post_thumbnail($wp_post_id, $featured_image_id);
        }
        
        // Vincular el post de WordPress con la publicación del plugin
        UG_Database::link_wp_post($post_id, $wp_post_id);
        
        // Aprobar la publicación en el plugin
        UG_Database::update_post_status($post_id, 'approved');
        
        // URL del borrador para editarlo
        $edit_url = admin_url('post.php?post=' . $wp_post_id . '&action=edit');
        
        wp_send_json_success(array(
            'message' => 'Borrador creado exitosamente',
            'edit_url' => $edit_url,
            'post_id' => $wp_post_id
        ));
    }
    
    public static function render_posts_page() {
        $pending_posts = UG_Database::get_pending_posts();
        
        ?>
        <div class="wrap">
            <h1>Publicaciones Pendientes de Moderación</h1>
            
            <?php if ($pending_posts && count($pending_posts) > 0): ?>
                <div class="ug-admin-grid">
                    <?php foreach ($pending_posts as $post): ?>
                        <?php $files = UG_Database::get_post_files($post->id); ?>
                        <div class="ug-admin-card" data-item-id="<?php echo $post->id; ?>">
                            <div class="ug-admin-media">
                                <?php if ($files && count($files) > 0): ?>
                                    <div class="ug-admin-media-grid">
                                        <?php foreach ($files as $index => $file): ?>
                                            <?php if ($index < 3): // Mostrar máximo 3 ?>
                                                <div class="ug-media-item">
                                                    <?php if ($file->file_type === 'video'): ?>
                                                        <video src="<?php echo esc_url($file->file_url); ?>" controls></video>
                                                        <span class="ug-media-badge">Video</span>
                                                    <?php else: ?>
                                                        <img src="<?php echo esc_url($file->file_url); ?>" alt="">
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($files) > 3): ?>
                                        <div class="ug-more-files">+<?php echo count($files) - 3; ?> más</div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="ug-admin-info">
                                <h3><?php echo $post->title ? esc_html($post->title) : '(Sin título)'; ?></h3>
                                
                                <?php if ($post->description): ?>
                                    <p class="description"><?php echo esc_html($post->description); ?></p>
                                <?php endif; ?>
                                
                                <div class="ug-admin-meta">
                                    <p><strong>Usuario:</strong> <?php echo esc_html($post->display_name); ?> (<?php echo esc_html($post->user_email); ?>)</p>
                                    <p><strong>Username:</strong> @<?php echo esc_html($post->user_login); ?></p>
                                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($post->created_date)); ?></p>
                                    <p><strong>Archivos:</strong> <?php echo count($files); ?> (<?php 
                                        $video_count = 0;
                                        $image_count = 0;
                                        foreach ($files as $f) {
                                            if ($f->file_type === 'video') $video_count++;
                                            else $image_count++;
                                        }
                                        echo $video_count . ' video(s), ' . $image_count . ' imagen(es)';
                                    ?>)</p>
                                </div>
                                
                                <!-- Formulario de Aprobación/Rechazo -->
                                <div class="ug-moderation-form" style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                                    <h4 style="margin: 0 0 15px; color: #333;">Opciones de Moderación:</h4>
                                    
                                    <!-- Opción 1: Crear Borrador Automático -->
                                    <div style="margin-bottom: 15px; padding: 10px; background: #e8f5e9; border-left: 4px solid #4caf50; border-radius: 3px;">
                                        <button class="button button-primary button-large ug-create-draft-btn" 
                                                data-post-id="<?php echo $post->id; ?>"
                                                style="background: #4caf50; border-color: #4caf50;">
                                            📝 Crear Borrador en WordPress
                                        </button>
                                        <p style="margin: 8px 0 0; color: #666; font-size: 13px;">
                                            Crea automáticamente un borrador con el contenido del usuario. 
                                            Luego podrás editarlo y publicarlo cuando quieras.
                                        </p>
                                    </div>
                                    
                                    <!-- Opción 2: Aprobar Directamente (sin crear borrador) -->
                                    <div style="margin-bottom: 15px; padding: 10px; background: #e3f2fd; border-left: 4px solid #2196f3; border-radius: 3px;">
                                        <button class="button button-primary ug-approve-btn" 
                                                data-item-id="<?php echo $post->id; ?>" 
                                                data-type="post">
                                            ✓ Aprobar (sin crear post)
                                        </button>
                                        <p style="margin: 8px 0 0; color: #666; font-size: 13px;">
                                            Solo marca como aprobado. Úsalo si ya creaste el post manualmente.
                                        </p>
                                    </div>
                                    
                                    <!-- Opción 3: Rechazar con Motivo -->
                                    <div style="padding: 10px; background: #ffebee; border-left: 4px solid #f44336; border-radius: 3px;">
                                        <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #333;">
                                            Rechazar Publicación:
                                        </label>
                                        <textarea class="ug-rejection-reason" 
                                                  placeholder="Escribe el motivo del rechazo (el usuario lo verá)..."
                                                  style="width: 100%; height: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 3px; font-size: 13px; resize: vertical;"></textarea>
                                        <button class="button button-secondary ug-reject-with-reason-btn" 
                                                data-item-id="<?php echo $post->id; ?>" 
                                                data-type="post"
                                                style="margin-top: 8px; background: #f44336; color: white; border-color: #f44336;">
                                            ✗ Rechazar con Motivo
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Acciones Secundarias -->
                                <div class="ug-admin-actions">
                                    <button class="button ug-view-files-btn" data-post-id="<?php echo $post->id; ?>">
                                        👁 Ver Todos los Archivos
                                    </button>
                                    <button class="button button-secondary ug-download-files-btn" data-post-id="<?php echo $post->id; ?>" style="background: #0073aa; color: white;">
                                        📥 Descargar ZIP
                                    </button>
                                </div>
                                
                                <div class="ug-admin-message"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="notice notice-info">
                    <p>No hay publicaciones pendientes de moderación.</p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    // ========== FOTOS DE PERFIL ==========
    
    public static function ajax_approve_avatar() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $photo_id = intval($_POST['photo_id']);
        $s3_url = sanitize_text_field($_POST['s3_url']);
        
        if (empty($s3_url)) {
            wp_send_json_error(array('message' => 'Debes proporcionar la URL de S3'));
        }
        
        if (UG_Database::approve_profile_photo($photo_id, $s3_url)) {
            wp_send_json_success(array('message' => 'Foto de perfil aprobada'));
        } else {
            wp_send_json_error(array('message' => 'Error al aprobar la foto'));
        }
    }
    
    public static function ajax_reject_avatar() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
        }
        
        $photo_id = intval($_POST['photo_id']);
        
        if (UG_Database::reject_profile_photo($photo_id)) {
            wp_send_json_success(array('message' => 'Foto rechazada y eliminada'));
        } else {
            wp_send_json_error(array('message' => 'Error al rechazar la foto'));
        }
    }
    
    public static function render_avatars_page() {
        $pending_photos = UG_Database::get_pending_profile_photos();
        
        ?>
        <div class="wrap">
            <h1>Fotos de Perfil Pendientes</h1>
            
            <div class="notice notice-warning">
                <p><strong>Instrucciones:</strong></p>
                <ol>
                    <li>Descarga la foto temporal del usuario</li>
                    <li>Súbela a tu bucket S3 de AWS</li>
                    <li>Pega la URL pública de S3 en el campo correspondiente</li>
                    <li>Haz clic en "Aprobar con URL de S3"</li>
                </ol>
            </div>
            
            <?php if ($pending_photos && count($pending_photos) > 0): ?>
                <div class="ug-admin-avatars-grid">
                    <?php foreach ($pending_photos as $photo): ?>
                        <div class="ug-admin-avatar-card" data-item-id="<?php echo $photo->id; ?>">
                            <div class="ug-admin-avatar-image">
                                <img src="<?php echo esc_url($photo->temp_photo_url); ?>" alt="Foto de perfil">
                            </div>
                            
                            <div class="ug-admin-avatar-info">
                                <h3><?php echo esc_html($photo->display_name); ?></h3>
                                <p class="username">@<?php echo esc_html($photo->user_login); ?></p>
                                
                                <div class="ug-admin-meta">
                                    <p><strong>Email:</strong> <?php echo esc_html($photo->user_email); ?></p>
                                    <p><strong>Subido:</strong> <?php echo date('d/m/Y H:i', strtotime($photo->upload_date)); ?></p>
                                    <p><strong>URL Temporal:</strong><br>
                                        <a href="<?php echo esc_url($photo->temp_photo_url); ?>" target="_blank" class="ug-temp-url">
                                            <?php echo esc_html(basename($photo->temp_photo_url)); ?>
                                        </a>
                                    </p>
                                </div>
                                
                                <div class="ug-s3-url-input">
                                    <label><strong>URL de S3:</strong></label>
                                    <input type="text" class="ug-s3-url" placeholder="https://tu-bucket.s3.amazonaws.com/avatar-123.jpg">
                                    <small>Pega aquí la URL pública de S3 después de subir la imagen</small>
                                </div>
                                
                                <div class="ug-admin-actions">
                                    <button class="button button-primary ug-approve-avatar-btn" data-item-id="<?php echo $photo->id; ?>">
                                        ✓ Aprobar con URL de S3
                                    </button>
                                    <button class="button button-secondary ug-reject-avatar-btn" data-item-id="<?php echo $photo->id; ?>">
                                        ✗ Rechazar
                                    </button>
                                </div>
                                
                                <div class="ug-admin-message"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="notice notice-info">
                    <p>No hay fotos de perfil pendientes de moderación.</p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Descargar todos los archivos de una publicación en ZIP
     */
    public static function ajax_download_post_files() {
        check_ajax_referer('ug_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos');
        }
        
        $post_id = intval($_GET['post_id']);
        
        // Obtener información de la publicación
        global $wpdb;
        $table_posts = $wpdb->prefix . 'ug_posts';
        $post = $wpdb->get_row($wpdb->prepare(
            "SELECT p.*, u.user_login FROM $table_posts p 
             LEFT JOIN {$wpdb->users} u ON p.user_id = u.ID 
             WHERE p.id = %d",
            $post_id
        ));
        
        if (!$post) {
            wp_die('Publicación no encontrada');
        }
        
        // Obtener archivos
        $files = UG_Database::get_post_files($post_id);
        
        if (!$files || count($files) === 0) {
            wp_die('No hay archivos en esta publicación');
        }
        
        // Crear nombre de archivo ZIP
        $zip_filename = 'publicacion_' . $post_id . '_' . $post->user_login . '_' . date('Ymd') . '.zip';
        $zip_path = sys_get_temp_dir() . '/' . $zip_filename;
        
        // Crear ZIP
        $zip = new ZipArchive();
        if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            wp_die('Error al crear archivo ZIP');
        }
        
        // Agregar archivo de información
        $info_content = "INFORMACIÓN DE LA PUBLICACIÓN\n";
        $info_content .= "================================\n\n";
        $info_content .= "ID: " . $post->id . "\n";
        $info_content .= "Usuario: " . $post->user_login . "\n";
        $info_content .= "Título: " . ($post->title ?: '(sin título)') . "\n";
        $info_content .= "Descripción: " . ($post->description ?: '(sin descripción)') . "\n";
        $info_content .= "Fecha de creación: " . $post->created_date . "\n";
        $info_content .= "Total de archivos: " . count($files) . "\n\n";
        $info_content .= "CÓDIGO PARA WORDPRESS\n";
        $info_content .= "================================\n\n";
        $info_content .= "Usa este shortcode en tu publicación de WordPress:\n\n";
        $info_content .= '[ug_author username="' . $post->user_login . '"]' . "\n\n";
        $info_content .= "O usa este HTML en el editor de bloques:\n\n";
        $info_content .= '<!-- wp:quote -->' . "\n";
        $info_content .= '<blockquote class="wp-block-quote">' . "\n";
        $info_content .= '  <cite><strong>Aporte de</strong>: [ug_author username="' . $post->user_login . '"]</cite>' . "\n";
        $info_content .= '</blockquote>' . "\n";
        $info_content .= '<!-- /wp:quote -->' . "\n";
        
        $zip->addFromString('INFO.txt', $info_content);
        
        // Agregar cada archivo al ZIP
        $upload_dir = wp_upload_dir();
        $counter = 1;
        
        foreach ($files as $file) {
            $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file->file_url);
            
            if (file_exists($file_path)) {
                $extension = pathinfo($file_path, PATHINFO_EXTENSION);
                $file_type_prefix = $file->file_type === 'video' ? 'video' : 'imagen';
                $new_filename = $file_type_prefix . '_' . $counter . '.' . $extension;
                
                $zip->addFile($file_path, $new_filename);
                $counter++;
            }
        }
        
        $zip->close();
        
        // Enviar archivo para descarga
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
        header('Content-Length: ' . filesize($zip_path));
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($zip_path);
        unlink($zip_path); // Eliminar archivo temporal
        
        exit;
    }
}

// Inicializar
UG_Admin_Moderation::init();
