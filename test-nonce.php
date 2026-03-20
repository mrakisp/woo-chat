<?php
/**
 * Debug script to test nonce generation
 * Access this file directly to check if nonce is being created properly
 * URL: http://yoursite.com/wp-content/plugins/woo-chat/test-nonce.php
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if WooCommerce is active
if ( ! function_exists( 'WC' ) ) {
    die('WooCommerce is not active!');
}

echo '<h2>Woo Chat Nonce Test</h2>';

// Create a nonce
$nonce = wp_create_nonce( 'woo_chat_nonce' );
echo '<p><strong>Generated Nonce:</strong> ' . esc_html( $nonce ) . '</p>';

// Verify the nonce immediately
$verified = wp_verify_nonce( $nonce, 'woo_chat_nonce' );
echo '<p><strong>Verification Result:</strong> ' . ( $verified ? 'Success ✓' : 'Failed ✗' ) . '</p>';

// Show AJAX URL
echo '<p><strong>AJAX URL:</strong> ' . esc_html( admin_url( 'admin-ajax.php' ) ) . '</p>';

// Check if user is logged in
echo '<p><strong>User Status:</strong> ' . ( is_user_logged_in() ? 'Logged In' : 'Not Logged In' ) . '</p>';

// Test AJAX endpoint
echo '<h3>Test AJAX Request:</h3>';
echo '<div id="test-result"></div>';
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
jQuery(document).ready(function($) {
    $.ajax({
        url: '<?php echo admin_url( "admin-ajax.php" ); ?>',
        type: 'POST',
        data: {
            action: 'woo_chat_get_order_status',
            nonce: '<?php echo $nonce; ?>',
            order_code: '123',
            email_phone: 'test@example.com'
        },
        success: function(response) {
            $('#test-result').html('<pre>' + JSON.stringify(response, null, 2) + '</pre>');
        },
        error: function(xhr, status, error) {
            $('#test-result').html('<p style="color: red;">Error: ' + error + '</p>');
        }
    });
});
</script>
