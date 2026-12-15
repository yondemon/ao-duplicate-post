<?php
class Ao_Duplicate_Post {
    private static $instance = null;
    
    private function __construct() {
        add_action('post_row_actions', [$this, 'add_list_actions'], 10, 2); // 'hierarchical' => false
        add_action('page_row_actions', [$this, 'add_list_actions'], 10, 2); // 'hierarchical' => true

        // Calendario de ao-events: botón por evento (acción propia de ese plugin).
        add_action('ao_events_calendar_event_actions', [$this, 'add_calendar_actions'], 10, 1);

        add_action('post_submitbox_misc_actions', [$this, 'add_edit_actions']);
        add_action('page_submitbox_misc_actions', [$this, 'add_edit_actions']);

        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_block_editor_assets']);
        add_action('wp_ajax_show_ao-duplicate-post_modal', [$this, 'ajax_show_modal']);
        add_action('wp_ajax_process_ao-duplicate-post', [$this, 'ajax_process']);
    }
    
    public static function init() {
        if (self::$instance == null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function get_instance() {
        return self::init();
    }

    /**
     * Tipos de contenido que se pueden duplicar. Otros plugins añaden los suyos:
     *
     *   add_filter('ao_duplicate_post_allowed_post_types', function ($types) {
     *       $types[] = 'mi_cpt';
     *       return $types;
     *   });
     */
    public static function get_allowed_post_types() {
        $types = apply_filters('ao_duplicate_post_allowed_post_types', ['post', 'page']);
        return is_array($types) ? array_values(array_unique($types)) : ['post', 'page'];
    }

    public static function is_allowed($post_type) {
        return is_string($post_type) && in_array($post_type, self::get_allowed_post_types(), true);
    }

    /**
     * Enlace en lista admin
     */
    public function add_list_actions($actions, $post) {
        if (!self::is_allowed($post->post_type)) return $actions;
        $actions['ao_duplicate_post'] = sprintf(
            '<a href="%s" class="ao-duplicate-post-link">%s</a>',
            esc_url($this->get_modal_url($post->ID)),
            'Duplicar'
        );
        return $actions;
    }
    
    /**
     * Botón en el calendario de ao-events
     */
    public function add_calendar_actions($post) {
        if (!self::is_allowed($post->post_type) || !current_user_can('edit_post', $post->ID)) return;
        printf(
            '<a href="%s" class="ao-duplicate-post-link">%s</a>',
            esc_url($this->get_modal_url($post->ID)),
            'Duplicar'
        );
    }

    /**
     * Botón en edit screen (submitbox)
     */
    public function add_edit_actions($post) {
        if (!self::is_allowed($post->post_type)) return;
        echo '<div class="misc-pub-section ao-duplicate-post-section">';
        echo sprintf(
            '<a href="%s" class="button button-secondary ao-duplicate-post-link">%s</a>',
            esc_url($this->get_modal_url($post->ID)),
            'Duplicar'
        );
        echo '</div>';
    }
    
    /**
     * Assets admin
     */
    public function enqueue_admin_assets($hook) {
        // 'ao-events_page_ao-events-calendar': calendario de ao-events (Eventos > Calendario).
        if (!in_array($hook, ['edit.php', 'post.php', 'ao-events_page_ao-events-calendar'], true)) return;

        $screen = get_current_screen();
        $post_type = $screen ? $screen->post_type : '';
        if ('ao-events_page_ao-events-calendar' === $hook) $post_type = 'ao-events';
        if (!$screen || !self::is_allowed($post_type)) return;
        
        wp_enqueue_style('duplicate-modal-css', plugin_dir_url(__DIR__ . '/') . 'style.css', [], '2.0');
        wp_enqueue_script('duplicate-modal-js', plugin_dir_url(__DIR__ . '/') . 'script.js', ['jquery'], '2.0', true);
        wp_localize_script('duplicate-modal-js', 'duplicate_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('duplicate_nonce'),
            'success' => 'Eventos duplicados correctamente.',
            'modal_nonce' => wp_create_nonce('ao_nonce'),
        ]);
    }

    /**
     * Editor de bloques: el hook post_submitbox_misc_actions solo existe en el clásico,
     * así que se añade el botón con un plugin de editor (PluginPostStatusInfo).
     */
    public function enqueue_block_editor_assets() {
        $screen = get_current_screen();
        if (!$screen || !self::is_allowed($screen->post_type)) return;

        $url = plugin_dir_url(__DIR__ . '/');
        wp_enqueue_script(
            'ao-duplicate-post-block-editor',
            $url . 'block-editor.js',
            ['wp-plugins', 'wp-editor', 'wp-element', 'wp-data'],
            '2.1',
            true
        );
        wp_localize_script('ao-duplicate-post-block-editor', 'aoDuplicatePost', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ao_nonce'),
            'label'    => 'Duplicar',
        ]);
    }
    
