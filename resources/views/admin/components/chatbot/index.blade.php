<v-chatbot
    initial-history="{{ base64_encode(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) }}"
    initial-conversations="{{ base64_encode(json_encode($conversations, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) }}"
    initial-conversation-id="{{ $activeConversationId }}"
    chat-url="{{ route('chat.index') }}"
    send-url="{{ $sendUrl }}"
    clear-url="{{ $clearUrl }}"
    select-url="{{ $selectUrl }}"
    logout-url="{{ $logoutUrl }}"
    csrf-token="{{ $csrfToken }}"
></v-chatbot>
