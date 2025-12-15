<?php
if (!defined('ABSPATH')) exit;

// Recalcular verificación cuando se añade un comentario
add_action('wp_insert_comment', 'vati_recalculate_on_comment', 10, 2);

function vati_recalculate_on_comment($comment_id, $comment) {
    if ($comment->comment_approved == 1) {
        vati_recalculate_verification($comment->comment_post_ID);
    }
}

// Recalcular cuando se aprueba un comentario
add_action('comment_unapproved_to_approved', 'vati_recalculate_on_comment_approval');
add_action('comment_approved_to_unapproved', 'vati_recalculate_on_comment_approval');
add_action('wp_set_comment_status', 'vati_recalculate_on_comment_status_change', 10, 2);

function vati_recalculate_on_comment_approval($comment) {
    // El hook puede pasar el ID o el objeto
    if (is_numeric($comment)) {
        $comment = get_comment($comment);
    }
    if ($comment && isset($comment->comment_post_ID)) {
        vati_recalculate_verification($comment->comment_post_ID);
    }
}

function vati_recalculate_on_comment_status_change($comment_id, $status) {
    $comment = get_comment($comment_id);
    if ($comment && isset($comment->comment_post_ID)) {
        vati_recalculate_verification($comment->comment_post_ID);
    }
}

// Recalcular verificación de un post
function vati_recalculate_verification($post_id) {
    global $wpdb;
    $table_votes = $wpdb->prefix . 'vati_votes';
    $table_verification = $wpdb->prefix . 'vati_verification';
    
    // Obtener estadísticas de votos
    $vote_stats = vati_get_vote_stats($post_id);
    
    // Obtener número de comentarios
    $comments_count = get_comments_number($post_id);
    
    // Calcular score de verificación
    $verification_score = vati_calculate_verification_score(
        $vote_stats['upvotes'],
        $vote_stats['downvotes'],
        $comments_count,
        $vote_stats['total']
    );
    
    // Determinar estado
    $verification_status = vati_get_verification_status($verification_score, $vote_stats);
    
    // Guardar o actualizar en tabla de verificación
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table_verification WHERE post_id = %d",
        $post_id
    ));
    
    $data = array(
        'post_id' => $post_id,
        'verification_score' => $verification_score,
        'verification_status' => $verification_status,
        'total_votes' => $vote_stats['total'],
        'upvotes' => $vote_stats['upvotes'],
        'downvotes' => $vote_stats['downvotes'],
        'total_comments' => $comments_count,
        'last_calculated' => current_time('mysql')
    );
    
    if ($existing) {
        $wpdb->update($table_verification, $data, array('post_id' => $post_id));
    } else {
        $wpdb->insert($table_verification, $data);
    }
    
    // Actualizar meta del post para fácil acceso
    update_post_meta($post_id, '_vati_verification_score', $verification_score);
    update_post_meta($post_id, '_vati_verification_status', $verification_status);
}

// Calcular score de verificación (0-100)
function vati_calculate_verification_score($upvotes, $downvotes, $comments, $total_votes) {
    if ($total_votes == 0) {
        return 50.0; // Score neutro si no hay votos
    }
    
    // Ratio de votos positivos (0-1)
    $vote_ratio = $upvotes / $total_votes;
    
    // Peso de votos (70%) y comentarios (30%)
    $vote_score = $vote_ratio * 100;
    
    // Bonus por comentarios (máximo 10 puntos)
    $comment_bonus = min($comments * 2, 10);
    
    // Penalización si hay muchos downvotes
    $downvote_penalty = ($downvotes / max($total_votes, 1)) * 20;
    
    // Score final
    $score = ($vote_score * 0.7) + ($comment_bonus * 0.3) - $downvote_penalty;
    
    // Asegurar que esté entre 0 y 100
    $score = max(0, min(100, $score));
    
    return round($score, 2);
}

// Obtener estado de verificación
function vati_get_verification_status($score, $vote_stats) {
    // Necesita mínimo 5 votos para ser verificado
    if ($vote_stats['total'] < 5) {
        return 'pending';
    }
    
    if ($score >= 70 && $vote_stats['upvotes'] > $vote_stats['downvotes'] * 2) {
        return 'verified';
    } elseif ($score < 40 || $vote_stats['downvotes'] > $vote_stats['upvotes'] * 2) {
        return 'disputed';
    } else {
        return 'pending';
    }
}

// Obtener datos de verificación de un post
function vati_get_verification_data($post_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vati_verification';
    
    $data = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE post_id = %d",
        $post_id
    ));
    
    if (!$data) {
        // Si no existe, calcular ahora
        vati_recalculate_verification($post_id);
        $data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE post_id = %d",
            $post_id
        ));
    }
    
    return $data;
}

