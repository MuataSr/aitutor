<script setup lang="ts">
import { ref, onMounted } from 'vue'

interface Match {
  user: {
    id: number
    name: string
  }
  compatibility_score: number
  reasons: string[]
  match_data: Record<string, unknown>
}

interface Props {
  courseId: string | number
}

const props = defineProps<Props>()

const emit = defineEmits<{
  createCohort: [matches: Match[]]
}>()

const suggestions = ref<Match[]>([])
const loading = ref(true)
const selectedMatches = ref<Set<number>>(new Set())

const fetchSuggestions = async () => {
  loading.value = true
  try {
    const response = await fetch(`/course/${props.courseId}/cohorts/suggestions`)
    const data = await response.json()
    if (data.status === 'success') {
      suggestions.value = data.suggestions
    }
  } catch (error) {
    console.error('Failed to fetch suggestions:', error)
  } finally {
    loading.value = false
  }
}

const toggleMatch = (userId: number) => {
  if (selectedMatches.value.has(userId)) {
    selectedMatches.value.delete(userId)
  } else {
    selectedMatches.value.add(userId)
  }
}

const getScoreColor = (score: number) => {
  if (score >= 80) return 'text-emerald-600 bg-emerald-50'
  if (score >= 60) return 'text-blue-600 bg-blue-50'
  if (score >= 40) return 'text-amber-600 bg-amber-50'
  return 'text-gray-600 bg-gray-50'
}

const getConfidenceLabel = (score: number) => {
  if (score >= 80) return 'High Match'
  if (score >= 60) return 'Good Match'
  if (score >= 40) return 'Fair Match'
  return 'Low Match'
}

const createCohortWithSelected = () => {
  const selected = suggestions.value.filter(m => selectedMatches.value.has(m.user.id))
  emit('createCohort', selected)
}

onMounted(fetchSuggestions)
</script>

<template>
  <div class="bg-white rounded-xl border border-gray-200 p-5">
    <div class="flex items-center gap-2 mb-4">
      <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
      </svg>
      <h3 class="font-semibold text-gray-900">AI Study Partner Suggestions</h3>
      <span class="text-xs text-gray-500 ml-auto">Based on your learning patterns</span>
    </div>

    <div v-if="loading" class="space-y-3">
      <div v-for="i in 3" :key="i" class="animate-pulse flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
        <div class="w-10 h-10 bg-gray-200 rounded-full"></div>
        <div class="flex-1">
          <div class="h-4 bg-gray-200 rounded w-1/3 mb-1"></div>
          <div class="h-3 bg-gray-200 rounded w-1/2"></div>
        </div>
      </div>
    </div>

    <div v-else-if="suggestions.length === 0" class="text-center py-8">
      <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
      </svg>
      <p class="text-gray-500">No matching study partners yet</p>
      <p class="text-sm text-gray-400 mt-1">Keep learning! Suggestions appear as patterns emerge.</p>
    </div>

    <div v-else class="space-y-3">
      <div
        v-for="match in suggestions"
        :key="match.user.id"
        @click="toggleMatch(match.user.id)"
        :class="[
          'p-3 rounded-lg border cursor-pointer transition-all duration-200',
          selectedMatches.has(match.user.id)
            ? 'border-indigo-300 bg-indigo-50'
            : 'border-gray-200 hover:border-gray-300 bg-gray-50'
        ]"
      >
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 font-medium">
            {{ match.user.name.charAt(0).toUpperCase() }}
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-medium text-gray-900 truncate">{{ match.user.name }}</span>
              <span :class="['px-2 py-0.5 text-xs font-medium rounded-full', getScoreColor(match.compatibility_score)]">
                {{ getConfidenceLabel(match.compatibility_score) }}
              </span>
            </div>
            <div class="flex flex-wrap gap-1 mt-1">
              <span
                v-for="reason in match.reasons.slice(0, 2)"
                :key="reason"
                class="text-xs text-gray-500"
              >
                {{ reason }}
              </span>
            </div>
          </div>

          <div :class="[
            'w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors',
            selectedMatches.has(match.user.id)
              ? 'border-indigo-500 bg-indigo-500'
              : 'border-gray-300'
          ]">
            <svg v-if="selectedMatches.has(match.user.id)" class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
            </svg>
          </div>
        </div>
      </div>

      <button
        v-if="selectedMatches.size >= 2"
        @click="createCohortWithSelected"
        class="w-full mt-3 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors flex items-center justify-center gap-2"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        Start Study Group with {{ selectedMatches.size }} Students
      </button>
    </div>
  </div>
</template>
