<x-admin::layouts>
    <x-slot:title>
        Gemini Assistant
    </x-slot:title>

    <x-admin::chatbot
        :messages="$messages"
        :conversations="$conversations"
        :active-conversation-id="$activeConversationId"
        :send-url="route('chat.send')"
        :clear-url="route('chat.clear')"
        :select-url="route('chat.conversations.select')"
        :logout-url="route('logout')"
        :csrf-token="csrf_token()"
    />

    @pushOnce('scripts')
        <script type="text/x-template" id="v-chatbot-template">
            <div class="grid min-h-screen grid-cols-[260px_minmax(0,1fr)] bg-gray-100 font-sans text-[15px] leading-[1.55] text-[#202821] max-[720px]:grid-cols-1">
                <aside class="fixed inset-y-0 left-0 z-40 flex w-[260px] flex-col gap-10 border-r border-slate-800 bg-slate-900 px-6 py-7 max-[720px]:hidden">
                    <div class="flex items-center gap-3 text-lg font-bold tracking-[-0.03em] text-white">
                        <span class="grid size-9 place-items-center rounded-xl bg-indigo-600 text-sm font-bold text-white">S</span>
                        <span>SchoolDesk</span>
                    </div>

                    <div>
                        <div class="mb-2 text-[11px] font-bold uppercase tracking-[0.13em] text-slate-400">Workspace</div>
                        <a class="flex items-center gap-3 rounded-xl bg-indigo-600 px-3 py-3 text-sm font-semibold text-white no-underline" :href="chatUrl">
                            <span class="text-lg">✳</span>
                            Gemini assistant
                        </a>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <div class="mb-2 text-[11px] font-bold uppercase tracking-[0.13em] text-slate-400">Recent chats</div>
                        <p v-if="conversations.length === 0" class="px-3 py-2 text-xs text-slate-400">Your saved chats will appear here.</p>
                        <button v-for="conversation in conversations" :key="conversation.id" class="mb-1 block w-full truncate rounded-xl px-3 py-2 text-left text-xs text-slate-300 transition hover:bg-slate-800 hover:text-white" :class="{ 'bg-indigo-600 font-semibold text-white': activeConversationId === conversation.id }" type="button" @click="openConversation(conversation.id)">
                            @{{ conversation.title }}
                        </button>
                    </div>

                    <div class="mt-auto rounded-2xl border border-white bg-white p-4 text-xs leading-relaxed text-slate-600">
                        <strong>School assistant</strong>
                        Ask for guidance with school administration and this software. The assistant cannot see your school records.
                    </div>
                </aside>

                <main class="col-start-2 flex min-h-screen min-w-0 flex-col max-[720px]:col-start-1">
                    <header class="sticky top-0 z-30 flex min-h-[76px] items-center justify-between gap-4 border-b border-[#e9ede8] bg-white px-[clamp(18px,4vw,58px)] shadow-sm max-[720px]:min-h-[64px] max-[720px]:gap-2 max-[720px]:px-4">
                        <span class="mr-auto hidden font-bold text-slate-950 max-[720px]:inline">SchoolDesk</span>
                        <div class="text-sm font-semibold">Gemini assistant</div>
                        <div class="flex items-center gap-3 max-[720px]:gap-2">
                            <span class="flex items-center gap-2 text-xs font-semibold text-[#52715d] max-[720px]:text-[0px]"><i class="size-2 rounded-full bg-[#59a875]"></i> Gemini</span>
                            <button class="rounded-lg border border-[#dfe5dd] bg-white px-3 py-2 text-xs font-semibold text-[#344239] hover:bg-[#f5f7f4] disabled:opacity-50 max-[720px]:px-2" type="button" :disabled="busy" @click="clearChat">New chat</button>
                            <form method="POST" :action="logoutUrl">
                                <input type="hidden" name="_token" :value="csrfToken">
                                <button class="rounded-lg border border-[#dfe5dd] bg-white px-3 py-2 text-xs font-semibold text-[#344239] hover:bg-[#f5f7f4] max-[720px]:px-2" type="submit">Log out</button>
                            </form>
                        </div>
                    </header>

                    <section class="flex min-h-0 flex-1 flex-col">
                        <div class="flex flex-1 flex-col gap-6 overflow-y-auto px-[clamp(18px,4vw,58px)] py-10 max-[720px]:px-4 max-[720px]:py-6" ref="messages" aria-live="polite">
                            <div v-if="messages.length === 0" class="m-auto w-full max-w-[680px] py-8 text-center">
                                <div class="mx-auto mb-4 grid size-12 place-items-center rounded-2xl bg-indigo-50 text-2xl text-indigo-700">✳</div>
                                <h1 class="mb-3 text-[clamp(28px,4vw,39px)] font-semibold leading-tight tracking-[-0.045em]">How can I help your school today?</h1>
                                <p class="mx-auto mb-8 max-w-[560px] text-sm text-[#6f7971]">Ask a question about school administration or how to use the system. @{{ assistantIntro }}</p>
                                <div class="grid grid-cols-2 gap-3 text-left max-[720px]:grid-cols-1">
                                    <button v-for="item in suggestions" :key="item.title" class="rounded-2xl border border-[#e5eae3] bg-white p-4 text-left text-sm font-semibold shadow-sm transition hover:-translate-y-0.5 hover:border-[#bdcbbd] hover:shadow-md" type="button" @click="sendMessage(item.prompt)">
                                        <span class="mb-2 block text-[10px] font-bold uppercase tracking-[0.12em] text-[#819087]">@{{ item.category }}</span>
                                        @{{ item.title }}
                                    </button>
                                </div>
                            </div>

                            <div v-for="(message, index) in messages" :key="index" class="flex w-full max-w-[760px] items-start gap-3 self-center" :class="{ 'justify-end': message.role === 'user' }">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-indigo-50 text-xs font-bold text-indigo-700" :class="{ 'order-2 bg-indigo-600 text-white': message.role === 'user' }">@{{ message.role === 'user' ? 'Y' : 'S' }}</span>
                                <div class="max-w-[min(680px,calc(100%_-_50px))] whitespace-pre-wrap break-words rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm" :class="{ 'rounded-tr-sm border-indigo-100 bg-indigo-50': message.role === 'user', 'border-red-200 bg-red-50 text-red-800': message.error }" v-html="renderMessage(message.content)"></div>
                            </div>

                            <div v-if="busy && !streamingReply" class="flex w-full max-w-[760px] items-start gap-3 self-center">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-indigo-50 text-xs font-bold text-indigo-700">S</span>
                                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                                    <span class="flex items-center gap-1.5" aria-label="Gemini is typing"><i class="size-1.5 animate-pulse rounded-full bg-[#718476]"></i><i class="size-1.5 animate-pulse rounded-full bg-[#718476] [animation-delay:150ms]"></i><i class="size-1.5 animate-pulse rounded-full bg-[#718476] [animation-delay:300ms]"></i></span>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-[#e9ede8] bg-white px-[clamp(18px,4vw,58px)] pt-4 pb-5 max-[720px]:px-4">
                            <form class="mx-auto flex w-full max-w-[760px] items-end gap-3 rounded-2xl border border-[#dfe5dd] bg-white p-2 shadow-sm focus-within:border-[#91a995] focus-within:shadow-md" @submit.prevent="sendMessage()">
                                <textarea class="max-h-[150px] min-h-[42px] flex-1 resize-none border-0 bg-transparent px-3 py-2 text-sm leading-6 outline-none placeholder:text-[#98a19a] disabled:opacity-60" ref="input" v-model="draft" rows="1" maxlength="4000" placeholder="Message the school assistant…" aria-label="Your message" :disabled="busy" @input="resizeInput" @keydown.enter.exact.prevent="sendMessage()"></textarea>
                                <button class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-600 text-xl text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-40" type="submit" aria-label="Send message" :disabled="busy || !draft.trim()">↑</button>
                            </form>
                            <p class="mx-auto mt-2 max-w-[760px] text-center text-[11px] text-[#89928b]">AI can make mistakes. Don’t include private student information.</p>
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
                    initialConversations: { type: String, required: true },
                    initialConversationId: { type: String, required: true },
                    chatUrl: { type: String, required: true },
                    sendUrl: { type: String, required: true },
                    clearUrl: { type: String, required: true },
                    selectUrl: { type: String, required: true },
                    logoutUrl: { type: String, required: true },
                    csrfToken: { type: String, required: true },
                },

                data() {
                    let messages = [];
                    let conversations = [];

                    try {
                        const binary = atob(this.initialHistory);
                        const bytes = Uint8Array.from(binary, character => character.charCodeAt(0));
                        messages = JSON.parse(new TextDecoder().decode(bytes));
                    } catch (error) {
                        messages = [];
                    }

                    try {
                        const binary = atob(this.initialConversations);
                        const bytes = Uint8Array.from(binary, character => character.charCodeAt(0));
                        conversations = JSON.parse(new TextDecoder().decode(bytes));
                    } catch (error) {
                        conversations = [];
                    }

                    return {
                        messages,
                        conversations,
                        activeConversationId: this.initialConversationId,
                        draft: '',
                        busy: false,
                        streamingReply: false,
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
                    renderMessage(content) {
                        const colorSpans = [];
                        const rawText = String(content ?? '').replace(
                            /<span\s+style=(['"])\s*color\s*:\s*(#[\da-f]{3,8}|[a-z]{1,20}|rgba?\([\d.,%\s]+\))\s*;?\s*\1\s*>([\s\S]*?)<\/span>/gi,
                            (match, quote, color, text) => {
                                const token = `\u0000CHAT_COLOR_${colorSpans.length}\u0000`;
                                colorSpans.push({ token, color, text });
                                return token;
                            },
                        );
                        const escapeHtml = value => value.replace(/[&<>"']/g, character => ({
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#39;',
                        })[character]);
                        const formatInline = value => escapeHtml(value)
                            .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold">$1</strong>')
                            .replace(/__(.+?)__/g, '<strong class="font-bold">$1</strong>')
                            .replace(/\*([^*\n]+)\*/g, '<em>$1</em>')
                            .replace(/`([^`\n]+)`/g, '<code class="rounded bg-[#f1f3f0] px-1 py-0.5 font-mono text-[0.9em]">$1</code>');

                        let html = formatInline(rawText);

                        colorSpans.forEach(({ token, color, text }) => {
                            const safeColor = /^(#[\da-f]{3,8}|[a-z]{1,20}|rgba?\([\d.,%\s]+\))$/i.test(color)
                                ? color
                                : 'inherit';

                            html = html.replace(escapeHtml(token), `<span style="color: ${safeColor}">${formatInline(text)}</span>`);
                        });

                        return html;
                    },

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
                        this.streamingReply = false;
                        this.scrollToBottom();

                        let assistantMessage = null;

                        try {
                            const response = await fetch(this.sendUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'text/event-stream, application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify({ message: content }),
                            });

                            if (!response.ok) {
                                const data = await response.json().catch(() => ({}));
                                throw new Error(data.message || 'The message could not be sent. Please try again.');
                            }

                            if (!response.body) {
                                throw new Error('Your browser cannot read the Gemini response stream.');
                            }

                            assistantMessage = { role: 'assistant', content: '' };
                            this.messages.push(assistantMessage);
                            this.streamingReply = true;

                            const reader = response.body.getReader();
                            const decoder = new TextDecoder();
                            let buffer = '';
                            let streamError = null;

                            const processEvent = block => {
                                let eventName = 'message';
                                const dataLines = [];

                                for (const line of block.split(/\r?\n/)) {
                                    if (line.startsWith('event:')) {
                                        eventName = line.slice(6).trim();
                                    } else if (line.startsWith('data:')) {
                                        dataLines.push(line.slice(5).trim());
                                    }
                                }

                                if (dataLines.length === 0) {
                                    return;
                                }

                                const payload = JSON.parse(dataLines.join('\n'));

                                if (eventName === 'delta') {
                                    assistantMessage.content += payload.delta || '';
                                    this.scrollToBottom();
                                } else if (eventName === 'done') {
                                    this.conversations = payload.conversations || this.conversations;
                                    this.activeConversationId = payload.active_id || this.activeConversationId;
                                } else if (eventName === 'error') {
                                    streamError = payload.message || 'Gemini could not complete the response.';
                                }
                            };

                            while (true) {
                                const { value, done } = await reader.read();
                                buffer += decoder.decode(value || new Uint8Array(), { stream: !done });

                                const blocks = buffer.split(/\r?\n\r?\n/);
                                buffer = blocks.pop() || '';

                                for (const block of blocks) {
                                    processEvent(block);
                                }

                                if (streamError) {
                                    await reader.cancel();
                                    throw new Error(streamError);
                                }

                                if (done) {
                                    break;
                                }
                            }

                            if (buffer.trim()) {
                                processEvent(buffer);
                            }

                            if (streamError) {
                                throw new Error(streamError);
                            }
                        } catch (error) {
                            const message = error.message || 'The chat service could not be reached. Please try again.';

                            if (assistantMessage) {
                                assistantMessage.content = assistantMessage.content
                                    ? `${assistantMessage.content}\n\n${message}`
                                    : message;
                                assistantMessage.error = true;
                            } else {
                                this.messages.push({ role: 'assistant', content: message, error: true });
                            }
                        } finally {
                            this.busy = false;
                            this.streamingReply = false;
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

                            const data = await response.json();
                            this.conversations = data.conversations || this.conversations;
                            this.messages = [];
                            this.draft = '';
                            this.activeConversationId = data.active_id || '';
                            this.$nextTick(() => this.$refs.input?.focus());
                        } catch (error) {
                            this.messages.push({
                                role: 'assistant',
                                content: error.message,
                                error: true,
                            });
                        }
                    },

                    async openConversation(conversationId) {
                        if (this.busy || conversationId === this.activeConversationId) {
                            return;
                        }

                        try {
                            const response = await fetch(this.selectUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify({ conversation_id: conversationId }),
                            });

                            const data = await response.json();

                            if (!response.ok) {
                                throw new Error(data.message || 'That chat could not be opened. Please try again.');
                            }

                            this.messages = data.messages || [];
                            this.conversations = data.conversations || this.conversations;
                            this.activeConversationId = conversationId;
                            this.draft = '';
                            this.scrollToBottom(false);
                        } catch (error) {
                            this.messages.push({ role: 'assistant', content: error.message, error: true });
                        }
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
