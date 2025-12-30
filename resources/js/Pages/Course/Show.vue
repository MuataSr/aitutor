<script setup>
import { Head } from '@inertiajs/vue3';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    isEnrolled: {
        type: Boolean,
        default: false,
    },
    enrollmentStatus: {
        type: String,
        default: null,
    },
});

const form = useForm({
    course_id: props.course.id,
});

const enrollInCourse = () => {
    form.post('/enrollment', {
        onSuccess: () => {
            // Will refresh with enrollment status
        },
    });
};

const leaveCourse = () => {
    if (confirm('Are you sure you want to leave this course?')) {
        form.delete(`/enrollment/${props.course.id}`, {
            onSuccess: () => {
                // Will refresh with enrollment status
            },
        });
    }
};

const formatDuration = (minutes) => {
    if (!minutes) return '';
    if (minutes < 60) return `${minutes} min`;
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    return mins > 0 ? `${hours}h ${mins}m` : `${hours}h`;
};

const getModuleLessons = (moduleId) => {
    return props.course.contents?.filter(c => c.parent_id === moduleId && c.type === 'lesson') || [];
};
</script>

<template>
    <AppLayout>
        <Head :title="course.title" />

        <div class="min-h-screen bg-paper">
            <!-- Course Header -->
            <div class="bg-stone-800 text-white py-12">
                <div class="max-w-4xl mx-auto px-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2 text-stone-400 text-sm mb-4">
                                <span>Course</span>
                                <span>/</span>
                                <span class="text-stone-300">{{ course.status }}</span>
                            </div>
                            <h1 class="text-3xl font-bold mb-2">{{ course.title }}</h1>
                        </div>
                        <div class="flex items-center gap-3">
                            <!-- Enrollment Status -->
                            <template v-if="isEnrolled">
                                <span class="flex items-center gap-2 px-4 py-2 bg-emerald-600 text-white rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Enrolled
                                </span>
                                <button
                                    @click="leaveCourse"
                                    class="px-4 py-2 border border-stone-500 text-stone-300 rounded-lg hover:bg-stone-700 transition-colors"
                                >
                                    Leave Course
                                </button>
                            </template>
                            <template v-else>
                                <button
                                    @click="enrollInCourse"
                                    :disabled="form.processing"
                                    class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50"
                                >
                                    {{ form.processing ? 'Enrolling...' : 'Enroll Now' }}
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="flex items-center gap-6 text-stone-300 text-sm mt-6">
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            {{ course.modules?.length || 0 }} Weeks
                        </span>
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            {{ course.contents?.length || 0 }} Lessons
                        </span>
                        <span v-if="course.start_date" class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Started {{ new Date(course.start_date).toLocaleDateString() }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Course Content (only if enrolled) -->
            <div v-if="isEnrolled" class="max-w-4xl mx-auto px-6 py-10">
                <!-- Modules -->
                <div class="space-y-6">
                    <h2 class="text-xl font-semibold text-stone-800 mb-6">Course Curriculum</h2>

                    <div
                        v-for="(module, index) in course.modules"
                        :key="module.id"
                        class="bg-white rounded-xl border border-stone-200 overflow-hidden"
                    >
                        <!-- Module Header -->
                        <div class="bg-stone-50 px-6 py-4 border-b border-stone-200">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-stone-800 text-white rounded-lg flex items-center justify-center font-semibold text-sm">
                                    {{ index + 1 }}
                                </div>
                                <div>
                                    <h3 class="font-semibold text-stone-800">{{ module.title }}</h3>
                                    <p class="text-sm text-stone-500">
                                        {{ getModuleLessons(module.id).length }} lessons &bull; {{ formatDuration(module.duration_minutes) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Lessons -->
                        <div class="divide-y divide-stone-100">
                            <Link
                                v-for="lesson in getModuleLessons(module.id)"
                                :key="lesson.id"
                                :href="`/course/${course.id}/lesson/${lesson.id}`"
                                class="block px-6 py-4 hover:bg-stone-50 transition-colors cursor-pointer"
                            >
                                <div class="flex items-center gap-3">
                                    <svg class="w-5 h-5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <div class="flex-1">
                                        <h4 class="text-stone-700 font-medium">{{ lesson.title }}</h4>
                                        <p class="text-sm text-stone-500">{{ formatDuration(lesson.duration_minutes) }}</p>
                                    </div>
                                    <span class="px-2 py-1 bg-amber-50 text-amber-700 text-xs rounded-full font-medium">
                                        {{ lesson.settings?.ai_pending ? 'AI Pending' : 'Ready' }}
                                    </span>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!course.modules || course.modules.length === 0" class="text-center py-12">
                    <svg class="w-16 h-16 text-stone-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <h3 class="text-lg font-medium text-stone-600 mb-2">No modules yet</h3>
                    <p class="text-stone-500">This course doesn't have any content yet.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.bg-paper {
    background-color: #FAFAF9;
}
</style>
