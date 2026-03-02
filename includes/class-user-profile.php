<?php
/**
 * Clase para manejar perfiles de usuario
 * VERSIÓN 2.1 - Usa la estructura /author/ nativa de WordPress
 */

class UG_User_Profile {
    
    public static function init() {
        // Interceptar la carga del template de autor
        add_filter('template_include', array(__CLASS__, 'author_template_override'), 99);
        add_action('pre_get_posts', array(__CLASS__, 'modify_author_query'));
    }
    
    /**
     * Sobrescribir completamente el template de autor
     */
    public static function author_template_override($template) {
        if (is_author()) {
            // Cargar nuestro template personalizado
            self::load_custom_author_template();
            exit; // Importante: detener la ejecución de WordPress
        }
        return $template;
    }
    
    /**
     * Modificar query de autor para no mostrar posts de WordPress
     */
    public static function modify_author_query($query) {
        if (is_author() && $query->is_main_query()) {
            // No mostrar posts de WordPress en la página de autor
            $query->set('post_type', 'ug_no_posts');
        }
    }
    
    /**
     * Cargar template personalizado completo
     */
    public static function load_custom_author_template() {
        $author = get_queried_object();
        
        if (!$author || !isset($author->user_login)) {
            wp_redirect(home_url());
            exit;
        }
        
        // Renderizar perfil con header y footer
        self::render_profile_page($author->user_login);
    }
    
    public static function get_user_avatar_url($user_id) {
        $photo = UG_Database::get_user_profile_photo($user_id);
        
        if ($photo && !empty($photo->approved_photo_url)) {
            return $photo->approved_photo_url;
        }
        
        // Avatar por defecto
        return UG_PLUGIN_URL . 'assets/images/default-avatar.png';
    }
    
