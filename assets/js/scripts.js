jQuery(document).ready(function($) {
    
    // ===== REGISTRO =====
    $('#ug-register-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        var password = $('#reg_password').val();
        var passwordConfirm = $('#reg_password_confirm').val();
        
        if (password !== passwordConfirm) {
            $message.removeClass('success').addClass('error').text('Las contraseñas no coinciden').show();
            return;
        }
        
        if (password.length < 6) {
            $message.removeClass('success').addClass('error').text('La contraseña debe tener al menos 6 caracteres').show();
            return;
        }
        
        $button.prop('disabled', true).text('Registrando...');
        $message.hide();
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_register',
                nonce: ugAjax.nonce,
                username: $('#reg_username').val(),
                email: $('#reg_email').val(),
                display_name: $('#reg_display_name').val(),
                password: password
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $form[0].reset();
                    setTimeout(function() {
                        window.location.href = response.data.redirect;
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $button.prop('disabled', false).text('Registrarse');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $button.prop('disabled', false).text('Registrarse');
            }
        });
    });
    
    // ===== LOGIN =====
    $('#ug-login-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        $button.prop('disabled', true).text('Iniciando sesión...');
        $message.hide();
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_login',
                nonce: ugAjax.nonce,
                username: $('#login_username').val(),
                password: $('#login_password').val(),
                remember: $('input[name="remember"]').is(':checked') ? 1 : 0
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    setTimeout(function() {
                        window.location.href = response.data.redirect;
                    }, 1000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $button.prop('disabled', false).text('Iniciar Sesión');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $button.prop('disabled', false).text('Iniciar Sesión');
            }
        });
    });
    
    // ===== VISTA PREVIA DE ARCHIVOS =====
    $('#post_files').on('change', function(e) {
        var files = e.target.files;
        var $preview = $('.ug-files-preview');
        $preview.empty();
        
        if (files.length > 5) {
            alert('Máximo 5 archivos');
            $(this).val('');
            return;
        }
        
        var videoCount = 0;
        
        Array.from(files).forEach(function(file, index) {
            if (file.type.startsWith('video/')) {
                videoCount++;
            }
        });
        
        if (videoCount > 2) {
            alert('Máximo 2 videos por publicación');
            $(this).val('');
            return;
        }
        
        Array.from(files).forEach(function(file, index) {
            var reader = new FileReader();
            var isVideo = file.type.startsWith('video/');
            
            reader.onload = function(e) {
                var $item = $('<div class="ug-preview-item"></div>');
                
                if (isVideo) {
                    $item.html('<video src="' + e.target.result + '"></video><span class="ug-file-type">Video</span>');
                } else {
                    $item.html('<img src="' + e.target.result + '"><span class="ug-file-type">Imagen</span>');
                }
                
                $preview.append($item);
            };
            
            reader.readAsDataURL(file);
        });
    });
    
    // ===== CREAR PUBLICACIÓN =====
    $('#ug-create-post-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        var files = $('#post_files')[0].files;
        
        if (!files || files.length === 0) {
            $message.removeClass('success').addClass('error').text('Debes seleccionar al menos un archivo').show();
            return;
        }
        
        $button.prop('disabled', true).text('Subiendo...');
        $message.hide();
        
        var formData = new FormData();
        formData.append('action', 'ug_create_post');
        formData.append('nonce', ugAjax.nonce);
        formData.append('title', $('#post_title').val());
        formData.append('description', $('#post_description').val());
        
        for (var i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $form[0].reset();
                    $('.ug-files-preview').empty();
                    $button.prop('disabled', false).text('Crear Publicación');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $button.prop('disabled', false).text('Crear Publicación');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error al subir').show();
                $button.prop('disabled', false).text('Crear Publicación');
            }
        });
    });
    
    // ===== VISTA PREVIA DE AVATAR =====
    $('#avatar_file').on('change', function(e) {
        var file = e.target.files[0];
        
        if (file) {
            if (!file.type.match('image.*')) {
                alert('Solo imágenes');
                $(this).val('');
                return;
            }
            
            if (file.size > 2 * 1024 * 1024) {
                alert('Máximo 2MB');
                $(this).val('');
                return;
            }
            
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#avatar-preview-image').attr('src', e.target.result);
                $('.ug-avatar-preview').show();
            };
            reader.readAsDataURL(file);
        } else {
            $('.ug-avatar-preview').hide();
        }
    });
    
    // ===== SUBIR AVATAR =====
    $('#ug-avatar-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        var file = $('#avatar_file')[0].files[0];
        
        if (!file) {
            $message.removeClass('success').addClass('error').text('Selecciona una foto').show();
            return;
        }
        
        $button.prop('disabled', true).text('Subiendo...');
        $message.hide();
        
        var formData = new FormData();
        formData.append('action', 'ug_upload_avatar');
        formData.append('nonce', ugAjax.nonce);
        formData.append('avatar', file);
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $form[0].reset();
                    $('.ug-avatar-preview').hide();
                    $button.prop('disabled', false).text('Subir Nueva Foto');
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                    $button.prop('disabled', false).text('Subir Nueva Foto');
                }
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error al subir').show();
                $button.prop('disabled', false).text('Subir Nueva Foto');
            }
        });
    });
    
    // ===== ACTUALIZAR PERFIL =====
    $('#ug-profile-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        $button.prop('disabled', true).text('Guardando...');
        $message.hide();
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_update_profile',
                nonce: ugAjax.nonce,
                display_name: $('#display_name').val(),
                description: $('#description').val(),
                email: $('#email').val()
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                }
                $button.prop('disabled', false).text('Guardar Cambios');
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $button.prop('disabled', false).text('Guardar Cambios');
            }
        });
    });
    
    // ===== CAMBIAR CONTRASEÑA =====
    $('#ug-password-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.ug-form-message');
        var $button = $form.find('button[type="submit"]');
        
        var newPassword = $('#new_password').val();
        var confirmPassword = $('#confirm_password').val();
        
        if (newPassword !== confirmPassword) {
            $message.removeClass('success').addClass('error').text('Las contraseñas no coinciden').show();
            return;
        }
        
        $button.prop('disabled', true).text('Cambiando...');
        $message.hide();
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_update_profile',
                nonce: ugAjax.nonce,
                display_name: '', // No cambiar
                description: '', // No cambiar
                email: '', // No cambiar
                current_password: $('#current_password').val(),
                new_password: newPassword
            },
            success: function(response) {
                if (response.success) {
                    $message.removeClass('error').addClass('success').text(response.data.message).show();
                    $form[0].reset();
                } else {
                    $message.removeClass('success').addClass('error').text(response.data.message).show();
                }
                $button.prop('disabled', false).text('Cambiar Contraseña');
            },
            error: function() {
                $message.removeClass('success').addClass('error').text('Error de conexión').show();
                $button.prop('disabled', false).text('Cambiar Contraseña');
            }
        });
    });
    
    // ===== LOGOUT =====
    $('#ug-logout-link').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('¿Cerrar sesión?')) {
            return;
        }
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_logout',
                nonce: ugAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = response.data.redirect;
                }
            }
        });
    });
    
    // ===== VER PUBLICACIÓN COMPLETA =====
    $(document).on('click', '.ug-view-post', function(e) {
        e.preventDefault();
        var postId = $(this).data('post-id');
        
        $.ajax({
            url: ugAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ug_get_post',
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    $('#ug-modal-body').html(response.data.html);
                    $('#ug-post-modal').fadeIn(300);
                }
            }
        });
    });
    
    // ===== CERRAR MODAL =====
    $('.ug-modal-close, .ug-modal-overlay').on('click', function() {
        $('#ug-post-modal').fadeOut(300);
    });
    
});
