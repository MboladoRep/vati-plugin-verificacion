<?php
if (!defined('ABSPATH')) exit;

// Crear tablas en la base de datos
function vati_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $table_votes = $wpdb->prefix . 'vati_votes';
    $table_verification = $wpdb->prefix . 'vati_verification';
    
    // Tabla de votos
    $sql_votes = "CREATE TABLE IF NOT EXISTS $table_votes (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        post_id bigint(20) NOT NULL,
        user_id bigint(20) NOT NULL,
        vote_type varchar(10) NOT NULL COMMENT 'upvote, downvote',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_vote (post_id, user_id),
        KEY post_id (post_id),
        KEY user_id (user_id)
    ) $charset_collate;";
    
    // Tabla de verificación (cache de resultados)
    $sql_verification = "CREATE TABLE IF NOT EXISTS $table_verification (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        post_id bigint(20) NOT NULL,
        verification_score decimal(5,2) DEFAULT 0.00,
        verification_status varchar(20) DEFAULT 'pending' COMMENT 'verified, pending, disputed',
        total_votes int(11) DEFAULT 0,
        upvotes int(11) DEFAULT 0,
        downvotes int(11) DEFAULT 0,
        total_comments int(11) DEFAULT 0,
        last_calculated datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY post_id (post_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    if (function_exists('dbDelta')) {
        dbDelta($sql_votes);
        dbDelta($sql_verification);
    }
    
    // Crear tablas de puntos si la función existe
    if (function_exists('vati_create_points_table')) {
        try {
            vati_create_points_table();
        } catch (Exception $e) {
            // Silenciar errores en creación de tablas de puntos
            error_log('VATI: Error creando tablas de puntos: ' . $e->getMessage());
        }
    }
}

