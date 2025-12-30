<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    courses: {
        type: Array,
        default: () => [],
    },
    user: {
        type: Object,
        default: () => ({
            name: 'Alex Chen',
            initials: 'AC',
        }),
    },
});

const currentRoute = usePage().url;

const isActive = (href) => {
    if (href === '/') return currentRoute === '/';
    return currentRoute.startsWith(href);
};

const getCourseInitials = (courseName) => {
    return courseName
        .split(' ')
        .map(word => word[0])
        .join('')
        .toUpperCase()
        .slice(0, 3);
};

const courseColors = [
    'bg-rose-500',
    'bg-emerald-500',
    'bg-amber-500',
    'bg-cyan-500',
    'bg-violet-500',
    'bg-pink-500',
    'bg-teal-500',
    'bg-orange-500',
];
</script>

<template>
    <aside class="slim-sidebar">
        <!-- Top Section -->
        <div class="sidebar-section top-section">
            <!-- Logo -->
            <Link href="/" class="nav-item" :class="{ active: isActive('/') }">
                <div class="icon-container">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <span class="tooltip">Dashboard</span>
            </Link>

            <!-- Calendar -->
            <Link href="/calendar" class="nav-item" :class="{ active: isActive('/calendar') }">
                <div class="icon-container">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="tooltip">Calendar</span>
            </Link>

            <!-- Grades -->
            <Link href="/grades" class="nav-item" :class="{ active: isActive('/grades') }">
                <div class="icon-container">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <span class="tooltip">Grades</span>
            </Link>

            <!-- Separator -->
            <div class="separator"></div>
        </div>

        <!-- Middle Section: Course List -->
        <div class="sidebar-section middle-section">
            <Link
                v-for="course in courses"
                :key="course.id"
                :href="`/course/${course.id}`"
                class="course-item"
                :class="{ active: isActive(`/course/${course.id}`) }"
            >
                <div class="pill-indicator"></div>
                <div
                    class="course-avatar"
                    :class="courseColors[course.id % courseColors.length]"
                >
                    {{ getCourseInitials(course.title || course.name) }}
                </div>
                <span class="tooltip">{{ course.title || course.name }}</span>
            </Link>
        </div>

        <!-- Bottom Section: User -->
        <div class="sidebar-section bottom-section">
            <!-- Separator -->
            <div class="separator"></div>

            <Link href="/profile" class="user-item" :class="{ active: isActive('/profile') }">
                <div class="pill-indicator"></div>
                <div class="user-avatar">
                    {{ user.initials }}
                </div>
                <span class="tooltip">{{ user.name }}</span>
            </Link>
        </div>
    </aside>
</template>

<style scoped>
.slim-sidebar {
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    width: 72px;
    background-color: #1e1e2e;
    display: flex;
    flex-direction: column;
    z-index: 50;
}

/* Section Containers */
.sidebar-section {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.top-section {
    padding-top: 12px;
    padding-bottom: 8px;
}

.middle-section {
    flex: 1;
    padding-top: 12px;
    padding-bottom: 12px;
    overflow-y: auto;
}

.bottom-section {
    padding-bottom: 12px;
}

/* Navigation Items */
.nav-item,
.course-item,
.user-item {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding-top: 10px;
    padding-bottom: 10px;
    margin-top: 2px;
    margin-bottom: 2px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.nav-item:hover,
.user-item:hover {
    background-color: #2a2a3c;
}

.course-item:hover {
    background-color: #2a2a3c;
}

/* Icon Container */
.icon-container {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    color: #cdd6f4;
    transition: background-color 0.15s ease;
}

.nav-item:hover .icon-container {
    background-color: #313244;
}

/* Active State - Discord Style Pill */
.nav-item.active .icon-container,
.user-item.active .icon-container {
    background-color: #313244;
    color: white;
}

.course-item.active .course-avatar,
.user-item.active .user-avatar {
    box-shadow: 0 0 0 2px white, 0 0 0 4px #1e1e2e;
}

/* Pill Indicator (Discord Style) */
.pill-indicator {
    position: absolute;
    left: 0;
    width: 4px;
    height: 0;
    background-color: white;
    border-radius: 2px 0 0 2px;
    transition: all 0.2s ease;
    opacity: 0;
}

.course-item.active .pill-indicator,
.user-item.active .pill-indicator {
    height: 32px;
    opacity: 1;
}

.course-item:hover .pill-indicator,
.user-item:hover .pill-indicator {
    height: 24px;
    opacity: 0.6;
}

/* Course Avatar */
.course-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
    font-weight: 600;
}

/* User Avatar */
.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #89b4fa;
    color: #1e1e2e;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
}

/* Separator */
.separator {
    width: 32px;
    height: 1px;
    background-color: #313244;
    margin-left: auto;
    margin-right: auto;
    margin-top: 8px;
    margin-bottom: 8px;
}

/* Tooltip */
.tooltip {
    position: absolute;
    left: 100%;
    margin-left: 12px;
    padding: 8px 12px;
    background-color: #313244;
    color: #cdd6f4;
    font-size: 14px;
    border-radius: 6px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.15s ease;
    white-space: nowrap;
    pointer-events: none;
    z-index: 100;
}

.nav-item:hover .tooltip,
.course-item:hover .tooltip,
.user-item:hover .tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateX(4px);
}

/* Scrollbar for course list */
.middle-section::-webkit-scrollbar {
    width: 4px;
}

.middle-section::-webkit-scrollbar-track {
    background: transparent;
}

.middle-section::-webkit-scrollbar-thumb {
    background-color: #313244;
    border-radius: 4px;
}
</style>
