<?php
class Ao_Duplicate_Post_REST_Handler {
    
    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    public function register_routes() {
        register_rest_route('ao-duplicate-post/v1', '/duplicate/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'duplicate_rest'],
            'permission_callback' => [$this, 'permissions'],
            'args' => [
                'id' => ['validate_callback' => [$this, 'validate_post_id']]
            ]
        ]);
    }
    
    public function duplicate_rest($request) {
        $post_id = intval($request['id']);
        $data = $request->get_json_params();
        
        if (!current_user_can('edit_post', $post_id)) {
            return new WP_Error('rest_forbidden', 'Sin permisos', ['status' => rest_authorization_required_code()]);
        }

        $core = Ao_Duplicate_Post::get_instance();
        $results = $core->duplicate_posts($post_id, $data);
        
        if (is_array($results)) {
            return rest_ensure_response([
                'success' => true,
                'duplicates' => array_map(function($id) {
                    return ['id' => $id, 'url' => get_permalink($id)];
                }, $results)
            ]);
        }
        return new WP_Error('duplicate_error', $results->get_error_message(), ['status' => 400]);
    }
    
    public function permissions() {
        return current_user_can('edit_posts');
    }
    
    public function validate_post_id($id) {
        return is_numeric($id) && get_post($id) && Ao_Duplicate_Post::is_allowed(get_post_type($id));
    }
}