    /**
     * AJAX: Mostrar modal
     */
    public function ajax_show_modal() {
        if (!current_user_can('edit_posts')) wp_send_json_error('Sin permisos');
        
        $post_id = intval($_GET['id'] ?? 0);
        if (!$post_id || !self::is_allowed(get_post_type($post_id))) wp_send_json_error('Post inválido');
        if (!current_user_can('edit_post', $post_id)) wp_send_json_error('Sin permisos');
        
        include plugin_dir_path(__DIR__ . '/') . 'templates/modal.php';
        wp_die();
    }
    
    /**
     * AJAX: Procesar duplicado
     */
    public function ajax_process() {
        if (!isset($_POST['ao_nonce']) ||
          !wp_verify_nonce($_POST['ao_nonce'], 'ao_duplicate_post') || 
          !current_user_can('edit_posts')) {
            wp_send_json_error('Acceso denegado');
        }
        
        $post_id = intval($_POST['post_id']);
        if (!current_user_can('edit_post', $post_id)) wp_send_json_error('Sin permisos');
        $dates_input = sanitize_textarea_field($_POST['dates']);
        $dates = array_filter(array_map('trim', explode("\n", $dates_input)));
        
        if (empty($dates)) wp_send_json_error('Introduce fechas');
        
        $results = $this->duplicate_posts($post_id, ['post_date' => $dates]);
        
        if (is_array($results)) {
            wp_send_json_success([
                'message' => sprintf('Creados %d eventos', count($results)),
                'ids' => $results,
                'reload' => true
            ]);
        }
        wp_send_json_error(is_wp_error($results) ? $results->get_error_message() : 'Error al duplicar');
    }
    
    /**
     * URL modal
     */
    private function get_modal_url($post_id) {
        return add_query_arg([
            'action' => 'show_ao-duplicate-post_modal',
            'id' => $post_id,
            'nonce' => wp_create_nonce('ao_nonce')
        ], admin_url('admin-ajax.php'));
    }
    
    /**
     * CORE: Duplicar posts (usado por todos)
     */
    public function duplicate_posts($source_id, $data) {
        $source_post = get_post($source_id);
        if (!$source_post) {
            return new WP_Error('invalid_source', 'Post origen inválido');
        }
        if (!self::is_allowed($source_post->post_type)) {
            return new WP_Error('post_type_not_allowed', sprintf('El tipo "%s" no se puede duplicar', $source_post->post_type));
        }
        
        $dates = $data['post_date'] ?? [$source_post->post_date];
        if (!is_array($dates)) $dates = [$dates];
        
        $duplicates = [];
        $previous_date = $source_post->post_date;
        
        foreach ($dates as $date_str) {
            $post_date = $this->parse_date($date_str, $previous_date);
            $new_post = [
                'post_content' => $source_post->post_content,
                'post_title' => $source_post->post_title,
                'post_status' => $data['post_status'] ?? 'publish', // 'draft',
                'post_type' => $source_post->post_type,
                'post_date' => $post_date,
                'post_modified' => $post_date,
            ];
            
            $new_id = wp_insert_post($new_post);
            if (is_wp_error($new_id)) {
                $duplicates[] = $new_id;
                continue;
            }
            
            // Copia metadatos
            $metas = get_post_meta($source_id);
            foreach ($metas as $key => $values) {
                delete_post_meta($new_id, $key); // Limpia duplicados
                foreach ($values as $value) {
                    add_post_meta($new_id, $key, maybe_unserialize($value));
                }
            }
            
            // Copia taxonomías
            $taxonomies = get_object_taxonomies($source_post);
            foreach ($taxonomies as $tax) {
                $terms = wp_get_object_terms($source_id, $tax, ['fields' => 'ids']);
                if (!is_wp_error($terms)) {
                    wp_set_object_terms($new_id, $terms, $tax);
                }
            }
            
            /**
             * Tras copiar metadatos y taxonomías: permite a otros plugins recalcular
             * lo que dependa de la fecha o de las metas (p.ej. claves únicas).
             */
            do_action('ao_duplicate_post_duplicated', $new_id, $source_id);

            $duplicates[] = $new_id;
            $previous_date = $post_date;
        }
        
        return $duplicates;
    }
    
    /**
     * Parse fecha con conservación de hora
     */
    private function parse_date($date_str, $base_date) {
        // +N días
        if (preg_match('/^\+(\d+)$/', $date_str, $matches)) {
            return date('Y-m-d H:i:s', strtotime("+{$matches[1]} days", strtotime($base_date)));
        }
        
        // Solo fecha YYYY-MM-DD → conserva hora
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_str)) {
            return $date_str . ' ' . date('H:i:s', strtotime($base_date));
        }
        
        // Completa
        $timestamp = strtotime($date_str);
        if ($timestamp === false) {
            throw new InvalidArgumentException("Fecha inválida: $date_str");
        }
        return date('Y-m-d H:i:s', $timestamp);
    }
}
