<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
});

const activeTab = ref('profile');
const avatarInput = ref(null);
const showPasswordModal = ref(false);

// Toast notification state
const toast = ref({
    show: false,
    message: '',
    type: 'error', // 'error' | 'success'
});

const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB in bytes

const showToast = (message, type = 'error') => {
    toast.value = { show: true, message, type };
    setTimeout(() => {
        toast.value.show = false;
    }, 4000);
};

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

// Notification preferences
const notificationForm = useForm({
    notification_preferences: {
        email: props.user.notification_preferences?.email ?? true,
        assignments: props.user.notification_preferences?.assignments ?? true,
        announcements: props.user.notification_preferences?.announcements ?? true,
        grades: props.user.notification_preferences?.grades ?? false,
    },
});

const handleAvatarChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    // Validate file size (max 2MB)
    if (file.size > MAX_FILE_SIZE) {
        showToast('File size exceeds 2MB limit. Please choose a smaller image.');
        event.target.value = ''; // Clear the input
        return;
    }

    avatarForm.avatar = file;
    avatarForm.post('/profile/avatar', {
        onSuccess: () => {
            avatarForm.reset('avatar');
            router.reload({ only: ['user'] });
        },
        onError: (errors) => {
            if (errors.avatar) {
                showToast(errors.avatar);
            }
        },
    });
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

const updateNotifications = () => {
    notificationForm.patch('/profile/notifications', {
        onSuccess: () => {
            // Success feedback handled by flash message
        },
    });
};

