jQuery(document).ready(function($) {
    
    // ===== APROBAR PUBLICACIÓN =====
    $(document).on('click', '.ug-approve-btn[data-type="post"]', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var $card = $btn.closest('.ug-admin-card');
        var $message = $card.find('.ug-admin-message');
        var $buttons = $card.find('.ug-admin-actions button');
        
        if (!confirm('¿Aprobar esta publicación?')) {
            return;
        }
        
        $buttons.prop('disabled', true);
        $btn.text('Aprobando...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_approve_post',
                nonce: ugAdminAjax.nonce,
                post_id: itemId
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $card.addClass('approved');
                    
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmpty();
                        });
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $buttons.prop('disabled', false);
                    $btn.text('✓ Aprobar');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $buttons.prop('disabled', false);
                $btn.text('✓ Aprobar');
            }
        });
    });
    
    // ===== RECHAZAR PUBLICACIÓN =====
    $(document).on('click', '.ug-reject-btn[data-type="post"]', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var $card = $btn.closest('.ug-admin-card');
        var $message = $card.find('.ug-admin-message');
        var $buttons = $card.find('.ug-admin-actions button');
        
        if (!confirm('¿Rechazar y eliminar esta publicación permanentemente?')) {
            return;
        }
        
        $buttons.prop('disabled', true);
        $btn.text('Rechazando...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_reject_post',
                nonce: ugAdminAjax.nonce,
                post_id: itemId
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $card.addClass('rejected');
                    
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmpty();
                        });
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $buttons.prop('disabled', false);
                    $btn.text('✗ Rechazar');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $buttons.prop('disabled', false);
                $btn.text('✗ Rechazar');
            }
        });
    });
    
    // ===== APROBAR FOTO DE PERFIL =====
    $(document).on('click', '.ug-approve-avatar-btn', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var $card = $btn.closest('.ug-admin-avatar-card');
        var $message = $card.find('.ug-admin-message');
        var $buttons = $card.find('.ug-admin-actions button');
        var $s3Input = $card.find('.ug-s3-url');
        var s3Url = $s3Input.val().trim();
        
        if (!s3Url) {
            alert('Por favor ingresa la URL de S3 antes de aprobar');
            $s3Input.focus();
            return;
        }
        
        if (!confirm('¿Aprobar esta foto de perfil con la URL de S3 proporcionada?')) {
            return;
        }
        
        $buttons.prop('disabled', true);
        $btn.text('Aprobando...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_approve_avatar',
                nonce: ugAdminAjax.nonce,
                photo_id: itemId,
                s3_url: s3Url
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $card.addClass('approved');
                    
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmptyAvatars();
                        });
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $buttons.prop('disabled', false);
                    $btn.text('✓ Aprobar con URL de S3');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $buttons.prop('disabled', false);
                $btn.text('✓ Aprobar con URL de S3');
            }
        });
    });
    
    // ===== RECHAZAR FOTO DE PERFIL =====
    $(document).on('click', '.ug-reject-avatar-btn', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var $card = $btn.closest('.ug-admin-avatar-card');
        var $message = $card.find('.ug-admin-message');
        var $buttons = $card.find('.ug-admin-actions button');
        
        if (!confirm('¿Rechazar y eliminar esta foto de perfil permanentemente?')) {
            return;
        }
        
        $buttons.prop('disabled', true);
        $btn.text('Rechazando...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_reject_avatar',
                nonce: ugAdminAjax.nonce,
                photo_id: itemId
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $card.addClass('rejected');
                    
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmptyAvatars();
                        });
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $buttons.prop('disabled', false);
                    $btn.text('✗ Rechazar');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $buttons.prop('disabled', false);
                $btn.text('✗ Rechazar');
            }
        });
    });
    
    // ===== VER TODOS LOS ARCHIVOS =====
    $(document).on('click', '.ug-view-files-btn', function() {
        var postId = $(this).data('post-id');
        // Aquí podrías implementar un modal para ver todos los archivos
        alert('Funcionalidad de ver todos los archivos (post ID: ' + postId + ')');
    });
    
    // ===== VERIFICAR SI QUEDAN ELEMENTOS =====
    function checkIfEmpty() {
        if ($('.ug-admin-card').length === 0) {
            $('.ug-admin-grid').html('<div class="notice notice-info"><p>No hay publicaciones pendientes de moderación.</p></div>');
        }
    }
    
    function checkIfEmptyAvatars() {
        if ($('.ug-admin-avatar-card').length === 0) {
            $('.ug-admin-avatars-grid').html('<div class="notice notice-info"><p>No hay fotos de perfil pendientes de moderación.</p></div>');
        }
    }
    
    // ===== DESCARGAR ARCHIVOS EN ZIP =====
    $(document).on('click', '.ug-download-files-btn', function() {
        var $btn = $(this);
        var postId = $btn.data('post-id');
        
        // Cambiar texto del botón
        var originalText = $btn.text();
        $btn.text('⏳ Preparando...').prop('disabled', true);
        
        // Crear URL de descarga
        var downloadUrl = ugAdminAjax.ajaxurl + 
            '?action=ug_download_post_files' +
            '&post_id=' + postId +
            '&nonce=' + ugAdminAjax.nonce;
        
        // Abrir en nueva ventana para descarga
        window.location.href = downloadUrl;
        
        // Restaurar botón después de 3 segundos
        setTimeout(function() {
            $btn.text(originalText).prop('disabled', false);
        }, 3000);
    });
    
    // ===== RECHAZAR CON MOTIVO =====
    $(document).on('click', '.ug-reject-with-reason-btn', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var $card = $btn.closest('.ug-admin-card');
        var $reason = $card.find('.ug-rejection-reason');
        var reason = $reason.val().trim();
        var $message = $card.find('.ug-admin-message');
        
        if (!reason) {
            alert('Debes escribir un motivo de rechazo');
            $reason.focus();
            return;
        }
        
        if (!confirm('¿Rechazar esta publicación? El usuario verá el motivo.')) {
            return;
        }
        
        var originalText = $btn.text();
        $btn.prop('disabled', true).text('Rechazando...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_reject_with_reason',
                nonce: ugAdminAjax.nonce,
                post_id: itemId,
                reason: reason
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $card.addClass('rejected');
                    
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmpty();
                        });
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $btn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // ===== CREAR BORRADOR AUTOMÁTICO =====
    $(document).on('click', '.ug-create-draft-btn', function() {
        var $btn = $(this);
        var postId = $btn.data('post-id');
        var $card = $btn.closest('.ug-admin-card');
        var $message = $card.find('.ug-admin-message');
        
        if (!confirm('¿Crear borrador automático en WordPress?\n\nSe creará un post en estado borrador con:\n• Título y descripción del usuario\n• Imágenes adjuntas\n• Crédito al usuario\n\nPodrás editarlo antes de publicar.')) {
            return;
        }
        
        var originalText = $btn.html();
        $btn.prop('disabled', true).html('⏳ Creando borrador...');
        $message.hide();
        
        $.ajax({
            url: ugAdminAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_create_draft',
                nonce: ugAdminAjax.nonce,
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').html(
                        '✅ ' + response.data.message + '<br>' +
                        '<a href="' + response.data.edit_url + '" target="_blank" class="button button-primary" style="margin-top: 10px;">' +
                        '📝 Editar Borrador Ahora</a>'
                    ).show();
                    
                    $card.addClass('approved');
                    
                    // Ocultar después de 5 segundos (o dejar visible para que pueda hacer clic en editar)
                    setTimeout(function() {
                        $card.fadeOut(400, function() {
                            $(this).remove();
                            checkIfEmpty();
                        });
                    }, 10000); // 10 segundos para que tenga tiempo de hacer clic
                } else {
                    $message.removeClass('success').addClass('error').text('❌ ' + response.data.message).show();
                    $btn.prop('disabled', false).html(originalText);
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('❌ Error de conexión').show();
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });
    
});
