<script setup>
import { ref, computed, nextTick } from 'vue';

const props = defineProps({
    context: {
        type: String,
        default: null,
    },
    explanation: {
        type: String,
        default: null,
    },
    question: {
        type: String,
        default: null,
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['explain', 'quiz', 'find-examples', 'close']);

const isExpanded = computed(() => {
    return props.context !== null || props.explanation !== null || props.question !== null || chatMessages.value.length > 0;
});

// Chat state
const chatMessages = ref([]);
const chatInput = ref('');
const isChatLoading = ref(false);
const chatContainer = ref(null);

// Action buttons
const actionButtons = [
    { id: 'explain', label: 'Explain this', icon: 'sparkles', color: 'amethyst' },
    { id: 'quiz', label: 'Quiz me', icon: 'question', color: 'teal' },
    { id: 'find-examples', label: 'Find examples', icon: 'search', color: 'blue' },
];

const handleAction = (actionId) => {
    emit(actionId);
};

// Chat functions
const sendMessage = async () => {
    const message = chatInput.value.trim();
    if (!message || isChatLoading.value) return;

    // Add user message
    chatMessages.value.push({
        role: 'user',
        content: message,
    });

    chatInput.value = '';
    isChatLoading.value = true;

    // Scroll to bottom
    await nextTick();
    scrollToBottom();

    try {
        const response = await fetch('/reader/chat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: JSON.stringify({
                message,
                context: props.context,
                history: chatMessages.value.slice(0, -1),
            }),
        });

        const data = await response.json();

        if (data.status === 'success') {
            chatMessages.value.push({
                role: 'assistant',
                content: data.reply,
            });
        } else {
            chatMessages.value.push({
                role: 'assistant',
                content: 'Sorry, I had trouble responding. Please try again.',
            });
        }
    } catch (error) {
        console.error('Chat error:', error);
        chatMessages.value.push({
            role: 'assistant',
            content: 'Sorry, something went wrong. Please try again.',
        });
    } finally {
        isChatLoading.value = false;
        await nextTick();
        scrollToBottom();
    }
};

const scrollToBottom = () => {
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
};
</script>

