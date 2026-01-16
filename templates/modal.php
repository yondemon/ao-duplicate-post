<div id="ao-duplicate-post-modal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Duplicar evento multifecha</h3>
            <span class="modal-close">&times;</span>
        </div>
        <form id="ao-duplicate-post-form">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($_GET['id']); ?>">
            <input type="hidden" name="action" value="process_ao-duplicate-post">
            <?php wp_nonce_field( 'ao_duplicate_post', 'ao_nonce' ); ?>
            
            <div class="form-field">
                <label for="ao-duplicate-post-form-dates">Fechas (una por línea):</label>
                <textarea name="dates" id="ao-duplicate-post-form-dates" rows="8" placeholder="+7&#10;2026-01-20&#10;+0" required></textarea>
                <small>Relativas acumulan. YYYY-MM-DD conserva hora original.</small>
            </div>
            
            <div class="form-actions">
                <button type="button" class="button modal-close">Cancelar</button>
                <button type="submit" class="button button-primary">Duplicar</button>
            </div>
        </form>
    </div>
</div>
