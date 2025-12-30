<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  term: {
    type: String,
    required: true,
  },
  definition: {
    type: String,
    required: true,
  },
  contextualUsage: {
    type: String,
    default: null,
  },
  difficulty: {
    type: Number,
    default: 5,
  },
});

const isVisible = ref(false);

const difficultyLabel = computed(() => {
  if (props.difficulty >= 8) return 'Advanced';
  if (props.difficulty >= 6) return 'Intermediate';
  if (props.difficulty >= 4) return 'Moderate';
  return 'Basic';
});

const difficultyColor = computed(() => {
  if (props.difficulty >= 8) return 'text-red-600 bg-red-50';
  if (props.difficulty >= 6) return 'text-orange-600 bg-orange-50';
  if (props.difficulty >= 4) return 'text-amber-600 bg-amber-50';
  return 'text-green-600 bg-green-50';
});
</script>

<template>
  <span
    class="glossary-term relative inline-block cursor-help border-b-2 border-dashed border-amber-400 hover:border-amber-600 transition-colors"
    @mouseenter="isVisible = true"
    @mouseleave="isVisible = false"
    @click="isVisible = !isVisible"
  >
    {{ term }}

    <!-- Tooltip -->
    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-1"
    >
      <div
        v-if="isVisible"
        class="absolute z-50 left-1/2 -translate-x-1/2 bottom-full mb-2 w-72 bg-white rounded-xl shadow-xl border border-stone-200 p-4"
      >
        <!-- Arrow -->
        <div class="absolute left-1/2 -translate-x-1/2 -bottom-2 w-4 h-4 bg-white border-r border-b border-stone-200 transform rotate-45"></div>

        <!-- Header -->
        <div class="flex items-start justify-between gap-2 mb-2">
          <h4 class="font-semibold text-stone-800 text-lg leading-tight">{{ term }}</h4>
          <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', difficultyColor]">
            {{ difficultyLabel }}
          </span>
        </div>

        <!-- Definition -->
        <p class="text-sm text-stone-600 mb-3">{{ definition }}</p>

        <!-- Context (if available) -->
        <div v-if="contextualUsage" class="bg-violet-50 rounded-lg p-3 border border-violet-100">
          <div class="flex items-center gap-1.5 mb-1">
            <svg class="w-3.5 h-3.5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-xs font-medium text-violet-700">In Context</span>
          </div>
          <p class="text-xs text-violet-600 italic">"{{ contextualUsage }}"</p>
        </div>
      </div>
    </Transition>
  </span>
</template>

<style scoped>
.glossary-term {
  text-decoration: none;
}

.glossary-term:hover {
  background-color: rgba(251, 191, 36, 0.1);
}
</style>
