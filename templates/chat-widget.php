<?php
/**
 * Chat Widget Template
 * This template renders the chat widget HTML structure
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$questions = Woo_Chat_Widget::get_predefined_questions();
?>

<!-- Chat Toggle Button -->
<div id="woo-chat-toggle" aria-label="<?php esc_attr_e( 'Άνοιγμα chat', 'woo-chat' ); ?>">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
        <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/>
        <path d="M7 9h10v2H7zm0-3h10v2H7zm0 6h7v2H7z"/>
    </svg>
</div>

<!-- Chat Window -->
<div id="woo-chat-window">
    <!-- Chat Header -->
    <div id="woo-chat-header">
        <h3><?php esc_html_e( 'Επικοινωνία - Chat', 'woo-chat' ); ?></h3>
        <button id="woo-chat-close" aria-label="<?php esc_attr_e( 'Κλείσιμο chat', 'woo-chat' ); ?>">
            ×
        </button>
    </div>

    <!-- Chat Body -->
    <div id="woo-chat-body">
        <!-- Messages Container -->
        <div id="woo-chat-messages">
            <div class="woo-chat-message woo-chat-message-bot">
                <div class="woo-chat-message-content">
                    <?php esc_html_e( 'Γεια σου! Πώς μπορώ να σε βοηθήσω;', 'woo-chat' ); ?>
                </div>
            </div>
        </div>

        <!-- Predefined Questions -->
        <div id="woo-chat-questions">
            <!-- <h4><?php esc_html_e( 'Επιλέξτε μία ερώτηση:', 'woo-chat' ); ?></h4> -->
            <?php foreach ( $questions as $q ) : ?>
                <a href="#" 
                   class="woo-chat-question" 
                   data-question="<?php echo esc_attr( $q['question'] ); ?>"
                   data-response="<?php echo esc_attr( $q['response'] ); ?>"
                   data-requires-tracking="<?php echo isset( $q['requires_tracking'] ) && $q['requires_tracking'] ? 'true' : 'false'; ?>">
                    <?php echo esc_html( $q['question'] ); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Input Area -->
        <div id="woo-chat-input-area">
            <div class="woo-chat-input-wrapper">
                <input 
                    type="text" 
                    id="woo-chat-input" 
                    placeholder="<?php esc_attr_e( 'Εισάγετε το email ή τηλέφωνο σας...', 'woo-chat' ); ?>"
                    autocomplete="off"
                />
                <button id="woo-chat-send" aria-label="<?php esc_attr_e( 'Αποστολή', 'woo-chat' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <span class="woo-chat-footer"><?php esc_html_e( 'Developed By Akis Paneras', 'woo-chat' ); ?></span>
</div>
