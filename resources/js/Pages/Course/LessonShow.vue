<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, h } from 'vue';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import SocialMarginalia from '@/Components/SocialMarginalia.vue';
import GlossaryTermComponent from '@/Components/GlossaryTerm.vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    lesson: {
        type: Object,
        required: true,
    },
});

// Local state for lesson content (to update after generation)
const lessonData = ref({ ...props.lesson });
const isGenerating = ref(false);
const error = ref(null);
const glossaryTerms = ref([]);
const isLoadingGlossary = ref(false);

// Check if content needs generation
const needsGeneration = () => {
    return lessonData.value.settings?.ai_pending || !lessonData.value.content;
};

// Format duration from minutes to readable string
const formatDuration = (minutes) => {
    if (!minutes) return '';
    if (minutes < 60) return `${minutes} min`;
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    return mins > 0 ? `${hours}h ${mins}m` : `${hours}h`;
};

// Generate AI content for this lesson
const generateContent = async () => {
    if (isGenerating.value) return;

    isGenerating.value = true;
    error.value = null;

    try {
        const response = await window.axios.post('/reader/lesson/generate', {
            lesson_id: lessonData.value.id,
        });

        if (response.data.status === 'success') {
            // Update local lesson data with new content
            lessonData.value = { ...lessonData.value, ...response.data.lesson };
            // Fetch glossary terms for the new content
            await fetchGlossaryTerms();
        } else {
            error.value = response.data.message || 'Failed to generate content';
        }
    } catch (err) {
        console.error('Generation error:', err);
        error.value = err.response?.data?.message || 'Failed to generate content. Please try again.';
    } finally {
        isGenerating.value = false;
    }
};

// Fetch glossary terms for this lesson
const fetchGlossaryTerms = async () => {
    if (!lessonData.value.content) return;

    isLoadingGlossary.value = true;
    try {
        const response = await axios.get(`/glossary/content/${lessonData.value.id}`);
        if (response.data.status === 'success') {
            glossaryTerms.value = response.data.terms;
        }
    } catch (err) {
        console.error('Failed to fetch glossary terms:', err);
        glossaryTerms.value = [];
    } finally {
        isLoadingGlossary.value = false;
    }
};

// Generate glossary terms using AI
const generateGlossary = async () => {
    try {
        const response = await axios.post(`/glossary/content/${lessonData.value.id}/generate`);
        if (response.data.status === 'success') {
            glossaryTerms.value = response.data.terms;
        }
    } catch (err) {
        console.error('Failed to generate glossary:', err);
    }
};

