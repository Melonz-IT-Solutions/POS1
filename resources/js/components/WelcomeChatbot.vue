<script setup lang="ts">
import { MessageCircle, X, Send, RotateCcw } from '@lucide/vue';
import { computed, ref, nextTick } from 'vue';
import {
    COMPANY_INFO,
    FAQ_ITEMS,
    INITIAL_QUICK_REPLIES,
    QUICK_REPLY_LABELS,
    isValidEmail,
    isValidPhone,
    type QuickReplyButton,
    type LeadStep,
} from '@/constants/chatbot';

// ── Emits ─────────────────────────────────────────────────────
const emit = defineEmits<{
    openTrial: [];
    openDemo: [];
}>();

// ── Types ─────────────────────────────────────────────────────
interface ChatMessage {
    id: number;
    from: 'bot' | 'user';
    text: string;
    quickReplies?: QuickReplyButton[];
}

// ── State ─────────────────────────────────────────────────────
const isOpen = ref(false);
const hasBeenOpened = ref(false);
const isTyping = ref(false);
const input = ref('');
const messages = ref<ChatMessage[]>([]);
const idCounter = ref(0);
const leadStep = ref<LeadStep>('idle');
const leadData = ref({ name: '', email: '', phone: '' });
const messagesEl = ref<HTMLElement | null>(null);
const inputEl = ref<HTMLInputElement | null>(null);

// ── Computed ──────────────────────────────────────────────────
/** ID of the last message — avoids optional chaining in templates */
const lastMessageId = computed<number>(() =>
    messages.value.length > 0 ? messages.value[messages.value.length - 1].id : -1,
);

// ── Helpers ───────────────────────────────────────────────────
function nextId(): number {
    return ++idCounter.value;
}

function scrollToBottom(): void {
    nextTick(() => {
        if (messagesEl.value) {
            messagesEl.value.scrollTop = messagesEl.value.scrollHeight;
        }
    });
}

function addBot(text: string, quickReplies?: QuickReplyButton[]): void {
    messages.value.push({ id: nextId(), from: 'bot', text, quickReplies });
    scrollToBottom();
}

function addUser(text: string): void {
    messages.value.push({ id: nextId(), from: 'user', text });
    scrollToBottom();
}

function focusInput(): void {
    nextTick(() => inputEl.value?.focus());
}

/** Shows typing indicator, waits, then delivers the bot message. */
async function botReply(text: string, quickReplies?: QuickReplyButton[], delay = 700): Promise<void> {
    isTyping.value = true;
    scrollToBottom();
    await new Promise<void>((resolve) => setTimeout(resolve, delay));
    isTyping.value = false;
    addBot(text, quickReplies);
}

// ── Open / close ──────────────────────────────────────────────
function openChat(): void {
    isOpen.value = true;
    hasBeenOpened.value = true;
    if (messages.value.length === 0) {
        addBot(
            `Hi there! Welcome to ${COMPANY_INFO.name} — ${COMPANY_INFO.tagline}.\n\nHow can I help you today?`,
            INITIAL_QUICK_REPLIES,
        );
    }
    focusInput();
}

function closeChat(): void {
    isOpen.value = false;
}

function resetChat(): void {
    messages.value = [];
    input.value = '';
    leadStep.value = 'idle';
    leadData.value = { name: '', email: '', phone: '' };
    isTyping.value = false;
    openChat();
}

// ── FAQ lookup ────────────────────────────────────────────────
function findFaqById(id: string) {
    return FAQ_ITEMS.find((f) => f.id === id);
}

function findFaqByKeywords(query: string) {
    const q = query.toLowerCase();
    let best: { item: (typeof FAQ_ITEMS)[0]; score: number } | null = null;
    for (const item of FAQ_ITEMS) {
        const score = item.keywords.reduce(
            (acc: number, kw: string) => acc + (q.includes(kw.toLowerCase()) ? 1 : 0),
            0,
        );
        if (score > 0 && (!best || score > best.score)) {
            best = { item, score };
        }
    }
    return best ? best.item : null;
}

function buildFollowUps(faq: (typeof FAQ_ITEMS)[0]): QuickReplyButton[] {
    return faq.followUpIds
        .map((id: string) => ({ id, label: QUICK_REPLY_LABELS[id] ?? id }))
        .filter((b: { id: string; label: string }) => Boolean(b.label));
}

