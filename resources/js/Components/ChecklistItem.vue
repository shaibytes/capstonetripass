<template>
  <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
    <div class="flex items-center">
      <i 
        class="fas w-5 text-center mr-3"
        :class="{
          'fa-check-circle text-green-500': modelValue === true,
          'fa-times-circle text-red-500': modelValue === false,
          'fa-circle text-gray-300': modelValue === null,
        }"
      ></i>
      <span 
        class="font-medium"
        :class="{
          'text-gray-800': modelValue !== null,
          'text-gray-500': modelValue === null,
        }"
      >
        {{ label }}
      </span>
    </div>
    
    <div class="flex-shrink-0">
      <button
        type="button"
        @click="emitValue(true)"
        :class="[
          modelValue === true 
            ? 'bg-green-600 text-white' 
            : 'bg-white text-gray-700 hover:bg-green-50'
        ]"
        class="px-3 py-1 text-sm font-medium rounded-l-md border border-gray-300"
      >
        Pass
      </button>
      <button
        type="button"
        @click="emitValue(false)"
        :class="[
          modelValue === false 
            ? 'bg-red-600 text-white' 
            : 'bg-white text-gray-700 hover:bg-red-50'
        ]"
        class="px-3 py-1 text-sm font-medium rounded-r-md border border-t-gray-300 border-b-gray-300 border-r-gray-300 -ml-px"
      >
        Fail
      </button>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
  label: String,
  modelValue: Boolean, // null, true, or false
});

const emit = defineEmits(['update:modelValue']);

const emitValue = (value) => {
  // This sends the 'true' (Pass) or 'false' (Fail) back to the parent
  emit('update:modelValue', value);
};
</script>