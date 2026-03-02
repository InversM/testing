<?php
/**
 * Shortcodes del plugin
 */

// Shortcode para formulario de registro
add_shortcode('ug_register_form', array('UG_User_Management', 'render_register_form'));

// Shortcode para formulario de login
add_shortcode('ug_login_form', array('UG_User_Management', 'render_login_form'));

// Shortcode para formulario de crear publicación
add_shortcode('ug_create_post_form', array('UG_Post_Upload', 'render_create_post_form'));

// Shortcode para editar perfil
add_shortcode('ug_edit_profile_form', array('UG_User_Profile', 'render_edit_profile_form'));

// Shortcode para ver mis publicaciones
add_shortcode('ug_my_publications', 'ug_render_my_publications');

function ug_render_my_publications() {
    if (!is_user_logged_in()) {
        return '<p>Debes <a href="' . home_url('/iniciar-sesion/') . '">iniciar sesión</a> para ver tus publicaciones.</p>';
    }
    
    $user_id = get_current_user_id();
    
    // Obtener todas las publicaciones del usuario
    global $wpdb;
    $table = $wpdb->prefix . 'ug_posts';
    $posts = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table WHERE user_id = %d ORDER BY created_date DESC",
        $user_id
    ));
    
    ob_start();
    ?>
    <div class="ug-my-publications-wrapper">
        <h2>Mis Publicaciones</h2>
        
        <?php if ($posts && count($posts) > 0): ?>
            <div class="ug-publications-list">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $files = UG_Database::get_post_files($post->id);
                    $status_class = '';
                    $status_label = '';
                    $status_color = '';
                    $status_icon = '';
                    
                    switch ($post->status) {
                        case 'pending':
                            $status_class = 'status-pending';
                            $status_label = 'En Revisión';
                            $status_color = '#ff9800';
                            $status_icon = '⏳';
                            break;
                        case 'approved':
                            $status_class = 'status-approved';
                            $status_label = 'Aprobada';
                            $status_color = '#4caf50';
                            $status_icon = '✓';
                            break;
                        case 'rejected':
                            $status_class = 'status-rejected';
                            $status_label = 'Rechazada';
                            $status_color = '#f44336';
                            $status_icon = '✗';
                            break;
                    }
                    ?>
                    
                    <div class="ug-publication-card <?php echo $status_class; ?>" style="margin-bottom: 20px; padding: 20px; border: 2px solid <?php echo $status_color; ?>; border-radius: 8px; background: white;">
                        <!-- Header con Estado -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h3 style="margin: 0; color: #333;">
                                <?php echo $post->title ? esc_html($post->title) : '(Sin título)'; ?>
                            </h3>
                            <span style="display: inline-block; padding: 8px 16px; background: <?php echo $status_color; ?>; color: white; border-radius: 20px; font-size: 14px; font-weight: bold;">
                                <?php echo $status_icon; ?> <?php echo $status_label; ?>
                            </span>
                        </div>
                        
                        <!-- Preview de Archivos -->
                        <?php if ($files && count($files) > 0): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; margin-bottom: 15px;">
                            <?php foreach (array_slice($files, 0, 4) as $file): ?>
                                <div style="position: relative; padding-top: 100%; overflow: hidden; border-radius: 4px;">
                                    <?php if ($file->file_type === 'video'): ?>
                                        <video src="<?php echo esc_url($file->file_url); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;"></video>
                                    <?php else: ?>
                                        <img src="<?php echo esc_url($file->file_url); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Descripción -->
                        <?php if ($post->description): ?>
                        <p style="color: #666; margin-bottom: 15px;">
                            <?php echo esc_html(wp_trim_words($post->description, 30)); ?>
                        </p>
                        <?php endif; ?>
                        
                        <!-- Información según Estado -->
                        <?php if ($post->status === 'pending'): ?>
                            <div style="background: #fff3cd; padding: 12px; border-radius: 4px; border-left: 4px solid #ff9800;">
                                <p style="margin: 0; color: #856404;">
                                    <strong>Estado:</strong> Tu publicación está siendo revisada por el equipo. 
                                    Te notificaremos cuando sea aprobada o si necesitamos que hagas algún cambio.
                                </p>
                            </div>
                        <?php elseif ($post->status === 'rejected'): ?>
                            <div style="background: #ffebee; padding: 12px; border-radius: 4px; border-left: 4px solid #f44336;">
                                <p style="margin: 0 0 8px; color: #c62828; font-weight: bold;">
                                    Motivo del rechazo:
                                </p>
                                <p style="margin: 0; color: #d32f2f;">
                                    <?php echo esc_html($post->rejection_reason ?: 'No se especificó un motivo.'); ?>
                                </p>
                            </div>
                        <?php elseif ($post->status === 'approved'): ?>
                            <?php
                            // Buscar si hay un post de WordPress vinculado
                            if ($post->wp_post_id) {
                                $wp_post = get_post($post->wp_post_id);
                                if ($wp_post && $wp_post->post_status === 'publish') {
                                    $post_url = get_permalink($post->wp_post_id);
                                    ?>
                                    <div style="background: #e8f5e9; padding: 12px; border-radius: 4px; border-left: 4px solid #4caf50;">
                                        <p style="margin: 0 0 10px; color: #2e7d32;">
                                            <strong>¡Publicado!</strong> Tu contenido ya está visible en el blog.
                                        </p>
                                        <a href="<?php echo esc_url($post_url); ?>" target="_blank" class="button button-primary" style="background: #4caf50; border-color: #4caf50; text-decoration: none;">
                                            Ver Publicación →
                                        </a>
                                    </div>
                                    <?php
                                } else {
                                    ?>
                                    <div style="background: #e3f2fd; padding: 12px; border-radius: 4px; border-left: 4px solid #2196f3;">
                                        <p style="margin: 0; color: #1565c0;">
                                            Tu publicación fue aprobada y pronto estará disponible en el blog.
                                        </p>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        <?php endif; ?>
                        
                        <!-- Meta Info -->
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; font-size: 13px; color: #999;">
                            <span>📅 Enviada el <?php echo date('d/m/Y H:i', strtotime($post->created_date)); ?></span>
                            <span style="margin-left: 15px;">📎 <?php echo count($files); ?> archivo(s)</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; background: #f5f5f5; border-radius: 8px;">
                <p style="font-size: 18px; color: #666; margin-bottom: 20px;">
                    Aún no has creado ninguna publicación.
                </p>
                <a href="<?php echo home_url('/crear-publicacion/'); ?>" class="button button-primary button-large">
                    Crear Mi Primera Publicación
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <style>
    .ug-my-publications-wrapper {
        max-width: 900px;
        margin: 0 auto;
        padding: 20px;
    }
    .ug-publication-card {
        transition: box-shadow 0.3s;
    }
    .ug-publication-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    </style>
    <?php
    return ob_get_clean();
}

// Shortcode para verificación de email
add_shortcode('ug_verify_email', array('UG_Email_Verification', 'render_verification_page'));

// Shortcode para vincular autor en posts de WordPress
add_shortcode('ug_author', 'ug_author_link_shortcode');

function ug_author_link_shortcode($atts) {
    $atts = shortcode_atts(array(
        'username' => ''
    ), $atts);
    
    if (empty($atts['username'])) {
        return '(usuario no especificado)';
    }
    
    $user = get_user_by('login', $atts['username']);
    
    if (!$user) {
        return esc_html($atts['username']);
    }
    
    // Incrementar contador de publicaciones de WordPress para este usuario
    ug_increment_wp_post_count($user->ID);
    
    $author_url = get_author_posts_url($user->ID);
    $display_name = $user->display_name;
    
    return '<a href="' . esc_url($author_url) . '">' . esc_html($display_name) . '</a>';
}

/**
 * Incrementar contador de posts de WordPress por usuario
 * Esto se usa para estadísticas en el perfil
 */
function ug_increment_wp_post_count($user_id) {
    // Solo contar una vez por post
    global $post;
    if (!$post) return;
    
    $counted_key = 'ug_wp_post_counted_' . $post->ID;
    
    if (get_transient($counted_key)) {
        return; // Ya se contó en esta carga
    }
    
    // Marcar como contado (válido por 1 hora)
    set_transient($counted_key, true, HOUR_IN_SECONDS);
    
    // Guardar en user meta
    $current_count = get_user_meta($user_id, 'ug_wp_posts_count', true);
    $current_count = $current_count ? intval($current_count) : 0;
    
    // Verificar si este post ya fue contado permanentemente
    $counted_posts = get_user_meta($user_id, 'ug_wp_posts_ids', true);
    $counted_posts = $counted_posts ? explode(',', $counted_posts) : array();
    
    if (!in_array($post->ID, $counted_posts)) {
        // Agregar este post a la lista
        $counted_posts[] = $post->ID;
        update_user_meta($user_id, 'ug_wp_posts_ids', implode(',', $counted_posts));
        
        // Incrementar contador
        update_user_meta($user_id, 'ug_wp_posts_count', $current_count + 1);
    }
}

// Shortcode para galería pública de publicaciones
add_shortcode('ug_gallery', 'ug_render_public_gallery');

function ug_render_public_gallery($atts) {
    $atts = shortcode_atts(array(
        'limit' => 12,
        'user_id' => null
    ), $atts);
    
    $posts = UG_Database::get_approved_posts($atts['user_id']);
    
    if (!$posts || count($posts) == 0) {
        return '<p class="ug-no-posts">No hay publicaciones para mostrar.</p>';
    }
    
    // Limitar número de publicaciones
    if ($atts['limit'] > 0) {
        $posts = array_slice($posts, 0, intval($atts['limit']));
    }
    
    ob_start();
    ?>
    <div class="ug-public-gallery">
        <div class="ug-posts-grid">
            <?php foreach ($posts as $post): ?>
                <?php 
                $files = UG_Database::get_post_files($post->id);
                $first_file = $files[0];
                ?>
                <div class="ug-post-card">
                    <div class="ug-post-media">
                        <?php if ($first_file->file_type === 'video'): ?>
                            <video src="<?php echo esc_url($first_file->file_url); ?>" controls></video>
                        <?php else: ?>
                            <img src="<?php echo esc_url($first_file->file_url); ?>" alt="<?php echo esc_attr($post->title); ?>">
                        <?php endif; ?>
                        
                        <?php if (count($files) > 1): ?>
                        <div class="ug-post-count">+<?php echo count($files) - 1; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($post->title || $post->description): ?>
                    <div class="ug-post-content">
                        <?php if ($post->title): ?>
                            <h3><?php echo esc_html($post->title); ?></h3>
                        <?php endif; ?>
                        <?php if ($post->description): ?>
                            <p><?php echo esc_html(wp_trim_words($post->description, 20)); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="ug-post-footer">
                        <?php if (isset($post->display_name)): ?>
                            <span class="ug-post-author">
                                <a href="<?php echo get_author_posts_url($post->user_id); ?>">
                                    <?php echo esc_html($post->display_name); ?>
                                </a>
                            </span>
                        <?php endif; ?>
                        <span class="ug-post-date"><?php echo date('d/m/Y', strtotime($post->approved_date)); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
