<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
  courseId: {
    type: [Number, String],
    required: true,
  },
  courseTitle: {
    type: String,
    default: '',
  },
});

const loading = ref(true);
const analyzing = ref(false);
const gradebook = ref([]);
const atRiskCount = ref(0);
const atRiskStudents = ref([]);
const summary = ref({});
const sortBy = ref('name');
const sortOrder = ref('asc');
const filter = ref('all'); // all, at-risk, passing
const selectedStudent = ref(null);

const fetchGradebook = async () => {
  loading.value = true;
  try {
    const response = await axios.get(`/gradebook/${props.courseId}`);
    if (response.data.status === 'success') {
      gradebook.value = response.data.gradebook;
      atRiskCount.value = response.data.at_risk_count;
      atRiskStudents.value = response.data.at_risk_students;
      summary.value = response.data.summary;
    }
  } catch (error) {
    console.error('Failed to fetch gradebook:', error);
  } finally {
    loading.value = false;
  }
};

const runAnalysis = async () => {
  analyzing.value = true;
  try {
    const response = await axios.post(`/gradebook/${props.courseId}/analyze`);
    if (response.data.status === 'success') {
      await fetchGradebook();
    }
  } catch (error) {
    console.error('Failed to run analysis:', error);
  } finally {
    analyzing.value = false;
  }
};

const sortStudents = (field) => {
  if (sortBy.value === field) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = field;
    sortOrder.value = 'asc';
  }
};

const filteredStudents = computed(() => {
  let students = gradebook.value;

  if (filter.value === 'at-risk') {
    students = students.filter(s => s.risk_score >= 50);
  } else if (filter.value === 'passing') {
    students = students.filter(s => (s.grade ?? 0) >= 70);
  }

  return students.sort((a, b) => {
    let aVal = a[sortBy.value];
    let bVal = b[sortBy.value];

    if (sortBy.value === 'user') {
      aVal = a.user.name;
      bVal = b.user.name;
    }

    if (typeof aVal === 'string') {
      aVal = aVal.toLowerCase();
      bVal = bVal.toLowerCase();
    }

    if (sortOrder.value === 'asc') {
      return aVal > bVal ? 1 : -1;
    }
    return aVal < bVal ? 1 : -1;
  });
});

const getGradeColor = (grade) => {
  if (grade === null) return 'text-stone-400';
  if (grade >= 90) return 'text-green-600';
  if (grade >= 80) return 'text-lime-600';
  if (grade >= 70) return 'text-amber-600';
  if (grade >= 60) return 'text-orange-500';
  return 'text-red-600';
};

const getRiskColor = (score) => {
  if (score >= 80) return 'bg-red-100 text-red-800';
  if (score >= 60) return 'bg-orange-100 text-orange-800';
  if (score >= 40) return 'bg-amber-100 text-amber-800';
  if (score >= 20) return 'bg-yellow-100 text-yellow-800';
  return 'bg-green-100 text-green-800';
};

const getTrendIcon = (trend) => {
  if (trend === 'improving') return '↑';
  if (trend === 'declining') return '↓';
  return '→';
};

const getTrendColor = (trend) => {
  if (trend === 'improving') return 'text-green-600';
  if (trend === 'declining') return 'text-red-600';
  return 'text-stone-400';
};

const formatDate = (dateStr) => {
  if (!dateStr) return '--';
  return new Date(dateStr).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
  });
};

onMounted(() => {
  fetchGradebook();
});
</script>

