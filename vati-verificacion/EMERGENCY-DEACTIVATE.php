<?php
/**
 * SCRIPT DE EMERGENCIA - DESACTIVAR PLUGIN
 * 
 * Si WordPress está roto, sube este archivo a la raíz de WordPress
 * y accede a: https://tudominio.com/EMERGENCY-DEACTIVATE.php
 * 
 * Esto desactivará el plugin VATI Verificación automáticamente
 */

// Cargar WordPress
require_once('wp-load.php');

// Verificar que el usuario es admin
if (!current_user_can('manage_options')) {
    die('Solo administradores pueden ejecutar este script');
}

// Desactivar el plugin
$plugin = 'vati-verificacion/vati-verificacion.php';
deactivate_plugins($plugin);

echo '<h1>Plugin Desactivado</h1>';
echo '<p>El plugin VATI Verificación ha sido desactivado.</p>';
echo '<p>Ahora puedes acceder a WordPress normalmente.</p>';
echo '<p><a href="' . admin_url() . '">Ir al Panel de Administración</a></p>';

// Eliminar este archivo después de usarlo
unlink(__FILE__);


