<?php
// Evita acceso directo.
if (!defined('ABSPATH')) exit;

/**
 * Duplica un post con fechas desde JSON.
 */
class Ao_Duplicate_Post_WPCLI_Handler {
    public function __construct() {
        WP_CLI::add_command('post ao-duplicate', [$this, 'duplicate']);
    }

    /**
     * Duplica post.
     *
     * ## OPTIONS
     *
     * <post_id>
     * : ID del post original.
     *
     * [<json_file>]
     * : Archivo JSON con datos (o usa STDIN). Ejemplo:
     * {
     *   "post_date": "2026-01-16 12:00:00",
     *   "post_modified": "2026-01-16 12:00:00",
     *   "post_status": "publish",
     *   "post_title": "Nuevo título"
     * }
     *
     * [--post_type=<type>]
     * : Tipo de post (default: original).
     *
     * ## EXAMPLES
     * wp post duplicate-json 123 example.json
     * echo '{"post_date":"2026-01-17 10:00:00"}' | wp post duplicate-json 123
     */
    public function duplicate($args, $assoc_args) {
        if (count($args) < 1) {
            WP_CLI::error('wp post ao-duplicate <post_id> [json]');
        }

        $post_id = intval($args[0]);
        $json_data = $this->read_json($args[1] ?? null);

        $core = Ao_Duplicate_Post::get_instance();
        $results = $core->duplicate_posts($post_id, $json_data);

        if (is_array($results)) {
            WP_CLI::success(sprintf('OK: %d duplicados [%s]', count($results), implode(', ', $results)));
        } else {
            WP_CLI::error($results->get_error_message());
        }
    }

    private function read_json($file) {
        $input = $file && file_exists($file) ? file_get_contents($file) : file_get_contents('php://stdin');
        if (empty(trim($input))) $input = '{}';
        $data = json_decode($input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            WP_CLI::error('JSON inválido');
        }
        return $data;
    }
}
