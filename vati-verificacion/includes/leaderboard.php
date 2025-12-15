<?php
if (!defined('ABSPATH')) exit;

// Shortcode para mostrar tabla de clasificación
function vati_leaderboard_shortcode($atts) {
    $atts = shortcode_atts(array(
        'limit' => 50,
        'show_points' => 'true',
        'show_rank' => 'true'
    ), $atts);
    
    // Verificar que la función existe
    if (!function_exists('vati_get_leaderboard')) {
        return '<p>El sistema de puntos no está disponible.</p>';
    }
    
    $leaderboard = vati_get_leaderboard(intval($atts['limit']));
    
    if (empty($leaderboard)) {
        return '<p>No hay usuarios en la clasificación todavía.</p>';
    }
    
    ob_start();
    ?>
    <div class="vati-leaderboard-container">
        <h2>🏆 Tabla de Clasificación VATI</h2>
        <p class="vati-leaderboard-description">
            Los usuarios con más Puntos VATI demuestran su compromiso en la lucha contra la desinformación.
            Gana puntos publicando noticias (5 puntos) y argumentando (3 puntos por comentario).
        </p>
        
        <table class="vati-leaderboard-table">
            <thead>
                <tr>
                    <th>Posición</th>
                    <th>Usuario</th>
                    <th>Puntos Totales</th>
                    <th>Por Publicaciones</th>
                    <th>Por Argumentos</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $position = 1;
                foreach ($leaderboard as $user): 
                    $medal = '';
                    if ($position == 1) $medal = '🥇';
                    elseif ($position == 2) $medal = '🥈';
                    elseif ($position == 3) $medal = '🥉';
                ?>
                <tr class="<?php echo $position <= 3 ? 'vati-top-three' : ''; ?>">
                    <td class="vati-rank">
                        <?php echo $medal; ?> <?php echo $position; ?>
                    </td>
                    <td class="vati-username">
                        <strong><?php echo esc_html($user->display_name ? $user->display_name : $user->user_login); ?></strong>
                    </td>
                    <td class="vati-total-points">
                        <strong><?php echo number_format($user->total_points); ?></strong>
                    </td>
                    <td class="vati-posts-points">
                        <?php echo number_format($user->points_from_posts); ?>
                    </td>
                    <td class="vati-comments-points">
                        <?php echo number_format($user->points_from_comments); ?>
                    </td>
                </tr>
                <?php 
                $position++;
                endforeach; 
                ?>
            </tbody>
        </table>
        
        <?php if (is_user_logged_in() && function_exists('vati_get_user_stats') && function_exists('vati_get_user_rank')): 
            $current_user_id = get_current_user_id();
            $user_stats = vati_get_user_stats($current_user_id);
            $user_rank = vati_get_user_rank($current_user_id);
        ?>
        <div class="vati-my-stats">
            <h3>📊 Mis Estadísticas</h3>
            <div class="vati-stats-grid">
                <div class="vati-stat-box">
                    <div class="vati-stat-label">Mi Posición</div>
                    <div class="vati-stat-value">#<?php echo $user_rank ? $user_rank : 'N/A'; ?></div>
                </div>
                <div class="vati-stat-box">
                    <div class="vati-stat-label">Puntos Totales</div>
                    <div class="vati-stat-value"><?php echo number_format($user_stats['total_points']); ?></div>
                </div>
                <div class="vati-stat-box">
                    <div class="vati-stat-label">Por Publicaciones</div>
                    <div class="vati-stat-value"><?php echo number_format($user_stats['points_from_posts']); ?></div>
                </div>
                <div class="vati-stat-box">
                    <div class="vati-stat-label">Por Argumentos</div>
                    <div class="vati-stat-value"><?php echo number_format($user_stats['points_from_comments']); ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('vati_leaderboard', 'vati_leaderboard_shortcode');

// Mostrar puntos del usuario en el panel
add_action('astra_entry_content_after', 'vati_show_user_points_in_panel');

function vati_show_user_points_in_panel() {
    // Solo mostrar en la página del panel
    if (!is_page('panel') || !is_user_logged_in()) {
        return;
    }
    
    // Verificar que las funciones existen
    if (!function_exists('vati_get_user_stats') || !function_exists('vati_get_user_rank')) {
        return;
    }
    
    $user_id = get_current_user_id();
    $user_stats = vati_get_user_stats($user_id);
    $user_rank = vati_get_user_rank($user_id);
    
    ?>
    <div class="vati-user-points-panel">
        <h3>🎯 Mis Puntos VATI</h3>
        <div class="vati-points-summary">
            <div class="vati-points-total">
                <span class="vati-points-label">Total:</span>
                <span class="vati-points-value"><?php echo number_format($user_stats['total_points']); ?> puntos</span>
            </div>
            <?php if ($user_rank): ?>
            <div class="vati-points-rank">
                <span class="vati-rank-label">Posición:</span>
                <span class="vati-rank-value">#<?php echo $user_rank; ?></span>
            </div>
            <?php endif; ?>
        </div>
        <div class="vati-points-breakdown">
            <p><strong>Desglose:</strong></p>
            <ul>
                <li>Por publicaciones: <?php echo number_format($user_stats['points_from_posts']); ?> puntos (5 por noticia aprobada)</li>
                <li>Por argumentos: <?php echo number_format($user_stats['points_from_comments']); ?> puntos (3 por comentario)</li>
            </ul>
        </div>
    </div>
    <?php
}

// Mostrar puntos del autor en posts individuales
add_action('astra_entry_content_before', 'vati_show_author_points');

function vati_show_author_points() {
    if (!is_single()) return;
    
    // Verificar que las funciones existen
    if (!function_exists('vati_get_user_points') || !function_exists('vati_get_user_rank')) {
        return;
    }
    
    $author_id = get_the_author_meta('ID');
    $author_points = vati_get_user_points($author_id);
    $author_rank = vati_get_user_rank($author_id);
    
    if ($author_points > 0) {
        ?>
        <div class="vati-author-badge">
            <span class="vati-author-label">Autor:</span>
            <span class="vati-author-name"><?php echo get_the_author(); ?></span>
            <span class="vati-author-points"><?php echo number_format($author_points); ?> Puntos VATI</span>
            <?php if ($author_rank && $author_rank <= 10): ?>
                <span class="vati-author-rank">🏆 Top #<?php echo $author_rank; ?></span>
            <?php endif; ?>
        </div>
        <?php
    }
}

