<?php
if (!defined('ABSPATH')) exit;

// Función de diagnóstico para comentarios (solo para admin)
add_action('wp_footer', 'vati_diagnose_comments');

function vati_diagnose_comments() {
    // Solo mostrar a administradores
    if (!current_user_can('administrator') || !is_single()) {
        return;
    }
    
    // Solo mostrar si hay parámetro de debug
    if (!isset($_GET['vati_debug']) || $_GET['vati_debug'] !== '1') {
        return;
    }
    
    $post_id = get_the_ID();
    $all_comments = get_comments(array(
        'post_id' => $post_id,
        'status' => 'all'
    ));
    
    $approved_comments = get_comments(array(
        'post_id' => $post_id,
        'status' => 'approve'
    ));
    
    $pending_comments = get_comments(array(
        'post_id' => $post_id,
        'status' => 'hold'
    ));
    
    echo '<div style="background:#fff;border:2px solid #f00;padding:20px;margin:20px;position:fixed;bottom:0;right:0;z-index:9999;max-width:400px;max-height:400px;overflow:auto;">';
    echo '<h3>🔍 Diagnóstico de Comentarios</h3>';
    echo '<p><strong>Post ID:</strong> ' . $post_id . '</p>';
    echo '<p><strong>Total comentarios:</strong> ' . count($all_comments) . '</p>';
    echo '<p><strong>Comentarios aprobados:</strong> ' . count($approved_comments) . '</p>';
    echo '<p><strong>Comentarios pendientes:</strong> ' . count($pending_comments) . '</p>';
    echo '<p><strong>get_comments_number():</strong> ' . get_comments_number($post_id) . '</p>';
    echo '<p><strong>Comentarios habilitados:</strong> ' . (comments_open($post_id) ? 'Sí' : 'No') . '</p>';
    
    if ($all_comments) {
        echo '<h4>Lista de comentarios:</h4>';
        echo '<ul style="font-size:12px;">';
        foreach ($all_comments as $comment) {
            echo '<li>';
            echo 'ID: ' . $comment->comment_ID . ' | ';
            echo 'Estado: ' . $comment->comment_approved . ' | ';
            echo 'Autor: ' . $comment->comment_author . ' | ';
            echo 'Fecha: ' . $comment->comment_date;
            echo '</li>';
        }
        echo '</ul>';
    }
    
    echo '<p><a href="' . remove_query_arg('vati_debug') . '" style="color:#f00;">Cerrar diagnóstico</a></p>';
    echo '</div>';
}


