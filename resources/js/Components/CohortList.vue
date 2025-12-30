<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useForm } from '@inertiajs/vue3'
import CohortCard from './CohortCard.vue'

interface Cohort {
  id: string
  name: string
  description: string | null
  type: string
  is_ai_suggested: boolean
  member_count: number
  max_members: number
  members: { id: number; name: string; role: string }[]
  owner: { id: number; name: string } | null
  created_at: string
}

interface Props {
  courseId: string | number
  canCreate?: boolean
  canGenerateAi?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  canCreate: true,
  canGenerateAi: false
})

const cohorts = ref<Cohort[]>([])
const loading = ref(true)
const showCreateModal = ref(false)
const activeTab = ref<'all' | 'my'>('all')

const createForm = useForm({
  name: '',
  description: '',
  type: 'study',
  max_members: 6
})

const fetchCohorts = async () => {
  loading.value = true
  try {
    const response = await fetch(`/course/${props.courseId}/cohorts`)
    const data = await response.json()
    if (data.status === 'success') {
      cohorts.value = data.cohorts
    }
  } catch (error) {
    console.error('Failed to fetch cohorts:', error)
  } finally {
    loading.value = false
  }
}

const createCohort = () => {
  createForm.post(`/cohorts`, {
    data: {
      course_id: props.courseId,
      ...createForm.data()
    },
    onSuccess: () => {
      showCreateModal.value = false
      createForm.reset()
      fetchCohorts()
    }
  })
}

const joinCohort = async (cohort: Cohort) => {
  try {
    const response = await fetch(`/cohorts/${cohort.id}/join`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' }
    })
    const data = await response.json()
    if (data.status === 'success') {
      fetchCohorts()
    }
  } catch (error) {
    console.error('Failed to join cohort:', error)
  }
}

const leaveCohort = async (cohort: Cohort) => {
  try {
    const response = await fetch(`/cohorts/${cohort.id}/leave`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' }
    })
    const data = await response.json()
    if (data.status === 'success') {
      fetchCohorts()
    }
  } catch (error) {
    console.error('Failed to leave cohort:', error)
  }
}

const generateAiCohorts = async () => {
  if (!confirm('Generate AI-suggested study cohorts? This may create new groups.')) return

  try {
    const response = await fetch(`/course/${props.courseId}/cohorts/generate`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      }
    })
    const data = await response.json()
    if (data.status === 'success') {
      fetchCohorts()
      alert(data.message)
    }
  } catch (error) {
    console.error('Failed to generate cohorts:', error)
  }
}

onMounted(fetchCohorts)
</script>

<template>
  <div class="space-y-4">
    <!-- Header with actions -->
    <div class="flex items-center justify-between">
      <div class="flex gap-1 bg-gray-100 p-1 rounded-lg">
        <button
          @click="activeTab = 'all'"
          :class="[
            'px-4 py-1.5 text-sm font-medium rounded-md transition-colors',
            activeTab === 'all' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'
          ]"
        >
          All Cohorts
        </button>
        <button
          @click="activeTab = 'my'"
          :class="[
            'px-4 py-1.5 text-sm font-medium rounded-md transition-colors',
            activeTab === 'my' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'
          ]"
        >
          My Cohorts
        </button>
      </div>

      <div class="flex gap-2">
        <button
          v-if="canGenerateAi"
          @click="generateAiCohorts"
          class="px-3 py-1.5 text-sm font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors flex items-center gap-1.5"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
          </svg>
          Generate AI Groups
        </button>
        <button
          v-if="canCreate"
          @click="showCreateModal = true"
          class="px-3 py-1.5 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors flex items-center gap-1.5"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Create Cohort
        </button>
      </div>
    </div>

    <!-- Cohorts grid -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="i in 3" :key="i" class="bg-white rounded-xl border border-gray-200 p-5 animate-pulse">
        <div class="h-5 bg-gray-200 rounded w-3/4 mb-3"></div>
        <div class="h-4 bg-gray-200 rounded w-full mb-4"></div>
        <div class="h-2 bg-gray-200 rounded w-full mb-2"></div>
        <div class="flex -space-x-2">
          <div v-for="j in 4" :key="j" class="w-8 h-8 bg-gray-200 rounded-full"></div>
        </div>
      </div>
    </div>

    <div v-else-if="cohorts.length === 0" class="text-center py-12">
      <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
      </svg>
      <p class="text-gray-500">No study cohorts yet</p>
      <p class="text-sm text-gray-400 mt-1">Create one or let AI suggest matches</p>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <CohortCard
        v-for="cohort in cohorts"
        :key="cohort.id"
        :cohort="cohort"
        @join="joinCohort"
        @leave="leaveCohort"
        @view="(c) => $emit('viewCohort', c)"
      />
    </div>

    <!-- Create Modal -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Create Study Cohort</h2>

        <form @submit.prevent="createCohort" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
            <input
              v-model="createForm.name"
              type="text"
              required
              maxlength="100"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              placeholder="e.g., Chapter 4 Study Group"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea
              v-model="createForm.description"
              rows="2"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              placeholder="What will you study together?"
            ></textarea>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
              <select
                v-model="createForm.type"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="study">Study Group</option>
                <option value="project">Project Team</option>
                <option value="support">Support Circle</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Max Members</label>
              <select
                v-model="createForm.max_members"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option :value="2">2</option>
                <option :value="4">4</option>
                <option :value="6">6</option>
                <option :value="8">8</option>
              </select>
            </div>
          </div>

          <div class="flex gap-3 pt-2">
            <button
              type="button"
              @click="showCreateModal = false"
              class="flex-1 px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="createForm.processing"
              class="flex-1 px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors disabled:opacity-50"
            >
              {{ createForm.processing ? 'Creating...' : 'Create' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
