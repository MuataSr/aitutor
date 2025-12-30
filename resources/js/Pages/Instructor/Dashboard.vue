<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AiBriefingWidget from '@/Components/Instructor/AiBriefingWidget.vue';
import TheGradingStack from '@/Components/Instructor/TheGradingStack.vue';
import AtRiskList from '@/Components/Instructor/AtRiskList.vue';

defineProps({
    user: {
        type: Object,
        required: true,
    },
});

// Mock data for demonstration
const briefing = ref({
    greeting: 'Good morning',
    headline: 'Morning Briefing',
    body: "I've analyzed the latest quiz results. 40% of students struggled with 'The Great Gatsby' symbolism. I recommend sending a supplementary resource.",
    insights: [
        "12 students haven't logged in for 3+ days",
        "3 essays are past the deadline",
        "Quiz 4 has a unusually low average score (62%)",
    ],
});

const gradingStats = ref({
    total: 12,
    essays: 8,
    discussions: 4,
});

const atRiskStudents = ref([
    {
        id: 1,
        name: 'Alex Thompson',
        initials: 'AT',
        avatarColor: '#fecaca',
        course: 'ENG101: American Literature',
        loginDays: 5,
        recentScore: null,
        riskLevel: 'warning',
    },
    {
        id: 2,
        name: 'Maria Garcia',
        initials: 'MG',
        avatarColor: '#fed7aa',
        course: 'ENG101: American Literature',
        loginDays: null,
        recentScore: 38,
        riskLevel: 'critical',
    },
    {
        id: 3,
        name: 'James Wilson',
        initials: 'JW',
        avatarColor: '#bbf7d0',
        course: 'ENG102: Creative Writing',
        loginDays: 8,
        recentScore: null,
        riskLevel: 'critical',
    },
    {
        id: 4,
        name: 'Sarah Chen',
        initials: 'SC',
        avatarColor: '#c7d2fe',
        course: 'ENG101: American Literature',
        loginDays: null,
        recentScore: 52,
        riskLevel: 'warning',
    },
]);

const quickStats = ref([
    { label: 'Active Courses', value: 3, icon: 'book', color: 'violet' },
    { label: 'Total Students', value: 127, icon: 'users', color: 'emerald' },
    { label: 'Avg. Completion', value: '73%', icon: 'chart', color: 'amber' },
    { label: 'This Week\'s Hours', value: 8.5, icon: 'clock', color: 'rose' },
]);

const emit = defineEmits(['nudge-student', 'generate-lesson', 'start-grading']);

const handleGenerateLesson = () => {
    console.log('Generating mini-lesson...');
    // Would navigate to lesson generator
};

const handleStartGrading = () => {
    console.log('Starting grading session...');
    // Would navigate to grading interface
};

const handleNudge = (studentId) => {
    console.log('Nudging student:', studentId);
    // Would send AI-generated check-in email
};

const refreshBriefing = () => {
    console.log('Refreshing AI briefing...');
    // Would fetch updated analysis
};
</script>

