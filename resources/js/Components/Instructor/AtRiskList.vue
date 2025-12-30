<script setup>
import { ref } from 'vue';

const props = defineProps({
    students: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['nudge', 'view-student']);

const getRiskLevel = (student) => {
    if (student.loginDays > 7 || student.recentScore < 40) return 'critical';
    if (student.loginDays > 4 || student.recentScore < 60) return 'warning';
    return 'moderate';
};

const getRiskColor = (level) => {
    switch (level) {
        case 'critical': return 'bg-red-100 text-red-700 border-red-200';
        case 'warning': return 'bg-amber-100 text-amber-700 border-amber-200';
        default: return 'bg-emerald-100 text-emerald-700 border-emerald-200';
    }
};

const getRiskLabel = (level) => {
    switch (level) {
        case 'critical': return 'Critical';
        case 'warning': return 'At Risk';
        default: return 'Needs Attention';
    }
};

const getRiskIcon = (level) => {
    switch (level) {
        case 'critical':
            return 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z';
        case 'warning':
            return 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
        default:
            return 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
    }
};

const nudgingId = ref(null);

const handleNudge = async (studentId) => {
    nudgingId.value = studentId;
    // Simulate API call
    await new Promise(resolve => setTimeout(resolve, 1000));
    emit('nudge', studentId);
    nudgingId.value = null;
};
</script>

<template>
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-stone-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-800">Class Pulse</h3>
                        <p class="text-sm text-stone-500">Students needing attention</p>
                    </div>
                </div>
                <div class="px-3 py-1 bg-red-50 text-red-600 rounded-full text-sm font-medium">
                    {{ students.length }} students
                </div>
            </div>
        </div>

        <!-- Risk Summary -->
        <div class="px-6 py-3 bg-stone-50 border-b border-stone-100 flex items-center gap-4 text-sm">
            <div class="flex items-center gap-1">
                <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                <span class="text-stone-600">
                    {{ students.filter(s => getRiskLevel(s) === 'critical').length }} Critical
                </span>
            </div>
            <div class="flex items-center gap-1">
                <span class="w-2 h-2 bg-amber-500 rounded-full"></span>
                <span class="text-stone-600">
                    {{ students.filter(s => getRiskLevel(s) === 'warning').length }} At Risk
                </span>
            </div>
        </div>

        <!-- Student List -->
        <div class="divide-y divide-stone-100 max-h-96 overflow-y-auto">
            <div v-for="student in students" :key="student.id"
                class="px-6 py-4 hover:bg-stone-50 transition-colors">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <!-- Avatar -->
                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-medium"
                            :class="student.avatarBg || 'bg-stone-200 text-stone-600'"
                            :style="student.avatarBg ? '' : `background-color: ${student.avatarColor || '#e7e5e4'}`">
                            {{ student.initials || student.name.charAt(0) }}
                        </div>

                        <div>
                            <div class="font-medium text-stone-800">{{ student.name }}</div>
                            <div class="text-sm text-stone-500">
                                {{ student.course || 'Active Course' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <!-- Risk Indicators -->
                        <div class="text-right">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-full"
                                    :class="getRiskColor(getRiskLevel(student))">
                                    {{ getRiskLabel(getRiskLevel(student)) }}
                                </span>
                            </div>
                            <div class="text-xs text-stone-500">
                                <span v-if="student.loginDays > 0">Last login: {{ student.loginDays }} days ago</span>
                                <span v-else-if="student.recentScore !== undefined">Last quiz: {{ student.recentScore }}%</span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2">
                            <button @click="handleNudge(student.id)"
                                :disabled="nudgingId === student.id"
                                class="px-3 py-1.5 text-xs font-medium rounded-lg transition-colors"
                                :class="nudgingId === student.id
                                    ? 'bg-stone-100 text-stone-400 cursor-not-allowed'
                                    : 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200'">
                                <span v-if="nudgingId === student.id" class="flex items-center gap-1">
                                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    Sending...
                                </span>
                                <span v-else class="flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    Nudge
                                </span>
                            </button>
                            <button @click="$emit('view-student', student)"
                                class="p-1.5 text-stone-400 hover:text-stone-600 rounded-lg hover:bg-stone-100 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="students.length === 0" class="px-6 py-8 text-center">
                <svg class="w-12 h-12 text-stone-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-stone-500">All students are on track!</p>
                <p class="text-sm text-stone-400 mt-1">No students need attention right now</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-3 border-t border-stone-100 bg-stone-50">
            <button
                class="text-sm text-stone-600 hover:text-stone-800 transition-colors flex items-center gap-1 mx-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                View All Students
            </button>
        </div>
    </div>
</template>
