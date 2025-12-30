<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FocusWidget from '@/Components/Dashboard/FocusWidget.vue';
import CourseCard from '@/Components/Dashboard/CourseCard.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    user: {
        type: Object,
        default: () => ({ name: 'Student', firstName: 'Student' }),
    },
    courses: {
        type: Array,
        default: () => [],
    },
    recentActivity: {
        type: Array,
        default: () => [],
    },
    upcomingDeadlines: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            tasksDue: 0,
            messages: 0,
            avgGrade: null,
            streak: 0,
        }),
    },
});

// Get time of day for greeting
const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'morning';
    if (hour < 17) return 'afternoon';
    return 'evening';
});

// Fallback mock data for demo purposes if backend data is empty
const mockCourses = [
    {
        title: 'English Composition',
        code: 'ENG101',
        nextTask: 'Drafting the Argumentative Essay',
        progress: 75,
        instructor: 'Dr. Sarah Miller',
        students: 24,
        pulse: true,
    },
    {
        title: 'Intro to Psychology',
        code: 'PSY200',
        nextTask: 'Read Chapter 4: Social Behavior',
        progress: 45,
        instructor: 'Prof. James Chen',
        students: 38,
        pulse: false,
    },
    {
        title: 'Developmental Math',
        code: 'MTH098',
        nextTask: 'Complete Module 3: Linear Equations',
        progress: 90,
        instructor: 'Dr. Maria Santos',
        students: 18,
        pulse: true,
    },
];

const mockRecentActivity = [
    { type: 'grade', text: 'Essay 2 returned in ENG101', time: '2 hours ago' },
    { type: 'message', text: 'New discussion reply in PSY200', time: '4 hours ago' },
    { type: 'assignment', text: 'Quiz 3 available in MTH098', time: '1 day ago' },
];

const mockUpcomingDeadlines = [
    { course: 'ENG101', task: 'Final Portfolio', date: 'Dec 30', urgent: true },
    { course: 'PSY200', task: 'Research Paper', date: 'Jan 3', urgent: false },
    { course: 'MTH098', task: 'Final Exam', date: 'Jan 5', urgent: false },
];

// Use real data or fallback to mock
const displayCourses = computed(() => props.courses.length > 0 ? props.courses : mockCourses);
const displayActivity = computed(() => props.recentActivity.length > 0 ? props.recentActivity : mockRecentActivity);
const displayDeadlines = computed(() => props.upcomingDeadlines.length > 0 ? props.upcomingDeadlines : mockUpcomingDeadlines);
const displayStats = computed(() => props.stats.tasksDue > 0 || props.stats.messages > 0 ? props.stats : { tasksDue: 12, messages: 3, avgGrade: 85, streak: 2 });
</script>

<template>
    <AppLayout>
        <Head title="Dashboard" />

        <div class="px-6 py-8 max-w-7xl mx-auto">
            <!-- Welcome Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-semibold text-slate-800">Good {{ greeting }}, {{ user.firstName || 'Student' }}</h1>
                <p class="text-slate-500 mt-1">Let's continue learning today</p>
            </div>

            <!-- Bento Grid -->
            <div class="grid grid-cols-12 gap-6">
                <!-- Focus Widget (Large) -->
                <div class="col-span-8">
                    <FocusWidget />
                </div>

                <!-- Upcoming Deadlines (Small) -->
                <div class="col-span-4 bento-card p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-semibold text-slate-700">Deadlines</h2>
                        <span class="text-xs text-slate-400">This week</span>
                    </div>
                    <div class="space-y-3">
                        <div
                            v-for="deadline in displayDeadlines"
                            :key="deadline.course + deadline.task"
                            class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-50 transition-colors"
                        >
                            <div
                                :class="[
                                    'w-2 h-2 rounded-full flex-shrink-0',
                                    deadline.urgent ? 'bg-amber-500' : 'bg-slate-300'
                                ]"
                            ></div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-700 truncate">{{ deadline.task }}</p>
                                <p class="text-xs text-slate-400">{{ deadline.course }}</p>
                            </div>
                            <span
                                :class="[
                                    'text-xs font-medium px-2 py-1 rounded-full',
                                    deadline.urgent
                                        ? 'bg-amber-100 text-amber-700'
                                        : 'bg-slate-100 text-slate-600'
                                ]"
                            >
                                {{ deadline.date }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="col-span-4 bento-card p-5">
                    <h2 class="font-semibold text-slate-700 mb-4">Recent Activity</h2>
                    <div class="space-y-3">
                        <div
                            v-for="(activity, index) in displayActivity"
                            :key="index"
                            class="flex items-start gap-3"
                        >
                            <div
                                :class="[
                                    'w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0',
                                    activity.type === 'grade' ? 'bg-emerald-100 text-emerald-600' : '',
                                    activity.type === 'message' ? 'bg-blue-100 text-blue-600' : '',
                                    activity.type === 'assignment' ? 'bg-amber-100 text-amber-600' : ''
                                ]"
                            >
                                <svg v-if="activity.type === 'grade'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <svg v-else-if="activity.type === 'message'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-600 truncate">{{ activity.text }}</p>
                                <p class="text-xs text-slate-400">{{ activity.time }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="col-span-4 bento-card p-5">
                    <h2 class="font-semibold text-slate-700 mb-4">This Week</h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="text-center p-3 rounded-xl bg-slate-50">
                            <p class="text-2xl font-semibold text-slate-800">{{ displayStats.tasksDue }}</p>
                            <p class="text-xs text-slate-500">Tasks Due</p>
                        </div>
                        <div class="text-center p-3 rounded-xl bg-slate-50">
                            <p class="text-2xl font-semibold text-slate-800">{{ displayStats.messages }}</p>
                            <p class="text-xs text-slate-500">Messages</p>
                        </div>
                        <div class="text-center p-3 rounded-xl bg-slate-50">
                            <p class="text-2xl font-semibold text-slate-800">{{ displayStats.avgGrade ? displayStats.avgGrade + '%' : 'N/A' }}</p>
                            <p class="text-xs text-slate-500">Avg. Grade</p>
                        </div>
                        <div class="text-center p-3 rounded-xl bg-slate-50">
                            <p class="text-2xl font-semibold text-teal-600">+{{ displayStats.streak }}</p>
                            <p class="text-xs text-slate-500">Streak</p>
                        </div>
                    </div>
                </div>

                <!-- Courses Grid -->
                <div class="col-span-4">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-semibold text-slate-700">Your Courses</h2>
                        <a href="/courses" class="text-sm text-teal-600 hover:text-teal-700 font-medium">View all</a>
                    </div>
                    <div class="space-y-4">
                        <CourseCard
                            v-for="course in displayCourses"
                            :key="course.code"
                            :title="course.title"
                            :code="course.code"
                            :nextTask="course.nextTask"
                            :progress="course.progress"
                            :pulse="course.pulse"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
