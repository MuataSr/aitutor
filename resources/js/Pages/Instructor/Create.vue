<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import FileDropZone from '@/Components/Instructor/FileDropZone.vue';
import CurriculumTimeline from '@/Components/Instructor/CurriculumTimeline.vue';

// State
const isProcessing = ref(false);
const isSaving = ref(false);
const isGeneratingQuiz = ref(false);
const fileName = ref(null);
const showTimeline = ref(false);
const suggestedTitle = ref('');
const curriculum = ref([]);

// Quiz generation state
const showQuizModal = ref(false);
const quizPrompt = ref('');
const quizSettings = ref({
    type: 'quiz',
    questionCount: 10,
    difficulty: 'medium',
});
const generatedQuiz = ref(null);

// Handlers
const handleFileDrop = async (file) => {
    fileName.value = file.name;
    isProcessing.value = true;
    showTimeline.value = false;
    curriculum.value = [];
    suggestedTitle.value = '';

    try {
        const formData = new FormData();
        formData.append('file', file);

        const response = await axios.post('/instructor/course/generate', formData);

        if (response.data.status === 'success') {
            suggestedTitle.value = response.data.suggested_title;
            curriculum.value = response.data.modules;
            showTimeline.value = true;
        } else {
            alert('Failed to generate curriculum. Please try again.');
        }
    } catch (error) {
        console.error('Error generating curriculum:', error);
        alert('An error occurred. Please try again.');
    } finally {
        isProcessing.value = false;
    }
};

const handleEdit = (index) => {
    console.log('Edit week', index + 1);
};

const handleRegenerate = async (index) => {
    console.log('Regenerate week', index + 1);
};

const handleAddWeek = () => {
    const newWeek = {
        id: Date.now(),
        number: curriculum.value.length + 1,
        title: `Week ${curriculum.value.length + 1}: New Topic`,
        topics: ['New topic'],
        duration: '3 hours',
        lessons: 2,
        type: 'manual',
    };
    curriculum.value.push(newWeek);
};

const handleDone = async () => {
    if (curriculum.value.length === 0) {
        alert('Please generate a curriculum first.');
        return;
    }

    isSaving.value = true;

    try {
        const response = await axios.post('/instructor/course/store', {
            title: suggestedTitle.value,
            weeks: curriculum.value,
        });

        if (response.data.status === 'success') {
            window.location.href = response.data.redirect_url;
        } else {
            alert(response.data.message || 'Failed to save course. Please try again.');
        }
    } catch (error) {
        console.error('Error saving course:', error);
        alert('An error occurred while saving. Please try again.');
    } finally {
        isSaving.value = false;
    }
};

// Quiz generation handlers
const openQuizModal = () => {
    quizPrompt.value = '';
    generatedQuiz.value = null;
    showQuizModal.value = true;
};

const closeQuizModal = () => {
    showQuizModal.value = false;
};

const generateQuiz = async () => {
    if (!quizPrompt.value.trim()) {
        alert('Please describe what you want the quiz to cover.');
        return;
    }

    isGeneratingQuiz.value = true;

    try {
        const response = await axios.post('/instructor/assessment/generate', {
            prompt: quizPrompt.value,
            settings: quizSettings.value,
        });

        if (response.data.status === 'success') {
            generatedQuiz.value = response.data.assessment;
        } else {
            alert(response.data.message || 'Failed to generate quiz. Please try again.');
        }
    } catch (error) {
        console.error('Error generating quiz:', error);
        alert('An error occurred while generating the quiz. Please try again.');
    } finally {
        isGeneratingQuiz.value = false;
    }
};

const saveQuiz = async () => {
    if (!generatedQuiz.value) return;

    try {
        const response = await axios.post('/instructor/assessment/store', {
            assessment: generatedQuiz.value,
        });

        if (response.data.status === 'success') {
            alert('Quiz saved successfully!');
            closeQuizModal();
        } else {
            alert(response.data.message || 'Failed to save quiz.');
        }
    } catch (error) {
        console.error('Error saving quiz:', error);
        alert('An error occurred while saving the quiz.');
    }
};
</script>

