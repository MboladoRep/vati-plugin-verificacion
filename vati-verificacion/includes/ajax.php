<?php
if (!defined('ABSPATH')) exit;

// AJAX: Registrar voto
add_action('wp_ajax_vati_vote', 'vati_ajax_vote');
add_action('wp_ajax_nopriv_vati_vote', 'vati_ajax_vote_login_required');

function vati_ajax_vote() {
    check_ajax_referer('vati_verificacion_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Debes iniciar sesión para votar'));
        return;
    }
    
    $post_id = intval($_POST['post_id']);
    $vote_type = sanitize_text_field($_POST['vote_type']);
    $user_id = get_current_user_id();
    
    if (!in_array($vote_type, array('upvote', 'downvote'))) {
        wp_send_json_error(array('message' => 'Tipo de voto inválido'));
        return;
    }
    
    $result = vati_register_vote($post_id, $user_id, $vote_type);
    
    if ($result['success']) {
        // Obtener estadísticas actualizadas
        $vote_stats = vati_get_vote_stats($post_id);
        $verification_data = vati_get_verification_data($post_id);
        $user_vote = vati_user_voted($post_id, $user_id);
        
        wp_send_json_success(array(
            'message' => 'Voto registrado correctamente',
            'action' => $result['action'],
            'stats' => $vote_stats,
            'score' => $verification_data ? floatval($verification_data->verification_score) : 50.0,
            'status' => $verification_data ? $verification_data->verification_status : 'pending',
            'user_vote' => $user_vote
        ));
    } else {
        wp_send_json_error(array('message' => 'Error al registrar el voto'));
    }
}

function vati_ajax_vote_login_required() {
    wp_send_json_error(array('message' => 'Debes iniciar sesión para votar'));
}

// AJAX: Obtener estadísticas actualizadas
add_action('wp_ajax_vati_get_stats', 'vati_ajax_get_stats');
add_action('wp_ajax_nopriv_vati_get_stats', 'vati_ajax_get_stats');

function vati_ajax_get_stats() {
    $post_id = intval($_POST['post_id']);
    
    $vote_stats = vati_get_vote_stats($post_id);
    $verification_data = vati_get_verification_data($post_id);
    $user_id = get_current_user_id();
    $user_vote = $user_id ? vati_user_voted($post_id, $user_id) : false;
    
    wp_send_json_success(array(
        'stats' => $vote_stats,
        'score' => $verification_data ? floatval($verification_data->verification_score) : 50.0,
        'status' => $verification_data ? $verification_data->verification_status : 'pending',
        'user_vote' => $user_vote
    ));
}


