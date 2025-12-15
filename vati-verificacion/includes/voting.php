<?php
if (!defined('ABSPATH')) exit;

// Registrar voto
function vati_register_vote($post_id, $user_id, $vote_type) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_votes';
    
    // Verificar si ya votó
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT vote_type FROM $table WHERE post_id = %d AND user_id = %d",
        $post_id, $user_id
    ));
    
    if ($existing) {
        if ($existing === $vote_type) {
            // Si vota lo mismo, eliminar voto
            $wpdb->delete($table, array(
                'post_id' => $post_id,
                'user_id' => $user_id
            ));
            vati_recalculate_verification($post_id);
            return array('success' => true, 'action' => 'removed');
        } else {
            // Cambiar voto
            $wpdb->update($table, 
                array('vote_type' => $vote_type),
                array('post_id' => $post_id, 'user_id' => $user_id)
            );
            vati_recalculate_verification($post_id);
            return array('success' => true, 'action' => 'changed');
        }
    } else {
        // Nuevo voto
        $wpdb->insert($table, array(
            'post_id' => $post_id,
            'user_id' => $user_id,
            'vote_type' => $vote_type
        ));
        vati_recalculate_verification($post_id);
        return array('success' => true, 'action' => 'added');
    }
}

// Obtener estadísticas de votos
function vati_get_vote_stats($post_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_votes';
    
    $stats = $wpdb->get_row($wpdb->prepare(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN vote_type = 'upvote' THEN 1 ELSE 0 END) as upvotes,
            SUM(CASE WHEN vote_type = 'downvote' THEN 1 ELSE 0 END) as downvotes
        FROM $table WHERE post_id = %d",
        $post_id
    ));
    
    return array(
        'total' => intval($stats->total),
        'upvotes' => intval($stats->upvotes),
        'downvotes' => intval($stats->downvotes)
    );
}

// Verificar si usuario ya votó
function vati_user_voted($post_id, $user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_votes';
    
    $vote = $wpdb->get_var($wpdb->prepare(
        "SELECT vote_type FROM $table WHERE post_id = %d AND user_id = %d",
        $post_id, $user_id
    ));
    
    return $vote ? $vote : false;
}