// The Lens Engine: Apply glossary terms to rendered content
const renderContentWithGlossary = (content) => {
    if (!content) return '';

    // First, apply basic markdown rendering
    let html = content
        .replace(/^## (.+)$/gm, '<h2 class="text-xl font-bold text-stone-800 mt-6 mb-3">$1</h2>')
        .replace(/^- (.+)$/gm, '<li class="ml-4 list-disc text-stone-700">$1</li>')
        .replace(/\n\n/g, '</p><p class="text-stone-600 leading-relaxed mb-4">')
        .replace(/\*(.+?)\*/g, '<em>$1</em>');

    // Wrap content in paragraph tags if not already wrapped
    if (!html.startsWith('<')) {
        html = '<p class="text-stone-600 leading-relaxed mb-4">' + html + '</p>';
    }

    // The Lens Engine: Replace glossary terms with the component
    // Sort terms by length (longest first) to avoid partial replacements
    const sortedTerms = [...glossaryTerms.value].sort((a, b) => b.term.length - a.term.length);

    for (const term of sortedTerms) {
        const escapedTerm = term.term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex = new RegExp(`\\b(${escapedTerm})\\b`, 'gi');
        html = html.replace(regex, (match) => {
            // Create a data attribute with term info for client-side hydration
            return `<span class="glossary-term" data-term="${encodeURIComponent(term.term)}" data-definition="${encodeURIComponent(term.definition)}" data-context="${encodeURIComponent(term.contextual_usage || '')}" data-difficulty="${term.difficulty_score}">${match}</span>`;
        });
    }

    return html;
};

// Client-side hydration for glossary terms (Vue component rendering)
const contentWithGlossary = computed(() => {
    if (glossaryTerms.value.length === 0) {
        return lessonData.value.content;
    }
    return renderContentWithGlossary(lessonData.value.content);
});

// Fetch glossary terms on mount
onMounted(() => {
    if (lessonData.value.content) {
        fetchGlossaryTerms();
    }
});
</script>

<template>
    <AppLayout>
        <Head :title="lessonData.title" />

        <div class="min-h-screen bg-paper">
            <!-- Back to Course -->
            <div class="max-w-4xl mx-auto px-6 pt-6">
                <Link
                    :href="`/course/${course.id}`"
                    class="inline-flex items-center gap-2 text-stone-500 hover:text-stone-700 transition-colors text-sm"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back to {{ course.title }}
                </Link>
            </div>

            <!-- Lesson Header -->
            <div class="max-w-4xl mx-auto px-6 py-8">
                <div class="flex items-center gap-2 text-stone-500 text-sm mb-3">
                    <span>{{ lessonData.type }}</span>
                    <span>&bull;</span>
                    <span>{{ formatDuration(lessonData.duration_minutes) }}</span>
                    <span v-if="needsGeneration()" class="ml-2 px-2 py-0.5 bg-amber-50 text-amber-700 text-xs rounded-full">
                        AI Pending
                    </span>
                </div>
                <h1 class="text-3xl font-bold text-stone-800 mb-4">{{ lessonData.title }}</h1>

                <!-- Glossary indicator -->
                <div v-if="glossaryTerms.length > 0" class="flex items-center gap-2 text-xs text-amber-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>{{ glossaryTerms.length }} terms highlighted</span>
                </div>
            </div>

            <!-- Lesson Content -->
            <div class="max-w-4xl mx-auto px-6 pb-16">
                <div class="bg-white rounded-xl border border-stone-200 p-8">
                    <!-- Error Message -->
                    <div v-if="error" class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
                        {{ error }}
                    </div>

                    <!-- AI Pending State -->
                    <div v-if="needsGeneration() && !lessonData.content" class="text-center py-12">
                        <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-stone-700 mb-2">AI Content Generation Pending</h3>
                        <p class="text-stone-500 max-w-md mx-auto mb-6">
                            This lesson content will be generated by AI based on the course curriculum.
                        </p>
                        <button
                            @click="generateContent"
                            :disabled="isGenerating"
                            class="px-6 py-3 bg-amber-600 text-white rounded-lg text-sm font-medium hover:bg-amber-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-2"
                        >
                            <svg v-if="isGenerating" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span v-if="isGenerating">Generating...</span>
                            <span v-else>Generate AI Content</span>
                        </button>
                    </div>

                    <!-- Generating State (intermediate) -->
                    <div v-else-if="isGenerating" class="text-center py-12">
                        <div class="w-16 h-16 bg-stone-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-stone-600 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-stone-700 mb-2">Generating Lesson Content</h3>
                        <p class="text-stone-500">AI is creating comprehensive lesson materials for you...</p>
                    </div>

                    <!-- Existing Content with Glossary Lens -->
                    <div v-if="lessonData.content" class="prose prose-stone max-w-none">
                        <!-- Render with glossary terms highlighted -->
                        <div v-html="contentWithGlossary"></div>
                    </div>

                    <!-- Glossary floating indicators -->
                    <div v-if="glossaryTerms.length === 0 && lessonData.content && !isLoadingGlossary" class="mt-8 pt-6 border-t border-stone-100">
                        <button
                            @click="generateGlossary"
                            class="flex items-center gap-2 text-sm text-amber-600 hover:text-amber-700 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Analyze for vocabulary terms
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer Navigation -->
            <div class="fixed bottom-0 left-0 right-0 bg-white border-t border-stone-200 py-4 px-6">
                <div class="max-w-4xl mx-auto flex items-center justify-between">
                    <Link
                        :href="`/course/${course.id}`"
                        class="px-4 py-2 text-stone-600 hover:text-stone-800 hover:bg-stone-100 rounded-lg transition-colors text-sm font-medium"
                    >
                        Back to Course
                    </Link>
                    <div class="flex items-center gap-3">
                        <button
                            v-if="needsGeneration()"
                            @click="generateContent"
                            :disabled="isGenerating"
                            class="px-4 py-2 bg-amber-600 text-white rounded-lg text-sm font-medium hover:bg-amber-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-2"
                        >
                            <svg v-if="isGenerating" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span v-if="isGenerating">Generating...</span>
                            <span v-else>Generate AI Content</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Chat Sidebar -->
        <SocialMarginalia :content-id="lessonData.id" :lesson-content="lessonData.content" />
    </AppLayout>
</template>

<style scoped>
.bg-paper {
    background-color: #FAFAF9;
}

/* Add padding to account for fixed footer */
.min-h-screen {
    padding-bottom: 80px;
}

/* Glossary term styles - dashed underline for "invisible layer" feel */
:deep(.glossary-term) {
    border-bottom: 2px dashed #fbbf24;
    cursor: help;
    transition: all 0.15s ease;
    position: relative;
}

:deep(.glossary-term:hover) {
    border-bottom-color: #d97706;
    background-color: rgba(251, 191, 36, 0.1);
    border-radius: 2px;
}
</style>
