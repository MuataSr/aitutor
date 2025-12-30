<script setup>
import { ref } from 'vue';

const currentTask = {
    title: 'The Great Gatsby: Drafting the Argumentative Essay',
    course: 'ENG101',
    dueDate: 'Dec 30',
    timeLeft: '2 days left',
    instructions: 'Your thesis needs to address the role of symbolism in the novel. Remember to include at least 3 primary sources.',
};

const recentActivity = [
    { action: 'Last saved', time: 'Just now', type: 'save' },
    { action: 'Word count', time: '847 words', type: 'stats' },
    { action: 'Citations', time: '4 found', type: 'cite' },
];
</script>

<template>
    <div class="bento-card p-6 h-full">
        <div class="flex items-start justify-between mb-6">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="badge badge-primary">{{ currentTask.course }}</span>
                    <span class="badge bg-amber-100 text-amber-700">{{ currentTask.timeLeft }}</span>
                </div>
                <h2 class="text-xl font-semibold text-slate-800">{{ currentTask.title }}</h2>
                <p class="text-sm text-slate-500 mt-1">Due {{ currentTask.dueDate }}</p>
            </div>
            <div class="flex items-center gap-2">
                <button class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                    Save
                </button>
                <button class="btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Continue
                </button>
            </div>
        </div>

        <!-- Instructions Preview -->
        <div class="p-4 bg-slate-50 rounded-xl mb-6">
            <p class="text-sm text-slate-600">{{ currentTask.instructions }}</p>
        </div>

        <!-- Quick Stats -->
        <div class="flex items-center gap-6">
            <div v-for="activity in recentActivity" :key="activity.action" class="flex items-center gap-2 text-sm">
                <div
                    :class="[
                        'w-8 h-8 rounded-lg flex items-center justify-center',
                        activity.type === 'save' ? 'bg-emerald-100 text-emerald-600' : '',
                        activity.type === 'stats' ? 'bg-blue-100 text-blue-600' : '',
                        activity.type === 'cite' ? 'bg-amber-100 text-amber-600' : ''
                    ]"
                >
                    <svg v-if="activity.type === 'save'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                    <svg v-else-if="activity.type === 'stats'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-slate-400">{{ activity.action }}</p>
                    <p class="text-sm font-medium text-slate-700">{{ activity.time }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
