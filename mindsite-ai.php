<?php
/**
 * Plugin Name: MindSite AI
 * Plugin URI:  https://github.com/simrankoushal11/sitemind-ai
 * Description: High-performance, modular AI Assistant powered by Groq API (openai/gpt-oss-120b) for WordPress & WooCommerce data (RAG).
 * Version:     1.0.0
 * Author:      Simran Koushal
 * Text Domain: sitemind-ai
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MINDSITE_PATH' , plugin_dir_path(__FILE__));
define('MINDSITE_URL', plugin_dir_url(__FILE__));

require_once(MINDSITE_PATH .'/includes/class-settings.php');
require_once(MINDSITE_PATH .'/includes/class-ajax-handler.php');
require_once(MINDSITE_PATH .'/includes/class-shortcode.php');