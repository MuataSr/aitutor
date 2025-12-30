<script setup>
import { ref, computed, onMounted } from 'vue';

const props = defineProps({
    weeks: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['edit', 'regenerate']);

const visibleItems = ref([]);

// Track which item is currently being generated (last one)
const isGenerating = computed(() => {
    return visibleItems.value.length > 0 && visibleItems.value.length < props.weeks.length;
});

// Last visible index for line height
const lastVisibleIndex = computed(() => {
    if (visibleItems.value.length === 0) return -1;
    return Math.max(...visibleItems.value);
});

onMounted(async () => {
    // Staggered animation - reveal items one by one
    for (let i = 0; i < props.weeks.length; i++) {
        await new Promise(resolve => setTimeout(resolve, 300));
        visibleItems.value.push(i);
    }
});

const handleEdit = (index) => {
    emit('edit', index);
};

const handleRegenerate = (index) => {
    emit('regenerate', index);
};
</script>

<template>
    <div class="curriculum-timeline relative">
        <!-- Vertical Spine (connector line) - z-0 behind dots -->
        <div
            class="absolute left-[22px] top-8 w-0.5 bg-stone-200 transition-all duration-500"
            :style="{ height: lastVisibleIndex >= 0 ? `${(lastVisibleIndex + 1) * 96 + 48}px` : '0px' }"
        ></div>

        <!-- Timeline items -->
        <div class="space-y-6 relative">
            <transition-group name="timeline">
                <div
                    v-for="(week, index) in weeks"
                    :key="week.id"
                    v-show="visibleItems.includes(index)"
                    class="timeline-item relative pl-14"
                >
                    <!-- Timeline node (dot) - sits on top of spine -->
                    <div
                        class="absolute left-[14px] top-1 w-5 h-5 rounded-full border-2 flex items-center justify-center z-10 transition-all duration-500"
                        :class="[
                            visibleItems.includes(index)
                                ? 'bg-amethyst-500 border-amethyst-500 scale-100'
                                : 'bg-white border-stone-300 scale-90'
                        ]"
                    >
                        <!-- Inner dot -->
                        <div
                            v-if="visibleItems.includes(index)"
                            class="w-2 h-2 bg-white rounded-full"
                        ></div>

                        <!-- Pulse ring effect for active/generating dot -->
                        <div
                            v-if="isGenerating && index === lastVisibleIndex"
                            class="absolute inset-0 rounded-full animate-ping bg-amethyst-400 opacity-75"
                        ></div>
                    </div>

                    <!-- Content card -->
                    <div
                        class="bg-white rounded-xl border border-stone-200 p-5 transition-all duration-300 hover:shadow-md hover:border-amethyst-200 ml-2"
                        :class="visibleItems.includes(index) ? 'opacity-100 translate-x-0' : 'opacity-0 -translate-x-2'"
                    >
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="text-xs font-semibold text-amethyst-600 bg-amethyst-50 px-2 py-1 rounded-full">
                                    Week {{ week.number }}
                                </span>
                                <h3 class="text-lg font-semibold text-stone-800">
                                    {{ week.title.replace('Week ' + week.number + ': ', '') }}
                                </h3>
                                <span
                                    v-if="isGenerating && index === lastVisibleIndex"
                                    class="text-xs text-amber-600 bg-amber-50 px-2 py-1 rounded-full flex items-center gap-1 animate-pulse"
                                >
                                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                                    Generating...
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-sage-600 bg-sage-50 px-2 py-1 rounded-full"
                                >
                                    AI Generated
                                </span>
                            </div>

                            <!-- Action buttons -->
                            <div class="flex items-center gap-1">
                                <button
                                    @click="handleEdit(index)"
                                    class="p-2 text-stone-400 hover:text-stone-600 hover:bg-stone-100 rounded-lg transition-colors"
                                    title="Edit"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </button>
                                <button
                                    @click="handleRegenerate(index)"
                                    class="p-2 text-stone-400 hover:text-amethyst-600 hover:bg-amethyst-50 rounded-lg transition-colors"
                                    title="Regenerate"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Topics -->
                        <div class="flex flex-wrap gap-2 mb-3">
                            <span
                                v-for="topic in week.topics"
                                :key="topic"
                                class="text-sm text-stone-600 bg-stone-50 px-3 py-1 rounded-lg"
                            >
                                {{ topic }}
                            </span>
                        </div>

                        <!-- Meta info -->
                        <div class="flex items-center gap-4 text-xs text-stone-400">
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                {{ week.duration }}
                            </span>
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                {{ week.lessons }} lessons
                            </span>
                        </div>
                    </div>
                </div>
            </transition-group>
        </div>
    </div>
</template>

<style scoped>
/* Timeline item transitions */
.timeline-item {
    transition: all 0.5s ease;
}

.timeline-enter-active {
    transition: all 0.5s ease;
}

.timeline-enter-from {
    opacity: 0;
    transform: translateX(-10px);
}

.timeline-enter-to {
    opacity: 1;
    transform: translateX(0);
}

/* Amethyst colors */
.bg-amethyst-50 { background-color: #F5F3FF; }
.bg-amethyst-400 { background-color: #A78BFA; }
.bg-amethyst-500 { background-color: #8B5CF6; }
.bg-amethyst-200 { background-color: #DDD6FE; }
.border-amethyst-200 { border-color: #DDD6FE; }
.border-amethyst-500 { border-color: #8B5CF6; }
.text-amethyst-600 { color: #7C3AED; }

/* Sage colors */
.bg-sage-50 { background-color: #F0FDF4; }
.text-sage-600 { color: #16A34A; }

/* Amber colors for generating state */
.bg-amber-50 { background-color: #FFFBEB; }
.bg-amber-500 { background-color: #F59E0B; }
.text-amber-600 { color: #D97706; }

/* Stone colors */
.bg-stone-50 { background-color: #FAFAF9; }
.bg-stone-100 { background-color: #F5F5F4; }
.border-stone-200 { border-color: #E7E5E4; }
.bg-stone-200 { background-color: #E7E5E4; }
.border-stone-300 { border-color: #D6D3D1; }
.text-stone-400 { color: #A8A29E; }
.text-stone-600 { color: #57534E; }
</style>