// ── Special action handler ────────────────────────────────────
async function handleSpecialAction(id: string): Promise<boolean> {
    if (id === 'lead-capture') {
        leadStep.value = 'name';
        await botReply("Sure! I'd love to pass your details to our team.\n\nWhat's your name?");
        return true;
    }
    if (id === 'open-trial') {
        await botReply('Opening the trial booking form for you!');
        emit('openTrial');
        return true;
    }
    if (id === 'open-demo') {
        await botReply('Opening the interactive demo picker for you!');
        emit('openDemo');
        return true;
    }
    return false;
}

// ── Quick-reply click ─────────────────────────────────────────
async function handleQuickReply(btn: QuickReplyButton): Promise<void> {
    if (isTyping.value) return;
    addUser(btn.label);
    if (await handleSpecialAction(btn.id)) {
        focusInput();
        return;
    }
    const faq = findFaqById(btn.id);
    if (faq) {
        await botReply(faq.answer, buildFollowUps(faq));
    }
    focusInput();
}

// ── Lead collection flow ──────────────────────────────────────
async function handleLeadInput(text: string): Promise<void> {
    if (leadStep.value === 'name') {
        leadData.value.name = text;
        leadStep.value = 'email';
        await botReply(`Nice to meet you, ${text}!\n\nWhat's your email address?`);
        return;
    }
    if (leadStep.value === 'email') {
        if (!isValidEmail(text)) {
            await botReply("That doesn't look like a valid email address. Please try again:");
            return;
        }
        leadData.value.email = text;
        leadStep.value = 'phone';
        await botReply('Got it! And your contact number? (e.g. 0917 123 4567)');
        return;
    }
    if (leadStep.value === 'phone') {
        if (!isValidPhone(text)) {
            await botReply("That doesn't look like a valid phone number. Please try again:");
            return;
        }
        leadData.value.phone = text;
        leadStep.value = 'done';
        await botReply(
            `Thank you, ${leadData.value.name}!\n\n` +
                `We've received your details:\n` +
                `Email: ${leadData.value.email}\n` +
                `Phone: ${leadData.value.phone}\n\n` +
                `Our sales team will reach out within 1 business day. Is there anything else I can help you with?`,
            [
                { id: 'features',      label: QUICK_REPLY_LABELS['features'] },
                { id: 'pricing',       label: QUICK_REPLY_LABELS['pricing'] },
                { id: 'request-demo',  label: QUICK_REPLY_LABELS['request-demo'] },
            ],
        );
        leadStep.value = 'idle';
    }
}

// ── Free-text send ────────────────────────────────────────────
async function handleSend(): Promise<void> {
    if (isTyping.value) return;
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    addUser(text);

    if (leadStep.value !== 'idle' && leadStep.value !== 'done') {
        await handleLeadInput(text);
        return;
    }

    const faq = findFaqByKeywords(text);
    if (faq) {
        await botReply(faq.answer, buildFollowUps(faq));
    } else {
        await botReply(
            "I didn't quite catch that. Here are some things I can help with:",
            INITIAL_QUICK_REPLIES,
        );
    }
}

function handleKeydown(e: KeyboardEvent): void {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSend();
    }
}

// ── Input placeholder ─────────────────────────────────────────
const inputPlaceholder = computed<string>(() => {
    if (leadStep.value === 'name')  return 'Enter your name…';
    if (leadStep.value === 'email') return 'Enter your email…';
    if (leadStep.value === 'phone') return 'Enter your phone number…';
    return 'Ask me anything…';
});
</script>

