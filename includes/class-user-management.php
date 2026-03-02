<?php
/**
 * Clase para manejar registro y login de usuarios
 */

class UG_User_Management {
    
    public static function init() {
        add_action('wp_ajax_nopriv_ug_register', array(__CLASS__, 'ajax_register'));
        add_action('wp_ajax_nopriv_ug_login', array(__CLASS__, 'ajax_login'));
        add_action('wp_ajax_ug_logout', array(__CLASS__, 'ajax_logout'));
        add_action('wp_ajax_ug_update_profile', array(__CLASS__, 'ajax_update_profile'));
        add_action('wp_ajax_ug_upload_avatar', array(__CLASS__, 'ajax_upload_avatar'));
    }
    
    public static function ajax_register() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        $username = sanitize_user($_POST['username']);
        $email = sanitize_email($_POST['email']);
        $password = $_POST['password'];
        $display_name = sanitize_text_field($_POST['display_name']);
        $user_type = isset($_POST['user_type']) ? sanitize_text_field($_POST['user_type']) : 'normal';
        
        // Validar tipo de usuario
        if (!in_array($user_type, array('normal', 'creator'))) {
            $user_type = 'normal';
        }
        
        // Validaciones
        if (empty($username) || empty($email) || empty($password)) {
            wp_send_json_error(array('message' => 'Todos los campos son obligatorios'));
        }
        
        if (!is_email($email)) {
            wp_send_json_error(array('message' => 'Email inválido'));
        }
        
        if (username_exists($username)) {
            wp_send_json_error(array('message' => 'El nombre de usuario ya existe'));
        }
        
        if (email_exists($email)) {
            wp_send_json_error(array('message' => 'El email ya está registrado'));
        }
        
