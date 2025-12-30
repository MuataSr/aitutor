<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    events: {
        type: Array,
        default: () => [],
    },
    currentMonth: {
        type: Number,
        required: true,
    },
    currentYear: {
        type: Number,
        required: true,
    },
});

const showEventModal = ref(false);
const selectedEvent = ref(null);
const selectedDate = ref(null);

const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

const daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const eventTypes = [
    { value: 'event', label: 'Event', color: 'bg-primary' },
    { value: 'assignment', label: 'Assignment', color: 'bg-amber-500' },
    { value: 'exam', label: 'Exam', color: 'bg-rose-500' },
    { value: 'reminder', label: 'Reminder', color: 'bg-cyan-500' },
];

const getMonthName = (month) => months[month - 1];

// Calendar calculations
const firstDayOfMonth = computed(() => {
    return new Date(props.currentYear, props.currentMonth - 1, 1).getDay();
});

const daysInMonth = computed(() => {
    return new Date(props.currentYear, props.currentMonth, 0).getDate();
});

const calendarDays = computed(() => {
    const days = [];
    // Add empty slots for days before the first of the month
    for (let i = 0; i < firstDayOfMonth.value; i++) {
        days.push({ day: null, date: null });
    }
    // Add days of the month
    for (let day = 1; day <= daysInMonth.value; day++) {
        const date = new Date(props.currentYear, props.currentMonth - 1, day);
        const dateStr = date.toISOString().split('T')[0];
        days.push({
            day,
            date: dateStr,
            events: props.events.filter(e => e.start.startsWith(dateStr)),
            isToday: dateStr === new Date().toISOString().split('T')[0],
        });
    }
    return days;
});

const prevMonth = () => {
    const month = props.currentMonth === 1 ? 12 : props.currentMonth - 1;
    const year = props.currentMonth === 1 ? props.currentYear - 1 : props.currentYear;
    window.location.href = `/calendar?month=${month}&year=${year}`;
};

const nextMonth = () => {
    const month = props.currentMonth === 12 ? 1 : props.currentMonth + 1;
    const year = props.currentMonth === 12 ? props.currentYear + 1 : props.currentYear;
    window.location.href = `/calendar?month=${month}&year=${year}`;
};

const openNewEvent = (date) => {
    selectedDate.value = date;
    selectedEvent.value = null;
    showEventModal.value = true;
};

const openEventDetails = (event) => {
    selectedEvent.value = event;
    showEventModal.value = true;
};

const getTypeColor = (type) => {
    return eventTypes.find(t => t.value === type)?.color || 'bg-slate-400';
};

const form = useForm({
    title: '',
    description: '',
    start_at: '',
    end_at: '',
    event_type: 'event',
    is_all_day: false,
});

const submitEvent = () => {
    form.post('/calendar/events', {
        onSuccess: () => {
            showEventModal.value = false;
            form.reset();
        },
    });
};

const deleteEvent = () => {
    if (selectedEvent.value && confirm('Are you sure you want to delete this event?')) {
        form.delete(`/calendar/events/${selectedEvent.value.id}`, {
            onSuccess: () => {
                showEventModal.value = false;
            },
        });
    }
};
</script>