<template>
    <div class="fixed right-6 bottom-6 z-50 flex flex-col items-end gap-3">
        <!-- Chat window -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-4 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-4 scale-95"
        >
            <div
                v-if="isOpen"
                class="bg-background flex w-90 origin-bottom-right flex-col overflow-hidden rounded-2xl border shadow-2xl shadow-slate-900/15"
                style="height: 520px"
            >
                <!-- Header -->
                <div class="bg-primary flex shrink-0 items-center gap-3 px-4 py-3">
                    <div class="bg-primary-foreground/20 flex h-9 w-9 shrink-0 items-center justify-center rounded-full">
                        <MessageCircle class="text-primary-foreground h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-primary-foreground text-sm font-semibold">POS1 Support</div>
                        <div class="text-primary-foreground/70 flex items-center gap-1.5 text-xs">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-green-300"></span>
                            Online — replies instantly
                        </div>
                    </div>
                    <button
                        type="button"
                        class="text-primary-foreground/70 hover:text-primary-foreground rounded-lg p-1 transition"
                        title="Restart chat"
                        @click="resetChat"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        class="text-primary-foreground/70 hover:text-primary-foreground rounded-lg p-1 transition"
                        title="Close chat"
                        @click="closeChat"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Messages -->
                <div
                    ref="messagesEl"
                    class="flex flex-1 flex-col gap-3 overflow-y-auto p-4"
                >
                    <!-- Each message row -->
                    <div v-for="msg in messages" :key="msg.id">
                        <!-- Bot bubble -->
                        <div v-if="msg.from === 'bot'" class="flex items-start gap-2">
                            <div class="bg-primary/10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-primary">
                                P1
                            </div>
                            <div class="max-w-[82%]">
                                <div class="rounded-2xl rounded-tl-sm bg-muted px-3.5 py-2.5 text-sm leading-relaxed whitespace-pre-line">
                                    {{ msg.text }}
                                </div>

                                <!-- Quick-reply buttons — only on the last bot message and when bot is not typing -->
                                <div
                                    v-if="msg.quickReplies && msg.id === lastMessageId && !isTyping"
                                    class="mt-2 flex flex-wrap gap-1.5"
                                >
                                    <button
                                        v-for="btn in msg.quickReplies"
                                        :key="btn.id"
                                        type="button"
                                        class="rounded-full border border-primary/40 bg-primary/5 px-3 py-1 text-xs font-medium text-primary transition hover:bg-primary hover:text-primary-foreground active:scale-95"
                                        @click="handleQuickReply(btn)"
                                    >
                                        {{ btn.label }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- User bubble -->
                        <div v-else class="flex justify-end">
                            <div class="max-w-[80%] rounded-2xl rounded-tr-sm bg-primary px-3.5 py-2.5 text-sm leading-relaxed text-primary-foreground whitespace-pre-line">
                                {{ msg.text }}
                            </div>
                        </div>
                    </div>

                    <!-- Typing indicator -->
                    <div v-if="isTyping" class="flex items-start gap-2">
                        <div class="bg-primary/10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-primary">
                            P1
                        </div>
                        <div class="rounded-2xl rounded-tl-sm bg-muted px-4 py-3">
                            <div class="typing-dots">
                                <span class="typing-dot"></span>
                                <span class="typing-dot"></span>
                                <span class="typing-dot"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input -->
                <div class="shrink-0 border-t px-3 py-3">
                    <div class="flex items-center gap-2 rounded-xl border bg-muted/40 px-3 py-2 transition focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
                        <input
                            ref="inputEl"
                            v-model="input"
                            type="text"
                            :placeholder="inputPlaceholder"
                            :disabled="isTyping"
                            class="flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground disabled:opacity-50"
                            @keydown="handleKeydown"
                        />
                        <button
                            type="button"
                            :disabled="!input.trim() || isTyping"
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground transition hover:bg-primary/90 disabled:opacity-40"
                            @click="handleSend"
                        >
                            <Send class="h-3.5 w-3.5" />
                        </button>
                    </div>
                    <p class="mt-1.5 text-center text-[10px] text-muted-foreground">
                        Powered by {{ COMPANY_INFO.powered_by }}
                    </p>
                </div>
            </div>
        </Transition>

        <!-- Toggle button -->
        <button
            type="button"
            class="relative flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg shadow-primary/30 transition hover:scale-105 hover:bg-primary/90 active:scale-95"
            :title="isOpen ? 'Close chat' : 'Chat with us'"
            @click="isOpen ? closeChat() : openChat()"
        >
            <Transition
                enter-active-class="transition duration-150"
                enter-from-class="opacity-0 rotate-90 scale-50"
                enter-to-class="opacity-100 rotate-0 scale-100"
                leave-active-class="transition duration-150"
                leave-from-class="opacity-100 rotate-0 scale-100"
                leave-to-class="opacity-0 rotate-90 scale-50"
                mode="out-in"
            >
                <X v-if="isOpen" class="h-6 w-6" />
                <MessageCircle v-else class="h-6 w-6" />
            </Transition>

            <!-- Unread badge — shown before first open -->
            <span
                v-if="!hasBeenOpened"
                class="absolute -top-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[9px] font-bold text-white"
            >
                1
            </span>
        </button>
    </div>
</template>

<style scoped>
/* Three-dot typing animation */
.typing-dots {
    display: flex;
    align-items: center;
    gap: 4px;
    height: 16px;
}

.typing-dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background-color: var(--muted-foreground, #94a3b8);
    opacity: 0.4;
    animation: typing-bounce 1.3s ease-in-out infinite;
}

.typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing-bounce {
    0%,
    60%,
    100% {
        transform: translateY(0);
        opacity: 0.4;
    }
    30% {
        transform: translateY(-5px);
        opacity: 1;
    }
}
</style>
