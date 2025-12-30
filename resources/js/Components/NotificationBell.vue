<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
  initialCount: {
    type: Number,
    default: 0,
  },
});

const emit = defineEmits(['open-dropdown']);

const unreadCount = ref(props.initialCount);
const isLoading = ref(false);

// Fetch unread count
const fetchCount = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  try {
    const response = await axios.get('/notifications/count');
    if (response.data.status === 'success') {
      unreadCount.value = response.data.count;
    }
  } catch (error) {
    console.error('Failed to fetch notification count:', error);
  } finally {
    isLoading.value = false;
  }
};

// Poll for new notifications every 30 seconds
let pollInterval;

onMounted(() => {
  fetchCount();
  pollInterval = setInterval(fetchCount, 30000);
});

onUnmounted(() => {
  if (pollInterval) {
    clearInterval(pollInterval);
  }
});
</script>

<template>
  <button
    class="relative p-2 text-stone-600 hover:text-stone-800 hover:bg-stone-100 rounded-lg transition-colors"
    @click="emit('open-dropdown')"
    aria-label="Notifications"
  >
    <!-- Bell Icon -->
    <svg
      class="w-5 h-5"
      fill="none"
      stroke="currentColor"
      viewBox="0 0 24 24"
    >
      <path
        stroke-linecap="round"
        stroke-linejoin="round"
        stroke-width="2"
        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
      />
    </svg>

    <!-- Unread Badge -->
    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 scale-50"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-50"
    >
      <span
        v-if="unreadCount > 0"
        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center px-1"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </Transition>
  </button>
</template>
