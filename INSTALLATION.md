# WooCommerce Chat - Οδηγίες Εγκατάστασης

## Απαιτήσεις

- WordPress 5.8+
- WooCommerce 5.0+
- PHP 7.4+

## Εγκατάσταση

1. Το plugin βρίσκεται ήδη στο: `wp-content/plugins/woo-chat/`
2. Πηγαίνετε στο WordPress Admin → Plugins
3. Βρείτε το "WooCommerce Chat" και πατήστε "Activate"

## Πώς να το Χρησιμοποιήσετε

### Για τους Πελάτες

1. Ανοίξτε οποιαδήποτε σελίδα του site
2. Πατήστε το μπλε κουμπί chat κάτω δεξιά
3. Επιλέξτε μία ερώτηση (π.χ. "Που είναι η παραγγελία μου?")
4. Εισάγετε τον αριθμό της παραγγελίας σας
5. Δείτε την κατάσταση της παραγγελίας σας

## Δοκιμή

Για να δοκιμάσετε το plugin:

1. Δημιουργήστε μία δοκιμαστική παραγγελία στο WooCommerce
2. Σημειώστε το Order ID (π.χ. #123)
3. Ανοίξτε το frontend του site σας
4. Πατήστε το chat widget
5. Επιλέξτε "Που είναι η παραγγελία μου?"
6. Εισάγετε το Order ID (123)
7. Θα δείτε την κατάσταση της παραγγελίας

## Προσαρμογή

### Προσθήκη Περισσότερων Ερωτήσεων

Προσθέστε στο `functions.php` του theme σας:

```php
add_filter( 'woo_chat_predefined_questions', function( $questions ) {
    $questions[] = array(
        'question' => 'Η νέα σας ερώτηση;',
        'response' => 'Η απάντηση σας εδώ'
    );
    return $questions;
} );
```

### Αλλαγή Χρωμάτων

Προσθέστε στο CSS του theme σας:

```css
/* Χρώμα κουμπιού */
#woo-chat-toggle {
  background-color: #ff0000 !important;
}

/* Χρώμα header */
#woo-chat-header {
  background: linear-gradient(135deg, #ff0000 0%, #cc0000 100%) !important;
}

/* Χρώμα μηνυμάτων χρήστη */
.woo-chat-message-user .woo-chat-message-content {
  background-color: #ff0000 !important;
}
```

## Δομή Αρχείων

```
woo-chat/
├── woo-chat.php                    # Κύριο αρχείο plugin
├── README.md                       # Τεκμηρίωση
├── assets/
│   ├── css/
│   │   └── woo-chat.css           # Styles
│   └── js/
│       └── woo-chat.js            # JavaScript λειτουργικότητα
├── includes/
│   ├── class-woo-chat-widget.php  # Τάξη widget
│   └── class-woo-chat-ajax.php    # AJAX handlers
└── templates/
    └── chat-widget.php            # HTML template
```

## Αντιμετώπιση Προβλημάτων

### Το chat δεν εμφανίζεται

1. Βεβαιωθείτε ότι το plugin είναι ενεργοποιημένο
2. Ελέγξτε ότι το WooCommerce είναι εγκατεστημένο
3. Καθαρίστε το cache του site
4. Ελέγξτε το browser console για errors

### Δεν βρίσκει την παραγγελία

1. Βεβαιωθείτε ότι εισάγετε το σωστό Order ID
2. Το Order ID είναι ο αριθμός της παραγγελίας (π.χ. 123, όχι #123)
3. Ελέγξτε ότι η παραγγελία υπάρχει στο WooCommerce

### Προβλήματα με JavaScript

1. Ελέγξτε ότι το jQuery είναι φορτωμένο
2. Ελέγξτε για conflicts με άλλα plugins
3. Δείτε το browser console για errors

## Υποστήριξη

Για ερωτήσεις και υποστήριξη, επικοινωνήστε με τον developer.