<template>
  <div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <!-- Header -->
    <div class="bg-stone-50 px-6 py-4 border-b border-stone-200">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-lg font-semibold text-stone-800">Gradebook</h2>
          <p class="text-sm text-stone-500" v-if="courseTitle">{{ courseTitle }}</p>
        </div>
        <div class="flex items-center gap-3">
          <button
            @click="runAnalysis"
            :disabled="analyzing"
            class="px-4 py-2 bg-violet-600 text-white rounded-lg text-sm font-medium hover:bg-violet-700 transition-colors disabled:opacity-50 flex items-center gap-2"
          >
            <svg v-if="analyzing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span v-if="analyzing">Analyzing...</span>
            <span v-else>Run AI Analysis</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-5 gap-4 px-6 py-4 bg-stone-100 border-b border-stone-200">
      <div class="text-center">
        <div class="text-2xl font-bold text-stone-800">{{ summary.total_students || 0 }}</div>
        <div class="text-xs text-stone-500 uppercase tracking-wider">Students</div>
      </div>
      <div class="text-center">
        <div class="text-2xl font-bold text-stone-800">{{ summary.average_grade?.toFixed(1) || '--' }}</div>
        <div class="text-xs text-stone-500 uppercase tracking-wider">Avg Grade</div>
      </div>
      <div class="text-center">
        <div class="text-2xl font-bold text-stone-800">{{ summary.average_completion?.toFixed(0) || 0 }}%</div>
        <div class="text-xs text-stone-500 uppercase tracking-wider">Avg Completion</div>
      </div>
      <div class="text-center">
        <div class="text-2xl font-bold text-red-600">{{ summary.at_risk_count || 0 }}</div>
        <div class="text-xs text-stone-500 uppercase tracking-wider">At Risk</div>
      </div>
      <div class="text-center">
        <div class="text-2xl font-bold text-green-600">{{ summary.passing_students || 0 }}</div>
        <div class="text-xs text-stone-500 uppercase tracking-wider">Passing</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="px-6 py-3 border-b border-stone-200 flex items-center gap-4">
      <div class="flex items-center gap-2">
        <button
          @click="filter = 'all'"
          :class="filter === 'all' ? 'bg-stone-800 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
          class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
        >
          All ({{ gradebook.length }})
        </button>
        <button
          @click="filter = 'at-risk'"
          :class="filter === 'at-risk' ? 'bg-red-600 text-white' : 'bg-red-50 text-red-600 hover:bg-red-100'"
          class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
        >
          At Risk ({{ atRiskCount }})
        </button>
        <button
          @click="filter = 'passing'"
          :class="filter === 'passing' ? 'bg-green-600 text-white' : 'bg-green-50 text-green-600 hover:bg-green-100'"
          class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
        >
          Passing
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="p-12 text-center">
      <svg class="w-8 h-8 animate-spin mx-auto mb-4 text-stone-400" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
      </svg>
      <p class="text-stone-500">Loading gradebook...</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="filteredStudents.length === 0" class="p-12 text-center">
      <svg class="w-12 h-12 mx-auto mb-4 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
      </svg>
      <p class="text-stone-500">No students found</p>
    </div>

    <!-- Table -->
    <div v-else class="overflow-x-auto">
      <table class="w-full">
        <thead class="bg-stone-50">
          <tr>
            <th
              @click="sortStudents('user')"
              class="px-6 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wider cursor-pointer hover:bg-stone-100"
            >
              Student
              <span v-if="sortBy === 'user'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th
              @click="sortStudents('grade')"
              class="px-6 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wider cursor-pointer hover:bg-stone-100"
            >
              Grade
              <span v-if="sortBy === 'grade'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th
              @click="sortStudents('completion_percentage')"
              class="px-6 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wider cursor-pointer hover:bg-stone-100"
            >
              Completion
              <span v-if="sortBy === 'completion_percentage'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th
              @click="sortStudents('trend')"
              class="px-6 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wider cursor-pointer hover:bg-stone-100"
            >
              Trend
              <span v-if="sortBy === 'trend'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th
              @click="sortStudents('risk_score')"
              class="px-6 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wider cursor-pointer hover:bg-stone-100"
            >
              Risk
              <span v-if="sortBy === 'risk_score'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th class="px-6 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wider">
              Last Activity
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
          <tr
            v-for="student in filteredStudents"
            :key="student.user.id"
            class="hover:bg-stone-50 transition-colors"
          >
            <td class="px-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-stone-200 flex items-center justify-center text-stone-600 font-medium">
                  {{ student.user.name.charAt(0).toUpperCase() }}
                </div>
                <div>
                  <div class="font-medium text-stone-800">{{ student.user.name }}</div>
                  <div class="text-sm text-stone-500">{{ student.user.email }}</div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 text-center">
              <span :class="['text-xl font-bold', getGradeColor(student.grade)]">
                {{ student.grade_display }}
              </span>
              <div v-if="student.grade !== null" class="text-xs text-stone-400">
                {{ student.grade.toFixed(1) }}%
              </div>
            </td>
            <td class="px-6 py-4 text-center">
              <div class="flex items-center justify-center gap-2">
                <div class="w-24 h-2 bg-stone-200 rounded-full overflow-hidden">
                  <div
                    class="h-full bg-violet-500 rounded-full transition-all"
                    :style="{ width: `${student.completion_percentage}%` }"
                  ></div>
                </div>
                <span class="text-sm font-medium text-stone-600">{{ student.completion_percentage }}%</span>
              </div>
            </td>
            <td class="px-6 py-4 text-center">
              <span :class="['text-lg font-bold', getTrendColor(student.trend)]">
                {{ getTrendIcon(student.trend) }}
              </span>
            </td>
            <td class="px-6 py-4 text-center">
              <span
                :class="['px-2 py-1 rounded-full text-xs font-semibold', getRiskColor(student.risk_score)]"
              >
                {{ student.risk_level === 'minimal' ? 'Low' : student.risk_level.charAt(0).toUpperCase() + student.risk_level.slice(1) }}
                <span v-if="student.risk_score > 0">({{ student.risk_score }})</span>
              </span>
            </td>
            <td class="px-6 py-4 text-center text-sm text-stone-500">
              {{ formatDate(student.last_activity) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
