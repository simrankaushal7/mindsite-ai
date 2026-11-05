<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <p>Configure your Groq API credentials to enable MindSite AI for your WooCommerce products and website content.</p>
    
    <form method="post" action="">
        <?php 
        wp_nonce_field('mindsite_ai_api_verify'); 
        ?>

        <table class="form-table">
            <tr valign="top">
                <th scope="row">
                    <label for="my_ai_groq_api_key">Groq API Key</label>
                </th>
                <td>
                    <input type="password" 
                           id="mindsite_ai_groq_api_key"
                           name="mindsite_ai_groq_api_key" 
                           value="<?php echo esc_attr($saved_api_key); ?>" 
                           class="regular-text" 
                           placeholder="gsk_..." />
                    <p class="description">
                        Enter your Groq API key to power MindSite AI using the <code>openai/gpt-oss-120b</code> model.
                    </p>
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <input type="submit" name="mindsite_ai_api" id="submit" class="button button-primary" value="Save Changes">
        </p>
    </form>
</div>