<?php
if (!defined('ABSPATH')) exit;

// Asegurar que los comentarios sean visibles para todos (incluso no registrados)
add_filter('comments_open', 'vati_force_comments_open', 10, 2);
add_filter('get_comments_number', 'vati_show_all_comments_count', 10, 2);
add_filter('wp_list_comments_args', 'vati_show_comments_to_all');

// Forzar que los comentarios estén abiertos
function vati_force_comments_open($open, $post_id) {
    // Si el post tiene comentarios, siempre mostrarlos como abiertos
    $comments_count = get_comments_number($post_id);
    if ($comments_count > 0) {
        return true;
    }
    return $open;
}

// Mostrar el conteo correcto de comentarios a todos
function vati_show_all_comments_count($count, $post_id) {
    // Obtener todos los comentarios aprobados sin restricciones
    $comments = get_comments(array(
        'post_id' => $post_id,
        'status' => 'approve',
        'count' => true
    ));
    
    return $comments;
}

// Asegurar que los comentarios se muestren a todos los usuarios
function vati_show_comments_to_all($args) {
    // Asegurar que se muestren comentarios aprobados a todos
    if (!isset($args['status'])) {
        $args['status'] = 'approve';
    }
    
    // No restringir por usuario
    unset($args['user_id']);
    
    return $args;
}

// Asegurar que el template de comentarios se muestre siempre
add_action('wp', 'vati_ensure_comments_template');

function vati_ensure_comments_template() {
    if (is_single() && comments_open()) {
        // Forzar que los comentarios sean visibles
        add_filter('comments_template_query_args', function($comment_args) {
            $comment_args['status'] = 'approve';
            $comment_args['post_id'] = get_the_ID();
            return $comment_args;
        });
    }
}

// Mostrar comentarios incluso si el usuario no está registrado
add_filter('comments_array', 'vati_show_comments_to_guests', 10, 2);

function vati_show_comments_to_guests($comments, $post_id) {
    // Si no hay comentarios, obtenerlos de nuevo sin restricciones
    if (empty($comments) && !is_user_logged_in()) {
        $comments = get_comments(array(
            'post_id' => $post_id,
            'status' => 'approve',
            'order' => 'ASC'
        ));
    }
    
    return $comments;
}