<template>
    <AppLayout>
        <Head title="Instructor Dashboard" />

        <div class="min-h-screen bg-stone-50">
            <!-- Page Header -->
            <div class="bg-white border-b border-stone-200">
                <div class="max-w-7xl mx-auto px-6 py-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-stone-800">Professor's Command Center</h1>
                            <p class="text-stone-500 mt-1">Your Digital TA is ready to help</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <Link href="/instructor/create" class="px-4 py-2 bg-violet-600 text-white rounded-lg text-sm font-medium hover:bg-violet-700 transition-colors inline-flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                New Course
                            </Link>
                            <span class="text-sm text-stone-500">
                                {{ new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' }) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="max-w-7xl mx-auto px-6 py-8">
                <!-- Quick Stats Row -->
                <div class="grid grid-cols-4 gap-4 mb-8">
                    <div v-for="stat in quickStats" :key="stat.label"
                        class="bg-white rounded-xl border border-stone-200 p-4 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm text-stone-500">{{ stat.label }}</span>
                            <div :class="`w-8 h-8 rounded-lg flex items-center justify-center bg-${stat.color}-100`">
                                <svg v-if="stat.icon === 'book'" class="w-4 h-4 text-violet-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <svg v-if="stat.icon === 'users'" class="w-4 h-4 text-emerald-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <svg v-if="stat.icon === 'chart'" class="w-4 h-4 text-amber-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <svg v-if="stat.icon === 'clock'" class="w-4 h-4 text-rose-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <div class="text-2xl font-bold text-stone-800">{{ stat.value }}</div>
                    </div>
                </div>

                <!-- Main Content Grid -->
                <div class="grid grid-cols-12 gap-6">
                    <!-- Left Column: AI Briefing & Grading Stack -->
                    <div class="col-span-12 lg:col-span-7 space-y-6">
                        <!-- AI Briefing Widget -->
                        <AiBriefingWidget :briefing="briefing" @generate-lesson="handleGenerateLesson"
                            @view-stats="() => console.log('View stats')" @refresh="refreshBriefing" />

                        <!-- The Grading Stack -->
                        <TheGradingStack :stats="gradingStats" @start-grading="handleStartGrading" />
                    </div>

                    <!-- Right Column: At-Risk Students -->
                    <div class="col-span-12 lg:col-span-5">
                        <AtRiskList :students="atRiskStudents" @nudge="handleNudge"
                            @view-student="(s) => console.log('View student:', s)" />
                    </div>
                </div>

                <!-- Additional Insights Section -->
                <div class="mt-8 grid grid-cols-3 gap-6">
                    <!-- Course Performance -->
                    <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">
                        <h3 class="font-semibold text-stone-800 mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            Course Performance
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-stone-600">ENG101: American Literature</span>
                                    <span class="font-medium text-stone-800">78%</span>
                                </div>
                                <div class="h-2 bg-stone-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" style="width: 78%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-stone-600">ENG102: Creative Writing</span>
                                    <span class="font-medium text-stone-800">85%</span>
                                </div>
                                <div class="h-2 bg-stone-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" style="width: 85%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-stone-600">ENG201: Research Methods</span>
                                    <span class="font-medium text-stone-800">62%</span>
                                </div>
                                <div class="h-2 bg-stone-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-amber-500 rounded-full" style="width: 62%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Deadlines -->
                    <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">
                        <h3 class="font-semibold text-stone-800 mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Upcoming Deadlines
                        </h3>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3 text-sm">
                                <div class="w-2 h-2 bg-red-500 rounded-full"></div>
                                <span class="text-stone-600">Final Paper (ENG101)</span>
                                <span class="text-red-600 ml-auto font-medium">2 days</span>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <div class="w-2 h-2 bg-amber-500 rounded-full"></div>
                                <span class="text-stone-600">Discussion Reply (ENG102)</span>
                                <span class="text-amber-600 ml-auto font-medium">Tomorrow</span>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <div class="w-2 h-2 bg-stone-400 rounded-full"></div>
                                <span class="text-stone-600">Quiz 5 (ENG201)</span>
                                <span class="text-stone-600 ml-auto">5 days</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">
                        <h3 class="font-semibold text-stone-800 mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            Quick Actions
                        </h3>
                        <div class="space-y-2">
                            <button
                                class="w-full text-left px-4 py-2 text-sm text-stone-600 hover:bg-stone-50 rounded-lg transition-colors flex items-center gap-2">
                                <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                Create New Assignment
                            </button>
                            <button
                                class="w-full text-left px-4 py-2 text-sm text-stone-600 hover:bg-stone-50 rounded-lg transition-colors flex items-center gap-2">
                                <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Send Class Announcement
                            </button>
                            <button
                                class="w-full text-left px-4 py-2 text-sm text-stone-600 hover:bg-stone-50 rounded-lg transition-colors flex items-center gap-2">
                                <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Export Grade Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
