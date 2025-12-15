<?php
if (!defined('ABSPATH')) exit;

// Solución alternativa: usar el shortcode directamente o URL absoluta
add_filter('vati_login_url', 'vati_custom_login_url', 10, 1);
add_filter('vati_registro_url', 'vati_custom_registro_url', 10, 1);

function vati_custom_login_url($default_url) {
    // Opción 1: Buscar página con shortcode [pu_login]
    $pages = get_pages();
    foreach ($pages as $page) {
        if (has_shortcode($page->post_content, 'pu_login')) {
            return get_permalink($page->ID);
        }
    }
    
    // Opción 2: Buscar por slug
    $login_page = get_page_by_path('login');
    if ($login_page) {
        return get_permalink($login_page->ID);
    }
    
    // Opción 3: Buscar por título
    $pages = get_pages(array('post_status' => 'publish'));
    foreach ($pages as $page) {
        if (stripos($page->post_title, 'login') !== false || 
            stripos($page->post_title, 'ingresar') !== false) {
            return get_permalink($page->ID);
        }
    }
    
    return $default_url;
}

function vati_custom_registro_url($default_url) {
    // Opción 1: Buscar página con shortcode [pu_registro]
    $pages = get_pages();
    foreach ($pages as $page) {
        if (has_shortcode($page->post_content, 'pu_registro')) {
            return get_permalink($page->ID);
        }
    }
    
    // Opción 2: Buscar por slug
    $registro_page = get_page_by_path('registro');
    if ($registro_page) {
        return get_permalink($registro_page->ID);
    }
    
    // Opción 3: Buscar por título
    $pages = get_pages(array('post_status' => 'publish'));
    foreach ($pages as $page) {
        if (stripos($page->post_title, 'registro') !== false || 
            stripos($page->post_title, 'registrarse') !== false) {
            return get_permalink($page->ID);
        }
    }
    
    return $default_url;
}


