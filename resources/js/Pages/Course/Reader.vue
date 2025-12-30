<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AiMarginalia from '@/Components/Reader/AiMarginalia.vue';

// Sample chapter content
const chapter = {
    title: 'Chapter 3: The Green Light',
    subtitle: 'Symbolism in The Great Gatsby',
    readingTime: '12 min read',
    progress: 65,
};

const paragraphs = [
    {
        id: 1,
        text: "Gatsby believed in the green light, the orgastic future that year by year recedes before us. It eluded us then, but that's no matter—to-morrow we will run faster, stretch out our arms farther... And then one fine morning— So we beat on, boats against the current, borne back ceaselessly into the past.",
        highlightable: true,
    },
    {
        id: 2,
        text: "The green light is one of the most resonant symbols in American literature. It represents Gatsby's hopes and dreams, his yearning for the future, and his unattainable desire to recapture the past. The light burns across the water from Daisy's dock, a constant reminder of what he cannot quite reach.",
        highlightable: true,
    },
    {
        id: 3,
        text: "But the green light is more than just a symbol of personal longing. It represents the broader American Dream—the belief that through hard work and determination, anyone can achieve success and happiness. Yet Fitzgerald suggests that this dream is ultimately unattainable, forever receding before us like the current of time.",
        highlightable: true,
    },
    {
        id: 4,
        text: "Notice how Nick describes the light as 'orgastic'—a word typically associated with sexual climax. This choice is deliberate, linking the attainment of dreams to a moment of intense, fleeting pleasure. The future is not a sustained achievement but a momentary peak that immediately gives way to disappointment.",
        highlightable: true,
    },
    {
        id: 5,
        text: "The irony of Gatsby's pursuit is that he seeks to recreate the past, to make 'tomorrow' become 'yesterday.' He wants to return to that moment in Louisville when he and Daisy were together, unaware that such time travel is impossible. We can only move forward, 'boats against the current,' constantly 'borne back into the past.'",
        highlightable: true,
    },
];

// Reactive state
const isSidebarOpen = ref(false);
const selectedContext = ref(null);
const isMobile = ref(false);

// State for AI marginalia
const marginaliaState = ref({
    isLoading: false,
    explanation: null,
    question: null,
});

// Handle text selection
const handleSelection = () => {
    const selection = window.getSelection();
    const text = selection?.toString().trim();

    if (text && text.length > 5) {
        selectedContext.value = text;
        isSidebarOpen.value = true;
    }
};

// Handle AI interactions
const handleExplain = () => {
    marginaliaState.value.isLoading = true;
    marginaliaState.value.explanation = null;
    marginaliaState.value.question = null;

    // Simulate AI response based on selected context
    setTimeout(() => {
        marginaliaState.value.isLoading = false;
        marginaliaState.value.explanation = `The author is using irony here. Notice how the selected text "${selectedContext.value.substring(0, 50)}..." connects to broader themes. This passage illustrates the tension between aspiration and reality that pervades the novel.`;
    }, 1500);
};

const handleQuiz = () => {
    marginaliaState.value.isLoading = true;

    setTimeout(() => {
        marginaliaState.value.isLoading = false;
        marginaliaState.value.question = `Based on the selected passage: How does the author's use of "${selectedContext.value.substring(0, 30)}..." reflect the broader themes of the novel?`;
    }, 1500);
};

const handleFindExamples = () => {
    marginaliaState.value.isLoading = true;

    setTimeout(() => {
        marginaliaState.value.isLoading = false;
        marginaliaState.value.explanation = `I found 3 similar passages in the text that echo this concept:

1. "So we beat on, boats against the current..." (Ch. 9)
2. "He had thrown himself into it with a creative passion..." (Ch. 6)
3. "Can't repeat the past?" he cried incredulously. "Why of course you can!" (Ch. 6)

These instances all demonstrate Gatsby's fundamental misunderstanding of time and memory.`;
    }, 1500);
};

const closeMarginalia = () => {
    isSidebarOpen.value = false;
    marginaliaState.value.explanation = null;
    marginaliaState.value.question = null;
    selectedContext.value = null;
    window.getSelection()?.removeAllRanges();
};

// Current reading position for navigation
const currentSection = ref(2);
const sections = [
    { id: 1, label: 'Opening' },
    { id: 2, label: 'The Symbol' },
    { id: 3, label: 'American Dream' },
    { id: 4, label: 'Irony' },
    { id: 5, label: 'Conclusion' },
];

// Check screen size for mobile
const checkMobile = () => {
    isMobile.value = window.innerWidth < 1024;
};

onMounted(() => {
    checkMobile();
    window.addEventListener('resize', checkMobile);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkMobile);
});
</script>

