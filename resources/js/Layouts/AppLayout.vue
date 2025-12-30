<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import SlimSidebar from '@/Components/SlimSidebar.vue';
import axios from 'axios';

const props = defineProps({
    readingMode: {
        type: Boolean,
        default: false,
    },
    courses: {
        type: Array,
        default: () => [],
    },
});

const showNotifications = ref(false);
const initialNotificationCount = ref(0);

// User data - in production, this would come from the server
const user = computed(() => {
    return usePage().props.auth?.user || {
        name: 'Alex Chen',
        initials: 'AC',
        role: 'Student',
    };
});

// Sample courses for the sidebar - in production, these would be enrolled courses
const enrolledCourses = computed(() => {
    if (props.courses && props.courses.length > 0) {
        return props.courses;
    }
    // Fallback sample data
    return [
        { id: 1, title: 'Introduction to Biology' },
        { id: 2, title: 'Calculus I' },
        { id: 3, title: 'World History' },
        { id: 4, title: 'Computer Science' },
        { id: 5, title: 'English Literature' },
        { id: 6, title: 'Organic Chemistry' },
    ];
});

// Fetch initial notification count
const fetchInitialCount = async () => {
    try {
        const response = await axios.get('/notifications/count');
        if (response.data.status === 'success') {
            initialNotificationCount.value = response.data.count;
        }
    } catch (error) {
        console.error('Failed to fetch notification count:', error);
    }
};

onMounted(() => {
    fetchInitialCount();
});

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
    if (showNotifications.value && !event.target.closest('.notification-container')) {
        showNotifications.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const toggleNotifications = () => {
    showNotifications.value = !showNotifications.value;
};

const refreshBell = () => {
    fetchInitialCount();
};
</script>

<template>
    <div class="flex h-screen bg-background overflow-hidden">
        <!-- Slim Rail Sidebar -->
        <SlimSidebar :courses="enrolledCourses" :user="user" />

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden ml-[72px]">
            <!-- Top Bar -->
            <header
                class="flex items-center justify-between h-16 px-6 bg-surface border-b border-slate-200"
            >
                <!-- Command Bar -->
                <div class="flex-1 max-w-xl">
                    <div class="command-bar relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text" class="w-full pl-10 pr-10 py-2 text-sm bg-transparent focus:outline-none
                            placeholder:text-slate-400 text-slate-700" placeholder="Search courses, lessons, or ask AI...">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <kbd
                                class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-xs text-slate-400 bg-slate-100 rounded border border-slate-200"
                            >⌘K</kbd>
                        </div>
                    </div>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-4 ml-6">
                    <!-- Notifications -->
                    <div class="notification-container relative">
                        <NotificationBell :initial-count="initialNotificationCount"
                            @open-dropdown="toggleNotifications" />
                        <NotificationDropdown :is-open="showNotifications" @close="showNotifications = false"
                            @refresh-bell="refreshBell" />
                    </div>

                    <!-- User Menu -->
                    <div class="flex items-center gap-3 pl-4 border-l border-slate-200">
                        <div class="hidden sm:block text-right">
                            <p class="text-sm font-medium text-slate-700">{{ user.name }}</p>
                            <p class="text-xs text-slate-400">{{ user.role }}</p>
                        </div>
                        <div class="avatar avatar-md bg-primary text-white">
                            {{ user.initials }}
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto">
                <slot />
            </main>
        </div>
    </div>
</template>

<style scoped>
.command-bar input {
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
}

.command-bar input:focus {
    border-color: #4A5D54;
    outline: none;
    box-shadow: 0 0 0 3px rgba(74, 93, 84, 0.2);
}
</style>