<template>
    <div class="ai-marginalia h-full flex flex-col" :class="isExpanded ? 'bg-[#F5F2EB]' : 'bg-slate-50'">
        <!-- Empty State - Context Hints -->
        <transition name="fade">
            <div
                v-if="!isExpanded && !isLoading"
                class="h-full flex flex-col items-center justify-center py-8 px-4"
            >
                <!-- Amethyst Icon -->
                <div class="w-12 h-12 rounded-full bg-amethyst-100 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-amethyst-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                </div>

                <!-- Context Hint -->
                <p class="text-sm text-slate-500 text-center italic mb-6">
                    Highlight any text to get AI-powered insights
                </p>

                <!-- Suggested Actions -->
                <div class="w-full">
                    <p class="text-xs text-slate-400 uppercase tracking-wider mb-3 text-center">Quick Actions</p>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="button in actionButtons"
                            :key="button.id"
                            @click="handleAction(button.id)"
                            class="flex flex-col items-center gap-1 px-2 py-3 rounded-xl text-xs font-medium transition-all duration-200"
                            :class="[
                                button.color === 'amethyst' ? 'hover:bg-amethyst-100 hover:text-amethyst-700 text-slate-600' : '',
                                button.color === 'teal' ? 'hover:bg-teal-100 hover:text-teal-700 text-slate-600' : '',
                                button.color === 'blue' ? 'hover:bg-blue-100 hover:text-blue-700 text-slate-600' : '',
                            ]"
                        >
                            <svg v-if="button.icon === 'sparkles'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                            </svg>
                            <svg v-else-if="button.icon === 'question'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>{{ button.label }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Loading State - Skeleton Loader -->
        <transition name="fade">
            <div v-if="isLoading" class="h-full flex flex-col py-8 px-4">
                <!-- Skeleton Header -->
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-full bg-amethyst-200 animate-pulse"></div>
                    <div class="flex-1">
                        <div class="h-4 w-24 bg-slate-200 rounded animate-pulse mb-2"></div>
                        <div class="h-3 w-32 bg-slate-200 rounded animate-pulse"></div>
                    </div>
                </div>

                <!-- Skeleton Content -->
                <div class="space-y-3 flex-1">
                    <div class="h-4 bg-slate-200 rounded animate-pulse w-full"></div>
                    <div class="h-4 bg-slate-200 rounded animate-pulse w-5/6"></div>
                    <div class="h-4 bg-slate-200 rounded animate-pulse w-4/6"></div>
                    <div class="h-4 bg-slate-200 rounded animate-pulse w-full"></div>
                    <div class="h-4 bg-slate-200 rounded animate-pulse w-3/4"></div>
                </div>

                <!-- Skeleton Actions -->
                <div class="flex gap-2 mt-6">
                    <div class="h-8 flex-1 bg-slate-200 rounded-lg animate-pulse"></div>
                    <div class="h-8 flex-1 bg-slate-200 rounded-lg animate-pulse"></div>
                    <div class="h-8 flex-1 bg-slate-200 rounded-lg animate-pulse"></div>
                </div>
            </div>
        </transition>

        <!-- Active State - AI Response Card -->
        <transition name="slide-in">
            <div v-if="isExpanded && !isLoading" class="h-full flex flex-col overflow-hidden">
                <!-- AI Header -->
                <div class="flex-shrink-0 py-4 border-b border-amethyst-200/30">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-amethyst-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">AI Tutor</p>
                            <p class="text-xs text-slate-500">Gemini 2.0 Flash</p>
                        </div>
                    </div>
                </div>

                <!-- Selected Context Preview -->
                <div v-if="context" class="flex-shrink-0 py-3 px-4 bg-white/50 rounded-lg mb-4 border border-slate-200/50">
                    <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Selected text</p>
                    <p class="text-sm text-slate-600 italic line-clamp-2">"{{ context }}"</p>
                </div>

                <!-- Action Pills -->
                <div class="flex-shrink-0 flex gap-2 mb-4 overflow-x-auto pb-1">
                    <button
                        v-for="button in actionButtons"
                        :key="button.id"
                        @click="handleAction(button.id)"
                        class="flex-shrink-0 px-4 py-2 rounded-full text-xs font-medium border transition-all duration-200"
                        :class="[
                            button.color === 'amethyst'
                                ? 'border-amethyst-200 bg-amethyst-50 text-amethyst-700 hover:bg-amethyst-100'
                                : '',
                            button.color === 'teal'
                                ? 'border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100'
                                : '',
                            button.color === 'blue'
                                ? 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100'
                                : '',
                        ]"
                    >
                        {{ button.label }}
                    </button>
                </div>

                <!-- Chat Messages / AI Response Content -->
                <div ref="chatContainer" class="flex-1 overflow-y-auto pr-2 space-y-4">
                    <!-- Chat messages -->
                    <template v-if="chatMessages.length > 0">
                        <div
                            v-for="(msg, index) in chatMessages"
                            :key="index"
                            class="relative"
                        >
                            <!-- Amethyst accent bar -->
                            <div
                                class="absolute left-0 top-0 bottom-0 w-1 rounded-full"
                                :class="msg.role === 'user' ? 'bg-slate-300' : 'bg-gradient-to-b from-amethyst-400 to-amethyst-600'"
                            ></div>
                            <div class="pl-4">
                                <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-wrap">
                                    {{ msg.content }}
                                </p>
                            </div>
                        </div>
                    </template>

                    <!-- Question Card (legacy) -->
                    <div v-if="question && chatMessages.length === 0">
                        <div class="relative">
                            <div class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-amethyst-400 to-amethyst-600 rounded-full"></div>
                            <div class="pl-4">
                                <p class="text-sm text-slate-700 leading-relaxed font-serif mb-4">
                                    {{ question }}
                                </p>

                                <!-- Quiz options -->
                                <div class="space-y-2">
                                    <button class="w-full text-left px-4 py-3 rounded-lg text-sm bg-white border border-slate-200 hover:border-amethyst-300 hover:bg-amethyst-50/30 transition-all duration-200">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-medium mr-2">A</span>
                                        A specific detail from the text
                                    </button>
                                    <button class="w-full text-left px-4 py-3 rounded-lg text-sm bg-white border border-slate-200 hover:border-amethyst-300 hover:bg-amethyst-50/30 transition-all duration-200">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-medium mr-2">B</span>
                                        An inference based on context
                                    </button>
                                    <button class="w-full text-left px-4 py-3 rounded-lg text-sm bg-white border border-slate-200 hover:border-amethyst-300 hover:bg-amethyst-50/30 transition-all duration-200">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-medium mr-2">C</span>
                                        The author's biography
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Explanation Card (legacy) -->
                    <div v-if="explanation && chatMessages.length === 0">
                        <div class="relative">
                            <div class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-amethyst-400 to-amethyst-600 rounded-full"></div>
                            <div class="pl-4">
                                <p class="text-sm text-slate-700 leading-relaxed font-serif">
                                    {{ explanation }}
                                </p>

                                <!-- Follow-up actions -->
                                <div class="flex flex-wrap gap-2 mt-4">
                                    <button class="px-3 py-1.5 text-xs font-medium text-amethyst-700 bg-amethyst-100 rounded-full hover:bg-amethyst-200 transition-colors">
                                        Elaborate
                                    </button>
                                    <button class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200 transition-colors">
                                        Give example
                                    </button>
                                    <button class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200 transition-colors">
                                        Related terms
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Empty chat state -->
                    <div v-if="chatMessages.length === 0 && !explanation && !question" class="py-4">
                        <p class="text-sm text-slate-600 text-center">
                            Ask me anything about this text
                        </p>
                    </div>

                    <!-- Loading indicator -->
                    <div v-if="isChatLoading" class="flex items-center gap-2">
                        <div class="w-2 h-2 bg-amethyst-400 rounded-full animate-bounce" style="animation-delay: 0ms;"></div>
                        <div class="w-2 h-2 bg-amethyst-400 rounded-full animate-bounce" style="animation-delay: 150ms;"></div>
                        <div class="w-2 h-2 bg-amethyst-400 rounded-full animate-bounce" style="animation-delay: 300ms;"></div>
                    </div>
                </div>

                <!-- Chat Input -->
                <div class="flex-shrink-0 pt-4 border-t border-slate-200/50">
                    <div class="relative">
                        <textarea
                            v-model="chatInput"
                            @keydown="handleKeydown"
                            placeholder="Ask a question..."
                            class="w-full px-4 py-3 pr-12 text-sm bg-white border border-slate-200 rounded-xl resize-none focus:outline-none focus:border-amethyst-300 focus:ring-2 focus:ring-amethyst-100 transition-all"
                            rows="2"
                        ></textarea>
                        <button
                            @click="sendMessage"
                            :disabled="!chatInput.trim() || isChatLoading"
                            class="absolute right-2 bottom-2 p-2 text-amethyst-600 hover:text-amethyst-700 disabled:text-slate-300 disabled:cursor-not-allowed transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.ai-marginalia {
    background-color: #F5F2EB;
}

