<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
});

const activeTab = ref('profile');
const avatarInput = ref(null);
const showPasswordModal = ref(false);

const form = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const avatarForm = useForm({
    avatar: null,
});

const handleAvatarChange = (event) => {
    const file = event.target.files[0];
    if (file) {
        avatarForm.avatar = file;
        avatarForm.post('/profile/avatar', {
            onSuccess: () => {
                avatarForm.reset('avatar');
            },
        });
    }
};

const updateProfile = () => {
    form.patch('/profile', {
        onSuccess: () => {
            // Will show success flash message
        },
    });
};

const updatePassword = () => {
    passwordForm.patch('/profile/password', {
        onSuccess: () => {
            showPasswordModal.value = false;
            passwordForm.reset();
        },
    });
};

const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

const getMonthName = (month) => months[month - 1];
</script>

<template>
    <AppLayout>
        <Head title="Profile" />

        <div class="max-w-4xl mx-auto py-8">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl font-semibold text-slate-800">Profile Settings</h1>
                <p class="text-slate-500 mt-1">Manage your account settings and preferences</p>
            </div>

            <div class="grid grid-cols-12 gap-6">
                <!-- Sidebar Navigation -->
                <div class="col-span-3">
                    <nav class="space-y-1">
                        <button
                            @click="activeTab = 'profile'"
                            :class="[
                                'w-full flex items-center gap-3 px-4 py-3 rounded-lg text-left transition-colors',
                                activeTab === 'profile'
                                    ? 'bg-primary text-white'
                                    : 'text-slate-600 hover:bg-slate-100'
                            ]"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Profile
                        </button>
                        <button
                            @click="activeTab = 'security'"
                            :class="[
                                'w-full flex items-center gap-3 px-4 py-3 rounded-lg text-left transition-colors',
                                activeTab === 'security'
                                    ? 'bg-primary text-white'
                                    : 'text-slate-600 hover:bg-slate-100'
                            ]"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Security
                        </button>
                        <button
                            @click="activeTab = 'notifications'"
                            :class="[
                                'w-full flex items-center gap-3 px-4 py-3 rounded-lg text-left transition-colors',
                                activeTab === 'notifications'
                                    ? 'bg-primary text-white'
                                    : 'text-slate-600 hover:bg-slate-100'
                            ]"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            Notifications
                        </button>
                    </nav>

                    <!-- User Stats Card -->
                    <div class="mt-6 p-4 bg-surface rounded-xl border border-slate-200">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-full bg-primary text-white flex items-center justify-center text-lg font-semibold">
                                {{ user.initials }}
                            </div>
                            <div>
                                <p class="font-medium text-slate-800">{{ user.name }}</p>
                                <p class="text-sm text-slate-500">{{ user.email }}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                            <div class="text-center">
                                <p class="text-lg font-semibold text-slate-800">{{ user.enrolled_courses_count }}</p>
                                <p class="text-xs text-slate-500">Enrolled</p>
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-semibold text-slate-800">{{ user.teaching_courses_count }}</p>
                                <p class="text-xs text-slate-500">Teaching</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="col-span-9">
                    <!-- Profile Tab -->
                    <div v-if="activeTab === 'profile'" class="bg-surface rounded-xl border border-slate-200 p-6">
                        <h2 class="text-lg font-semibold text-slate-800 mb-6">Profile Information</h2>

                        <!-- Avatar Section -->
                        <div class="flex items-center gap-6 mb-8 pb-6 border-b border-slate-100">
                            <div class="relative">
                                <div
                                    v-if="user.avatar"
                                    class="w-24 h-24 rounded-full overflow-hidden"
                                >
                                    <img
                                        :src="user.avatar"
                                        alt="Avatar"
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                                <div
                                    v-else
                                    class="w-24 h-24 rounded-full bg-primary text-white flex items-center justify-center text-2xl font-semibold"
                                >
                                    {{ user.initials }}
                                </div>
                                <button
                                    @click="avatarInput.click()"
                                    class="absolute bottom-0 right-0 w-8 h-8 bg-primary text-white rounded-full flex items-center justify-center hover:bg-primary/90 transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </button>
                                <input
                                    ref="avatarInput"
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="handleAvatarChange"
                                >
                            </div>
                            <div>
                                <p class="font-medium text-slate-800">Profile Photo</p>
                                <p class="text-sm text-slate-500">JPG, GIF or PNG. Max size 2MB.</p>
                            </div>
                        </div>

                        <!-- Form -->
                        <form @submit.prevent="updateProfile" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                                    >
                                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-500">{{ form.errors.name }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                                    >
                                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-500">{{ form.errors.email }}</p>
                                </div>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50"
                                >
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Tab -->
                    <div v-if="activeTab === 'security'" class="bg-surface rounded-xl border border-slate-200 p-6">
                        <h2 class="text-lg font-semibold text-slate-800 mb-6">Security Settings</h2>

                        <!-- Password Section -->
                        <div class="pb-6 border-b border-slate-100">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <p class="font-medium text-slate-800">Password</p>
                                    <p class="text-sm text-slate-500">Last changed: Never</p>
                                </div>
                                <button
                                    @click="showPasswordModal = true"
                                    class="px-4 py-2 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors"
                                >
                                    Change Password
                                </button>
                            </div>
                        </div>

                        <!-- Admin Badge -->
                        <div v-if="user.is_admin" class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <div>
                                    <p class="font-medium text-amber-800">Administrator Account</p>
                                    <p class="text-sm text-amber-600">You have full system access</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notifications Tab -->
                    <div v-if="activeTab === 'notifications'" class="bg-surface rounded-xl border border-slate-200 p-6">
                        <h2 class="text-lg font-semibold text-slate-800 mb-6">Notification Preferences</h2>

                        <div class="space-y-4">
                            <label class="flex items-center justify-between p-4 bg-slate-50 rounded-lg cursor-pointer">
                                <div>
                                    <p class="font-medium text-slate-800">Email Notifications</p>
                                    <p class="text-sm text-slate-500">Receive updates via email</p>
                                </div>
                                <input type="checkbox" checked class="w-5 h-5 text-primary rounded focus:ring-primary">
                            </label>

                            <label class="flex items-center justify-between p-4 bg-slate-50 rounded-lg cursor-pointer">
                                <div>
                                    <p class="font-medium text-slate-800">Assignment Reminders</p>
                                    <p class="text-sm text-slate-500">Get notified about upcoming deadlines</p>
                                </div>
                                <input type="checkbox" checked class="w-5 h-5 text-primary rounded focus:ring-primary">
                            </label>

                            <label class="flex items-center justify-between p-4 bg-slate-50 rounded-lg cursor-pointer">
                                <div>
                                    <p class="font-medium text-slate-800">Course Announcements</p>
                                    <p class="text-sm text-slate-500">New posts from instructors</p>
                                </div>
                                <input type="checkbox" checked class="w-5 h-5 text-primary rounded focus:ring-primary">
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Password Change Modal -->
        <div v-if="showPasswordModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-surface rounded-xl p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Change Password</h3>
                <form @submit.prevent="updatePassword" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Current Password</label>
                        <input
                            v-model="passwordForm.current_password"
                            type="password"
                            class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                        >
                        <p v-if="passwordForm.errors.current_password" class="mt-1 text-sm text-red-500">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                        <input
                            v-model="passwordForm.password"
                            type="password"
                            class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
                        <input
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                        >
                    </div>
                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="showPasswordModal = false"
                            class="flex-1 px-4 py-2 border border-slate-200 rounded-lg hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 disabled:opacity-50"
                        >
                            {{ passwordForm.processing ? 'Updating...' : 'Update Password' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
