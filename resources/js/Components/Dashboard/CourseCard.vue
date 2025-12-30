<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    code: {
        type: String,
        required: true,
    },
    nextTask: {
        type: String,
        required: true,
    },
    progress: {
        type: Number,
        required: true,
        validator: (value) => value >= 0 && value <= 100,
    },
    pulse: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div class="course-card p-4">
        <div class="flex items-start justify-between mb-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="badge badge-primary">{{ code }}</span>
                    <span v-if="pulse" class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span v-if="progress >= 75" class="badge badge-success">On Track</span>
                    <span v-else-if="progress >= 50" class="badge" style="background: #FEF3C7; color: #B45309">In Progress</span>
                    <span v-else class="badge badge-warning">Needs Attention</span>
                </div>
                <h3 class="font-semibold text-slate-700">{{ title }}</h3>
            </div>
        </div>

        <div class="mb-3">
            <p class="text-xs text-slate-400 mb-1">Up Next</p>
            <p class="text-sm text-slate-600 truncate-2">{{ nextTask }}</p>
        </div>

        <!-- Progress -->
        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-500">Progress</span>
                <span class="font-medium text-slate-700">{{ progress }}%</span>
            </div>
            <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div
                    class="h-full bg-teal-600 rounded-full transition-all duration-500"
                    :style="{ width: `${progress}%` }"
                ></div>
            </div>
        </div>
    </div>
</template>
