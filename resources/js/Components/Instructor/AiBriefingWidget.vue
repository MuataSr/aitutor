<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    briefing: {
        type: Object,
        default: () => ({
            greeting: 'Good morning',
            headline: 'Morning Briefing',
            body: "I've analyzed the latest activity. Here's what's happening in your courses.",
            insights: [],
        }),
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['generate-lesson', 'view-stats', 'refresh']);

const isExpanded = ref(false);

const formattedTime = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'morning';
    if (hour < 17) return 'afternoon';
    return 'evening';
});
</script>

<template>
    <div class="bg-gradient-to-r from-violet-50 to-purple-50 border-l-4 border-violet-500 rounded-r-xl p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <!-- AI Avatar -->
            <div class="w-12 h-12 bg-violet-500 rounded-full flex items-center justify-center shadow-lg shadow-violet-200 shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-violet-600 text-sm font-medium">Your Digital TA</span>
                    <span class="text-stone-400 text-xs">Just now</span>
                </div>

                <h3 class="text-lg font-semibold text-stone-800 mb-2">
                    Good {{ formattedTime }}, Professor.
                </h3>

                <p class="text-stone-600 mb-4">
                    {{ briefing.body }}
                </p>

                <!-- Key Insights -->
                <div v-if="briefing.insights?.length" class="space-y-2 mb-4">
                    <div v-for="(insight, index) in briefing.insights" :key="index"
                        class="flex items-center gap-2 text-sm">
                        <span class="w-1.5 h-1.5 bg-violet-400 rounded-full"></span>
                        <span class="text-stone-700">{{ insight }}</span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    <button @click="$emit('generate-lesson')"
                        class="px-4 py-2 bg-violet-600 text-white rounded-lg text-sm font-medium hover:bg-violet-700 transition-colors inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Generate Mini-Lesson
                    </button>
                    <button @click="$emit('view-stats')"
                        class="px-4 py-2 bg-white text-stone-700 border border-stone-200 rounded-lg text-sm font-medium hover:bg-stone-50 transition-colors inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        View Details
                    </button>
                    <button @click="$emit('refresh')"
                        class="px-4 py-2 text-stone-500 hover:text-stone-700 text-sm inline-flex items-center gap-1">
                        <svg class="w-4 h-4" :class="{ 'animate-spin': isLoading }" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Refresh
                    </button>
                </div>
            </div>

            <!-- Expand Toggle -->
            <button @click="isExpanded = !isExpanded"
                class="text-stone-400 hover:text-stone-600 transition-colors shrink-0">
                <svg class="w-5 h-5 transition-transform" :class="{ 'rotate-180': isExpanded }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
        </div>

        <!-- Expanded Details -->
        <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 -translate-y-2">
            <div v-if="isExpanded" class="mt-4 pt-4 border-t border-violet-200">
                <div class="grid grid-cols-3 gap-4 text-sm">
                    <div class="bg-white rounded-lg p-3">
                        <div class="text-stone-500 mb-1">Active Students</div>
                        <div class="text-xl font-bold text-stone-800">127</div>
                        <div class="text-emerald-600 text-xs">+12 this week</div>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <div class="text-stone-500 mb-1">Avg. Engagement</div>
                        <div class="text-xl font-bold text-stone-800">78%</div>
                        <div class="text-amber-600 text-xs">-3% from last week</div>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <div class="text-stone-500 mb-1">Pending Reviews</div>
                        <div class="text-xl font-bold text-stone-800">24</div>
                        <div class="text-violet-600 text-xs">3 due today</div>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
