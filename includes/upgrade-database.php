<?php
/**
 * Script de actualización de base de datos para el sistema mejorado de verificación
 * 
 * NOTA: Este archivo debe ejecutarse UNA VEZ para actualizar la estructura de la base de datos
 * Puedes ejecutarlo agregándolo como un hook de activación del plugin o llamándolo manualmente
 */

class UG_Database_Upgrade {
    
    /**
     * Actualizar la tabla de verificación de email
     * Agrega índices para mejor rendimiento en búsquedas
     */
    public static function upgrade_email_verification_table() {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ug_email_verification';
        $charset_collate = $wpdb->get_charset_collate();
        
        // La tabla ya existe, solo verificamos que tenga los índices correctos
        $sql = "CREATE TABLE $table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            verification_code varchar(64) NOT NULL,
            verified tinyint(1) DEFAULT 0,
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            verified_date datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_id (user_id),
            KEY verification_code (verification_code),
            KEY verified (verified),
            KEY created_date (created_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        return true;
    }
    
    /**
     * Ejecutar todas las actualizaciones necesarias
     */
    public static function run_upgrades() {
        self::upgrade_email_verification_table();
        self::upgrade_posts_table();
        
        // Guardar versión de la base de datos
        update_option('ug_db_version', '2.4');
        
        return true;
    }
    
    /**
     * Actualizar tabla de posts para el nuevo sistema de moderación
     */
    public static function upgrade_posts_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'ug_posts';
        
        // Agregar columna wp_post_id si no existe
        $column = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'wp_post_id'");
        if (empty($column)) {
            $wpdb->query("ALTER TABLE $table ADD COLUMN wp_post_id bigint(20) DEFAULT NULL AFTER status");
            $wpdb->query("ALTER TABLE $table ADD KEY wp_post_id (wp_post_id)");
        }
        
        // Agregar columna rejection_reason si no existe
        $column = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'rejection_reason'");
        if (empty($column)) {
            $wpdb->query("ALTER TABLE $table ADD COLUMN rejection_reason text DEFAULT NULL AFTER wp_post_id");
        }
        
        // Agregar columna rejected_date si no existe
        $column = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'rejected_date'");
        if (empty($column)) {
            $wpdb->query("ALTER TABLE $table ADD COLUMN rejected_date datetime DEFAULT NULL AFTER approved_date");
        }
        
        return true;
    }
}

/**
 * Función helper para ejecutar las actualizaciones
 * Llamar esto desde el hook de activación del plugin
 */
function ug_run_database_upgrades() {
    UG_Database_Upgrade::run_upgrades();
}
