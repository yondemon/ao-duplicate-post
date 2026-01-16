/**
 * AO Duplicate Post Modal - v2.0
 */
jQuery(document).ready(function($) {
    'use strict';
    
    // Capturar clics en lista Y edit screen
    $(document).on('click', '.ao-duplicate-post-link', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('click', '.ao-duplicate-post-link', $(this).attr('href'));
        loadModal($(this).attr('href'));
    });
    
    // Cerrar modal
    $(document).on('click', '.modal-close, .modal-overlay', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    // Submit formulario
    $(document).on('submit', '#ao-duplicate-post-form', function(e) {
        e.preventDefault();
        processDuplicate();
    });
    
    // ESC key
    $(document).on('keyup', function(e) {
        if (e.keyCode === 27 && $('#ao-duplicate-post-modal').length) {
            closeModal();
        }
    });
    // Ctrl+enter en textarea hace submit
    $(document).on('keydown', '#duplicate-form textarea', function(e) {
        const isEnter = e.key === 'Enter' || e.keyCode === 13;
        const isCtrl = e.ctrlKey || e.metaKey; // Ctrl (Windows/Linux) o Cmd (macOS)

        if (isEnter && isCtrl) {
            e.preventDefault(); // Evita salto de línea extra
            $(this).closest('form').trigger('submit');
        }
    });
    
    function loadModal(url) {
        // Prevenir múltiples modales
        closeModal();
        
        $.get(url)
            .done(function(html) {
                $('body').append(html);
                $('#dates').focus().val($('#dates').val()).trigger('input');
            })
            .fail(function() {
                alert('Error cargando modal');
            });
    }
    
    function closeModal() {
        $('#ao-duplicate-post-modal').fadeOut(200, function() {
            $(this).remove();
        });
    }
    
    function processDuplicate() {
        const $form = $('#ao-duplicate-post-form');
        const $btn = $form.find('.button-primary');
        const originalText = $btn.text();
        
        // Validar textarea
        const dates = $form.find("[name='dates']").val().trim();
        if (!dates) {
            alert('Introduce al menos una fecha');
            return;
        }
        
        $btn.prop('disabled', true).text('Duplicando...');
        
        $.post(duplicate_ajax.ajax_url, $form.serialize())
            .done(function(response) {
                if (response.success) {
                    alert(response.data.message);
                    if (response.data.reload) {
                        location.reload();
                    } else {
                        closeModal();
                    }
                } else {
                    alert('Error: ' + (response.data || 'Desconocido'));
                }
            })
            .fail(function() {
                alert('Error de conexión');
            })
            .always(function() {
                $btn.prop('disabled', false).text(originalText);
            });
    }
    
    // Auto-resize textarea
    $(document).on('input', '#dates', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
});
