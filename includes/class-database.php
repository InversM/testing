<?php
/**
 * Clase para manejar la base de datos
 */

class UG_Database {
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Tabla para publicaciones
        $table_posts = $wpdb->prefix . 'ug_posts';
        
        $sql_posts = "CREATE TABLE $table_posts (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            title varchar(200) DEFAULT '',
            description text DEFAULT '',
            status varchar(20) DEFAULT 'pending',
            wp_post_id bigint(20) DEFAULT NULL,
            rejection_reason text DEFAULT NULL,
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            approved_date datetime DEFAULT NULL,
            rejected_date datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY status (status),
            KEY wp_post_id (wp_post_id)
        ) $charset_collate;";
        
        // Tabla para archivos de publicaciones
        $table_files = $wpdb->prefix . 'ug_post_files';
        
        $sql_files = "CREATE TABLE $table_files (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            post_id mediumint(9) NOT NULL,
            file_url varchar(500) NOT NULL,
            file_type varchar(20) DEFAULT 'image',
            file_order int DEFAULT 0,
            PRIMARY KEY  (id),
            KEY post_id (post_id)
        ) $charset_collate;";
        
        // Tabla para fotos de perfil
        $table_avatars = $wpdb->prefix . 'ug_profile_photos';
        
        $sql_avatars = "CREATE TABLE $table_avatars (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            temp_photo_url varchar(500) DEFAULT '',
            approved_photo_url varchar(500) DEFAULT '',
            status varchar(20) DEFAULT 'pending',
            upload_date datetime DEFAULT CURRENT_TIMESTAMP,
            approved_date datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Tabla para verificación de creadores
        $table_verification = $wpdb->prefix . 'ug_creator_verification';
        
        $sql_verification = "CREATE TABLE $table_verification (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            photo1_url varchar(500) NOT NULL,
            photo2_url varchar(500) NOT NULL,
            verification_code varchar(100) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            rejection_reason text DEFAULT NULL,
            submitted_date datetime DEFAULT CURRENT_TIMESTAMP,
            reviewed_date datetime DEFAULT NULL,
            reviewed_by bigint(20) DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_id (user_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Tabla para verificación de email
        $table_email_verification = $wpdb->prefix . 'ug_email_verification';
        
        $sql_email_verification = "CREATE TABLE $table_email_verification (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            verification_code varchar(64) NOT NULL,
            verified tinyint(1) DEFAULT 0,
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            verified_date datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_id (user_id),
            KEY verification_code (verification_code)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_posts);
        dbDelta($sql_files);
        dbDelta($sql_avatars);
        dbDelta($sql_verification);
        dbDelta($sql_email_verification);
        
        // Agregar meta para descripción de perfil
        // Se guardará en wp_usermeta
    }
    
    // ========== PUBLICACIONES ==========
    
    public static function insert_post($user_id, $title = '', $description = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        $result = $wpdb->insert(
            $table,
            array(
                'user_id' => $user_id,
                'title' => sanitize_text_field($title),
                'description' => sanitize_textarea_field($description),
                'status' => 'pending'
            ),
            array('%d', '%s', '%s', '%s')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    public static function insert_post_file($post_id, $file_url, $file_type, $file_order) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_post_files';
        
        return $wpdb->insert(
            $table,
            array(
                'post_id' => $post_id,
                'file_url' => $file_url,
                'file_type' => $file_type,
                'file_order' => $file_order
            ),
            array('%d', '%s', '%s', '%d')
        );
    }
    
    public static function get_pending_posts() {
        global $wpdb;
        $table_posts = $wpdb->prefix . 'ug_posts';
        
        return $wpdb->get_results(
            "SELECT p.*, u.display_name, u.user_email 
            FROM $table_posts p 
            LEFT JOIN {$wpdb->users} u ON p.user_id = u.ID 
            WHERE p.status = 'pending' 
            ORDER BY p.created_date DESC"
        );
    }
    
    public static function get_post_files($post_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_post_files';
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE post_id = %d ORDER BY file_order ASC",
                $post_id
            )
        );
    }
    
    public static function get_approved_posts($user_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        if ($user_id) {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM $table WHERE user_id = %d AND status = 'approved' ORDER BY approved_date DESC",
                    $user_id
                )
            );
        } else {
            return $wpdb->get_results(
                "SELECT p.*, u.display_name, u.user_login
                FROM $table p 
                LEFT JOIN {$wpdb->users} u ON p.user_id = u.ID 
                WHERE p.status = 'approved' 
                ORDER BY p.approved_date DESC"
            );
        }
    }
    
    public static function update_post_status($post_id, $status) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        $data = array('status' => $status);
        $format = array('%s');
        
        if ($status === 'approved') {
            $data['approved_date'] = current_time('mysql');
            $format[] = '%s';
        }
        
        return $wpdb->update(
            $table,
            $data,
            array('id' => $post_id),
            $format,
            array('%d')
        );
    }
    
    public static function link_wp_post($post_id, $wp_post_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        return $wpdb->update(
            $table,
            array('wp_post_id' => $wp_post_id),
            array('id' => $post_id),
            array('%d'),
            array('%d')
        );
    }
    
    public static function delete_post($post_id) {
        global $wpdb;
        $table_posts = $wpdb->prefix . 'ug_posts';
        $table_files = $wpdb->prefix . 'ug_post_files';
        
        // Obtener archivos antes de eliminar
        $files = self::get_post_files($post_id);
        
        if ($files) {
            $upload_dir = wp_upload_dir();
            foreach ($files as $file) {
                $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file->file_url);
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
        }
        
        // Eliminar archivos de la tabla
        $wpdb->delete($table_files, array('post_id' => $post_id), array('%d'));
        
        // Eliminar publicación
        return $wpdb->delete($table_posts, array('id' => $post_id), array('%d'));
    }
    
    public static function get_user_post_stats($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_posts,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_posts,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_posts
                FROM $table 
                WHERE user_id = %d",
                $user_id
            )
        );
    }
    
    // ========== FOTOS DE PERFIL ==========
    
    public static function insert_profile_photo($user_id, $temp_photo_url) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_profile_photos';
        
        // Verificar si ya tiene una foto pendiente
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id FROM $table WHERE user_id = %d AND status = 'pending'",
                $user_id
            )
        );
        
        if ($existing) {
            // Actualizar la existente
            return $wpdb->update(
                $table,
                array('temp_photo_url' => $temp_photo_url, 'upload_date' => current_time('mysql')),
                array('id' => $existing->id),
                array('%s', '%s'),
                array('%d')
            );
        } else {
            // Insertar nueva
            return $wpdb->insert(
                $table,
                array(
                    'user_id' => $user_id,
                    'temp_photo_url' => $temp_photo_url,
                    'status' => 'pending'
                ),
                array('%d', '%s', '%s')
            );
        }
    }
    
    public static function get_pending_profile_photos() {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_profile_photos';
        
        return $wpdb->get_results(
            "SELECT p.*, u.display_name, u.user_email, u.user_login
            FROM $table p 
            LEFT JOIN {$wpdb->users} u ON p.user_id = u.ID 
            WHERE p.status = 'pending' 
            ORDER BY p.upload_date DESC"
        );
    }
    
    public static function approve_profile_photo($photo_id, $s3_url) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_profile_photos';
        
        return $wpdb->update(
            $table,
            array(
                'approved_photo_url' => $s3_url,
                'status' => 'approved',
                'approved_date' => current_time('mysql')
            ),
            array('id' => $photo_id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }
    
    public static function reject_profile_photo($photo_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_profile_photos';
        
        // Obtener la foto antes de eliminar
        $photo = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $photo_id)
        );
        
        if ($photo && $photo->temp_photo_url) {
            $upload_dir = wp_upload_dir();
            $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $photo->temp_photo_url);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        return $wpdb->delete($table, array('id' => $photo_id), array('%d'));
    }
    
    public static function get_user_profile_photo($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_profile_photos';
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE user_id = %d AND status = 'approved' ORDER BY approved_date DESC LIMIT 1",
                $user_id
            )
        );
    }
    
    // ========== VERIFICACIÓN DE EMAIL ==========
    
    public static function create_email_verification($user_id, $code) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        
        return $wpdb->insert(
            $table,
            array(
                'user_id' => $user_id,
                'verification_code' => $code,
                'verified' => 0
            ),
            array('%d', '%s', '%d')
        );
    }
    
    public static function verify_email($code) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        
        // Verificar que el código no esté vacío
        if (empty($code)) {
            return false;
        }
        
        $record = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE verification_code = %s",
                $code
            )
        );
        
        if (!$record) {
            return false;
        }
        
        // Si ya está verificado, retornar el user_id de todas formas (ya fue verificado antes)
        if ($record->verified == 1) {
            return $record->user_id;
        }
        
        // Marcar como verificado
        $updated = $wpdb->update(
            $table,
            array('verified' => 1, 'verified_date' => current_time('mysql')),
            array('id' => $record->id),
            array('%d', '%s'),
            array('%d')
        );
        
        if ($updated !== false) {
            return $record->user_id;
        }
        
        return false;
    }
    
    public static function is_email_verified($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_email_verification';
        
        $record = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT verified FROM $table WHERE user_id = %d",
                $user_id
            )
        );
        
        return $record && $record->verified == 1;
    }
}