<template>
    <AppLayout>
        <Head title="Create Course - Instructor" />

        <div class="min-h-screen bg-paper py-12">
            <div class="max-w-3xl mx-auto px-6">
                <!-- Back to Dashboard -->
                <Link href="/instructor/dashboard" class="inline-flex items-center gap-2 text-stone-500 hover:text-stone-700 mb-8 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back to Command Center
                </Link>

                <!-- Header -->
                <div class="text-center mb-10">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-amethyst-50 rounded-full mb-4">
                        <svg class="w-4 h-4 text-amethyst-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                        <span class="text-sm font-medium text-amethyst-700">AI-Powered Course Builder</span>
                    </div>
                    <h1 class="text-3xl font-bold text-stone-800 mb-2">
                        Create a New Course
                    </h1>
                    <p class="text-stone-500">
                        Upload your syllabus, OER materials, or lecture notes
                    </p>
                    <p class="text-sm text-stone-400 mt-1">
                        Supports: PDF, DOCX, PPTX, TXT, MD, and HTML files
                    </p>
                </div>

                <!-- File Drop Zone -->
                <div class="mb-8">
                    <FileDropZone
                        :is-processing="isProcessing"
                        :file-name="fileName"
                        @drop="handleFileDrop"
                    />
                </div>

                <!-- Curriculum Timeline -->
                <transition name="fade">
                    <div v-if="showTimeline" class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-stone-800">
                                Generated Curriculum
                            </h2>
                            <div class="flex items-center gap-3">
                                <span class="text-sm text-stone-500">
                                    Based on: {{ fileName }}
                                </span>
                            </div>
                        </div>

                        <!-- Course Title Preview -->
                        <div class="bg-white rounded-xl border border-stone-200 p-4">
                            <label class="text-xs text-stone-400 uppercase tracking-wider mb-1 block">
                                Course Title
                            </label>
                            <input
                                v-model="suggestedTitle"
                                type="text"
                                class="w-full text-lg font-semibold text-stone-800 bg-transparent border-none focus:outline-none focus:ring-0"
                                placeholder="Enter course title..."
                            />
                        </div>

                        <CurriculumTimeline
                            :weeks="curriculum"
                            @edit="handleEdit"
                            @regenerate="handleRegenerate"
                        />

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-4 pt-6 border-t border-stone-200">
                            <button
                                @click="handleAddWeek"
                                class="px-6 py-3 text-stone-600 hover:text-stone-800 hover:bg-stone-100 rounded-xl font-medium transition-colors flex items-center gap-2"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Week
                            </button>
                            <button
                                @click="openQuizModal"
                                class="px-6 py-3 bg-violet-600 text-white rounded-xl font-medium hover:bg-violet-700 transition-colors flex items-center gap-2"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                                Generate Quiz
                            </button>
                            <button
                                @click="handleDone"
                                :disabled="isSaving || !suggestedTitle.trim()"
                                class="px-8 py-3 bg-stone-800 text-white rounded-xl font-medium hover:bg-stone-700 transition-colors flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <svg
                                    v-if="isSaving"
                                    class="w-5 h-5 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    ></circle>
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                                <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                {{ isSaving ? 'Creating Course...' : 'Create Course' }}
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </div>

        <!-- Quiz Generation Modal -->
        <div v-if="showQuizModal" class="fixed inset-0 z-50 overflow-y-auto">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black/50 transition-opacity" @click="closeQuizModal"></div>

            <!-- Modal -->
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-xl transform transition-all">
                    <!-- Header -->
                    <div class="flex items-center justify-between p-6 border-b border-stone-200">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-violet-100 rounded-xl flex items-center justify-center">
                                <svg class="w-5 h-5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-stone-800">Generate AI Quiz</h3>
                                <p class="text-sm text-stone-500">Describe what you want the quiz to cover</p>
                            </div>
                        </div>
                        <button @click="closeQuizModal" class="text-stone-400 hover:text-stone-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Content -->
                    <div class="p-6 space-y-6">
                        <!-- Prompt Input -->
                        <div v-if="!generatedQuiz">
                            <label class="block text-sm font-medium text-stone-700 mb-2">
                                What should this quiz cover?
                            </label>
                            <textarea
                                v-model="quizPrompt"
                                rows="4"
                                class="w-full px-4 py-3 border border-stone-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent resize-none"
                                placeholder="e.g., Create a 10-question quiz on Chapter 1, focus on the theme of betrayal..."
                            ></textarea>

                            <!-- Settings -->
                            <div class="grid grid-cols-3 gap-4 mt-4">
                                <div>
                                    <label class="block text-sm font-medium text-stone-700 mb-1">Type</label>
                                    <select
                                        v-model="quizSettings.type"
                                        class="w-full px-3 py-2 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
                                    >
                                        <option value="quiz">Quiz</option>
                                        <option value="exam">Exam</option>
                                        <option value="practice">Practice</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-stone-700 mb-1">Questions</label>
                                    <select
                                        v-model="quizSettings.questionCount"
                                        class="w-full px-3 py-2 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
                                    >
                                        <option :value="5">5</option>
                                        <option :value="10">10</option>
                                        <option :value="15">15</option>
                                        <option :value="20">20</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-stone-700 mb-1">Difficulty</label>
                                    <select
                                        v-model="quizSettings.difficulty"
                                        class="w-full px-3 py-2 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
                                    >
                                        <option value="easy">Easy</option>
                                        <option value="medium">Medium</option>
                                        <option value="hard">Hard</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Generated Quiz Preview -->
                        <div v-else class="space-y-4">
                            <div class="bg-violet-50 rounded-xl p-4">
                                <h4 class="font-semibold text-stone-800 mb-1">{{ generatedQuiz.title }}</h4>
                                <p class="text-sm text-stone-600">{{ generatedQuiz.questions.length }} questions</p>
                            </div>

                            <div class="max-h-96 overflow-y-auto space-y-3">
                                <div
                                    v-for="(question, index) in generatedQuiz.questions"
                                    :key="index"
                                    class="p-4 bg-stone-50 rounded-xl"
                                >
                                    <p class="font-medium text-stone-800 text-sm mb-2">
                                        {{ index + 1 }}. {{ question.question_text }}
                                    </p>
                                    <div class="text-xs text-stone-500">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-violet-100 text-violet-700">
                                            {{ question.type }}
                                        </span>
                                        <span class="ml-2">{{ question.points }} pts</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="flex items-center justify-end gap-3 p-6 border-t border-stone-200">
                        <button
                            v-if="!generatedQuiz"
                            @click="closeQuizModal"
                            class="px-4 py-2 text-stone-600 hover:text-stone-800 hover:bg-stone-100 rounded-lg font-medium transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            v-if="generatedQuiz"
                            @click="generatedQuiz = null"
                            class="px-4 py-2 text-stone-600 hover:text-stone-800 hover:bg-stone-100 rounded-lg font-medium transition-colors"
                        >
                            Start Over
                        </button>
                        <button
                            v-if="!generatedQuiz"
                            @click="generateQuiz"
                            :disabled="isGeneratingQuiz || !quizPrompt.trim()"
                            class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                        >
                            <svg v-if="isGeneratingQuiz" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span v-if="isGeneratingQuiz">Generating...</span>
                            <span v-else>Generate Quiz</span>
                        </button>
                        <button
                            v-if="generatedQuiz"
                            @click="saveQuiz"
                            class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition-colors flex items-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Save Quiz
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.bg-paper {
    background-color: #FAFAF9;
}

/* Fade transition */
.fade-enter-active {
    transition: opacity 0.5s ease, transform 0.5s ease;
}

.fade-enter-from {
    opacity: 0;
    transform: translateY(20px);
}

.fade-enter-to {
    opacity: 1;
    transform: translateY(0);
}

/* Amethyst colors */
.bg-amethyst-50 { background-color: #F5F3FF; }
.text-amethyst-600 { color: #7C3AED; }
.text-amethyst-700 { color: #6D28D9; }

/* Stone colors */
.bg-stone-50 { background-color: #FAFAF9; }
.bg-stone-100 { background-color: #F5F5F4; }
.bg-stone-200 { background-color: #E7E5E4; }
.border-stone-200 { border-color: #E7E5E4; }
.text-stone-500 { color: #78716C; }
.text-stone-600 { color: #57534E; }
.text-stone-800 { color: #292524; }
</style>
