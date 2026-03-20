<?php
/**
 * Woo Chat AJAX Class
 * Handles AJAX requests for order status
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Woo_Chat_Ajax {
    
    public function __construct() {
        // AJAX actions for both logged in and non-logged in users
        add_action( 'wp_ajax_woo_chat_get_order_status', array( $this, 'get_order_status' ) );
        add_action( 'wp_ajax_nopriv_woo_chat_get_order_status', array( $this, 'get_order_status' ) );
    }

    /**
     * Get order status via AJAX
     */
    public function get_order_status() {
        // Verify nonce
        $nonce_check = check_ajax_referer( 'woo_chat_nonce', 'nonce', false );
        if ( ! $nonce_check ) {
            wp_send_json_error( array(
                'message' => __( 'Μη έγκυρο αίτημα ασφαλείας.', 'woo-chat' )
            ) );
            wp_die();
        }

        // Get order code and email/phone from request
        $order_code = isset( $_POST['order_code'] ) ? sanitize_text_field( $_POST['order_code'] ) : '';
        $email_phone = isset( $_POST['email_phone'] ) ? sanitize_text_field( $_POST['email_phone'] ) : '';

        if ( empty( $order_code ) ) {
            wp_send_json_error( array(
                'message' => __( 'Παρακαλώ εισάγετε τον κωδικό παραγγελίας.', 'woo-chat' )
            ) );
        }

        if ( empty( $email_phone ) ) {
            wp_send_json_error( array(
                'message' => __( 'Παρακαλώ εισάγετε το email ή τηλέφωνο σας.', 'woo-chat' )
            ) );
        }

        // Try to find the order
        $order = $this->find_order( $order_code );

        if ( ! $order ) {
            wp_send_json_error( array(
                'message' => __( 'Δεν βρέθηκε παραγγελία με αυτόν τον κωδικό.', 'woo-chat' )
            ) );
        }

        // Verify email or phone matches the order
        if ( ! $this->verify_order_contact( $order, $email_phone ) ) {
            wp_send_json_error( array(
                'message' => __( 'Το email ή τηλέφωνο δεν ταιριάζει με αυτήν την παραγγελία.', 'woo-chat' )
            ) );
        }

        // Get order data
        $order_data = $this->prepare_order_data( $order );

        wp_send_json_success( $order_data );
    }

    /**
     * Find order by order number or ID
     */
    private function find_order( $order_code ) {
        // Try to get order by ID first
        if ( is_numeric( $order_code ) ) {
            $order = wc_get_order( $order_code );
            if ( $order ) {
                return $order;
            }
        }

        // Try to find by order number
        $orders = wc_get_orders( array(
            'limit'        => 1,
            'orderby'      => 'date',
            'order'        => 'DESC',
            'meta_key'     => '_order_number',
            'meta_value'   => $order_code,
        ) );

        if ( ! empty( $orders ) ) {
            return $orders[0];
        }

        // Try direct search by order number in the database
        global $wpdb;
        $order_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
            WHERE post_type = 'shop_order' 
            AND ID = %s",
            $order_code
        ) );

        if ( $order_id ) {
            return wc_get_order( $order_id );
        }

        return false;
    }

    /**
     * Verify email or phone matches the order
     */
    private function verify_order_contact( $order, $email_phone ) {
        $billing_email = $order->get_billing_email();
        $billing_phone = $order->get_billing_phone();

        // Remove spaces and special characters for phone comparison
        $cleaned_input = preg_replace('/[^0-9+]/', '', $email_phone);
        $cleaned_billing_phone = preg_replace('/[^0-9+]/', '', $billing_phone);

        // Check if input matches email or phone
        if ( strtolower( $email_phone ) === strtolower( $billing_email ) ) {
            return true;
        }

        if ( ! empty( $cleaned_input ) && $cleaned_input === $cleaned_billing_phone ) {
            return true;
        }

        // Also check if input is contained in phone (for partial matches)
        if ( ! empty( $cleaned_input ) && strpos( $cleaned_billing_phone, $cleaned_input ) !== false ) {
            return true;
        }

        return false;
    }

    /**
     * Prepare order data for response
     */
    private function prepare_order_data( $order ) {
        $status = $order->get_status();
        $order_number = $order->get_order_number();
        $date = $order->get_date_created()->date_i18n( 'd/m/Y H:i' );
        $total = strip_tags( html_entity_decode( $order->get_formatted_order_total() ) );

        // Get tracking number if configured
        $tracking_info = $this->get_tracking_info( $order );

        // Get products HTML
        $products_html = $this->get_products_html( $order );

        // Generate human-friendly message based on status
        $message = $this->generate_status_message( $order, $status, $tracking_info, $products_html );

        return array(
            'order_id'      => $order->get_id(),
            'order_number'  => $order_number,
            'status'        => $status,
            'date'          => $date,
            'total'         => $total,
            'message'       => $message,
        );
    }

    /**
     * Get products HTML with images and variations
     */
    private function get_products_html( $order ) {
        $items = $order->get_items();
        
        if ( empty( $items ) ) {
            return '';
        }

        $products_html = '<div class="woo-chat-products"><strong>📦 Προϊόντα:</strong><br><br>';
        
        foreach ( $items as $item_id => $item ) {
            $product = $item->get_product();
            
            if ( ! $product ) {
                continue;
            }

            // Get product image
            $image_id = $product->get_image_id();
            $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
            
            if ( ! $image_url ) {
                $image_url = wc_placeholder_img_src( 'thumbnail' );
            }

            // Get product name
            $product_name = $item->get_name();
            $quantity = $item->get_quantity();
            
            // Get variation details if it's a variable product
            $variation_html = '';
            if ( $product->is_type( 'variation' ) ) {
                $attributes = $item->get_meta_data();
                $variation_parts = array();
                
                foreach ( $attributes as $meta ) {
                    $meta_data = $meta->get_data();
                    $key = $meta_data['key'];
                    
                    // Only show variation attributes (they start with pa_ or are direct attributes)
                    if ( strpos( $key, 'pa_' ) === 0 || strpos( $key, 'attribute_' ) === 0 || taxonomy_exists( $key ) ) {
                        $attribute_name = wc_attribute_label( str_replace( 'attribute_', '', $key ) );
                        $attribute_value = $meta_data['value'];
                        
                        if ( $attribute_value ) {
                            $variation_parts[] = '<span style="color: #666;">' . esc_html( $attribute_name ) . ':</span> <strong>' . esc_html( $attribute_value ) . '</strong>';
                        }
                    }
                }
                
                if ( ! empty( $variation_parts ) ) {
                    $variation_html = '<div class="woo-chat-product-variation">' . implode( ' | ', $variation_parts ) . '</div>';
                }
            }

            // Build product HTML
            $products_html .= '<div class="woo-chat-product-item">';
            $products_html .= '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $product_name ) . '" class="woo-chat-product-image">';
            $products_html .= '<div class="woo-chat-product-details">';
            $products_html .= '<div class="woo-chat-product-name">' . esc_html( $product_name ) . '</div>';
            
            if ( $variation_html ) {
                $products_html .= $variation_html;
            }
            
            $products_html .= '<div class="woo-chat-product-quantity">Ποσότητα: ' . esc_html( $quantity ) . '</div>';
            $products_html .= '</div>';
            $products_html .= '</div>';
        }
        
        $products_html .= '</div>';
        
        return $products_html;
    }

    /**
     * Get tracking information from order meta
     */
    private function get_tracking_info( $order ) {
        $options = get_option( 'woo_chat_options', array() );
        $tracking_meta_keys = isset( $options['tracking_meta_keys'] ) && is_array( $options['tracking_meta_keys'] ) 
            ? $options['tracking_meta_keys'] 
            : array();

        if ( empty( $tracking_meta_keys ) ) {
            return false;
        }

        $tracking_results = array();

        foreach ( $tracking_meta_keys as $tracking_config ) {
            if ( empty( $tracking_config['meta_key'] ) ) {
                continue;
            }

            $meta_key = $tracking_config['meta_key'];
            $courier_key = ! empty( $tracking_config['courier_key'] ) ? $tracking_config['courier_key'] : '';
            $label = ! empty( $tracking_config['label'] ) ? $tracking_config['label'] : '';

            $tracking_data = $order->get_meta( $meta_key, true );

            if ( empty( $tracking_data ) ) {
                continue;
            }

            // Handle different formats
            if ( is_array( $tracking_data ) ) {
                // If courier_key is specified, try to get that specific key from the array
                if ( ! empty( $courier_key ) && isset( $tracking_data[ $courier_key ] ) ) {
                    $tracking_number = $tracking_data[ $courier_key ];
                    if ( ! empty( $tracking_number ) ) {
                        $tracking_results[] = array(
                            'label'  => $label,
                            'number' => $tracking_number
                        );
                    }
                } else {
                    // Get first non-empty value from array
                    foreach ( $tracking_data as $key => $value ) {
                        if ( ! empty( $value ) ) {
                            $tracking_number = is_array( $value ) ? reset( $value ) : $value;
                            if ( ! empty( $tracking_number ) ) {
                                $display_label = $label ? $label : ucfirst( $key );
                                $tracking_results[] = array(
                                    'label'  => $display_label,
                                    'number' => $tracking_number
                                );
                                break; // Only get first one if no courier_key specified
                            }
                        }
                    }
                }
            } elseif ( is_string( $tracking_data ) && ! empty( $tracking_data ) ) {
                // Simple string value
                $tracking_results[] = array(
                    'label'  => $label,
                    'number' => $tracking_data
                );
            }
        }

        return ! empty( $tracking_results ) ? $tracking_results : false;
    }

    /**
     * Generate human-friendly status message
     */
    private function generate_status_message( $order, $status, $tracking_info, $products_html = '' ) {
        $order_number = $order->get_order_number();
        $date = $order->get_date_created()->date_i18n( 'd/m/Y' );
        $total = strip_tags( html_entity_decode( $order->get_formatted_order_total() ) );

        // Get support phone from settings
        $options = get_option( 'woo_chat_options', array() );
        
        // Build phone text with both phone numbers if available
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
        
        $phone_text = '';
        if ( ! empty( $phone_parts ) ) {
            if ( count( $phone_parts ) === 1 ) {
                $phone_text = ' στο ' . $phone_parts[0];
            } else {
                $phone_text = ' στο ' . implode( ' ή στο ', $phone_parts );
            }
        }

        $messages = array(
            'completed' => array(
                'with_tracking' => "Τέλεια! 🎉 Η παραγγελία σου #{$order_number} έχει ολοκληρωθεί και παραδοθεί επιτυχώς στην εταιρεία courier! Ο αριθμός αποστολής είναι: <br><br>" .
                    "{tracking}<br>" .
                    "{products}<br>" .
                    "Αν έχεις οποιαδήποτε απορία ή πρόβλημα με την παραγγελία σου, μην διστάσεις να επικοινωνήσεις μαζί μας{$phone_text}! 😊",
                'without_tracking' => "Υπέροχα! ✅ Η παραγγελία σου #{$order_number} έχει ολοκληρωθεί επιτυχώς!<br><br>" .
                    "📅 Ημερομηνία: {$date}<br>" .
                    "💰 Σύνολο: {$total}<br><br>" .
                    "{products}<br>" .
                    "Ελπίζουμε να είσαι ευχαριστημένος/η! Αν χρειάζεσαι κάτι άλλο, είμαστε εδώ για να σε βοηθήσουμε{$phone_text}! 😊"
            ),
            'processing' => "Εξαιρετικά νέα! 👍 Η παραγγελία σου #{$order_number} είναι σε επεξεργασία αυτή τη στιγμή!<br><br>" .
                "Η ομάδα μας την ετοιμάζει με προσοχή και σύντομα θα σταλεί. Συνήθως χρειάζονται 1-2 εργάσιμες ημέρες.<br><br>" .
                "📅 Ημερομηνία παραγγελίας: {$date}<br>" .
                "💰 Σύνολο: {$total}<br><br>" .
                "{products}<br>" .
                "Θα ενημερωθείς με email μόλις σταλεί! Για οποιαδήποτε απορία, επικοινώνησε μαζί μας{$phone_text}! 📧",
            'on-hold' => "🤔 Η παραγγελία σου #{$order_number} είναι σε αναμονή αυτή τη στιγμή.<br><br>" .
                "Αυτό συνήθως συμβαίνει όταν περιμένουμε επιβεβαίωση πληρωμής ή κάποια άλλη ενέργεια από εσένα.<br><br>" .
                "📅 Ημερομηνία: {$date}<br>" .
                "💰 Σύνολο: {$total}<br><br>" .
                "{products}<br>" .
                "Παρακαλούμε επικοινώνησε μαζί μας{$phone_text} για να σε βοηθήσουμε να την ολοκληρώσεις! 📞",
            'pending' => "Σχεδόν τέλειωσες! 🙂 Η παραγγελία σου #{$order_number} περιμένει την πληρωμή.<br><br>" .
                "📅 Ημερομηνία: {$date}<br>" .
                "💰 Σύνολο: {$total}<br><br>" .
                "{products}<br>" .
                "Μόλις ολοκληρώσεις την πληρωμή, θα ξεκινήσουμε αμέσως την επεξεργασία! Αν έχεις κάποια απορία, καλέσε μας{$phone_text}! 💙",
            'cancelled' => "Ωχ! 😔 Η παραγγελία σου #{$order_number} έχει ακυρωθεί.<br><br>" .
                "📅 Ημερομηνία: {$date}<br><br>" .
                "{products}<br>" .
                "Αν έγινε κατά λάθος ή θέλεις να την επαναφέρεις, επικοινώνησε μαζί μας{$phone_text} άμεσα! Είμαστε εδώ για να σε βοηθήσουμε! 💪",
            'refunded' => "Η παραγγελία σου #{$order_number} έχει επιστραφεί.<br><br>" .
                "📅 Ημερομηνία: {$date}<br>" .
                "💰 Ποσό: {$total}<br><br>" .
                "{products}<br>" .
                "Το ποσό θα επιστραφεί στον τραπεζικό σου λογαριασμό σύντομα. Αν έχεις απορίες ή χρειάζεσαι περαιτέρω βοήθεια, επικοινώνησε μαζί μας{$phone_text}! 🤝",
            'failed' => "Λυπούμαστε! 😟 Η πληρωμή για την παραγγελία #{$order_number} απέτυχε.<br><br>" .
                "📅 Ημερομηνία: {$date}<br>" .
                "💰 Σύνολο: {$total}<br><br>" .
                "{products}<br>" .
                "Μπορείς να δοκιμάσεις ξανά ή να επικοινωνήσεις μαζί μας{$phone_text} για να σε βοηθήσουμε! Είμαστε εδώ για εσένα! 💙"
        );

        // Get the appropriate message
        if ( $status === 'completed' ) {
            if ( $tracking_info && is_array( $tracking_info ) ) {
                $message = $messages['completed']['with_tracking'];
                
                // Build tracking info HTML for multiple tracking numbers
                $tracking_html = '';
                foreach ( $tracking_info as $tracking ) {
                    $label = ! empty( $tracking['label'] ) ? esc_html( $tracking['label'] ) : 'Courier';
                    $number = esc_html( $tracking['number'] );
                    $tracking_html .= '📦 <strong>' . $label . ':</strong> <span style="font-family: monospace; font-size: 16px; color: #0073aa;">' . $number . '</span><br>';
                }
                
                $message = str_replace( '{tracking}', $tracking_html, $message );
            } else {
                $message = $messages['completed']['without_tracking'];
            }
        } elseif ( isset( $messages[ $status ] ) ) {
            $message = $messages[ $status ];
        } else {
            // Default message for unknown status
            $message = "Η παραγγελία σου #{$order_number} είναι υπό επεξεργασία!<br><br>" .
                "📅 Ημερομηνία: {$date}<br>" .
                "💰 Σύνολο: {$total}<br><br>" .
                "{products}<br>" .
                "Αν έχεις οποιαδήποτε απορία, μη διστάσεις να επικοινωνήσεις μαζί μας! 😊";
        }

        // Replace products placeholder with actual products HTML
        $message = str_replace( '{products}', $products_html, $message );

        return $message;
    }
}