<template>
    <AppLayout :reading-mode="true">
        <Head title="Reader - Chapter 3" />

        <div class="reader-container flex h-full relative">
            <!-- Mobile Overlay (when sidebar is open) -->
            <transition name="fade">
                <div
                    v-if="isSidebarOpen && isMobile"
                    class="fixed inset-0 bg-black/20 z-40 lg:hidden"
                    @click="closeMarginalia"
                ></div>
            </transition>

            <!-- Left Gutter: Navigation Dots (10%) -->
            <div
                class="left-gutter hidden lg:flex h-full flex-col items-center justify-center py-16 transition-all duration-300"
                :class="isSidebarOpen ? 'lg:w-[10%]' : 'lg:w-[12%]'"
            >
                <!-- Progress indicator -->
                <div class="flex flex-col items-center gap-6">
                    <div
                        v-for="section in sections"
                        :key="section.id"
                        class="group relative flex items-center"
                    >
                        <!-- Navigation dot -->
                        <button
                            @click="currentSection = section.id"
                            class="w-2.5 h-2.5 rounded-full transition-all duration-300"
                            :class="[
                                currentSection >= section.id
                                    ? 'bg-teal-600 scale-125'
                                    : 'bg-slate-300 hover:bg-slate-400'
                            ]"
                        ></button>

                        <!-- Tooltip on hover -->
                        <span class="absolute left-6 whitespace-nowrap text-xs text-slate-500 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                            {{ section.label }}
                        </span>
                    </div>
                </div>

                <!-- Progress bar -->
                <div class="absolute left-6 top-1/2 -translate-y-1/2 w-0.5 h-32 bg-slate-200 rounded-full">
                    <div
                        class="w-full bg-teal-600 rounded-full transition-all duration-500"
                        :style="{ height: `${chapter.progress}%` }"
                    ></div>
                </div>
            </div>

            <!-- Center: Content Area -->
            <div
                class="center-content flex-1 px-8 py-12 transition-all duration-300"
                :class="isSidebarOpen ? 'lg:w-[55%]' : 'lg:w-[60%]'"
                @mouseup="handleSelection"
            >
                <!-- Chapter Header -->
                <header class="mb-12">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="text-xs font-medium text-teal-600 bg-teal-50 px-2 py-1 rounded">
                            Chapter 3
                        </span>
                        <span class="text-xs text-slate-400">{{ chapter.readingTime }}</span>
                    </div>
                    <h1 class="text-3xl font-serif font-bold text-slate-800 mb-2">
                        {{ chapter.title }}
                    </h1>
                    <p class="text-lg text-slate-500 font-serif italic">
                        {{ chapter.subtitle }}
                    </p>
                </header>

                <!-- Divider -->
                <div class="w-16 h-0.5 bg-gradient-to-r from-teal-600 to-transparent mb-10"></div>

                <!-- Content -->
                <article class="prose-content">
                    <p
                        v-for="paragraph in paragraphs"
                        :key="paragraph.id"
                        :data-paragraph-id="paragraph.id"
                        class="text-lg leading-loose font-serif text-slate-700 mb-8 transition-all duration-300 cursor-text"
                        :class="{
                            'hover:text-slate-900': true,
                        }"
                    >
                        {{ paragraph.text }}
                    </p>
                </article>

                <!-- Navigation footer -->
                <div class="flex items-center justify-between mt-16 pt-8 border-t border-slate-200">
                    <button class="flex items-center gap-2 text-slate-500 hover:text-slate-700 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <span class="text-sm">Previous Chapter</span>
                    </button>

                    <button class="flex items-center gap-2 text-teal-600 hover:text-teal-700 transition-colors">
                        <span class="text-sm">Next Chapter</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Right Gutter: AI Marginalia -->
            <!-- Desktop: Sidebar in gutter -->
            <div
                class="right-gutter hidden lg:flex h-full border-l border-slate-200 transition-all duration-300 overflow-hidden"
                :class="isSidebarOpen ? 'lg:w-[33%]' : 'lg:w-[28%]'"
            >
                <div class="w-full h-full">
                    <AiMarginalia
                        :context="selectedContext"
                        :explanation="marginaliaState.explanation"
                        :question="marginaliaState.question"
                        :is-loading="marginaliaState.isLoading"
                        @explain="handleExplain"
                        @quiz="handleQuiz"
                        @find-examples="handleFindExamples"
                        @close="closeMarginalia"
                    />
                </div>
            </div>

            <!-- Mobile: Bottom Sheet -->
            <div
                class="fixed bottom-0 left-0 right-0 z-50 lg:hidden transition-transform duration-300 ease-out"
                :class="isSidebarOpen ? 'translate-y-0' : 'translate-y-full'"
            >
                <div class="bg-white rounded-t-3xl shadow-2xl max-h-[70vh] overflow-hidden">
                    <!-- Handle bar -->
                    <div class="flex justify-center py-3">
                        <div class="w-12 h-1.5 bg-slate-200 rounded-full"></div>
                    </div>

                    <!-- Close button -->
                    <button
                        @click="closeMarginalia"
                        class="absolute top-3 right-3 p-2 text-slate-400 hover:text-slate-600"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <!-- AI Marginalia Content -->
                    <div class="px-6 pb-6">
                        <AiMarginalia
                            :context="selectedContext"
                            :explanation="marginaliaState.explanation"
                            :question="marginaliaState.question"
                            :is-loading="marginaliaState.isLoading"
                            @explain="handleExplain"
                            @quiz="handleQuiz"
                            @find-examples="handleFindExamples"
                            @close="closeMarginalia"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.reader-container {
    background-color: #FAFAFA;
}

/* Prose content styling for optimal readability */
.prose-content {
    max-width: 65ch;
    margin: 0 auto;
}

/* Smooth transitions for interactions */
.prose-content p {
    transition: color 0.3s ease;
}

/* Selection styling */
:deep(::selection) {
    background-color: rgba(20, 184, 166, 0.3);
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
</style>