    public static function render_profile_page($username) {
        $user = get_user_by('login', $username);
        
        if (!$user) {
            wp_redirect(home_url());
            exit;
        }
        
        get_header();
        
        $posts = UG_Database::get_approved_posts($user->ID);
        $stats = UG_Database::get_user_post_stats($user->ID);
        $avatar_url = self::get_user_avatar_url($user->ID);
        $description = get_user_meta($user->ID, 'ug_user_description', true);
        $wp_posts_count = get_user_meta($user->ID, 'ug_wp_posts_count', true);
        $wp_posts_count = $wp_posts_count ? intval($wp_posts_count) : 0;
        
        // Obtener estado de verificación
        $user_type = get_user_meta($user->ID, 'ug_user_type', true) ?: 'normal';
        $is_verified = get_user_meta($user->ID, 'ug_creator_verified', true) === 'yes';
        
        ?>
        <div class="ug-profile-page">
            <div class="ug-profile-header">
                <div class="ug-profile-avatar">
                    <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($user->display_name); ?>">
                    <?php if ($is_verified): ?>
                        <!-- INSIGNIA VERIFICADA ESTILO FACEBOOK/TWITTER PLATINADO -->
                        <div class="ug-verified-badge-profile" title="Creador Verificado">
                            <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Círculo exterior con gradiente platinado-azul -->
                                <circle cx="14" cy="14" r="13.5" fill="url(#platinumGradient)" stroke="url(#strokeGradient)" stroke-width="1"/>
                                
                                <!-- Check blanco -->
                                <path d="M8 14L12 18L20 10" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                
                                <!-- Gradientes -->
                                <defs>
                                    <!-- Gradiente principal platinado-azul -->
                                    <linearGradient id="platinumGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:#2563EB;stop-opacity:1" />
                                        <stop offset="50%" style="stop-color:#7C3AED;stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:#2563EB;stop-opacity:1" />
                                    </linearGradient>
                                    
                                    <!-- Gradiente del borde -->
                                    <linearGradient id="strokeGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:#1E40AF;stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:#5B21B6;stop-opacity:1" />
                                    </linearGradient>
                                    
                                    <!-- Brillo superior -->
                                    <radialGradient id="shine">
                                        <stop offset="0%" style="stop-color:#FFFFFF;stop-opacity:0.4" />
                                        <stop offset="70%" style="stop-color:#FFFFFF;stop-opacity:0" />
                                    </radialGradient>
                                </defs>
                                
                                <!-- Capa de brillo -->
                                <ellipse cx="14" cy="9" rx="10" ry="6" fill="url(#shine)"/>
                            </svg>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="ug-profile-info">
                    <h1>
                        <?php echo esc_html($user->display_name); ?>
                        <?php if ($is_verified): ?>
                            <span class="ug-verified-text-profile">
                                <svg width="20" height="20" viewBox="0 0 20 20" style="vertical-align: middle; margin-left: 8px;">
                                    <!-- Círculo azul-platinado -->
                                    <circle cx="10" cy="10" r="9.5" fill="url(#platinumGradientInline)" stroke="url(#strokeGradientInline)" stroke-width="1"/>
                                    <!-- Check blanco -->
                                    <path d="M6 10L9 13L14 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <!-- Gradientes -->
                                    <defs>
                                        <linearGradient id="platinumGradientInline" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#2563EB;stop-opacity:1" />
                                            <stop offset="50%" style="stop-color:#7C3AED;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#2563EB;stop-opacity:1" />
                                        </linearGradient>
                                        <linearGradient id="strokeGradientInline" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#1E40AF;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#5B21B6;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                </svg>
                            </span>
                        <?php endif; ?>
                    </h1>
                    <p class="ug-username">@<?php echo esc_html($user->user_login); ?></p>
                    
                    <?php if ($description): ?>
                    <p class="ug-user-bio"><?php echo esc_html($description); ?></p>
                    <?php endif; ?>
                    
                    <p class="ug-member-since">Miembro desde: <?php echo date('F Y', strtotime($user->user_registered)); ?></p>
                </div>
            </div>
            
            <?php if ($wp_posts_count > 0 || ($stats && $stats->pending_posts > 0)): ?>
            <div class="ug-profile-stats">
                <?php if ($wp_posts_count > 0): ?>
                <div class="ug-stat">
                    <span class="ug-stat-number"><?php echo $wp_posts_count; ?></span>
                    <span class="ug-stat-label">Publicaciones</span>
                </div>
                <?php endif; ?>
                
                <?php if ($stats && get_current_user_id() == $user->ID && $stats->pending_posts > 0): ?>
                <div class="ug-stat">
                    <span class="ug-stat-number"><?php echo $stats->pending_posts; ?></span>
                    <span class="ug-stat-label">Pendientes</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="ug-profile-posts">
                <h2>Publicaciones</h2>
                
                <?php 
                // Obtener TODOS los posts publicados de WordPress
                $all_posts = get_posts(array(
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                    'orderby' => 'date',
                    'order' => 'DESC'
                ));
                
                // Filtrar solo los que tengan el shortcode de ESTE usuario
                $wp_posts_with_author = array();
                foreach ($all_posts as $wp_post) {
                    // Buscar si el contenido tiene el shortcode con este usuario
                    $pattern = '/\[ug_author\s+username=["\']?' . preg_quote($user->user_login, '/') . '["\']?\]/';
                    if (preg_match($pattern, $wp_post->post_content)) {
                        $wp_posts_with_author[] = $wp_post;
                    }
                }
                
                $has_wp_posts = count($wp_posts_with_author) > 0;
                ?>
                
                <?php if ($has_wp_posts): ?>
                    <div class="ug-posts-grid">
                        <?php 
                        // Mostrar SOLO posts de WordPress
                        foreach ($wp_posts_with_author as $wp_post):
                            $thumbnail = get_the_post_thumbnail_url($wp_post->ID, 'medium');
                            if (!$thumbnail) {
                                $thumbnail = UG_PLUGIN_URL . 'assets/images/default-avatar.png';
                            }
                        ?>
                            <div class="ug-post-card" data-type="wordpress">
                                <div class="ug-post-media">
                                    <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php echo esc_attr($wp_post->post_title); ?>">
                                </div>
                                
                                <div class="ug-post-content">
                                    <h3><?php echo esc_html($wp_post->post_title); ?></h3>
                                    <p><?php echo esc_html(wp_trim_words($wp_post->post_excerpt ?: $wp_post->post_content, 20)); ?></p>
                                </div>
                                
                                <div class="ug-post-footer">
                                    <span class="ug-post-date"><?php echo get_the_date('d/m/Y', $wp_post->ID); ?></span>
                                    <a href="<?php echo get_permalink($wp_post->ID); ?>" target="_blank">Ver publicación</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="ug-no-posts">Este usuario aún no tiene publicaciones.</p>
                <?php endif; ?>
            </div>
            
            <?php if (get_current_user_id() == $user->ID): ?>
            <div class="ug-profile-actions">
                <a href="<?php echo home_url('/crear-publicacion/'); ?>" class="ug-button">Crear Nueva Publicación</a>
                <a href="<?php echo home_url('/editar-perfil/'); ?>" class="ug-button ug-button-secondary">Editar Perfil</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Modal para ver publicación completa -->
        <div id="ug-post-modal" class="ug-modal" style="display:none;">
            <div class="ug-modal-overlay"></div>
            <div class="ug-modal-content">
                <button class="ug-modal-close">&times;</button>
                <div id="ug-modal-body"></div>
            </div>
        </div>
        <?php
        
        get_footer();
    }
    