<template>
    <AppLayout>
        <Head title="Calendar" />

        <div class="p-6">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-4">
                    <button @click="prevMonth" class="p-2 hover:bg-slate-100 rounded-lg transition-colors">
                        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <h1 class="text-2xl font-semibold text-slate-800">
                        {{ getMonthName(currentMonth) }} {{ currentYear }}
                    </h1>
                    <button @click="nextMonth" class="p-2 hover:bg-slate-100 rounded-lg transition-colors">
                        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
                <button
                    @click="openNewEvent(new Date().toISOString().split('T')[0])"
                    class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors flex items-center gap-2"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Event
                </button>
            </div>

            <!-- Calendar Grid -->
            <div class="bg-surface rounded-xl border border-slate-200 overflow-hidden">
                <!-- Days of Week Header -->
                <div class="grid grid-cols-7 border-b border-slate-200">
                    <div
                        v-for="day in daysOfWeek"
                        :key="day"
                        class="py-3 text-center text-sm font-medium text-slate-500"
                    >
                        {{ day }}
                    </div>
                </div>

                <!-- Calendar Days -->
                <div class="grid grid-cols-7">
                    <div
                        v-for="(dayData, index) in calendarDays"
                        :key="index"
                        :class="[
                            'min-h-[120px] border-b border-r border-slate-100 p-2 cursor-pointer transition-colors',
                            dayData.day ? 'hover:bg-slate-50' : '',
                            dayData.isToday ? 'bg-primary/5' : '',
                            index % 7 === 6 ? 'border-r-0' : ''
                        ]"
                        @click="dayData.day && openNewEvent(dayData.date)"
                    >
                        <template v-if="dayData.day">
                            <div class="flex items-center justify-between mb-1">
                                <span
                                    :class="[
                                        'text-sm font-medium w-7 h-7 flex items-center justify-center rounded-full',
                                        dayData.isToday
                                            ? 'bg-primary text-white'
                                            : 'text-slate-700'
                                    ]"
                                >
                                    {{ dayData.day }}
                                </span>
                            </div>
                            <div class="space-y-1">
                                <div
                                    v-for="event in dayData.events.slice(0, 3)"
                                    :key="event.id"
                                    @click.stop="openEventDetails(event)"
                                    :class="[
                                        'text-xs px-2 py-1 rounded truncate cursor-pointer transition-colors',
                                        getTypeColor(event.type),
                                        'text-white'
                                    ]"
                                >
                                    {{ event.title }}
                                </div>
                                <div
                                    v-if="dayData.events.length > 3"
                                    class="text-xs text-slate-500 pl-2"
                                >
                                    +{{ dayData.events.length - 3 }} more
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Legend -->
            <div class="mt-6 flex items-center gap-6">
                <div v-for="type in eventTypes" :key="type.value" class="flex items-center gap-2">
                    <div :class="['w-3 h-3 rounded-full', type.color]"></div>
                    <span class="text-sm text-slate-600">{{ type.label }}</span>
                </div>
            </div>
        </div>

        <!-- Event Modal -->
        <div v-if="showEventModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50" @click.self="showEventModal = false">
            <div class="bg-surface rounded-xl p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">
                    {{ selectedEvent ? 'Event Details' : 'New Event' }}
                </h3>

                <template v-if="selectedEvent">
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-slate-500">Title</p>
                            <p class="font-medium text-slate-800">{{ selectedEvent.title }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500">Date & Time</p>
                            <p class="font-medium text-slate-800">
                                {{ new Date(selectedEvent.start).toLocaleString() }}
                            </p>
                        </div>
                        <div v-if="selectedEvent.description">
                            <p class="text-sm text-slate-500">Description</p>
                            <p class="text-slate-700">{{ selectedEvent.description }}</p>
                        </div>
                        <div class="flex gap-3 pt-4">
                            <button
                                @click="showEventModal = false"
                                class="flex-1 px-4 py-2 border border-slate-200 rounded-lg hover:bg-slate-50"
                            >
                                Close
                            </button>
                            <button
                                @click="deleteEvent"
                                class="flex-1 px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <form @submit.prevent="submitEvent" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Title</label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Date</label>
                            <input
                                v-model="form.start_at"
                                type="date"
                                :value="selectedDate"
                                required
                                class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Type</label>
                            <select
                                v-model="form.event_type"
                                class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                            >
                                <option v-for="type in eventTypes" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Description (optional)</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                            ></textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            <input
                                v-model="form.is_all_day"
                                type="checkbox"
                                id="allDay"
                                class="w-4 h-4 text-primary rounded focus:ring-primary"
                            >
                            <label for="allDay" class="text-sm text-slate-700">All day event</label>
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button
                                type="button"
                                @click="showEventModal = false"
                                class="flex-1 px-4 py-2 border border-slate-200 rounded-lg hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 disabled:opacity-50"
                            >
                                {{ form.processing ? 'Saving...' : 'Create Event' }}
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </AppLayout>
</template>
