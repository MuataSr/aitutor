<script setup>
import { ref, nextTick, watch, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    contentId: {
        type: [Number, String],
        required: true,
    },
    lessonContent: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

// Tab state: 'assistant' or 'class'
const activeTab = ref('assistant');
const isOpen = ref(false);

// ============ AI Chat State ============
const chatMessages = ref([
    {
        role: 'assistant',
        content: 'Hi! I\'m your AI tutor. Select text from the lesson and ask me questions, or just chat about the material.',
    },
]);
const newChatMessage = ref('');
const isChatLoading = ref(false);
const selectedText = ref('');
const showContextBanner = ref(false);

// ============ Social Comments State ============
const comments = ref([]);
const anchoredComments = ref([]);
const newComment = ref('');
const isCommentsLoading = ref(false);
const showCommentForm = ref(false);
const commentHighlight = ref('');

// ============ Tab Switching ============
const toggleOpen = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value && activeTab.value === 'class') {
        loadComments();
    }
    if (!isOpen.value) {
        emit('close');
    }
};

const switchTab = (tab) => {
    activeTab.value = tab;
    if (tab === 'class' && comments.value.length === 0) {
        loadComments();
    }
};

// ============ AI Chat Methods ============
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

const scrollChatToBottom = async () => {
    await nextTick();
    const container = document.querySelector('.chat-messages-container');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
};

const sendChatMessage = async () => {
    if (!newChatMessage.value.trim() || isChatLoading.value) return;

    const userMessage = newChatMessage.value.trim();
    newChatMessage.value = '';

    chatMessages.value.push({
        role: 'user',
        content: userMessage,
        context: selectedText.value || null,
    });

    if (selectedText.value) {
        clearSelection();
    }

    await scrollChatToBottom();
    isChatLoading.value = true;

    try {
        const response = await axios.post('/reader/chat', {
            message: userMessage,
            context: selectedText.value || null,
            history: chatMessages.value.map(m => ({ role: m.role, content: m.content })),
        });

        if (response.data.status === 'success') {
            chatMessages.value.push({
                role: 'assistant',
                content: response.data.reply,
            });
        } else {
            chatMessages.value.push({
                role: 'assistant',
                content: 'Sorry, I had trouble responding. Please try again.',
            });
        }
    } catch (err) {
        console.error('Chat error:', err);
        chatMessages.value.push({
            role: 'assistant',
            content: 'Sorry, I had trouble responding. Please try again.',
        });
    } finally {
        isChatLoading.value = false;
        await scrollChatToBottom();
    }
};

// ============ Social Comments Methods ============
const loadComments = async () => {
    isCommentsLoading.value = true;
    try {
        const response = await axios.get(`/content/${props.contentId}/comments`);
        if (response.data.status === 'success') {
            comments.value = response.data.comments || [];
            anchoredComments.value = response.data.anchored_comments || [];
        }
    } catch (err) {
        console.error('Failed to load comments:', err);
    } finally {
        isCommentsLoading.value = false;
    }
};

const submitComment = async () => {
    if (!newComment.value.trim()) return;

    try {
        const response = await axios.post('/comments', {
            body: newComment.value,
            content_id: props.contentId,
            highlighted_text: commentHighlight.value || null,
            range_start: null,
            range_end: null,
        });

        if (response.data.status === 'success') {
            // Add to local state
            comments.value.unshift(response.data.comment);
            newComment.value = '';
            commentHighlight.value = '';
            showCommentForm.value = false;

            // If anchored, add to anchored list too
            if (response.data.comment.highlighted_text) {
                anchoredComments.value.unshift({
                    ...response.data.comment,
                    user: { id: 1, name: 'You' }, // Placeholder for current user
                });
            }
        }
    } catch (err) {
        console.error('Failed to post comment:', err);
    }
};

const formatChatContent = (content) => {
    return content
        ?.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        ?.replace(/\*(.+?)\*/g, '<em>$1</em>')
        ?.replace(/\n/g, '<br>') || '';
};

