<?php
/**
 * Woo Chat Settings Class
 * Handles admin settings page
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Woo_Chat_Settings {
    
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add settings page to admin menu
     */
    public function add_settings_page() {
        add_submenu_page(
            'woocommerce',
            __( 'WooCommerce Chat Settings', 'woo-chat' ),
            __( 'Chat Settings', 'woo-chat' ),
            'manage_woocommerce',
            'woo-chat-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting(
            'woo_chat_settings',
            'woo_chat_options',
            array( $this, 'sanitize_settings' )
        );

        add_settings_section(
            'woo_chat_tracking_section',
            __( 'Order Tracking Settings', 'woo-chat' ),
            array( $this, 'render_tracking_section' ),
            'woo-chat-settings'
        );

        add_settings_field(
            'tracking_meta_keys',
            __( 'Tracking Number Meta Keys', 'woo-chat' ),
            array( $this, 'render_tracking_meta_keys_field' ),
            'woo-chat-settings',
            'woo_chat_tracking_section'
        );

        add_settings_section(
            'woo_chat_general_section',
            __( 'General Settings', 'woo-chat' ),
            array( $this, 'render_general_section' ),
            'woo-chat-settings'
        );

        add_settings_field(
            'support_phone',
            __( 'Support Phone Number', 'woo-chat' ),
            array( $this, 'render_support_phone_field' ),
            'woo-chat-settings',
            'woo_chat_general_section'
        );

        add_settings_field(
            'cancel_order_page',
            __( 'Cancel Order Page URL', 'woo-chat' ),
            array( $this, 'render_cancel_order_page_field' ),
            'woo-chat-settings',
            'woo_chat_general_section'
        );

        add_settings_field(
            'returns_page',
            __( 'Returns/Exchange Page URL', 'woo-chat' ),
            array( $this, 'render_returns_page_field' ),
            'woo-chat-settings',
            'woo_chat_general_section'
        );
    }

    /**
     * Render tracking section description
     */
    public function render_tracking_section() {
        echo '<p>' . __( 'Configure how the chat widget retrieves and displays order tracking information from multiple couriers.', 'woo-chat' ) . '</p>';
    }

    /**
     * Render general section description
     */
    public function render_general_section() {
        echo '<p>' . __( 'Configure general chat settings including contact information and page links.', 'woo-chat' ) . '</p>';
    }

    /**
     * Render support phone field
     */
    public function render_support_phone_field() {
        $options = get_option( 'woo_chat_options', array() );
        
        // Default structure for phone numbers
        $phone_1 = isset( $options['support_phone_1'] ) ? $options['support_phone_1'] : '';
        $phone_1_text = isset( $options['support_phone_1_text'] ) ? $options['support_phone_1_text'] : '';
        $phone_2 = isset( $options['support_phone_2'] ) ? $options['support_phone_2'] : '';
        $phone_2_text = isset( $options['support_phone_2_text'] ) ? $options['support_phone_2_text'] : '';
        ?>
        <style>
            .woo-chat-phone-row {
                display: grid;
                grid-template-columns: 200px 250px;
                gap: 10px;
                margin-bottom: 10px;
                align-items: center;
            }
            .woo-chat-phone-header {
                display: grid;
                grid-template-columns: 200px 250px;
                gap: 10px;
                margin-bottom: 5px;
                font-weight: 600;
            }
        </style>

        <div class="woo-chat-phone-header">
            <div><?php _e( 'Phone Number', 'woo-chat' ); ?></div>
            <div><?php _e( 'Optional Text (e.g., "για ρούχα")', 'woo-chat' ); ?></div>
        </div>

        <div class="woo-chat-phone-row">
            <input 
                type="text" 
                name="woo_chat_options[support_phone_1]" 
                value="<?php echo esc_attr( $phone_1 ); ?>" 
                class="regular-text"
                placeholder="e.g., 6955555555"
            />
            <input 
                type="text" 
                name="woo_chat_options[support_phone_1_text]" 
                value="<?php echo esc_attr( $phone_1_text ); ?>" 
                class="regular-text"
                placeholder="e.g., για ρούχα"
            />
        </div>

        <div class="woo-chat-phone-row">
            <input 
                type="text" 
                name="woo_chat_options[support_phone_2]" 
                value="<?php echo esc_attr( $phone_2 ); ?>" 
                class="regular-text"
                placeholder="e.g., 6944444444"
            />
            <input 
                type="text" 
                name="woo_chat_options[support_phone_2_text]" 
                value="<?php echo esc_attr( $phone_2_text ); ?>" 
                class="regular-text"
                placeholder="e.g., για παπούτσια"
            />
        </div>

        <p class="description">
            <?php _e( 'Phone numbers shown in messages when customer needs to contact support. Add optional text to specify the purpose of each phone.', 'woo-chat' ); ?>
        </p>
        <?php
    }

    /**
     * Render cancel order page field
     */
    public function render_cancel_order_page_field() {
        $options = get_option( 'woo_chat_options', array() );
        $cancel_order_page = isset( $options['cancel_order_page'] ) ? $options['cancel_order_page'] : '';
        ?>
        <input 
            type="url" 
            name="woo_chat_options[cancel_order_page]" 
            value="<?php echo esc_attr( $cancel_order_page ); ?>" 
            class="regular-text"
            placeholder="https://cosishoes.gr/politiki-epistrofon/"
        />
        <p class="description">
            <?php _e( 'URL to your order cancellation policy page (shown when customer asks how to cancel order).', 'woo-chat' ); ?>
        </p>
        <?php
    }

    /**
     * Render returns page field
     */
    public function render_returns_page_field() {
        $options = get_option( 'woo_chat_options', array() );
        $returns_page = isset( $options['returns_page'] ) ? $options['returns_page'] : '';
        ?>
        <input 
            type="url" 
            name="woo_chat_options[returns_page]" 
            value="<?php echo esc_attr( $returns_page ); ?>" 
            class="regular-text"
            placeholder="https://cosishoes.gr/returns/"
        />
        <p class="description">
            <?php _e( 'URL to your returns/exchange policy page (shown when customer asks about returns).', 'woo-chat' ); ?>
        </p>
        <?php
    }

    /**
     * Render tracking meta keys field (multiple)
     */
    public function render_tracking_meta_keys_field() {
        $options = get_option( 'woo_chat_options', array() );
        $tracking_meta_keys = isset( $options['tracking_meta_keys'] ) && is_array( $options['tracking_meta_keys'] ) 
            ? $options['tracking_meta_keys'] 
            : array();

        // Add one empty row if no keys exist
        if ( empty( $tracking_meta_keys ) ) {
            $tracking_meta_keys = array( array( 'label' => '', 'meta_key' => '', 'courier_key' => '' ) );
        }
        ?>
        <div id="woo-chat-tracking-keys-container">
            <style>
                .woo-chat-tracking-row {
                    display: grid;
                    grid-template-columns: 200px 250px 200px 50px;
                    gap: 10px;
                    margin-bottom: 10px;
                    align-items: start;
                }
                .woo-chat-tracking-row input {
                    padding: 8px;
                }
                .woo-chat-remove-btn {
                    background: #dc3545;
                    color: white;
                    border: none;
                    padding: 8px 12px;
                    cursor: pointer;
                    border-radius: 3px;
                    font-size: 16px;
                }
                .woo-chat-remove-btn:hover {
                    background: #c82333;
                }
                #woo-chat-add-tracking-btn {
                    margin-top: 10px;
                    background: #0073aa;
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    cursor: pointer;
                    border-radius: 3px;
                }
                #woo-chat-add-tracking-btn:hover {
                    background: #005a87;
                }
                .woo-chat-tracking-header {
                    display: grid;
                    grid-template-columns: 200px 250px 200px 50px;
                    gap: 10px;
                    margin-bottom: 5px;
                    font-weight: 600;
                }
            </style>

            <div class="woo-chat-tracking-header">
                <div><?php _e( 'Courier Label', 'woo-chat' ); ?></div>
                <div><?php _e( 'Meta Key', 'woo-chat' ); ?></div>
                <div><?php _e( 'Courier Key (optional)', 'woo-chat' ); ?></div>
                <div></div>
            </div>

            <?php foreach ( $tracking_meta_keys as $index => $tracking ) : ?>
                <div class="woo-chat-tracking-row">
                    <input 
                        type="text" 
                        name="woo_chat_options[tracking_meta_keys][<?php echo $index; ?>][label]" 
                        value="<?php echo esc_attr( isset( $tracking['label'] ) ? $tracking['label'] : '' ); ?>" 
                        placeholder="<?php _e( 'e.g., ΕΛΤΑ Courier', 'woo-chat' ); ?>"
                    />
                    <input 
                        type="text" 
                        name="woo_chat_options[tracking_meta_keys][<?php echo $index; ?>][meta_key]" 
                        value="<?php echo esc_attr( isset( $tracking['meta_key'] ) ? $tracking['meta_key'] : '' ); ?>" 
                        placeholder="<?php _e( 'e.g., _wet_tracking_numbers', 'woo-chat' ); ?>"
                    />
                    <input 
                        type="text" 
                        name="woo_chat_options[tracking_meta_keys][<?php echo $index; ?>][courier_key]" 
                        value="<?php echo esc_attr( isset( $tracking['courier_key'] ) ? $tracking['courier_key'] : '' ); ?>" 
                        placeholder="<?php _e( 'e.g., elta, speedex', 'woo-chat' ); ?>"
                    />
                    <button type="button" class="woo-chat-remove-btn" onclick="wooChatRemoveTrackingRow(this)">×</button>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" id="woo-chat-add-tracking-btn" onclick="wooChatAddTrackingRow()">
            + <?php _e( 'Add Another Courier', 'woo-chat' ); ?>
        </button>

        <p class="description" style="margin-top: 15px;">
            <strong><?php _e( 'How to use:', 'woo-chat' ); ?></strong><br>
            • <strong><?php _e( 'Courier Label:', 'woo-chat' ); ?></strong> <?php _e( 'The name shown to customers (e.g., "ΕΛΤΑ Courier", "Speedex")', 'woo-chat' ); ?><br>
            • <strong><?php _e( 'Meta Key:', 'woo-chat' ); ?></strong> <?php _e( 'The order meta key where tracking number is stored', 'woo-chat' ); ?><br>
            • <strong><?php _e( 'Courier Key:', 'woo-chat' ); ?></strong> <?php _e( 'If meta key stores array (like _wet_tracking_numbers), specify the array key (e.g., "elta", "speedex")', 'woo-chat' ); ?>
        </p>

        <script>
        function wooChatAddTrackingRow() {
            const container = document.getElementById('woo-chat-tracking-keys-container');
            const rows = container.querySelectorAll('.woo-chat-tracking-row');
            const newIndex = rows.length;
            
            const newRow = document.createElement('div');
            newRow.className = 'woo-chat-tracking-row';
            newRow.innerHTML = `
                <input type="text" name="woo_chat_options[tracking_meta_keys][${newIndex}][label]" placeholder="<?php _e( 'e.g., ΕΛΤΑ Courier', 'woo-chat' ); ?>" />
                <input type="text" name="woo_chat_options[tracking_meta_keys][${newIndex}][meta_key]" placeholder="<?php _e( 'e.g., _wet_tracking_numbers', 'woo-chat' ); ?>" />
                <input type="text" name="woo_chat_options[tracking_meta_keys][${newIndex}][courier_key]" placeholder="<?php _e( 'e.g., elta, speedex', 'woo-chat' ); ?>" />
                <button type="button" class="woo-chat-remove-btn" onclick="wooChatRemoveTrackingRow(this)">×</button>
            `;
            
            container.appendChild(newRow);
        }

        function wooChatRemoveTrackingRow(button) {
            const container = document.getElementById('woo-chat-tracking-keys-container');
            const rows = container.querySelectorAll('.woo-chat-tracking-row');
            
            // Keep at least one row
            if (rows.length > 1) {
                button.closest('.woo-chat-tracking-row').remove();
            } else {
                alert('<?php _e( 'You must have at least one tracking configuration.', 'woo-chat' ); ?>');
            }
        }
        </script>
        <?php
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        if ( isset( $input['tracking_meta_keys'] ) && is_array( $input['tracking_meta_keys'] ) ) {
            $sanitized['tracking_meta_keys'] = array();
            
            foreach ( $input['tracking_meta_keys'] as $tracking ) {
                // Only save if meta_key is not empty
                if ( ! empty( $tracking['meta_key'] ) ) {
                    $sanitized['tracking_meta_keys'][] = array(
                        'label'       => sanitize_text_field( $tracking['label'] ),
                        'meta_key'    => sanitize_text_field( $tracking['meta_key'] ),
                        'courier_key' => sanitize_text_field( $tracking['courier_key'] ),
                    );
                }
            }
        }

        if ( isset( $input['support_phone_1'] ) ) {
            $sanitized['support_phone_1'] = sanitize_text_field( $input['support_phone_1'] );
        }

        if ( isset( $input['support_phone_1_text'] ) ) {
            $sanitized['support_phone_1_text'] = sanitize_text_field( $input['support_phone_1_text'] );
        }

        if ( isset( $input['support_phone_2'] ) ) {
            $sanitized['support_phone_2'] = sanitize_text_field( $input['support_phone_2'] );
        }

        if ( isset( $input['support_phone_2_text'] ) ) {
            $sanitized['support_phone_2_text'] = sanitize_text_field( $input['support_phone_2_text'] );
        }

        if ( isset( $input['cancel_order_page'] ) ) {
            $sanitized['cancel_order_page'] = esc_url_raw( $input['cancel_order_page'] );
        }

        if ( isset( $input['returns_page'] ) ) {
            $sanitized['returns_page'] = esc_url_raw( $input['returns_page'] );
        }

        return $sanitized;
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Save settings message
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error(
                'woo_chat_messages',
                'woo_chat_message',
                __( 'Settings saved successfully.', 'woo-chat' ),
                'updated'
            );
        }

        settings_errors( 'woo_chat_messages' );
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields( 'woo_chat_settings' );
                do_settings_sections( 'woo-chat-settings' );
                submit_button();
                ?>
            </form>

            <hr>

            <h2><?php _e( 'How It Works', 'woo-chat' ); ?></h2>
            <div style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 15px; margin-top: 15px;">
                <h3><?php _e( 'Order Status Messages', 'woo-chat' ); ?></h3>
                <p><?php _e( 'The chat automatically detects the order status and provides friendly, human-like responses:', 'woo-chat' ); ?></p>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><strong><?php _e( 'Completed with tracking:', 'woo-chat' ); ?></strong> <?php _e( 'Shows tracking number and friendly delivery message', 'woo-chat' ); ?></li>
                    <li><strong><?php _e( 'Completed without tracking:', 'woo-chat' ); ?></strong> <?php _e( 'Confirms completion and offers help', 'woo-chat' ); ?></li>
                    <li><strong><?php _e( 'Processing:', 'woo-chat' ); ?></strong> <?php _e( 'Reassures customer that order is being prepared', 'woo-chat' ); ?></li>
                    <li><strong><?php _e( 'On Hold:', 'woo-chat' ); ?></strong> <?php _e( 'Asks customer to contact for payment confirmation', 'woo-chat' ); ?></li>
                    <li><strong><?php _e( 'Pending:', 'woo-chat' ); ?></strong> <?php _e( 'Friendly reminder about payment', 'woo-chat' ); ?></li>
                    <li><strong><?php _e( 'Cancelled/Refunded/Failed:', 'woo-chat' ); ?></strong> <?php _e( 'Apologizes and offers assistance', 'woo-chat' ); ?></li>
                </ul>
            </div>

            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-top: 15px;">
                <h3><?php _e( 'Configuration Examples', 'woo-chat' ); ?></h3>
                
                <h4><?php _e( 'Example 1: WooCommerce Extend Tools (_wet_tracking_numbers)', 'woo-chat' ); ?></h4>
                <p><?php _e( 'This plugin stores tracking as an array with courier keys:', 'woo-chat' ); ?></p>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><strong><?php _e( 'Courier Label:', 'woo-chat' ); ?></strong> ΕΛΤΑ Courier</li>
                    <li><strong><?php _e( 'Meta Key:', 'woo-chat' ); ?></strong> _wet_tracking_numbers</li>
                    <li><strong><?php _e( 'Courier Key:', 'woo-chat' ); ?></strong> elta</li>
                </ul>
                <p><?php _e( 'Add another row for each courier (speedex, acs, geniki, etc.)', 'woo-chat' ); ?></p>

                <h4 style="margin-top: 15px;"><?php _e( 'Example 2: Simple String Meta Key', 'woo-chat' ); ?></h4>
                <p><?php _e( 'If tracking is stored as a simple text field:', 'woo-chat' ); ?></p>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><strong><?php _e( 'Courier Label:', 'woo-chat' ); ?></strong> Courier</li>
                    <li><strong><?php _e( 'Meta Key:', 'woo-chat' ); ?></strong> elta_tracking_number</li>
                    <li><strong><?php _e( 'Courier Key:', 'woo-chat' ); ?></strong> <?php _e( '(leave empty)', 'woo-chat' ); ?></li>
                </ul>

                <h4 style="margin-top: 15px;"><?php _e( 'Common Meta Keys:', 'woo-chat' ); ?></h4>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><code>_wet_tracking_numbers</code> - <?php _e( 'WooCommerce Extend Tools (array)', 'woo-chat' ); ?></li>
                    <li><code>elta_tracking_number</code> - <?php _e( 'ΕΛΤΑ Courier plugins (string)', 'woo-chat' ); ?></li>
                    <li><code>_wc_shipment_tracking_items</code> - <?php _e( 'WooCommerce Shipment Tracking (array)', 'woo-chat' ); ?></li>
                    <li><code>_tracking_number</code> - <?php _e( 'Generic tracking plugins (string)', 'woo-chat' ); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
}
