<x-admin::layouts>
    <x-slot:title>
        Gemini Assistant
    </x-slot:title>

    <x-admin::chatbot
        :messages="$messages"
        :send-url="route('chat.send')"
        :clear-url="route('chat.clear')"
        :logout-url="route('logout')"
        :csrf-token="csrf_token()"
    />

    @pushOnce('scripts')
        <script type="text/x-template" id="v-chatbot-template">
            <div class="school-chatbot">
                <aside class="school-chatbot__sidebar">
                    <div class="school-chatbot__brand">
                        <span class="school-chatbot__brand-mark">S</span>
                        <span>SchoolDesk</span>
                    </div>

                    <div>
                        <div class="school-chatbot__nav-label">Workspace</div>
                        <a class="school-chatbot__nav-link is-active" :href="chatUrl">
                            <span class="school-chatbot__nav-icon">✳</span>
                            Gemini assistant
                        </a>
                    </div>

                    <div class="school-chatbot__note">
                        <strong>School assistant</strong>
                        Ask for guidance with school administration and this software. The assistant cannot see your school records.
                    </div>
                </aside>

                <main class="school-chatbot__main">
                    <header class="school-chatbot__topbar">
                        <span class="school-chatbot__mobile-brand">SchoolDesk</span>
                        <div class="school-chatbot__title">Gemini assistant</div>
                        <div class="school-chatbot__actions">
                            <span class="school-chatbot__status"><i></i> Gemini</span>
                            <button class="school-chatbot__button" type="button" :disabled="busy" @click="clearChat">New chat</button>
                            <form method="POST" :action="logoutUrl">
                                <input type="hidden" name="_token" :value="csrfToken">
                                <button class="school-chatbot__button" type="submit">Log out</button>
                            </form>
                        </div>
                    </header>

                    <section class="school-chatbot__content">
                        <div class="school-chatbot__messages" ref="messages" aria-live="polite">
                            <div v-if="messages.length === 0" class="school-chatbot__welcome">
                                <div class="school-chatbot__spark">✳</div>
                                <h1>How can I help your school today?</h1>
                                <p>Ask a question about school administration or how to use the system. @{{ assistantIntro }}</p>
                                <div class="school-chatbot__suggestions">
                                    <button v-for="item in suggestions" :key="item.title" class="school-chatbot__suggestion" type="button" @click="sendMessage(item.prompt)">
                                        <span>@{{ item.category }}</span>
                                        @{{ item.title }}
                                    </button>
                                </div>
                            </div>

                            <div v-for="(message, index) in messages" :key="index" class="school-chatbot__message" :class="{ 'is-user': message.role === 'user', 'is-error': message.error }">
                                <span class="school-chatbot__avatar">@{{ message.role === 'user' ? 'Y' : 'S' }}</span>
                                <div class="school-chatbot__bubble">@{{ message.content }}</div>
                            </div>

                            <div v-if="busy" class="school-chatbot__message">
                                <span class="school-chatbot__avatar">S</span>
                                <div class="school-chatbot__bubble">
                                    <span class="school-chatbot__typing" aria-label="Gemini is typing"><i></i><i></i><i></i></span>
                                </div>
                            </div>
                        </div>

                        <div class="school-chatbot__composer-wrap">
                            <form class="school-chatbot__composer" @submit.prevent="sendMessage()">
                                <textarea ref="input" v-model="draft" rows="1" maxlength="4000" placeholder="Message the school assistant…" aria-label="Your message" :disabled="busy" @input="resizeInput" @keydown.enter.exact.prevent="sendMessage()"></textarea>
                                <button class="school-chatbot__send" type="submit" aria-label="Send message" :disabled="busy || !draft.trim()">↑</button>
                            </form>
                            <p class="school-chatbot__hint">AI can make mistakes. Don’t include private student information.</p>
                        </div>
                    </section>
                </main>
            </div>
        </script>

        <script type="module">
            app.component('v-chatbot', {
                template: '#v-chatbot-template',

                props: {
                    initialHistory: { type: String, required: true },
                    chatUrl: { type: String, required: true },
                    sendUrl: { type: String, required: true },
                    clearUrl: { type: String, required: true },
                    logoutUrl: { type: String, required: true },
                    csrfToken: { type: String, required: true },
                },

                data() {
                    let messages = [];

                    try {
                        const binary = atob(this.initialHistory);
                        const bytes = Uint8Array.from(binary, character => character.charCodeAt(0));
                        messages = JSON.parse(new TextDecoder().decode(bytes));
                    } catch (error) {
                        messages = [];
                    }

                    return {
                        messages,
                        draft: '',
                        busy: false,
                        assistantIntro: 'I’ll help you find a clear next step.',
                        suggestions: [
                            { category: 'Attendance', title: 'Make a weekly attendance checklist', prompt: 'Help me create a simple weekly attendance checklist.' },
                            { category: 'Exams', title: 'Plan an exam preparation process', prompt: 'Suggest a clear process for preparing students for exams.' },
                            { category: 'Communication', title: 'Make a fee reminder checklist', prompt: 'What information should a school fee reminder include?' },
                            { category: 'Student privacy', title: 'Protect student information', prompt: 'Give me tips for keeping student information private.' },
                        ],
                    };
                },

                mounted() {
                    this.scrollToBottom(false);
                },

                methods: {
                    scrollToBottom(smooth = true) {
                        this.$nextTick(() => {
                            const container = this.$refs.messages;

                            if (container) {
                                container.scrollTo({
                                    top: container.scrollHeight,
                                    behavior: smooth ? 'smooth' : 'auto',
                                });
                            }
                        });
                    },

                    resizeInput() {
                        const input = this.$refs.input;

                        if (input) {
                            input.style.height = 'auto';
                            input.style.height = `${Math.min(input.scrollHeight, 150)}px`;
                        }
                    },

                    async sendMessage(suggestedMessage = null) {
                        const content = (suggestedMessage ?? this.draft).trim();

                        if (!content || this.busy) {
                            return;
                        }

                        this.messages.push({ role: 'user', content });
                        this.draft = '';
                        this.resizeInput();
                        this.busy = true;
                        this.scrollToBottom();

                        try {
                            const response = await fetch(this.sendUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify({ message: content }),
                            });
                            const data = await response.json().catch(() => ({}));

                            if (!response.ok) {
                                throw new Error(data.message || 'The message could not be sent. Please try again.');
                            }

                            this.messages.push({ role: 'assistant', content: data.reply });
                        } catch (error) {
                            this.messages.push({
                                role: 'assistant',
                                content: error.message || 'The chat service could not be reached. Please try again.',
                                error: true,
                            });
                        } finally {
                            this.busy = false;
                            this.scrollToBottom();
                            this.$nextTick(() => this.$refs.input?.focus());
                        }
                    },

                    async clearChat() {
                        if (this.busy) {
                            return;
                        }

                        try {
                            const response = await fetch(this.clearUrl, {
                                method: 'DELETE',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                            });

                            if (!response.ok) {
                                throw new Error('The chat could not be cleared. Please try again.');
                            }

                            this.messages = [];
                            this.draft = '';
                            this.$nextTick(() => this.$refs.input?.focus());
                        } catch (error) {
                            this.messages.push({
                                role: 'assistant',
                                content: error.message,
                                error: true,
                            });
                        }
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
