<script setup lang="ts">
import { computed } from 'vue'

interface Member {
  id: number
  name: string
  role: string
}

interface Cohort {
  id: string
  name: string
  description: string | null
  type: string
  is_ai_suggested: boolean
  member_count: number
  max_members: number
  members: Member[]
  owner: { id: number; name: string } | null
  created_at: string
}

const props = defineProps<{
  cohort: Cohort
  isMember?: boolean
  isOwner?: boolean
}>()

const emit = defineEmits<{
  join: [cohort: Cohort]
  leave: [cohort: Cohort]
  view: [cohort: Cohort]
}>()

const typeLabels: Record<string, string> = {
  study: 'Study Group',
  project: 'Project Team',
  support: 'Support Circle'
}

const typeColor = computed(() => {
  const colors: Record<string, string> = {
    study: 'bg-emerald-100 text-emerald-800',
    project: 'bg-blue-100 text-blue-800',
    support: 'bg-purple-100 text-purple-800'
  }
  return colors[props.cohort.type] || 'bg-gray-100 text-gray-800'
})

const progressPercent = computed(() => {
  return Math.round((props.cohort.member_count / props.cohort.max_members) * 100)
})

const isFull = computed(() => props.cohort.member_count >= props.cohort.max_members)
</script>

<template>
  <div class="bg-white rounded-xl border border-gray-200 p-5 hover:shadow-md transition-all duration-200">
    <div class="flex items-start justify-between mb-3">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <h3 class="font-semibold text-gray-900">{{ cohort.name }}</h3>
          <span
            v-if="cohort.is_ai_suggested"
            class="px-2 py-0.5 text-xs font-medium bg-indigo-100 text-indigo-700 rounded-full"
          >
            AI Suggested
          </span>
          <span :class="['px-2 py-0.5 text-xs font-medium rounded-full', typeColor]">
            {{ typeLabels[cohort.type] || cohort.type }}
          </span>
        </div>
        <p v-if="cohort.description" class="text-sm text-gray-600 line-clamp-2">
          {{ cohort.description }}
        </p>
      </div>
    </div>

    <!-- Members -->
    <div class="mb-4">
      <div class="flex items-center gap-2 mb-2">
        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        <span class="text-sm text-gray-600">
          {{ cohort.member_count }}/{{ cohort.max_members }} members
        </span>
      </div>

      <!-- Progress bar -->
      <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
        <div
          class="h-full bg-emerald-500 transition-all duration-300"
          :style="{ width: `${progressPercent}%` }"
          :class="{ 'bg-red-400': isFull }"
        ></div>
      </div>

      <!-- Member avatars -->
      <div class="flex -space-x-2 mt-2">
        <div
          v-for="member in cohort.members.slice(0, 5)"
          :key="member.id"
          class="w-8 h-8 rounded-full bg-gray-200 border-2 border-white flex items-center justify-center text-xs font-medium text-gray-600"
          :title="member.name"
        >
          {{ member.name.charAt(0).toUpperCase() }}
        </div>
        <div
          v-if="cohort.members.length > 5"
          class="w-8 h-8 rounded-full bg-gray-100 border-2 border-white flex items-center justify-center text-xs font-medium text-gray-500"
        >
          +{{ cohort.members.length - 5 }}
        </div>
      </div>
    </div>

    <!-- Actions -->
    <div class="flex gap-2">
      <button
        @click="emit('view', cohort)"
        class="flex-1 px-3 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors"
      >
        View
      </button>
      <button
        v-if="!isMember && !isFull"
        @click="emit('join', cohort)"
        class="flex-1 px-3 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors"
      >
        Join
      </button>
      <button
        v-else-if="isMember && !isOwner"
        @click="emit('leave', cohort)"
        class="flex-1 px-3 py-2 text-sm font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors"
      >
        Leave
      </button>
      <span
        v-else-if="isFull"
        class="flex-1 px-3 py-2 text-sm font-medium text-gray-500 bg-gray-100 rounded-lg text-center"
      >
        Full
      </span>
    </div>
  </div>
</template>
