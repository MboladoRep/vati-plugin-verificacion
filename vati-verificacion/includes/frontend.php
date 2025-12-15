<?php
if (!defined('ABSPATH')) exit;

// Mostrar sistema de votación y verificación en posts
add_action('astra_entry_content_after', 'vati_display_verification_system');

function vati_display_verification_system() {
    if (!is_single()) return;
    
    $post_id = get_the_ID();
    $user_id = get_current_user_id();
    
    // Obtener datos de verificación
    $verification_data = vati_get_verification_data($post_id);
    $vote_stats = vati_get_vote_stats($post_id);
    $user_vote = $user_id ? vati_user_voted($post_id, $user_id) : false;
    
    // Obtener score y status
    $score = $verification_data ? floatval($verification_data->verification_score) : 50.0;
    $status = $verification_data ? $verification_data->verification_status : 'pending';
    
    ?>
    <div class="vati-verification-container">
        <div class="vati-verification-header">
            <h3>Verificación de la Comunidad</h3>
            <div class="vati-status-badge status-<?php echo esc_attr($status); ?>">
                <?php
                switch($status) {
                    case 'verified':
                        echo '✓ Verificada';
                        break;
                    case 'disputed':
                        echo '⚠ En Disputa';
                        break;
                    default:
                        echo '⏳ Pendiente';
                }
                ?>
            </div>
        </div>
        
        <div class="vati-verification-score">
            <div class="vati-score-bar">
                <div class="vati-score-fill" style="width: <?php echo esc_attr($score); ?>%;"></div>
            </div>
            <div class="vati-score-text">
                Score de Verificación: <strong><?php echo esc_html($score); ?>%</strong>
            </div>
        </div>
        
        <div class="vati-voting-section">
            <h4>¿Esta noticia es VERDADERA o FALSA?</h4>
            <div class="vati-vote-buttons">
                <?php if ($user_id): ?>
                    <button class="vati-vote-btn vati-upvote <?php echo $user_vote === 'upvote' ? 'active' : ''; ?>" 
                            data-post-id="<?php echo esc_attr($post_id); ?>" 
                            data-vote-type="upvote">
                        <span class="vati-vote-icon">✅</span>
                        <span class="vati-vote-count"><?php echo esc_html($vote_stats['upvotes']); ?></span>
                        <span class="vati-vote-label">VERDADERA</span>
                    </button>
                    
                    <button class="vati-vote-btn vati-downvote <?php echo $user_vote === 'downvote' ? 'active' : ''; ?>" 
                            data-post-id="<?php echo esc_attr($post_id); ?>" 
                            data-vote-type="downvote">
                        <span class="vati-vote-icon">❌</span>
                        <span class="vati-vote-count"><?php echo esc_html($vote_stats['downvotes']); ?></span>
                        <span class="vati-vote-label">FALSA</span>
                    </button>
                <?php else: ?>
                    <p class="vati-login-prompt">
                        <?php 
                        // Obtener URLs usando filtros (más flexible)
                        $login_url = apply_filters('vati_login_url', home_url('/login'));
                        $registro_url = apply_filters('vati_registro_url', home_url('/registro'));
                        
                        // Si las funciones helper existen, usarlas
                        if (function_exists('vati_get_login_url')) {
                            $login_url = vati_get_login_url();
                        }
                        if (function_exists('vati_get_registro_url')) {
                            $registro_url = vati_get_registro_url();
                        }
                        
                        // Añadir parámetro para evitar redirecciones de IONOS
                        $login_url = add_query_arg('vati_login', '1', $login_url);
                        $registro_url = add_query_arg('vati_registro', '1', $registro_url);
                        ?>
                        <a href="<?php echo esc_url($login_url); ?>" class="vati-login-link" data-url="<?php echo esc_attr($login_url); ?>" rel="nofollow">Inicia sesión</a> o 
                        <a href="<?php echo esc_url($registro_url); ?>" class="vati-registro-link" data-url="<?php echo esc_attr($registro_url); ?>" rel="nofollow">regístrate</a> para votar y ayudar a verificar esta noticia.
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="vati-stats">
            <div class="vati-stat-item">
                <span class="vati-stat-label">Total de votos:</span>
                <span class="vati-stat-value"><?php echo esc_html($vote_stats['total']); ?></span>
            </div>
            <div class="vati-stat-item">
                <span class="vati-stat-label">Comentarios:</span>
                <span class="vati-stat-value"><?php echo esc_html($verification_data ? $verification_data->total_comments : 0); ?></span>
            </div>
            <div class="vati-stat-item">
                <span class="vati-stat-label">Última actualización:</span>
                <span class="vati-stat-value">
                    <?php 
                    if ($verification_data && $verification_data->last_calculated) {
                        echo human_time_diff(strtotime($verification_data->last_calculated), current_time('timestamp')) . ' atrás';
                    } else {
                        echo 'Ahora';
                    }
                    ?>
                </span>
            </div>
        </div>
        
        <div class="vati-info-box">
            <p><strong>¿Cómo funciona la verificación?</strong></p>
            <p>La comunidad vota si una noticia es <strong>VERDADERA</strong> o <strong>FALSA</strong>. El sistema calcula un score basado en:</p>
            <ul>
                <li>Votos VERDADERA y FALSA de la comunidad</li>
                <li>Cantidad de argumentos (comentarios) y discusión</li>
                <li>Ratio de veracidad</li>
            </ul>
            <p><strong>💡 Recuerda:</strong> Tu voto es importante, pero lo más valioso es tu <strong>argumento</strong>. Deja un comentario explicando tu razonamiento para ganar 3 Puntos VATI y ayudar a la comunidad.</p>
            <p>Las noticias con score ≥70% y mayoría de votos VERDADERA se marcan como <strong>Verificadas</strong>.</p>
        </div>
    </div>
    <?php
}

// Mostrar badge de verificación en listados
add_filter('the_title', 'vati_add_verification_badge_title', 10, 2);

function vati_add_verification_badge_title($title, $post_id) {
    if (!is_main_query() || is_admin()) return $title;
    
    $status = get_post_meta($post_id, '_vati_verification_status', true);
    
    if ($status === 'verified') {
        $title = '<span class="vati-badge-verified" title="Noticia verificada por la comunidad">✓</span> ' . $title;
    } elseif ($status === 'disputed') {
        $title = '<span class="vati-badge-disputed" title="Noticia en disputa">⚠</span> ' . $title;
    }
    
    return $title;
}

