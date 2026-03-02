/**
 * JavaScript MEJORADO para el sistema de verificación de email
 * 
 * Archivo: assets/js/verification-scripts.js
 * 
 * Incluye:
 * - Manejo del formulario de reenvío
 * - Validación en tiempo real
 * - Feedback visual mejorado
 * - Prevención de múltiples envíos
 */

(function($) {
    'use strict';
    
    /**
     * Manejador del formulario de reenvío de verificación
     */
    function initResendForm() {
        var $form = $('#ug-resend-verification-form');
        
        if ($form.length === 0) {
            return;
        }
        
        var $emailInput = $form.find('#resend_email');
        var $messageDiv = $form.find('.ug-form-message');
        var $submitButton = $form.find('button[type="submit"]');
        var originalButtonText = $submitButton.text();
        
        // Validación en tiempo real del email
        $emailInput.on('blur', function() {
            var email = $(this).val();
            if (email && !isValidEmail(email)) {
                showInputError($emailInput, 'Por favor ingresa un email válido');
            } else {
                clearInputError($emailInput);
            }
        });
        
        // Limpiar error al escribir
        $emailInput.on('input', function() {
            clearInputError($emailInput);
        });
        
        // Manejar envío del formulario
        $form.on('submit', function(e) {
            e.preventDefault();
            
            var email = $emailInput.val().trim();
            
            // Validación básica
            if (!email) {
                showMessage('Por favor ingresa tu email', 'error');
                return;
            }
            
            if (!isValidEmail(email)) {
                showMessage('Por favor ingresa un email válido', 'error');
                return;
            }
            
            // Deshabilitar botón y mostrar loading
            $submitButton.prop('disabled', true).html(
                '<span class="spinner"></span> Enviando...'
            );
            $messageDiv.hide();
            
            // Enviar petición AJAX
            $.ajax({
                url: ugAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'ug_resend_verification',
                    nonce: ugAjax.nonce,
                    email: email
                },
                timeout: 10000, // 10 segundos timeout
                success: function(response) {
                    if (response.success) {
                        showMessage(response.data.message, 'success');
                        $form[0].reset();
                        
                        // Opcional: Auto-hide success message después de 5 segundos
                        setTimeout(function() {
                            $messageDiv.fadeOut();
                        }, 5000);
                    } else {
                        showMessage(response.data.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    if (status === 'timeout') {
                        showMessage('La solicitud tardó demasiado. Por favor intenta de nuevo.', 'error');
                    } else {
                        showMessage('Error de conexión. Por favor verifica tu internet e intenta de nuevo.', 'error');
                    }
                    console.error('AJAX Error:', status, error);
                },
                complete: function() {
                    // Re-habilitar botón
                    $submitButton.prop('disabled', false).text(originalButtonText);
                }
            });
        });
        
        /**
         * Mostrar mensaje de feedback
         */
        function showMessage(message, type) {
            var bgColor, textColor, icon;
            
            if (type === 'success') {
                bgColor = '#d4edda';
                textColor = '#155724';
                icon = '✓';
            } else if (type === 'error') {
                bgColor = '#f8d7da';
                textColor = '#721c24';
                icon = '✗';
            } else {
                bgColor = '#fff3cd';
                textColor = '#856404';
                icon = '⚠';
            }
            
            $messageDiv
                .html('<p style="margin: 0;">' + icon + ' ' + escapeHtml(message) + '</p>')
                .css({
                    'background': bgColor,
                    'color': textColor,
                    'padding': '15px',
                    'border-radius': '5px',
                    'margin-bottom': '15px',
                    'display': 'block'
                })
                .show();
        }
        
        /**
         * Mostrar error en input específico
         */
        function showInputError($input, message) {
            clearInputError($input);
            
            $input.css({
                'border-color': '#dc3545',
                'box-shadow': '0 0 0 0.2rem rgba(220, 53, 69, 0.25)'
            });
            
            $input.after(
                '<small class="ug-input-error" style="color: #dc3545; display: block; margin-top: 5px;">' + 
                escapeHtml(message) + 
                '</small>'
            );
        }
        
        /**
         * Limpiar error de input
         */
        function clearInputError($input) {
            $input.css({
                'border-color': '',
                'box-shadow': ''
            });
            $input.siblings('.ug-input-error').remove();
        }
    }
    
    /**
     * Validar formato de email
     */
    function isValidEmail(email) {
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
    /**
     * Escape HTML para prevenir XSS
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    /**
     * Animación de spinner
     */
    function addSpinnerStyles() {
        if ($('#ug-spinner-styles').length === 0) {
            $('<style id="ug-spinner-styles">')
                .text(`
                    .spinner {
                        display: inline-block;
                        width: 14px;
                        height: 14px;
                        border: 2px solid rgba(255,255,255,.3);
                        border-radius: 50%;
                        border-top-color: #fff;
                        animation: ug-spin 0.6s linear infinite;
                        margin-right: 5px;
                    }
                    @keyframes ug-spin {
                        to { transform: rotate(360deg); }
                    }
                `)
                .appendTo('head');
        }
    }
    
    /**
     * Inicializar cuando el DOM esté listo
     */
    $(document).ready(function() {
        addSpinnerStyles();
        initResendForm();
    });
    
})(jQuery);