const formatDate = (date) => {
    if (!date) return 'Unknown';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const roleLabel = computed(() => {
    return props.user.role === 'instructor' ? 'Instructor' : 'Student';
});
</script>

<template>
    <AppLayout>
        <Head title="Profile" />

        <!-- Toast Notification -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-2"
        >
            <div
                v-if="toast.show"
                :class="[
                    'fixed top-4 right-4 z-50 px-4 py-3 rounded-lg shadow-lg flex items-center gap-3',
                    toast.type === 'error' ? 'bg-red-500 text-white' : 'bg-[#4A5D54] text-white'
                ]"
            >
                <svg v-if="toast.type === 'error'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5 13l4 4L19 7" />
                </svg>
                <p class="text-sm font-medium">{{ toast.message }}</p>
            </div>
        </Transition>

        <div class="min-h-screen bg-background">
            <!-- Hero Header -->
            <div class="bg-gradient-to-br from-[#4A5D54] to-[#4A5D54]/80 pt-12 pb-24 px-8">
                <div class="max-w-5xl mx-auto">
                    <div class="flex items-end gap-6">
                        <!-- Avatar -->
                        <div class="relative group">
                            <div
                                v-if="user.avatar"
                                class="w-32 h-32 rounded-2xl overflow-hidden ring-4 ring-white/20 shadow-xl"
                            >
                                <img
                                    :src="user.avatar"
                                    alt="Avatar"
                                    class="w-full h-full object-cover"
                                >
                            </div>
                            <div
                                v-else
                                class="w-32 h-32 rounded-2xl bg-gradient-to-br from-[#4A5D54] to-[#4A5D54]/80 ring-4 ring-white/20 shadow-xl flex items-center justify-center text-4xl font-bold text-white"
                            >
                                {{ user.initials }}
                            </div>
                            <button
                                @click="avatarInput.click()"
                                class="absolute -bottom-2 -right-2 w-10 h-10 bg-white rounded-xl shadow-lg flex items-center justify-center text-slate-600 hover:text-primary transition-colors z-10"
                                title="Change avatar (Max 2MB)"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

                        <!-- User Info -->
                        <div class="flex-1 pb-2">
                            <div class="flex items-center gap-3 mb-2">
                                <h1 class="text-3xl font-bold text-white">{{ user.name }}</h1>
                                <span class="px-3 py-1 bg-white/20 text-white text-sm rounded-full font-medium backdrop-blur-sm">
                                    {{ roleLabel }}
                                </span>
                            </div>
                            <p class="text-white/80">{{ user.email }}</p>
                            <p class="text-white/60 text-sm mt-1">Member since {{ formatDate(user.created_at) }}</p>
                        </div>

                        <!-- Quick Stats -->
                        <div class="hidden md:flex items-center gap-8 pb-2">
                            <div class="text-center">
                                <p class="text-2xl font-bold text-white">{{ user.enrolled_courses_count }}</p>
                                <p class="text-white/70 text-sm">Enrolled</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="max-w-5xl mx-auto px-8 -mt-16 relative z-10">
                <!-- Tabs -->
                <div class="flex gap-2 mb-6">
                    <button
                        @click="activeTab = 'profile'"
                        :class="[
                            'px-5 py-2.5 rounded-lg font-medium transition-all',
                            activeTab === 'profile'
                                ? 'bg-white text-primary shadow-lg'
                                : 'bg-white/50 text-slate-600 hover:bg-white hover:text-primary'
                        ]"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Profile
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'security'"
                        :class="[
                            'px-5 py-2.5 rounded-lg font-medium transition-all',
                            activeTab === 'security'
                                ? 'bg-white text-primary shadow-lg'
                                : 'bg-white/50 text-slate-600 hover:bg-white hover:text-primary'
                        ]"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Security
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'notifications'"
                        :class="[
                            'px-5 py-2.5 rounded-lg font-medium transition-all',
                            activeTab === 'notifications'
                                ? 'bg-white text-primary shadow-lg'
                                : 'bg-white/50 text-slate-600 hover:bg-white hover:text-primary'
                        ]"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            Notifications
                        </span>
                    </button>
                </div>

                <!-- Profile Tab -->
                <div v-if="activeTab === 'profile'" class="bg-white rounded-2xl shadow-xl p-8">
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-slate-800">Profile Information</h2>
                        <p class="text-slate-500 mt-1">Update your personal details and contact information</p>
                    </div>

                    <form @submit.prevent="updateProfile" class="space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-slate-700">Full Name</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                    placeholder="Enter your name"
                                >
                                <p v-if="form.errors.name" class="text-sm text-red-500">{{ form.errors.name }}</p>
                            </div>
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-slate-700">Email Address</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                    placeholder="Enter your email"
                                >
                                <p v-if="form.errors.email" class="text-sm text-red-500">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <!-- Role Badge -->
                        <div class="pt-6 border-t border-slate-100">
                            <div class="flex items-center gap-4 p-4 bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl border border-amber-100">
                                <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-amber-800">{{ roleLabel }} Account</p>
                                    <p class="text-sm text-amber-600">
                                        {{ user.role === 'instructor' ? 'You can create and manage courses' : 'You can enroll in courses and track your progress' }}
                                    </p>
                                </div>
                                <span class="px-3 py-1 bg-amber-200 text-amber-800 text-sm font-medium rounded-lg">
                                    {{ user.role }}
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-6 py-3 bg-primary text-white rounded-xl hover:bg-primary/90 transition-all shadow-lg shadow-primary/30 disabled:opacity-50 flex items-center gap-2"
                            >
                                <svg v-if="form.processing" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span>{{ form.processing ? 'Saving...' : 'Save Changes' }}</span>
                                <svg v-if="!form.processing" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security Tab -->
                <div v-if="activeTab === 'security'" class="space-y-6">
                    <div class="bg-white rounded-2xl shadow-xl p-8">
                        <div class="flex items-start justify-between mb-8">
                            <div>
                                <h2 class="text-xl font-semibold text-slate-800">Security Settings</h2>
                                <p class="text-slate-500 mt-1">Manage your password and account security</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between p-6 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">Password</p>
                                    <p class="text-sm text-slate-500">Last changed: Never</p>
                                </div>
                            </div>
                            <button
                                @click="showPasswordModal = true"
                                class="px-5 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm"
                            >
                                Change Password
                            </button>
                        </div>

                        <!-- Admin Badge -->
                        <div v-if="user.is_admin" class="mt-6 p-5 bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl border border-amber-200">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-amber-800">Administrator Access</p>
                                    <p class="text-sm text-amber-600">You have full system access permissions</p>
                                </div>
                                <span class="px-3 py-1 bg-amber-200 text-amber-800 text-sm font-medium rounded-lg">Admin</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications Tab -->
                <div v-if="activeTab === 'notifications'" class="bg-white rounded-2xl shadow-xl p-8">
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-slate-800">Notification Preferences</h2>
                        <p class="text-slate-500 mt-1">Choose how you want to be notified</p>
                    </div>

                    <div class="space-y-4">
                        <label class="flex items-center justify-between p-5 bg-slate-50 rounded-xl border border-slate-100 cursor-pointer hover:bg-slate-100 transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">Email Notifications</p>
                                    <p class="text-sm text-slate-500">Receive course updates and announcements via email</p>
                                </div>
                            </div>
                            <div class="relative">
                                <input
                                    type="checkbox"
                                    v-model="notificationForm.notification_preferences.email"
                                    @change="updateNotifications"
                                    class="sr-only peer"
                                >
                                <div class="w-12 h-7 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#4A5D54]"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between p-5 bg-slate-50 rounded-xl border border-slate-100 cursor-pointer hover:bg-slate-100 transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-11 h-11 bg-amber-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">Assignment Reminders</p>
                                    <p class="text-sm text-slate-500">Get notified about upcoming deadlines and due dates</p>
                                </div>
                            </div>
                            <div class="relative">
                                <input
                                    type="checkbox"
                                    v-model="notificationForm.notification_preferences.assignments"
                                    @change="updateNotifications"
                                    class="sr-only peer"
                                >
                                <div class="w-12 h-7 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#4A5D54]"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between p-5 bg-slate-50 rounded-xl border border-slate-100 cursor-pointer hover:bg-slate-100 transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-11 h-11 bg-emerald-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">Course Announcements</p>
                                    <p class="text-sm text-slate-500">Notifications about new posts from instructors</p>
                                </div>
                            </div>
                            <div class="relative">
                                <input
                                    type="checkbox"
                                    v-model="notificationForm.notification_preferences.announcements"
                                    @change="updateNotifications"
                                    class="sr-only peer"
                                >
                                <div class="w-12 h-7 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#4A5D54]"></div>
                            </div>
                        </label>

                        <label class="flex items-center justify-between p-5 bg-slate-50 rounded-xl border border-slate-100 cursor-pointer hover:bg-slate-100 transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-11 h-11 bg-purple-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">Grade Notifications</p>
                                    <p class="text-sm text-slate-500">Get notified when new grades are posted</p>
                                </div>
                            </div>
                            <div class="relative">
                                <input
                                    type="checkbox"
                                    v-model="notificationForm.notification_preferences.grades"
                                    @change="updateNotifications"
                                    class="sr-only peer"
                                >
                                <div class="w-12 h-7 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#4A5D54]"></div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Spacer for bottom -->
            <div class="h-24"></div>
        </div>

        <!-- Password Change Modal -->
        <div v-if="showPasswordModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="bg-gradient-to-r from-[#4A5D54] to-[#4A5D54]/80 px-6 py-5">
                    <h3 class="text-lg font-semibold text-white">Change Password</h3>
                    <p class="text-slate-300 text-sm mt-1">Update your account password</p>
                </div>

                <form @submit.prevent="updatePassword" class="p-6 space-y-5">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-slate-700">Current Password</label>
                        <input
                            v-model="passwordForm.current_password"
                            type="password"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                            placeholder="Enter current password"
                        >
                        <p v-if="passwordForm.errors.current_password" class="text-sm text-red-500">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-slate-700">New Password</label>
                        <input
                            v-model="passwordForm.password"
                            type="password"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                            placeholder="Enter new password"
                        >
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-slate-700">Confirm New Password</label>
                        <input
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                            placeholder="Confirm new password"
                        >
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="showPasswordModal = false"
                            class="flex-1 px-4 py-3 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-colors font-medium"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="flex-1 px-4 py-3 bg-[#4A5D54] text-white rounded-xl hover:bg-[#4A5D54]/90 transition-all shadow-lg shadow-[#4A5D54]/30 disabled:opacity-50 font-medium flex items-center justify-center gap-2"
                        >
                            <svg v-if="passwordForm.processing" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>{{ passwordForm.processing ? 'Updating...' : 'Update Password' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
