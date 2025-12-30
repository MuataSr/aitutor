<script setup>
import { ref } from 'vue';

const props = defineProps({
    isProcessing: {
        type: Boolean,
        default: false,
    },
    fileName: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['drop']);

const isDragOver = ref(false);
const fileInput = ref(null);

const handleDragOver = (e) => {
    e.preventDefault();
    isDragOver.value = true;
};

const handleDragLeave = (e) => {
    e.preventDefault();
    isDragOver.value = false;
};

const handleDrop = (e) => {
    e.preventDefault();
    isDragOver.value = false;

    const files = e.dataTransfer.files;
    if (files.length > 0) {
        emit('drop', files[0]);
    }
};

const handleFileSelect = (e) => {
    const files = e.target.files;
    if (files.length > 0) {
        emit('drop', files[0]);
    }
};

const triggerFileInput = () => {
    if (!props.isProcessing) {
        fileInput.value?.click();
    }
};
</script>

<template>
    <div
        class="file-drop-zone relative cursor-pointer"
        :class="[
            isDragOver ? 'border-sage-400 bg-sage-50' : '',
            isProcessing ? 'pointer-events-none' : ''
        ]"
        @dragover="handleDragOver"
        @dragleave="handleDragLeave"
        @drop="handleDrop"
        @click="triggerFileInput"
    >
        <input
            ref="fileInput"
            type="file"
            accept=".pdf,.docx,.pptx,.txt,.md,.html"
            class="hidden"
            @change="handleFileSelect"
        />

        <!-- Default State -->
        <div
            v-if="!isProcessing && !fileName"
            class="flex flex-col items-center gap-4 py-12"
        >
            <div
                class="w-16 h-16 rounded-full bg-stone-100 flex items-center justify-center transition-all duration-300"
                :class="isDragOver ? 'bg-sage-200 scale-110' : ''"
            >
                <svg
                    class="w-8 h-8 text-stone-400 transition-colors duration-300"
                    :class="isDragOver ? 'text-sage-600' : ''"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"
                    />
                </svg>
            </div>
            <div class="text-center">
                <p class="text-lg font-medium text-stone-700 mb-1">
                    Drop your Syllabus or course materials here
                </p>
                <p class="text-sm text-stone-500 mb-3">
                    PDF, DOCX, PPTX, TXT, MD, or HTML
                </p>
                <p class="text-sm text-stone-400">
                    The AI will generate a 4-week curriculum
                </p>
            </div>
            <!-- Supported formats badges -->
            <div class="flex flex-wrap justify-center gap-2 mt-2">
                <span class="px-2 py-1 text-xs font-medium bg-stone-200 text-stone-600 rounded-md">PDF</span>
                <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-600 rounded-md">DOCX</span>
                <span class="px-2 py-1 text-xs font-medium bg-orange-100 text-orange-600 rounded-md">PPTX</span>
                <span class="px-2 py-1 text-xs font-medium bg-stone-200 text-stone-600 rounded-md">TXT</span>
                <span class="px-2 py-1 text-xs font-medium bg-sky-100 text-sky-600 rounded-md">MD</span>
                <span class="px-2 py-1 text-xs font-medium bg-amber-100 text-amber-600 rounded-md">HTML</span>
            </div>
        </div>

        <!-- Processing State -->
        <div
            v-else-if="isProcessing"
            class="flex flex-col items-center gap-4 py-12"
        >
            <div class="relative">
                <div class="w-16 h-16 rounded-full border-3 border-amethyst-200 flex items-center justify-center">
                    <svg
                        class="w-8 h-8 text-amethyst-500 animate-spin"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        ></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                </div>
                <!-- Sparkle effect -->
                <div class="absolute -top-1 -right-1 w-5 h-5 bg-amber-400 rounded-full flex items-center justify-center animate-pulse">
                    <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                </div>
            </div>
            <div class="text-center">
                <p class="text-lg font-semibold text-amethyst-600 mb-1">
                    Analyzing Document...
                </p>
                <p class="text-sm text-stone-500">
                    {{ fileName }}
                </p>
            </div>
            <!-- Progress bar -->
            <div class="w-48 h-1 bg-stone-200 rounded-full overflow-hidden">
                <div
                    class="h-full bg-gradient-to-r from-amethyst-400 to-amethyst-600 rounded-full animate-pulse"
                    style="width: 60%"
                ></div>
            </div>
        </div>

        <!-- Success State -->
        <div
            v-else
            class="flex flex-col items-center gap-4 py-12"
        >
            <div
                class="w-16 h-16 rounded-full bg-sage-100 flex items-center justify-center"
            >
                <svg
                    class="w-8 h-8 text-sage-600"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
            </div>
            <div class="text-center">
                <p class="text-lg font-medium text-stone-700 mb-1">
                    Document Processed
                </p>
                <p class="text-sm text-sage-600">
                    {{ fileName }}
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.file-drop-zone {
    border: 2px dashed #D6D3D1;
    border-radius: 16px;
    background-color: #FAFAF9;
    transition: all 0.3s ease;
}

.file-drop-zone:hover {
    border-color: #94A3B8;
}

/* Sage colors */
.bg-sage-50 { background-color: #F0FDF4; }
.bg-sage-100 { background-color: #DCFCE7; }
.bg-sage-200 { background-color: #BBF7D0; }
.text-sage-600 { color: #16A34A; }
.border-sage-400 { border-color: #4ADE80; }

/* Amethyst colors */
.bg-amethyst-400 { background-color: #A78BFA; }
.bg-amethyst-500 { background-color: #8B5CF6; }
.bg-amethyst-600 { background-color: #7C3AED; }
.bg-amethyst-200 { background-color: #DDD6FE; }
.text-amethyst-600 { color: #7C3AED; }
</style>
