// VATI Verificación de Noticias - JavaScript

jQuery(document).ready(function($) {
    
    // Forzar navegación a páginas de login/registro (evitar redirecciones de IONOS)
    $('.vati-login-link, .vati-registro-link').on('click', function(e) {
        e.preventDefault();
        const url = $(this).data('url') || $(this).attr('href');
        if (url) {
            // Usar window.location para forzar navegación
            window.location.href = url;
        }
    });
    
    // Manejar clicks en botones de voto
    $('.vati-vote-btn').on('click', function(e) {
        e.preventDefault();
        
        if (!$(this).hasClass('vati-upvote') && !$(this).hasClass('vati-downvote')) {
            return;
        }
        
        const $button = $(this);
        const postId = $button.data('post-id');
        const voteType = $button.data('vote-type');
        
        // Deshabilitar botones temporalmente
        $('.vati-vote-btn').prop('disabled', true);
        
        // AJAX request
        $.ajax({
            url: vatiAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'vati_vote',
                post_id: postId,
                vote_type: voteType,
                nonce: vatiAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Actualizar UI
                    updateVotingUI(response.data);
                    
                    // Mostrar mensaje de éxito
                    showMessage('Voto registrado correctamente', 'success');
                } else {
                    showMessage(response.data.message || 'Error al votar', 'error');
                }
            },
            error: function() {
                showMessage('Error de conexión. Intenta de nuevo.', 'error');
            },
            complete: function() {
                // Rehabilitar botones
                $('.vati-vote-btn').prop('disabled', false);
            }
        });
    });
    
    // Función para actualizar UI después de votar
    function updateVotingUI(data) {
        const $upvoteBtn = $('.vati-upvote');
        const $downvoteBtn = $('.vati-downvote');
        
        // Actualizar contadores
        $upvoteBtn.find('.vati-vote-count').text(data.stats.upvotes);
        $downvoteBtn.find('.vati-vote-count').text(data.stats.downvotes);
        
        // Actualizar estado activo
        $upvoteBtn.removeClass('active');
        $downvoteBtn.removeClass('active');
        
        if (data.user_vote === 'upvote') {
            $upvoteBtn.addClass('active');
        } else if (data.user_vote === 'downvote') {
            $downvoteBtn.addClass('active');
        }
        
        // Actualizar score
        $('.vati-score-fill').css('width', data.score + '%');
        $('.vati-score-text strong').text(data.score + '%');
        
        // Actualizar badge de estado
        updateStatusBadge(data.status);
        
        // Actualizar estadísticas
        $('.vati-stat-item').each(function() {
            const $item = $(this);
            const label = $item.find('.vati-stat-label').text().toLowerCase();
            
            if (label.includes('total de votos')) {
                $item.find('.vati-stat-value').text(data.stats.total);
            }
        });
    }
    
    // Actualizar badge de estado
    function updateStatusBadge(status) {
        const $badge = $('.vati-status-badge');
        $badge.removeClass('status-verified status-pending status-disputed');
        $badge.addClass('status-' + status);
        
        let text = '';
        switch(status) {
            case 'verified':
                text = '✓ Verificada';
                break;
            case 'disputed':
                text = '⚠ En Disputa';
                break;
            default:
                text = '⏳ Pendiente';
        }
        $badge.text(text);
    }
    
    // Mostrar mensaje temporal
    function showMessage(message, type) {
        const $message = $('<div class="vati-message vati-message-' + type + '">' + message + '</div>');
        
        $message.css({
            position: 'fixed',
            top: '20px',
            right: '20px',
            padding: '15px 20px',
            borderRadius: '5px',
            color: 'white',
            zIndex: 9999,
            boxShadow: '0 2px 8px rgba(0,0,0,0.2)'
        });
        
        if (type === 'success') {
            $message.css('background', '#4caf50');
        } else {
            $message.css('background', '#f44336');
        }
        
        $('body').append($message);
        
        setTimeout(function() {
            $message.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Auto-refresh de estadísticas cada 30 segundos (opcional)
    setInterval(function() {
        const postId = $('.vati-vote-btn').first().data('post-id');
        if (postId) {
            $.ajax({
                url: vatiAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'vati_get_stats',
                    post_id: postId,
                    nonce: vatiAjax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        updateVotingUI(response.data);
                    }
                }
            });
        }
    }, 30000);
    
});

