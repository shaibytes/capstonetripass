<template>
  <div class="relative inline-block text-left">
    <button 
      @click="toggleMenu" 
      type="button" 
      class="inline-flex justify-center w-full rounded-md shadow-sm px-2 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-100 focus:ring-orange-500"
      ref="buttonRef"
    >
      <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" /></svg>
    </button>

    <div 
      v-if="isOpen" 
      class="origin-top-right absolute right-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-50"
      ref="menuRef"
    >
      <div class="py-1">
        <button @click="emitView" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
          View Details
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onUnmounted } from 'vue';

const props = defineProps({
  application: Object,
});

// ✅ This line declares that this component can send a 'view' event.
const emit = defineEmits(['view']);

const isOpen = ref(false);
const buttonRef = ref(null);
const menuRef = ref(null);

const closeMenu = () => { isOpen.value = false; };
const toggleMenu = () => { isOpen.value = !isOpen.value; };

const handleClickOutside = (event) => {
  if (isOpen.value && !buttonRef.value?.contains(event.target) && !menuRef.value?.contains(event.target)) {
    closeMenu();
  }
};

watch(isOpen, (newVal) => {
  if (newVal) {
    document.addEventListener('mousedown', handleClickOutside);
  } else {
    document.removeEventListener('mousedown', handleClickOutside);
  }
});

onUnmounted(() => {
  document.removeEventListener('mousedown', handleClickOutside);
});

// ✅ This function sends the event with the application ID when clicked.
const emitView = () => {
  closeMenu();
  emit('view', props.application.id);
};
</script>