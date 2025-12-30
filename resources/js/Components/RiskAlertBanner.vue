<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';

const loading = ref(true);
const summary = ref(null);

const fetchRiskSummary = async () => {
  loading.value = true;
  try {
    const response = await axios.get('/dashboard/risk-summary');
    if (response.data.status === 'success') {
      summary.value = response.data.summary;
    }
  } catch (error) {
    console.error('Failed to fetch risk summary:', error);
  } finally {
    loading.value = false;
  }
};

const hasAlerts = computed(() => {
  return summary.value && (summary.value.total_at_risk > 0 || summary.value.total_urgent > 0);
});

const alertLevel = computed(() => {
  if (!summary.value) return 'none';
  if (summary.value.total_urgent > 0) return 'critical';
  if (summary.value.total_at_risk > 3) return 'high';
  if (summary.value.total_at_risk > 0) return 'medium';
  return 'low';
});

const alertColors = {
  critical: {
    bg: 'bg-red-50 border-red-200',
    icon: 'text-red-600',
    badge: 'bg-red-600',
    text: 'text-red-800',
  },
  high: {
    bg: 'bg-orange-50 border-orange-200',
    icon: 'text-orange-600',
    badge: 'bg-orange-500',
    text: 'text-orange-800',
  },
  medium: {
    bg: 'bg-amber-50 border-amber-200',
    icon: 'text-amber-600',
    badge: 'bg-amber-500',
    text: 'text-amber-800',
  },
  low: {
    bg: 'bg-green-50 border-green-200',
    icon: 'text-green-600',
    badge: 'bg-green-500',
    text: 'text-green-800',
  },
  none: {
    bg: 'bg-stone-50 border-stone-200',
    icon: 'text-stone-400',
    badge: 'bg-stone-400',
    text: 'text-stone-600',
  },
};

onMounted(() => {
  fetchRiskSummary();
});
</script>

<template>
  <div
    v-if="hasAlerts"
    :class="['rounded-xl border p-4 transition-all', alertColors[alertLevel].bg]"
  >
    <div class="flex items-start gap-4">
      <!-- Alert Icon -->
      <div :class="['w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0', alertColors[alertLevel].badge]">
        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
      </div>

      <!-- Content -->
      <div class="flex-1 min-w-0">
        <h3 :class="['text-lg font-semibold mb-1', alertColors[alertLevel].text]">
          {{ alertLevel === 'critical' ? 'Urgent: Students at Critical Risk' : 'Students Need Attention' }}
        </h3>
        <p :class="['text-sm mb-4', alertColors[alertLevel].text.replace('800', '600')]">
          <template v-if="summary.total_urgent > 0">
            <strong>{{ summary.total_urgent }}</strong> student(s) are at critical risk of failing and need immediate intervention.
          </template>
          <template v-else>
            <strong>{{ summary.total_at_risk }}</strong> student(s) across your courses may need additional support.
          </template>
        </p>

        <!-- Course breakdown -->
        <div class="space-y-2">
          <div
            v-for="course in summary.courses"
            :key="course.course.id"
            v-show="course.at_risk_count > 0"
            class="flex items-center justify-between bg-white/50 rounded-lg px-3 py-2"
          >
            <div class="flex items-center gap-2">
              <span class="text-sm font-medium text-stone-700">{{ course.course.title }}</span>
              <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', alertColors[course.at_risk_count >= 5 ? 'critical' : course.at_risk_count >= 3 ? 'high' : 'medium'].badge, 'text-white']">
                {{ course.at_risk_count }} at risk
              </span>
            </div>
            <Link
              :href="`/gradebook/${course.course.id}`"
              class="text-sm font-medium text-stone-600 hover:text-stone-800 flex items-center gap-1"
            >
              View
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </Link>
          </div>
        </div>
      </div>

      <!-- Quick Action -->
      <Link
        :href="summary.courses[0] ? `/gradebook/${summary.courses[0].course.id}` : '#'"
        :class="['px-4 py-2 rounded-lg font-medium text-sm transition-colors', alertColors[alertLevel].badge, 'text-white hover:opacity-90']"
      >
        View Gradebook
      </Link>
    </div>
  </div>

  <!-- No Alerts State -->
  <div
    v-else-if="!loading && summary"
    :class="['rounded-xl border p-4 transition-all', alertColors['low'].bg]"
  >
    <div class="flex items-center gap-4">
      <div :class="['w-10 h-10 rounded-full flex items-center justify-center', alertColors['low'].badge]">
        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      </div>
      <div>
        <h3 class="text-lg font-semibold text-green-800">All Students On Track</h3>
        <p class="text-sm text-green-600">No students are currently flagged as at-risk across your courses.</p>
      </div>
    </div>
  </div>

  <!-- Loading State -->
  <div v-else-if="loading" class="rounded-xl border border-stone-200 p-4">
    <div class="animate-pulse flex items-center gap-4">
      <div class="w-10 h-10 rounded-full bg-stone-200"></div>
      <div class="flex-1">
        <div class="h-4 bg-stone-200 rounded w-1/3 mb-2"></div>
        <div class="h-3 bg-stone-200 rounded w-1/2"></div>
      </div>
    </div>
  </div>
</template>
