<script setup>
import { ref, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close']);

const notifications = ref([]);
const isLoading = ref(false);
const unreadCount = ref(0);

// Fetch recent notifications
const fetchNotifications = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  try {
    const response = await axios.get('/notifications/recent');
    if (response.data.status === 'success') {
      notifications.value = response.data.notifications;
      unreadCount.value = response.data.unread_count;
    }
  } catch (error) {
    console.error('Failed to fetch notifications:', error);
  } finally {
    isLoading.value = false;
  }
};

// Mark notification as read and navigate
const handleNotificationClick = async (notification) => {
  if (!notification.is_read) {
    try {
      await axios.post(`/notifications/${notification.id}/read`);
    } catch (error) {
      console.error('Failed to mark notification as read:', error);
    }
  }

  if (notification.link) {
    router.visit(notification.link);
  }
  emit('close');
};

// Mark all as read
const markAllAsRead = async () => {
  try {
    await axios.post('/notifications/read-all');
    await fetchNotifications();
    emit('refresh-bell');
  } catch (error) {
    console.error('Failed to mark all as read:', error);
  }
};

// Format relative time
const formatTime = (dateString) => {
  const date = new Date(dateString);
  const now = new Date();
  const diff = now - date;

  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) return 'Just now';
  if (minutes < 60) return `${minutes}m ago`;
  if (hours < 24) return `${hours}h ago`;
  if (days < 7) return `${days}d ago`;

  return date.toLocaleDateString();
};

// Get priority badge color
const getPriorityColor = (priority) => {
  switch (priority) {
    case 'high': return 'bg-red-100 text-red-700';
    case 'medium': return 'bg-amber-100 text-amber-700';
    default: return 'bg-stone-100 text-stone-700';
  }
};

// Fetch on open
const handleOpen = () => {
  if (props.isOpen) {
    fetchNotifications();
  }
};

import { watch } from 'vue';
watch(() => props.isOpen, (newVal) => {
  if (newVal) fetchNotifications();
});
</script>

<template>
  <Transition
    enter-active-class="transition ease-out duration-200"
    enter-from-class="opacity-0 translate-y-1"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition ease-in duration-150"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-1"
  >
    <div
      v-if="isOpen"
      class="absolute right-0 top-full mt-2 w-96 bg-white rounded-xl shadow-xl border border-stone-200 overflow-hidden z-50"
    >
      <!-- Header -->
      <div class="flex items-center justify-between px-4 py-3 border-b border-stone-100">
        <h3 class="font-semibold text-stone-800">Notifications</h3>
        <div class="flex items-center gap-2">
          <button
            v-if="unreadCount > 0"
            @click="markAllAsRead"
            class="text-xs text-amber-600 hover:text-amber-700 font-medium"
          >
            Mark all read
          </button>
        </div>
      </div>

      <!-- Notification List -->
      <div class="max-h-96 overflow-y-auto">
        <!-- Loading State -->
        <div v-if="isLoading" class="flex items-center justify-center py-8">
          <svg class="w-6 h-6 text-stone-400 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
        </div>

        <!-- Empty State -->
        <div v-else-if="notifications.length === 0" class="py-8 text-center">
          <svg class="w-12 h-12 text-stone-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
          </svg>
          <p class="text-stone-500 text-sm">No new notifications</p>
        </div>

        <!-- Notification Items -->
        <div v-else>
          <button
            v-for="notification in notifications"
            :key="notification.id"
            @click="handleNotificationClick(notification)"
            class="w-full flex items-start gap-3 px-4 py-3 hover:bg-stone-50 transition-colors text-left border-b border-stone-50 last:border-0"
          >
            <!-- Icon -->
            <div
              :class="['w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0', notification.icon_class]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="notification.icon_path" />
              </svg>
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 mb-1">
                <p class="font-medium text-stone-800 text-sm truncate">{{ notification.title }}</p>
                <span
                  v-if="notification.priority === 'high'"
                  :class="['text-xs px-1.5 py-0.5 rounded', getPriorityColor(notification.priority)]"
                >
                  Urgent
                </span>
              </div>
              <p class="text-stone-600 text-sm line-clamp-2">{{ notification.message }}</p>
              <p class="text-stone-400 text-xs mt-1">{{ formatTime(notification.created_at) }}</p>
            </div>
          </button>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-4 py-3 border-t border-stone-100 bg-stone-50">
        <router-link
          to="/notifications"
          class="block w-full text-center text-sm text-amber-600 hover:text-amber-700 font-medium"
          @click="emit('close')"
        >
          View all notifications
        </router-link>
      </div>
    </div>
  </Transition>
</template>
