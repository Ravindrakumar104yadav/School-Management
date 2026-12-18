<v-chatbot
    initial-history="{{ base64_encode(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) }}"
    chat-url="{{ route('chat.index') }}"
    send-url="{{ $sendUrl }}"
    clear-url="{{ $clearUrl }}"
    logout-url="{{ $logoutUrl }}"
    csrf-token="{{ $csrfToken }}"
></v-chatbot>
