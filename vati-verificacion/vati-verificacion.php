<?php
/*
Plugin Name: VATI Verificación de Noticias
Description: Sistema de verificación de noticias basado en votos y comentarios de la comunidad
Version: 1.0
Author: VATI
*/

if (!defined('ABSPATH')) exit;

// Cargar archivos del plugin (orden importante)
$plugin_path = plugin_dir_path(__FILE__) . 'includes/';

// Archivos obligatorios
$required_files = array(
    'database.php',
    'points-system.php',
    'voting.php',
    'verification.php',
    'frontend.php',
    'ajax.php'
);

// Archivos opcionales
$optional_files = array(
    'diagnostics.php',
    'comments-visibility.php',
    'url-fix.php',
    'leaderboard.php'
);

// Cargar archivos obligatorios
foreach ($required_files as $file) {
    $file_path = $plugin_path . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        // Si falta un archivo obligatorio, desactivar plugin
        add_action('admin_notices', function() use ($file) {
            echo '<div class="error"><p><strong>VATI Verificación:</strong> Falta el archivo requerido: ' . esc_html($file) . '</p></div>';
        });
        return;
    }
}

// Cargar archivos opcionales (no fallan si no existen)
foreach ($optional_files as $file) {
    $file_path = $plugin_path . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    }
}

// Activar plugin - crear tablas
register_activation_hook(__FILE__, 'vati_verificacion_activate');

function vati_verificacion_activate() {
    // Asegurar que las funciones estén disponibles
    if (function_exists('vati_create_tables')) {
        vati_create_tables();
    }
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules();
    }
}

// Desactivar plugin
register_deactivation_hook(__FILE__, 'vati_verificacion_deactivate');

function vati_verificacion_deactivate() {
    flush_rewrite_rules();
}

// Función helper para obtener URL de login
function vati_get_login_url() {
    // Intentar encontrar página con slug 'login'
    $login_page = get_page_by_path('login');
    if ($login_page) {
        return get_permalink($login_page->ID);
    }
    
    // Intentar encontrar página con título que contenga 'login' o 'ingresar'
    $pages = get_pages(array(
        'meta_key' => '_wp_page_template',
        'hierarchical' => 0
    ));
    
    foreach ($pages as $page) {
        if (stripos($page->post_name, 'login') !== false || 
            stripos($page->post_name, 'ingresar') !== false) {
            return get_permalink($page->ID);
        }
    }
    
    // Si no se encuentra, usar URL personalizada
    return home_url('/login');
}

// Función helper para obtener URL de registro
function vati_get_registro_url() {
    // Intentar encontrar página con slug 'registro'
    $registro_page = get_page_by_path('registro');
    if ($registro_page) {
        return get_permalink($registro_page->ID);
    }
    
    // Intentar encontrar página con título que contenga 'registro' o 'registrarse'
    $pages = get_pages(array(
        'meta_key' => '_wp_page_template',
        'hierarchical' => 0
    ));
    
    foreach ($pages as $page) {
        if (stripos($page->post_name, 'registro') !== false || 
            stripos($page->post_name, 'registrarse') !== false) {
            return get_permalink($page->ID);
        }
    }
    
    // Si no se encuentra, usar URL personalizada
    return home_url('/registro');
}

// Cargar estilos y scripts
add_action('wp_enqueue_scripts', 'vati_verificacion_scripts');

function vati_verificacion_scripts() {
    wp_enqueue_style('vati-verificacion-css', plugin_dir_url(__FILE__) . 'assets/style.css', array(), '1.0');
    wp_enqueue_script('vati-verificacion-js', plugin_dir_url(__FILE__) . 'assets/script.js', array('jquery'), '1.0', true);
    
    // Localizar script para AJAX
    wp_localize_script('vati-verificacion-js', 'vatiAjax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('vati_verificacion_nonce')
    ));
}

