(function ($) {
  "use strict";

  class WooChat {
    constructor() {
      this.chatState = "initial"; // initial, waiting_email_phone, waiting_order_code
      this.currentQuestion = null;
      this.userEmail = null;
      this.userPhone = null;
      this.init();
    }

    init() {
      this.bindEvents();
    }

    bindEvents() {
      const self = this;

      // Toggle chat window
      $(document).on("click", "#woo-chat-toggle", function (e) {
        e.preventDefault();
        self.toggleChat();
      });

      // Close chat
      $(document).on("click", "#woo-chat-close", function (e) {
        e.preventDefault();
        self.closeChat();
      });

      // Handle predefined question click
      $(document).on("click", ".woo-chat-question", function (e) {
        e.preventDefault();
        const question = $(this).data("question");
        const response = $(this).data("response");
        const requiresTracking = $(this).data("requires-tracking");
        self.handlePredefinedQuestion(question, response, requiresTracking);
      });

      // Handle user input submission
      $(document).on("click", "#woo-chat-send", function (e) {
        e.preventDefault();
        self.handleUserInput();
      });

      // Handle Enter key in input
      $(document).on("keypress", "#woo-chat-input", function (e) {
        if (e.which === 13) {
          e.preventDefault();
          self.handleUserInput();
        }
      });
    }

    toggleChat() {
      const chatWindow = $("#woo-chat-window");
      const chatToggle = $("#woo-chat-toggle");

      if (chatWindow.hasClass("woo-chat-open")) {
        this.closeChat();
      } else {
        chatWindow.addClass("woo-chat-open");
        chatToggle.addClass("woo-chat-hidden");
      }
    }

    closeChat() {
      $("#woo-chat-window").removeClass("woo-chat-open");
      $("#woo-chat-toggle").removeClass("woo-chat-hidden");
    }

    addMessage(text, sender = "bot") {
      const messagesContainer = $("#woo-chat-messages");
      const messageClass =
        sender === "bot" ? "woo-chat-message-bot" : "woo-chat-message-user";

      const messageHtml = `
                <div class="woo-chat-message ${messageClass}">
                    <div class="woo-chat-message-content">${this.escapeHtml(
                      text
                    )}</div>
                </div>
            `;

      messagesContainer.append(messageHtml);
      this.scrollToNewMessage();
    }

    addMessageHtml(html, sender = "bot") {
      const messagesContainer = $("#woo-chat-messages");
      const messageClass =
        sender === "bot" ? "woo-chat-message-bot" : "woo-chat-message-user";

      const messageHtml = `
                <div class="woo-chat-message ${messageClass}">
                    <div class="woo-chat-message-content">${html}</div>
                </div>
            `;

      messagesContainer.append(messageHtml);
      this.scrollToNewMessage();
    }

    scrollToBottom() {
      const messagesContainer = $("#woo-chat-messages");
      messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }

    scrollToNewMessage() {
      const messagesContainer = $("#woo-chat-messages");
      const lastMessage = messagesContainer.find(".woo-chat-message").last()[0];

      if (lastMessage) {
        lastMessage.scrollIntoView({ behavior: "smooth", block: "start" });
      }
    }

    showTypingIndicator() {
      const messagesContainer = $("#woo-chat-messages");
      const typingHtml = `
        <div class="woo-chat-message woo-chat-message-bot woo-chat-typing">
          <div class="woo-chat-message-content">
            <div class="woo-chat-typing-indicator">
              <span></span>
              <span></span>
              <span></span>
            </div>
          </div>
        </div>
      `;
      messagesContainer.append(typingHtml);
      this.scrollToNewMessage();
    }

    hideTypingIndicator() {
      $(".woo-chat-typing").remove();
    }

    handlePredefinedQuestion(question, response, requiresTracking) {
      // Add user's question
      this.addMessage(question, "user");

      // Hide questions container
      $("#woo-chat-questions").hide();

      // Show typing indicator
      this.showTypingIndicator();

      // Add bot response after a short delay
      setTimeout(() => {
        // Hide typing indicator
        this.hideTypingIndicator();

        // Check if response contains HTML (links)
        if (response.includes("<a ")) {
          this.addMessageHtml(response, "bot");
        } else {
          this.addMessage(response, "bot");
        }

        // If this question requires order tracking
        if (requiresTracking === "true" || requiresTracking === true) {
          // Update input placeholder and show input area
          $("#woo-chat-input").attr(
            "placeholder",
            "Συμπληρώστε την απάντηση σας..."
          );
          $("#woo-chat-input-area").show();
          $("#woo-chat-input").focus();

          // Update state
          this.chatState = "waiting_email_phone";
        } else {
          // For non-tracking questions, show help offer and questions again
          this.showTypingIndicator();
          setTimeout(() => {
            this.hideTypingIndicator();
            this.addMessage("Θα μπορούσα να σας βοηθήσω σε κάτι άλλο;", "bot");

            setTimeout(() => {
              $("#woo-chat-questions").show();
              this.chatState = "initial";
            }, 300);
          }, 800);
        }
      }, 1000);
    }

    handleUserInput() {
      const input = $("#woo-chat-input");
      const userInput = input.val().trim();

      if (userInput === "") {
        return;
      }

      // Add user message
      this.addMessage(userInput, "user");

      // Clear input
      input.val("");

      if (this.chatState === "waiting_email_phone") {
        // Store email/phone
        this.userEmailPhone = userInput;

        // Show typing indicator
        this.showTypingIndicator();

        // Ask for order number
        setTimeout(() => {
          this.hideTypingIndicator();
          this.addMessage("Τώρα πες μου τον κωδικό της παραγγελίας σου", "bot");
          input.attr("placeholder", "Εισάγετε τον κωδικό παραγγελίας...");
          input.focus();
          this.chatState = "waiting_order_code";
        }, 800);
      } else if (this.chatState === "waiting_order_code") {
        // Store order code
        const orderCode = userInput;

        // Disable input while processing
        input.prop("disabled", true);
        $("#woo-chat-send").prop("disabled", true);

        // Show typing indicator instead of loading message
        this.showTypingIndicator();

        // Make AJAX request to get order status
        this.getOrderStatus(orderCode, this.userEmailPhone);
      }
    }

    getOrderStatus(orderCode, emailPhone) {
      const self = this;

      // Debug: Log the data being sent
      console.log("Woo Chat Debug - Sending AJAX request:", {
        url: wooChatData.ajaxUrl,
        nonce: wooChatData.nonce,
        order_code: orderCode,
        email_phone: emailPhone,
      });

      $.ajax({
        url: wooChatData.ajaxUrl,
        type: "POST",
        data: {
          action: "woo_chat_get_order_status",
          nonce: wooChatData.nonce,
          order_code: orderCode,
          email_phone: emailPhone,
        },
        success: function (response) {
          // Debug: Log the response
          console.log("Woo Chat Debug - AJAX Response:", response);

          // Hide typing indicator
          self.hideTypingIndicator();

          if (response.success) {
            const orderData = response.data;

            // Display the order message from server
            self.addMessageHtml(orderData.message, "bot");
          } else {
            self.addMessage(
              response.data.message ||
                "Δεν βρέθηκε παραγγελία με αυτόν τον κωδικό.",
              "bot"
            );
          }

          // Hide input area
          $("#woo-chat-input-area").hide();

          // Ask if they need more help after a delay
          setTimeout(() => {
            self.showTypingIndicator();
            setTimeout(() => {
              self.hideTypingIndicator();
              self.addMessage("Θα μπορούσα να σε βοηθήσω σε κάτι άλλο;", "bot");

              // Show questions again
              setTimeout(() => {
                $("#woo-chat-questions").show();

                // Reset state
                self.chatState = "initial";
                self.userEmailPhone = null;
                $("#woo-chat-input").val("").prop("disabled", false);
                $("#woo-chat-send").prop("disabled", false);
              }, 300);
            }, 600);
          }, 800);
        },
        error: function (xhr, status, error) {
          // Debug: Log the error
          console.error("Woo Chat Debug - AJAX Error:", {
            status: status,
            error: error,
            response: xhr.responseText,
          });

          // Hide typing indicator
          self.hideTypingIndicator();

          self.addMessage(
            "Παρουσιάστηκε σφάλμα. Παρακαλώ δοκιμάστε ξανά.",
            "bot"
          );

          // Hide input area and show questions again
          $("#woo-chat-input-area").hide();

          setTimeout(() => {
            self.addMessage("Θα μπορούσα να σε βοηθήσω σε κάτι άλλο;", "bot");

            setTimeout(() => {
              $("#woo-chat-questions").show();
              self.chatState = "initial";
              self.userEmailPhone = null;
              $("#woo-chat-input").val("").prop("disabled", false);
              $("#woo-chat-send").prop("disabled", false);
            }, 300);
          }, 800);
        },
      });
    }

    resetChat() {
      // Clear messages
      $("#woo-chat-messages").empty();

      // Hide input area
      $("#woo-chat-input-area").hide();

      // Show questions
      $("#woo-chat-questions").show();

      // Clear input and reset placeholder
      $("#woo-chat-input")
        .val("")
        .attr("placeholder", "Εισάγετε το email ή τηλέφωνο σας...");

      // Reset state and data
      this.chatState = "initial";
      this.userEmailPhone = null;

      // Add welcome message
      this.addMessage("Γεια σας! Πώς μπορώ να σας βοηθήσω;", "bot");
    }

    escapeHtml(text) {
      const div = document.createElement("div");
      div.textContent = text;
      return div.innerHTML;
    }
  }

  // Initialize chat when document is ready
  $(document).ready(function () {
    new WooChat();
  });
})(jQuery);
