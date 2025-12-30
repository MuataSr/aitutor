<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total: 12,
            essays: 8,
            discussions: 4,
        }),
    },
});

const emit = defineEmits(['start-grading']);

const hoverState = ref(false);
const paperShadows = computed(() => {
    const shadows = [];
    for (let i = 0; i < Math.min(props.stats.total, 5); i++) {
        shadows.push(`${i * 2}px ${i * 2}px ${i * 4}px rgba(0,0,0,0.1)`);
    }
    return shadows;
});
</script>

<template>
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden group">
        <!-- Header -->
        <div class="bg-gradient-to-r from-stone-50 to-stone-100 px-6 py-4 border-b border-stone-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-800">The Grading Stack</h3>
                        <p class="text-sm text-stone-500">Items awaiting your review</p>
                    </div>
                </div>
                <div class="text-3xl font-bold text-stone-300 group-hover:text-stone-400 transition-colors">
                    {{ stats.total }}
                </div>
            </div>
        </div>

        <!-- Paper Stack Visual -->
        <div class="relative h-32 px-6 py-4 bg-stone-50 overflow-hidden">
            <!-- Simulated paper stack with depth effect -->
            <div class="absolute inset-x-6 top-4 bottom-4">
                <div v-for="i in Math.min(stats.total, 5)" :key="i" class="absolute inset-0 bg-white rounded border border-stone-200"
                    :style="{
                        transform: `translateY(${(5 - i) * 3}px) rotate(${(i % 2 === 0 ? 1 : -1) * (i * 0.5)}deg)`,
                        boxShadow: `${(5 - i) * 1}px ${(5 - i) * 1}px ${(5 - i) * 3}px rgba(0,0,0,0.08)`,
                        zIndex: i
                    }">
                </div>
            </div>
        </div>

        <!-- Breakdown -->
        <div class="px-6 py-4">
            <div class="flex items-center gap-6 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 bg-amber-400 rounded-full"></div>
                    <span class="text-sm text-stone-600">{{ stats.essays }} Essays</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 bg-emerald-400 rounded-full"></div>
                    <span class="text-sm text-stone-600">{{ stats.discussions }} Discussions</span>
                </div>
            </div>

            <!-- Urgency Indicator -->
            <div class="flex items-center gap-2 mb-4 text-sm">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-stone-500">3 items due within 24 hours</span>
            </div>

            <!-- Action Button -->
            <button @click="$emit('start-grading')"
                @mouseenter="hoverState = true" @mouseleave="hoverState = false"
                class="w-full py-3 rounded-lg font-medium transition-all duration-200 flex items-center justify-center gap-2"
                :class="hoverState
                    ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-200'
                    : 'bg-emerald-500 text-white'">
                <svg v-if="hoverState" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ hoverState ? 'Start Grading Now' : 'Start Grading' }}</span>
            </button>
        </div>

        <!-- Quick Stats Footer -->
        <div class="px-6 py-3 bg-stone-50 border-t border-stone-100 flex items-center justify-between text-xs text-stone-500">
            <span>Avg. grading time: 4 min/item</span>
            <span class="flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                ~{{ Math.ceil(stats.total * 4 / 60) }} hrs to complete
            </span>
        </div>
    </div>
</template>