const formatDate = (dateString) => {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;

    if (diff < 60000) return 'Just now';
    if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
    if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`;
    return date.toLocaleDateString();
};
</script>

<template>
    <div>
        <!-- Floating Toggle Button -->
        <button
            @click="toggleOpen"
            class="fixed bottom-6 right-6 z-40 w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition-all hover:scale-105"
            :class="isOpen ? 'bg-stone-700 rotate-45' : 'bg-amber-600'"
            title="AI Tutor & Class Discussion"
        >
            <!-- When closed: show chat icon -->
            <svg v-if="!isOpen" class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
            <!-- When open: show close icon -->
            <svg v-else class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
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
                <!-- Header with Tab Switcher -->
                <div class="bg-stone-800 px-4 py-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-white font-semibold">Marginalia</span>
                        <button
                            @click="isOpen = false"
                            class="text-white/70 hover:text-white transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Tab Switcher -->
                    <div class="flex bg-stone-700 rounded-lg p-1">
                        <button
                            @click="switchTab('assistant')"
                            class="flex-1 py-2 px-3 rounded-md text-sm font-medium transition-colors flex items-center justify-center gap-1"
                            :class="activeTab === 'assistant'
                                ? 'bg-amber-500 text-white'
                                : 'text-stone-300 hover:text-white'"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                            Tutor
                        </button>
                        <button
                            @click="switchTab('class')"
                            class="flex-1 py-2 px-3 rounded-md text-sm font-medium transition-colors flex items-center justify-center gap-1"
                            :class="activeTab === 'class'
                                ? 'bg-amber-500 text-white'
                                : 'text-stone-300 hover:text-white'"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Class
                            <span
                                v-if="anchoredComments.length > 0"
                                class="ml-1 px-1.5 py-0.5 text-xs bg-amber-600 rounded-full"
                            >
                                {{ anchoredComments.length }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- ==================== AI TUTOR TAB ==================== -->
                <div v-if="activeTab === 'assistant'" class="flex-1 flex flex-col overflow-hidden">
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
                                <span class="text-amber-800 flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    About selected text
                                </span>
                                <button @click="clearSelection" class="text-amber-600 hover:text-amber-800">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                            <p class="text-amber-700 text-xs mt-1 truncate">{{ selectedText }}</p>
                        </div>
                    </Transition>

                    <!-- Chat Messages -->
                    <div class="chat-messages-container flex-1 overflow-y-auto p-4 space-y-4 bg-stone-50">
                        <div
                            v-for="(message, index) in chatMessages"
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
                                <div
                                    v-if="message.context"
                                    class="text-xs opacity-70 border-b border-current/20 pb-1 mb-1"
                                >
                                    Re: "{{ message.context.substring(0, 50) }}{{ message.context.length > 50 ? '...' : '' }}"
                                </div>
                                <div
                                    class="prose prose-sm"
                                    :class="message.role === 'user' ? 'text-white' : 'text-stone-700'"
                                    v-html="formatChatContent(message.content)"
                                ></div>
                            </div>
                        </div>

                        <!-- Loading -->
                        <div v-if="isChatLoading" class="flex justify-start">
                            <div class="bg-white border border-stone-200 rounded-xl px-4 py-3 flex items-center gap-2">
                                <svg class="w-4 h-4 text-amber-600 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                                </svg>
                                <span class="text-stone-500 text-sm">Thinking...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Input -->
                    <div class="border-t border-stone-200 p-4 bg-white">
                        <p class="text-xs text-stone-400 mb-2">Tip: Select text to ask about specific passages</p>
                        <form @submit.prevent="sendChatMessage" class="flex gap-2">
                            <input
                                v-model="newChatMessage"
                                type="text"
                                placeholder="Ask a question..."
                                class="flex-1 px-4 py-2 border border-stone-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm"
                                :disabled="isChatLoading"
                                @keyup="getSelectedText"
                            />
                            <button
                                type="submit"
                                :disabled="!newChatMessage.trim() || isChatLoading"
                                class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition-colors disabled:opacity-50"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ==================== CLASS DISCUSSION TAB ==================== -->
                <div v-if="activeTab === 'class'" class="flex-1 flex flex-col overflow-hidden">
                    <!-- Comment List -->
                    <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-stone-50">
                        <!-- Loading State -->
                        <div v-if="isCommentsLoading" class="flex justify-center py-8">
                            <svg class="w-6 h-6 text-stone-400 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                        </div>

                        <!-- Empty State -->
                        <div v-else-if="comments.length === 0" class="text-center py-8">
                            <svg class="w-12 h-12 text-stone-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                            <p class="text-stone-500 text-sm mb-3">No discussions yet</p>
                            <p class="text-stone-400 text-xs">Be the first to share your thoughts!</p>
                        </div>

                        <!-- Comments -->
                        <div v-else>
                            <div
                                v-for="comment in comments"
                                :key="comment.id"
                                class="bg-white rounded-lg border border-stone-200 p-3"
                            >
                                <div class="flex items-start gap-2">
                                    <div class="w-8 h-8 bg-amber-100 rounded-full flex items-center justify-center text-amber-700 font-medium text-sm">
                                        {{ comment.user?.name?.charAt(0) || '?' }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="font-medium text-stone-700 text-sm">{{ comment.user?.name || 'Unknown' }}</span>
                                            <span class="text-xs text-stone-400">{{ formatDate(comment.created_at) }}</span>
                                        </div>

                                        <!-- Highlighted text anchor -->
                                        <div
                                            v-if="comment.highlighted_text"
                                            class="bg-amber-50 border-l-2 border-amber-300 px-2 py-1 mb-2 text-xs text-stone-600 italic"
                                        >
                                            "{{ comment.highlighted_text.substring(0, 100) }}{{ comment.highlighted_text.length > 100 ? '...' : '' }}"
                                        </div>

                                        <p class="text-stone-600 text-sm">{{ comment.body }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Comment Button/Form -->
                    <div class="border-t border-stone-200 bg-white">
                        <div v-if="!showCommentForm" class="p-3">
                            <button
                                @click="showCommentForm = true; getSelectedText();"
                                class="w-full py-2 px-4 border border-stone-300 rounded-lg text-stone-600 hover:bg-stone-50 transition-colors text-sm flex items-center justify-center gap-2"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Comment
                            </button>
                            <p v-if="selectedText" class="text-xs text-amber-600 mt-2 text-center">
                                Your selected text will be included as an anchor
                            </p>
                        </div>

                        <form v-else @submit.prevent="submitComment" class="p-3">
                            <textarea
                                v-model="newComment"
                                placeholder="Share your thoughts..."
                                class="w-full px-3 py-2 border border-stone-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm resize-none"
                                rows="3"
                                autofocus
                            ></textarea>

                            <div v-if="selectedText" class="mt-2 p-2 bg-amber-50 rounded text-xs text-amber-800">
                                <span class="font-medium">Anchored to:</span> "{{ selectedText.substring(0, 60) }}{{ selectedText.length > 60 ? '...' : '' }}"
                            </div>

                            <div class="flex gap-2 mt-3">
                                <button
                                    type="button"
                                    @click="showCommentForm = false; clearSelection();"
                                    class="px-3 py-1.5 text-stone-600 hover:text-stone-800 text-sm"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="!newComment.trim()"
                                    class="flex-1 py-1.5 bg-amber-600 text-white rounded-lg text-sm font-medium hover:bg-amber-700 transition-colors disabled:opacity-50"
                                >
                                    Post Comment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
