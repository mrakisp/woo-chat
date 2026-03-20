<?php
/**
 * Woo Chat Widget Class
 * Handles the frontend display of the chat widget
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Woo_Chat_Widget {
    
    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_footer', array( $this, 'render_chat_widget' ) );
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        // Enqueue CSS
        wp_enqueue_style(
            'woo-chat-style',
            WOO_CHAT_URL . 'assets/css/woo-chat.css',
            array(),
            WOO_CHAT_VERSION
        );

        // Enqueue jQuery (if not already loaded)
        wp_enqueue_script( 'jquery' );

        // Enqueue JavaScript
        wp_enqueue_script(
            'woo-chat-script',
            WOO_CHAT_URL . 'assets/js/woo-chat.js',
            array( 'jquery' ),
            WOO_CHAT_VERSION,
            true
        );

        // Localize script with AJAX URL and nonce
        wp_localize_script(
            'woo-chat-script',
            'wooChatData',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'woo_chat_nonce' )
            )
        );
    }

    /**
     * Render chat widget in footer
     */
    public function render_chat_widget() {
        include WOO_CHAT_PATH . 'templates/chat-widget.php';
    }

    /**
     * Get predefined questions
     */
    public static function get_predefined_questions() {
        $options = get_option( 'woo_chat_options', array() );
        
        $cancel_order_page = isset( $options['cancel_order_page'] ) && ! empty( $options['cancel_order_page'] ) 
            ? $options['cancel_order_page'] 
            : '';
        $returns_page = isset( $options['returns_page'] ) && ! empty( $options['returns_page'] ) 
            ? $options['returns_page'] 
            : '';

        // Build phone contact message with both phones if available
        $phone_parts = array();
        
        if ( ! empty( $options['support_phone_1'] ) ) {
            $phone_1_text = ! empty( $options['support_phone_1_text'] ) 
                ? ' ' . esc_html( $options['support_phone_1_text'] ) 
                : '';
            $phone_parts[] = '<strong>' . esc_html( $options['support_phone_1'] ) . '</strong>' . $phone_1_text;
        }
        
        if ( ! empty( $options['support_phone_2'] ) ) {
            $phone_2_text = ! empty( $options['support_phone_2_text'] ) 
                ? ' ' . esc_html( $options['support_phone_2_text'] ) 
                : '';
            $phone_parts[] = '<strong>' . esc_html( $options['support_phone_2'] ) . '</strong>' . $phone_2_text;
        }
        
        $phone_contact = '';
        if ( ! empty( $phone_parts ) ) {
            if ( count( $phone_parts ) === 1 ) {
                $phone_contact = ' στο ' . $phone_parts[0];
            } else {
                $phone_contact = ' στο ' . implode( ' ή στο ', $phone_parts );
            }
        }

        // Build cancel order response
        $cancel_response = 'Καταλαβαίνω ότι θέλεις να ακυρώσεις την παραγγελία σου. 😊<br><br>';
        if ( $cancel_order_page ) {
            $cancel_response .= 'Μπορείς να βρεις όλες τις πληροφορίες για ακυρώσεις στη <a href="' . esc_url( $cancel_order_page ) . '" target="_blank" style="color: #0073aa; font-weight: bold;">σελίδα πολιτικής επιστροφών</a>. 📋<br><br>';
        }
        $cancel_response .= 'Εναλλακτικά, επικοινώνησε μαζί μας' . $phone_contact . ' και θα σε βοηθήσουμε αμέσως! 💙';

        // Build returns response
        $returns_response = 'Θέλεις να κάνεις επιστροφή ή αλλαγή; Κανένα πρόβλημα! 😊<br><br>';
        if ( $returns_page ) {
            $returns_response .= 'Όλες οι λεπτομέρειες για επιστροφές και αλλαγές βρίσκονται στη <a href="' . esc_url( $returns_page ) . '" target="_blank" style="color: #0073aa; font-weight: bold;">σελίδα επιστροφών</a>. 📦↩️<br><br>';
        }
        $returns_response .= 'Αν έχεις οποιαδήποτε απορία, καλέσε μας' . $phone_contact . ' και θα χαρούμε να σε εξυπηρετήσουμε! 🤝';

        return apply_filters( 'woo_chat_predefined_questions', array(
            array(
                'question' => 'Που είναι η παραγγελία μου?',
                'response' => 'Παρακαλώ δώσε μου το email ή το τηλέφωνο σου που χρησιμοποίησες για την παραγγελία',
                'requires_tracking' => true
            ),
            array(
                'question' => 'Πώς μπορώ να ακυρώσω την παραγγελία μου?',
                'response' => $cancel_response,
                'requires_tracking' => false
            ),
            array(
                'question' => 'Πώς μπορώ να κάνω μια επιστροφή ή αλλαγή?',
                'response' => $returns_response,
                'requires_tracking' => false
            )
        ) );
    }
}
