<?php
/**
 * Plugin Name: Duplicate Post. Admin & CLI
 * Description: Duplica posts con multifecha vía CLI, REST, Admin.
 * Version: 1.0
 * Author: Pablo RM (pablo.rod@amorodio.es)
 */

if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/src/ao-duplicate-post.class.php';
require_once __DIR__ . '/src/ao-duplicate-post-rest-handler.php';
require_once __DIR__ . '/src/ao-duplicate-post-wpcli-handler.php';

Ao_Duplicate_Post::init();

new Ao_Duplicate_Post_REST_Handler();
if (defined('WP_CLI') && WP_CLI) {
  new Ao_Duplicate_Post_WPCLI_Handler();
}

