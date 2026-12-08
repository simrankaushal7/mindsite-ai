<?php
if (!defined('ABSPATH')) {
    exit;
}

class MindSite_AI_Ajax_Handler {

    public function __construct() {
        // Register AJAX actions for logged-in and guest users
        add_action('wp_ajax_mindsite_chat_action', array($this, 'handle_chat_request'));
        add_action('wp_ajax_nopriv_mindsite_chat_action', array($this, 'handle_chat_request'));
    }

    public function handle_chat_request() {
        // Verify AJAX security nonce
        if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'mindsite_chat_nonce')) {
            wp_send_json_error(array('message' => 'Security check failed (Nonce verification failed).'));
        }

        $user_message = isset($_POST['message']) ? sanitize_text_field($_POST['message']) : '';

        if (empty($user_message)) {
            wp_send_json_error(array('message' => 'Message cannot be empty.'));
        }

        $api_key = get_option('mindsite_ai_groq_api_key', '');

        if (empty($api_key)) {
            wp_send_json_error(array('message' => 'Groq API key is not configured in admin settings.'));
        }

        $site_context = $this->get_rag_context();

        $api_url = 'https://api.groq.com/openai/v1/chat/completions';
        
       $body = array(
            'model' => 'openai/gpt-oss-120b',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => "You are an AI assistant for this WordPress/WooCommerce site. Use the provided site context (Titles, Prices, and URLs) to answer user questions.
                    CRITICAL RULES:
                    1. If the user asks for products based on price (e.g., under $100, cheapest, or price of a specific item), check the 'Price' field in the context and filter accurately.
                    2. When listing products, output them strictly as a clean HTML list using this exact format:
                    <ul>
                      <li><a href='EXACT_URL_FROM_CONTEXT' target='_blank'>Product Title</a> - $PRICE</li>
                    </ul>
                    3. NEVER use '#' as a placeholder URL. Always use the real URL provided in the context.
                    4. Do NOT use markdown tables or long descriptions. Keep it clean and concise for a chat widget.\n\n{$site_context}"
                ),
                array(
                    'role' => 'user',
                    'content' => $user_message
                )
            ),
            'temperature' => 0.2,
            'max_tokens' => 1024
        );
        $args = array(
            'body' => json_encode($body),
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 30,
        );

        $response = wp_remote_post($api_url, $args);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'API Connection Failed: ' . $response->get_error_message()));
        }

        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        if (isset($data['choices'][0]['message']['content'])) {
            $ai_reply = $data['choices'][0]['message']['content'];
            wp_send_json_success(array('reply' => $ai_reply));
        } else {
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error from Groq API.';
            wp_send_json_error(array('message' => $error_msg));
        }
    }

    private function get_rag_context() {
        $context = "";
        $posts = get_posts(array(
            'numberposts' => 5,
            'post_status' => 'publish'
        ));

        if (!empty($posts)) {
            $context .= "--- RECENT SITE POSTS ---\n";
            foreach ($posts as $post) {
                $url = get_permalink($post->ID);
                $context .= "Title: {$post->post_title} | URL: {$url}\n";
            }
        }

        if (class_exists('WooCommerce')) {
            $products = wc_get_products(array(
                'limit' => 15,
                'status' => 'publish'
            ));

            $currency = get_woocommerce_currency_symbol();

            if (!empty($products)) {
                $context .= "\n--- WOOCOMMERCE PRODUCTS ---\n";
                foreach ($products as $product) {
                    $url = $product->get_permalink();
                    $price = $product->get_price(); 
                    $context .= "Title: {$product->get_name()} | Price: {$currency}{$price} | URL: {$url}\n";
                }
            }
        }

        return $context;
    }
}

new MindSite_AI_Ajax_Handler();