        // Crear usuario
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error(array('message' => $user_id->get_error_message()));
        }
        
        // Actualizar display name
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => $display_name ? $display_name : $username,
            'role' => 'subscriber'
        ));
        
        // Guardar tipo de usuario
        update_user_meta($user_id, 'ug_user_type', $user_type);
        update_user_meta($user_id, 'ug_creator_verified', 'no');
        update_user_meta($user_id, 'ug_verification_status', 'none');
        
        // Crear código de verificación y enviar email
        $verification_code = wp_hash($user_id . time() . wp_rand());
        UG_Database::create_email_verification($user_id, $verification_code);
        
        UG_Email_Verification::send_verification_email($user_id, $email, $verification_code);
        
        $message = 'Registro exitoso. Revisa tu email para verificar tu cuenta.';
        if ($user_type === 'creator') {
            $message .= ' Después, completa tu verificación de identidad para poder subir contenido.';
        }
        
        wp_send_json_success(array(
            'message' => $message,
            'redirect' => home_url('/iniciar-sesion/?registered=1')
        ));
    }
    
    public static function ajax_login() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        $username = sanitize_user($_POST['username']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember']) ? true : false;
        
        if (empty($username) || empty($password)) {
            wp_send_json_error(array('message' => 'Usuario y contraseña son obligatorios'));
        }
        
        $user = get_user_by('login', $username);
        if (!$user) {
            $user = get_user_by('email', $username);
        }
        
        if ($user) {
            // Verificar si el email está verificado
            if (!UG_Database::is_email_verified($user->ID)) {
                wp_send_json_error(array('message' => 'Debes verificar tu email antes de iniciar sesión. Revisa tu bandeja de entrada.'));
            }
        }
        
        $credentials = array(
            'user_login' => $username,
            'user_password' => $password,
            'remember' => $remember
        );
        
        $user = wp_signon($credentials, false);
        
        if (is_wp_error($user)) {
            wp_send_json_error(array('message' => 'Usuario o contraseña incorrectos'));
        }
        
        wp_send_json_success(array(
            'message' => 'Inicio de sesión exitoso',
            'redirect' => home_url('/crear-publicacion/')
        ));
    }
    
    public static function ajax_logout() {
        check_ajax_referer('ug_nonce', 'nonce');
        wp_logout();
        wp_send_json_success(array(
            'message' => 'Sesión cerrada',
            'redirect' => home_url('/iniciar-sesion/')
        ));
    }
    
    public static function ajax_update_profile() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Debes iniciar sesión'));
        }
        
        $user_id = get_current_user_id();
        $display_name = sanitize_text_field($_POST['display_name']);
        $description = sanitize_textarea_field($_POST['description']);
        $email = sanitize_email($_POST['email']);
        $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        
        $user = get_userdata($user_id);
        
        // Actualizar datos básicos
        $update_data = array('ID' => $user_id);
        
        if (!empty($display_name)) {
            $update_data['display_name'] = $display_name;
        }
        
        // Cambiar email
        if (!empty($email) && $email !== $user->user_email) {
            if (email_exists($email)) {
                wp_send_json_error(array('message' => 'Este email ya está en uso'));
            }
            $update_data['user_email'] = $email;
        }
        
        // Cambiar contraseña
        if (!empty($new_password)) {
            if (empty($current_password)) {
                wp_send_json_error(array('message' => 'Debes ingresar tu contraseña actual'));
            }
            
            if (!wp_check_password($current_password, $user->user_pass, $user_id)) {
                wp_send_json_error(array('message' => 'Contraseña actual incorrecta'));
            }
            
            if (strlen($new_password) < 6) {
                wp_send_json_error(array('message' => 'La nueva contraseña debe tener al menos 6 caracteres'));
            }
            
            $update_data['user_pass'] = $new_password;
        }
        
        $result = wp_update_user($update_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => 'Error al actualizar perfil'));
        }
        
        // Actualizar descripción en user meta
        update_user_meta($user_id, 'ug_user_description', $description);
        
        wp_send_json_success(array('message' => 'Perfil actualizado exitosamente'));
    }
    
    public static function ajax_upload_avatar() {
        check_ajax_referer('ug_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Debes iniciar sesión'));
        }
        
        if (empty($_FILES['avatar'])) {
            wp_send_json_error(array('message' => 'No se recibió ninguna imagen'));
        }
        
        $file = $_FILES['avatar'];
        
        // Validar tipo de archivo
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png');
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error(array('message' => 'Tipo de archivo no permitido. Solo JPG o PNG'));
        }
        
        // Validar tamaño (máximo 2MB para avatares)
        $max_size = 2 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            wp_send_json_error(array('message' => 'El archivo es muy grande. Máximo 2MB'));
        }
        
        // Subir archivo
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        
        $upload_overrides = array('test_form' => false, 'test_type' => true);
        $uploaded_file = wp_handle_upload($file, $upload_overrides);
        
        if (isset($uploaded_file['error'])) {
            wp_send_json_error(array('message' => $uploaded_file['error']));
        }
        
        // Guardar en la base de datos como pendiente
        $user_id = get_current_user_id();
        $result = UG_Database::insert_profile_photo($user_id, $uploaded_file['url']);
        
        if ($result === false) {
            wp_send_json_error(array('message' => 'Error al guardar la foto'));
        }
        
        wp_send_json_success(array(
            'message' => 'Foto de perfil subida. Está pendiente de aprobación.',
            'photo_url' => $uploaded_file['url']
        ));
    }
    
    public static function render_register_form() {
        if (is_user_logged_in()) {
            return '<p>Ya tienes una sesión iniciada. <a href="' . home_url('/mi-dashboard/') . '">Ir a mi dashboard</a></p>';
        }
        
        ob_start();
        ?>
        <div class="ug-register-form-wrapper">
            <form id="ug-register-form" class="ug-form">
                <h2>Crear Cuenta</h2>
                
                <!-- Selector de Tipo de Usuario -->
                <div class="ug-form-group ug-user-type-selector">
                    <label>¿Qué tipo de cuenta quieres? *</label>
                    <div class="user-type-options">
                        <label class="user-type-option" data-type="normal">
                            <input type="radio" name="user_type" value="normal" checked>
                            <div class="option-card">
                                <div class="option-icon">👤</div>
                                <h3>Usuario Normal</h3>
                                <ul>
                                    <li>✅ Comentar</li>
                                    <li>✅ Dar like</li>
                                    <li>✅ Ver contenido</li>
                                    <li>✅ Perfil público</li>
                                </ul>
                                <div class="option-badge">Gratis</div>
                            </div>
                        </label>
                        
                        <label class="user-type-option" data-type="creator">
                            <input type="radio" name="user_type" value="creator">
                            <div class="option-card">
                                <div class="option-icon">⭐</div>
                                <h3>Creador de Contenido</h3>
                                <ul>
                                    <li>✅ Todo lo anterior</li>
                                    <li>✅ Subir publicaciones</li>
                                    <li>✅ Insignia verificada</li>
                                    <li>⚠️ Requiere verificación</li>
                                </ul>
                                <div class="option-badge badge-premium">Verificación requerida</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="ug-form-group">
                    <label for="reg_username">Nombre de Usuario *</label>
                    <input type="text" id="reg_username" name="username" required>
                    <small>Solo letras, números y guiones</small>
                </div>
                
                <div class="ug-form-group">
                    <label for="reg_display_name">Nombre a Mostrar *</label>
                    <input type="text" id="reg_display_name" name="display_name" required>
                    <small>Este nombre aparecerá en tu perfil</small>
                </div>
                
                <div class="ug-form-group">
                    <label for="reg_email">Email *</label>
                    <input type="email" id="reg_email" name="email" required>
                    <small>Te enviaremos un código de verificación</small>
                </div>
                
                <div class="ug-form-group">
                    <label for="reg_password">Contraseña *</label>
                    <input type="password" id="reg_password" name="password" required>
                    <small>Mínimo 6 caracteres</small>
                </div>
                
                <div class="ug-form-group">
                    <label for="reg_password_confirm">Confirmar Contraseña *</label>
                    <input type="password" id="reg_password_confirm" name="password_confirm" required>
                </div>
                
                <div class="ug-form-message"></div>
                
                <button type="submit" class="ug-button">Crear Mi Cuenta</button>
                
                <p class="ug-form-footer">
                    ¿Ya tienes cuenta? <a href="<?php echo home_url('/iniciar-sesion/'); ?>">Inicia sesión</a>
                </p>
            </form>
        </div>
        
        <style>
        .ug-user-type-selector {
            margin-bottom: 30px;
        }
        
        .user-type-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        
        .user-type-option {
            cursor: pointer;
        }
        
        .user-type-option input[type="radio"] {
            display: none;
        }
        
        .option-card {
            background: white;
            border: 3px solid #e0e0e0;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
        }
        
        .user-type-option input:checked + .option-card {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102,126,234,0.1) 0%, rgba(118,75,162,0.1) 100%);
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(102,126,234,0.3);
        }
        
        .option-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
        
        .option-card h3 {
            margin: 10px 0 15px;
            color: #333;
            font-size: 20px;
        }
        
        .option-card ul {
            list-style: none;
            padding: 0;
            margin: 15px 0;
            text-align: left;
        }
        
        .option-card li {
            margin: 8px 0;
            font-size: 14px;
            color: #666;
        }
        
        .option-badge {
            display: inline-block;
            padding: 8px 16px;
            background: #4caf50;
            color: white;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-top: 15px;
        }
        
        .badge-premium {
            background: linear-gradient(135deg, #ffd89b 0%, #19547b 100%);
        }
        
        @media (max-width: 768px) {
            .user-type-options {
                grid-template-columns: 1fr;
            }
        }
        </style>
        <?php
        return ob_get_clean();
    }
    
    public static function render_login_form() {
        if (is_user_logged_in()) {
            return '<p>Ya tienes una sesión iniciada. <a href="' . home_url('/crear-publicacion/') . '">Ir a crear publicación</a></p>';
        }
        
        $registered = isset($_GET['registered']) ? true : false;
        
        ob_start();
        ?>
        <div class="ug-login-form-wrapper">
            <?php if ($registered): ?>
            <div class="ug-notice success">
                <p>✓ Registro exitoso. Revisa tu email para verificar tu cuenta antes de iniciar sesión.</p>
            </div>
            <?php endif; ?>
            
            <form id="ug-login-form" class="ug-form">
                <h2>Iniciar Sesión</h2>
                
                <div class="ug-form-group">
                    <label for="login_username">Usuario o Email *</label>
                    <input type="text" id="login_username" name="username" required>
                </div>
                
                <div class="ug-form-group">
                    <label for="login_password">Contraseña *</label>
                    <input type="password" id="login_password" name="password" required>
                </div>
                
                <div class="ug-form-group">
                    <label>
                        <input type="checkbox" name="remember" value="1"> Recordarme
                    </label>
                </div>
                
                <div class="ug-form-message"></div>
                
                <button type="submit" class="ug-button">Iniciar Sesión</button>
                
                <p class="ug-form-footer">
                    ¿No tienes cuenta? <a href="<?php echo home_url('/registro-usuario/'); ?>">Regístrate</a>
                </p>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Inicializar
UG_User_Management::init();
