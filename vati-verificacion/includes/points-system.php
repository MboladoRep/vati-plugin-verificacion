<?php
if (!defined('ABSPATH')) exit;

// Crear tabla de puntos VATI
function vati_create_points_table() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $table_points = $wpdb->prefix . 'vati_points';
    $table_points_history = $wpdb->prefix . 'vati_points_history';
    
    // Tabla de puntos totales por usuario
    $sql_points = "CREATE TABLE IF NOT EXISTS $table_points (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        total_points int(11) DEFAULT 0,
        points_from_posts int(11) DEFAULT 0,
        points_from_comments int(11) DEFAULT 0,
        last_updated datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY user_id (user_id)
    ) $charset_collate;";
    
    // Tabla de historial de puntos
    $sql_history = "CREATE TABLE IF NOT EXISTS $table_points_history (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        points int(11) NOT NULL,
        action_type varchar(50) NOT NULL COMMENT 'post_published, comment_posted',
        related_id bigint(20) DEFAULT NULL COMMENT 'post_id o comment_id',
        description text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY action_type (action_type),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    if (!function_exists('dbDelta')) {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    }
    
    if (function_exists('dbDelta')) {
        dbDelta($sql_points);
        dbDelta($sql_history);
    }
}

// La función se llama directamente desde database.php

// Obtener puntos totales de un usuario
function vati_get_user_points($user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_points';
    
    $points = $wpdb->get_var($wpdb->prepare(
        "SELECT total_points FROM $table WHERE user_id = %d",
        $user_id
    ));
    
    return $points ? intval($points) : 0;
}

// Añadir puntos a un usuario
function vati_add_points($user_id, $points, $action_type, $related_id = null, $description = '') {
    global $wpdb;
    $table_points = $wpdb->prefix . 'vati_points';
    $table_history = $wpdb->prefix . 'vati_points_history';
    
    // Verificar si el usuario ya tiene registro
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table_points WHERE user_id = %d",
        $user_id
    ));
    
    if ($existing) {
        // Actualizar puntos totales
        $wpdb->query($wpdb->prepare(
            "UPDATE $table_points 
            SET total_points = total_points + %d,
                points_from_posts = points_from_posts + IF(%s = 'post_published', %d, 0),
                points_from_comments = points_from_comments + IF(%s = 'comment_posted', %d, 0)
            WHERE user_id = %d",
            $points, $action_type, $points, $action_type, $points, $user_id
        ));
    } else {
        // Crear nuevo registro
        $points_from_posts = ($action_type === 'post_published') ? $points : 0;
        $points_from_comments = ($action_type === 'comment_posted') ? $points : 0;
        
        $wpdb->insert($table_points, array(
            'user_id' => $user_id,
            'total_points' => $points,
            'points_from_posts' => $points_from_posts,
            'points_from_comments' => $points_from_comments
        ));
    }
    
    // Añadir al historial
    $wpdb->insert($table_history, array(
        'user_id' => $user_id,
        'points' => $points,
        'action_type' => $action_type,
        'related_id' => $related_id,
        'description' => $description
    ));
}

// Verificar si ya se dieron puntos por una acción
function vati_points_already_awarded($action_type, $related_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_points_history';
    
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table WHERE action_type = %s AND related_id = %d",
        $action_type, $related_id
    ));
    
    return $exists ? true : false;
}

// Asignar puntos por publicación de noticia (5 puntos)
add_action('transition_post_status', 'vati_award_post_points', 10, 3);

function vati_award_post_points($new_status, $old_status, $post) {
    // Solo asignar puntos cuando se publica por primera vez
    if ($new_status === 'publish' && $old_status !== 'publish') {
        $user_id = $post->post_author;
        
        // Verificar si ya se dieron puntos por este post
        if (!vati_points_already_awarded('post_published', $post->ID)) {
            vati_add_points(
                $user_id,
                5,
                'post_published',
                $post->ID,
                'Publicación de noticia: ' . $post->post_title
            );
        }
    }
}

// Asignar puntos por comentario/argumento (3 puntos)
add_action('wp_insert_comment', 'vati_award_comment_points', 10, 2);

function vati_award_comment_points($comment_id, $comment) {
    // Solo asignar puntos si el comentario está aprobado
    if ($comment->comment_approved == 1) {
        $user_id = $comment->user_id;
        
        // Solo si es un usuario registrado
        if ($user_id > 0) {
            // Verificar si ya se dieron puntos por este comentario
            if (!vati_points_already_awarded('comment_posted', $comment_id)) {
                $post_title = get_the_title($comment->comment_post_ID);
                if (empty($post_title)) {
                    $post = get_post($comment->comment_post_ID);
                    $post_title = $post ? $post->post_title : 'Post #' . $comment->comment_post_ID;
                }
                
                vati_add_points(
                    $user_id,
                    3,
                    'comment_posted',
                    $comment_id,
                    'Argumento publicado en: ' . $post_title
                );
            }
        }
    }
}

// Asignar puntos cuando se aprueba un comentario pendiente
add_action('comment_unapproved_to_approved', 'vati_award_comment_points_on_approval');
add_action('wp_set_comment_status', 'vati_award_comment_points_on_status_change', 10, 2);

function vati_award_comment_points_on_approval($comment) {
    if (is_numeric($comment)) {
        $comment = get_comment($comment);
    }
    
    if ($comment && $comment->user_id > 0) {
        if (!vati_points_already_awarded('comment_posted', $comment->comment_ID)) {
            $post_title = get_the_title($comment->comment_post_ID);
            if (empty($post_title)) {
                $post = get_post($comment->comment_post_ID);
                $post_title = $post ? $post->post_title : 'Post #' . $comment->comment_post_ID;
            }
            
            vati_add_points(
                $comment->user_id,
                3,
                'comment_posted',
                $comment->comment_ID,
                'Argumento publicado en: ' . $post_title
            );
        }
    }
}

function vati_award_comment_points_on_status_change($comment_id, $status) {
    if ($status === 'approve') {
        $comment = get_comment($comment_id);
        vati_award_comment_points_on_approval($comment);
    }
}

// Obtener ranking de usuarios
function vati_get_leaderboard($limit = 50) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_points';
    
    $leaderboard = $wpdb->get_results($wpdb->prepare(
        "SELECT p.user_id, p.total_points, p.points_from_posts, p.points_from_comments,
                u.user_login, u.display_name
         FROM $table p
         INNER JOIN {$wpdb->users} u ON p.user_id = u.ID
         ORDER BY p.total_points DESC
         LIMIT %d",
        $limit
    ));
    
    return $leaderboard;
}

// Obtener posición de un usuario en el ranking
function vati_get_user_rank($user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_points';
    
    $rank = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) + 1 
         FROM $table 
         WHERE total_points > (SELECT total_points FROM $table WHERE user_id = %d)",
        $user_id
    ));
    
    return $rank ? intval($rank) : null;
}

// Obtener estadísticas detalladas de un usuario
function vati_get_user_stats($user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_points';
    
    $stats = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE user_id = %d",
        $user_id
    ));
    
    if (!$stats) {
        return array(
            'total_points' => 0,
            'points_from_posts' => 0,
            'points_from_comments' => 0,
            'rank' => null
        );
    }
    
    return array(
        'total_points' => intval($stats->total_points),
        'points_from_posts' => intval($stats->points_from_posts),
        'points_from_comments' => intval($stats->points_from_comments),
        'rank' => vati_get_user_rank($user_id)
    );
}