    public static function render_edit_profile_form() {
        if (!is_user_logged_in()) {
            return '<p>Debes <a href="' . home_url('/iniciar-sesion/') . '">iniciar sesión</a> para editar tu perfil.</p>';
        }
        
        $current_user = wp_get_current_user();
        $description = get_user_meta($current_user->ID, 'ug_user_description', true);
        $avatar_url = self::get_user_avatar_url($current_user->ID);
        
        ob_start();
        ?>
        <div class="ug-edit-profile-wrapper">
            <div class="ug-user-info">
                <h3>Editar Perfil</h3>
                <p>
                    <a href="<?php echo get_author_posts_url($current_user->ID); ?>">Ver mi perfil público</a> | 
                    <a href="<?php echo home_url('/crear-publicacion/'); ?>">Crear publicación</a> | 
                    <a href="#" id="ug-logout-link">Cerrar sesión</a>
                </p>
            </div>
            
            <div class="ug-edit-profile-sections">
                <!-- Sección de Foto de Perfil -->
                <div class="ug-form ug-profile-photo-section">
                    <h2>Foto de Perfil</h2>
                    
                    <div class="ug-current-avatar">
                        <img src="<?php echo esc_url($avatar_url); ?>" alt="Avatar actual" id="current-avatar-preview">
                    </div>
                    
                    <form id="ug-avatar-form" enctype="multipart/form-data">
                        <div class="ug-form-group">
                            <label for="avatar_file">Cambiar Foto de Perfil</label>
                            <input type="file" id="avatar_file" name="avatar" accept="image/jpeg,image/png">
                            <small>Solo JPG o PNG. Máximo 2MB. La foto pasará por moderación antes de mostrarse.</small>
                        </div>
                        
                        <div class="ug-avatar-preview" style="display:none;">
                            <img id="avatar-preview-image" src="" alt="Vista previa">
                        </div>
                        
                        <div class="ug-form-message"></div>
                        
                        <button type="submit" class="ug-button">Subir Nueva Foto</button>
                    </form>
                </div>
                
                <!-- Sección de Información Personal -->
                <div class="ug-form ug-profile-info-section">
                    <h2>Información Personal</h2>
                    
                    <form id="ug-profile-form">
                        <div class="ug-form-group">
                            <label for="display_name">Nombre a Mostrar *</label>
                            <input type="text" id="display_name" name="display_name" value="<?php echo esc_attr($current_user->display_name); ?>" required>
                        </div>
                        
                        <div class="ug-form-group">
                            <label for="description">Descripción / Bio</label>
                            <textarea id="description" name="description" rows="4"><?php echo esc_textarea($description); ?></textarea>
                            <small>Cuéntanos algo sobre ti</small>
                        </div>
                        
                        <div class="ug-form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" value="<?php echo esc_attr($current_user->user_email); ?>" required>
                        </div>
                        
                        <div class="ug-form-message"></div>
                        
                        <button type="submit" class="ug-button">Guardar Cambios</button>
                    </form>
                </div>
                
                <!-- Sección de Cambiar Contraseña -->
                <div class="ug-form ug-password-section">
                    <h2>Cambiar Contraseña</h2>
                    
                    <form id="ug-password-form">
                        <div class="ug-form-group">
                            <label for="current_password">Contraseña Actual *</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        
                        <div class="ug-form-group">
                            <label for="new_password">Nueva Contraseña *</label>
                            <input type="password" id="new_password" name="new_password">
                            <small>Mínimo 6 caracteres</small>
                        </div>
                        
                        <div class="ug-form-group">
                            <label for="confirm_password">Confirmar Nueva Contraseña *</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                        
                        <div class="ug-form-message"></div>
                        
                        <button type="submit" class="ug-button">Cambiar Contraseña</button>
                    </form>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Inicializar
add_action('init', array('UG_User_Profile', 'init'));

// AJAX para ver publicación completa
add_action('wp_ajax_ug_get_post', 'ug_ajax_get_post');
add_action('wp_ajax_nopriv_ug_get_post', 'ug_ajax_get_post');

function ug_ajax_get_post() {
    $post_id = intval($_POST['post_id']);
    
    global $wpdb;
    $table = $wpdb->prefix . 'ug_posts';
    $post = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d AND status = 'approved'", $post_id));
    
    if (!$post) {
        wp_send_json_error(array('message' => 'Publicación no encontrada'));
    }
    
    $files = UG_Database::get_post_files($post_id);
    
    ob_start();
    ?>
    <div class="ug-post-full">
        <?php if ($post->title): ?>
            <h2><?php echo esc_html($post->title); ?></h2>
        <?php endif; ?>
        
        <div class="ug-post-media-grid">
            <?php foreach ($files as $file): ?>
                <div class="ug-media-item">
                    <?php if ($file->file_type === 'video'): ?>
                        <video src="<?php echo esc_url($file->file_url); ?>" controls></video>
                    <?php else: ?>
                        <img src="<?php echo esc_url($file->file_url); ?>" alt="">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($post->description): ?>
            <p class="ug-post-description"><?php echo nl2br(esc_html($post->description)); ?></p>
        <?php endif; ?>
        
        <p class="ug-post-date-full">Publicado el <?php echo date('d/m/Y H:i', strtotime($post->approved_date)); ?></p>
    </div>
    <?php
    
    wp_send_json_success(array('html' => ob_get_clean()));
}
