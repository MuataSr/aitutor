<script setup>
import { ref, nextTick, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    lessonContent: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const isOpen = ref(false);
const messages = ref([
    {
        role: 'assistant',
        content: 'Hi! I\'m your AI tutor. Select text from the lesson and ask me questions, or just chat about the material.',
    },
]);
const newMessage = ref('');
const isLoading = ref(false);
const messagesContainer = ref(null);
const selectedText = ref('');
const showContextBanner = ref(false);

// Get selected text from the lesson
const getSelectedText = () => {
    const selection = window.getSelection();
    const text = selection?.toString().trim();
    if (text && text.length > 0) {
        selectedText.value = text;
        showContextBanner.value = true;
    }
};

const clearSelection = () => {
    selectedText.value = '';
    showContextBanner.value = false;
};

const scrollToBottom = async () => {
    await nextTick();
    if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
};

const sendMessage = async () => {
    if (!newMessage.value.trim() || isLoading.value) return;

    const userMessage = newMessage.value.trim();
    newMessage.value = '';

    // Add user message
    messages.value.push({
        role: 'user',
        content: userMessage,
        context: selectedText.value || null,
    });

    // Clear selection after sending
    if (selectedText.value) {
        clearSelection();
    }

    await scrollToBottom();
    isLoading.value = true;

    try {
        const response = await axios.post('/reader/chat', {
            message: userMessage,
            context: selectedText.value || null,
            history: messages.value.map(m => ({ role: m.role, content: m.content })),
        });

        if (response.data.status === 'success') {
            messages.value.push({
                role: 'assistant',
                content: response.data.reply,
            });
        } else {
            messages.value.push({
                role: 'assistant',
                content: 'Sorry, I had trouble responding. Please try again.',
            });
        }
    } catch (err) {
        console.error('Chat error:', err);
        messages.value.push({
            role: 'assistant',
            content: 'Sorry, I had trouble responding. Please try again.',
        });
    } finally {
        isLoading.value = false;
        await scrollToBottom();
    }
};

const toggleOpen = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        nextTick(() => scrollToBottom());
    } else {
        emit('close');
    }
};

const formatMessage = (content) => {
    // Simple formatting for the message
    return content
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.+?)\*/g, '<em>$1</em>')
        .replace(/\n/g, '<br>');
};
</script>

<template>
    <div>
        <!-- Floating Toggle Button -->
        <button
            @click="toggleOpen"
            class="fixed bottom-6 right-6 z-40 w-14 h-14 bg-amber-600 hover:bg-amber-700 text-white rounded-full shadow-lg flex items-center justify-center transition-all hover:scale-105"
            :class="{ 'rotate-45': isOpen }"
            title="AI Tutor Chat"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </button>

        <!-- Sidebar -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="transform translate-x-full opacity-0"
            enter-to-class="transform translate-x-0 opacity-100"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="transform translate-x-0 opacity-100"
            leave-to-class="transform translate-x-full opacity-0"
        >
            <div
                v-if="isOpen"
                class="fixed bottom-24 right-6 z-40 w-96 h-[32rem] bg-white rounded-xl shadow-2xl border border-stone-200 flex flex-col overflow-hidden"
            >
                <!-- Header -->
                <div class="bg-amber-600 px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                        <span class="text-white font-semibold">AI Tutor</span>
                    </div>
                    <button
                        @click="isOpen = false"
                        class="text-white/80 hover:text-white transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Context Banner -->
                <Transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition ease-in duration-150"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-2"
                >
                    <div
                        v-if="showContextBanner && selectedText"
                        class="bg-amber-50 border-b border-amber-100 px-4 py-2 text-sm"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-amber-800">
                                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Responding to selected text
                            </span>
                            <button
                                @click="clearSelection"
                                class="text-amber-600 hover:text-amber-800"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        <p class="text-amber-700 text-xs mt-1 truncate">{{ selectedText }}</p>
                    </div>
                </Transition>

                <!-- Messages -->
                <div
                    ref="messagesContainer"
                    class="flex-1 overflow-y-auto p-4 space-y-4 bg-stone-50"
                >
                    <div
                        v-for="(message, index) in messages"
                        :key="index"
                        class="flex"
                        :class="message.role === 'user' ? 'justify-end' : 'justify-start'"
                    >
                        <div
                            class="max-w-[85%] rounded-xl px-4 py-2"
                            :class="message.role === 'user'
                                ? 'bg-amber-600 text-white'
                                : 'bg-white border border-stone-200 text-stone-700'"
                        >
                            <!-- Context indicator -->
                            <div
                                v-if="message.context"
                                class="text-xs opacity-70 border-b border-current/20 pb-1 mb-1"
                            >
                                Re: "{{ message.context.substring(0, 50) }}{{ message.context.length > 50 ? '...' : '' }}"
                            </div>
                            <div
                                class="prose prose-sm"
                                :class="message.role === 'user' ? 'text-white' : 'text-stone-700'"
                                v-html="formatMessage(message.content)"
                            ></div>
                        </div>
                    </div>

                    <!-- Loading indicator -->
                    <div v-if="isLoading" class="flex justify-start">
                        <div class="bg-white border border-stone-200 rounded-xl px-4 py-3 flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-600 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-stone-500 text-sm">Thinking...</span>
                        </div>
                    </div>
                </div>

                <!-- Input -->
                <div class="border-t border-stone-200 p-4 bg-white">
                    <p class="text-xs text-stone-400 mb-2">
                        Tip: Select text in the lesson to ask about specific passages
                    </p>
                    <form @submit.prevent="sendMessage" class="flex gap-2">
                        <input
                            v-model="newMessage"
                            type="text"
                            placeholder="Ask a question..."
                            class="flex-1 px-4 py-2 border border-stone-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm"
                            :disabled="isLoading"
                            @keydown="getSelectedText"
                        />
                        <button
                            type="submit"
                            :disabled="!newMessage.trim() || isLoading"
                            class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </Transition>
    </div>
</template>
