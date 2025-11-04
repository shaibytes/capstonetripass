<template>
  <div>
    <label class="block text-sm font-medium text-gray-700">{{ label }}</label>
    <div class="mt-2 flex items-center justify-center rounded-lg border border-dashed border-gray-900/25 px-6 py-10">
      <div class="text-center">
        <i class="fas fa-file-image mx-auto h-12 w-12 text-4xl text-gray-300"></i>
        <div v-if="!selectedFile" class="mt-4 flex text-sm leading-6 text-gray-600">
          <label :for="inputId" class="relative cursor-pointer rounded-md bg-white font-semibold text-orange-600 focus-within:outline-none focus-within:ring-2 focus-within:ring-orange-600 focus-within:ring-offset-2 hover:text-orange-500">
            <span>Upload a file</span>
            <input :id="inputId" type="file" @change="onFileChange" class="sr-only" accept=".jpeg,.jpg,.png,.pdf">
          </label>
          <p class="pl-1">or drag and drop</p>
        </div>
        <div v-else class="mt-4 text-sm text-green-700 font-semibold">
          <p>{{ selectedFile.name }}</p>
        </div>
        <p class="text-xs leading-5 text-gray-600">PNG, JPG, PDF up to 10MB</p>
      </div>
    </div>
    <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  label: String,
  error: String,
});

const emit = defineEmits(['update:file']);

const selectedFile = ref(null);

// Generate a unique ID for the file input to connect the label
const inputId = computed(() => `file-upload-${props.label.replace(/\s+/g, '-')}`);

const onFileChange = (event) => {
  const file = event.target.files[0];
  if (file) {
    selectedFile.value = file;
    emit('update:file', file);
  }
};
</script>