/* Transitions */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-in-enter-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.slide-in-enter-from {
    opacity: 0;
    transform: translateX(20px);
}

/* Scrollbar styling */
.overflow-y-auto::-webkit-scrollbar {
    width: 4px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: transparent;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 2px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #94A3B8;
}

/* Line clamp utility */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Amethyst colors */
.bg-amethyst-50 { background-color: #F5F3FF; }
.bg-amethyst-100 { background-color: #EDE9FE; }
.bg-amethyst-200 { background-color: #DDD6FE; }
.bg-amethyst-400 { background-color: #A78BFA; }
.bg-amethyst-500 { background-color: #8B5CF6; }
.text-amethyst-600 { color: #7C3AED; }
.text-amethyst-700 { color: #6D28D9; }
.border-amethyst-200 { border-color: #DDD6FE; }
.border-amethyst-300 { border-color: #C4B5FD; }
.hover\:bg-amethyst-100:hover { background-color: #EDE9FE; }
.hover\:bg-amethyst-200:hover { background-color: #DDD6FE; }
.hover\:bg-amethyst-50\/30:hover { background-color: rgba(245, 243, 255, 0.3); }

/* Teal colors */
.bg-teal-50 { background-color: #F0FDFA; }
.bg-teal-100 { background-color: #CCFBF1; }
.border-teal-200 { border-color: #99F6E4; }
.text-teal-700 { color: #0F766E; }
.hover\:bg-teal-100:hover { background-color: #CCFBF1; }

/* Blue colors */
.bg-blue-50 { background-color: #EFF6FF; }
.bg-blue-100 { background-color: #DBEAFE; }
.border-blue-200 { border-color: #BFDBFE; }
.text-blue-700 { color: #1D4ED8; }
.hover\:bg-blue-100:hover { background-color: #DBEAFE; }

/* Slate colors */
.bg-slate-100 { background-color: #F1F5F9; }
.bg-slate-200 { background-color: #E2E8F0; }
.bg-slate-300 { background-color: #CBD5E1; }
.border-slate-200 { border-color: #E2E8F0; }
.border-slate-300 { border-color: #CBD5E1; }
.text-slate-300 { color: #CBD5E1; }
.text-slate-600 { color: #475569; }
</style>
