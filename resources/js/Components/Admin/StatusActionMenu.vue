<template>
  <div class="relative inline-block text-left">
    
    <span :class="statusClass(status)" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold capitalize mr-2">
        {{ status }}
    </span>

    <button
      @click="toggleMenu"
      type="button"
      class="inline-flex justify-center items-center h-7 w-7 rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-100 focus:ring-orange-500"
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
        <template v-if="status === 'pending'">
            <div class="block px-4 py-2 text-xs text-gray-400">Change Status</div>
            <button @click="emitApprove" class="block w-full text-left px-4 py-2 text-sm font-semibold text-green-700 hover:bg-green-50">Approve</button>
            <button @click="emitReject" class="block w-full text-left px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Reject</button>
        </template>
        
        <template v-else-if="status === 'approved' || status === 'scheduled'">
            <div class="block px-4 py-2 text-xs text-gray-400">Manage Application</div>
            <button @click="emitRevert" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Revert to Pending</button>
            <button @click="emitReject" class="block w-full text-left px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Reject Application</button>
        </template>

        <template v-else-if="status === 'rejected'">
            <div class="block px-4 py-2 text-xs text-gray-400">Manage Application</div>
            <button @click="emitRevert" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Revert to Pending</button>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onUnmounted } from 'vue';

const props = defineProps({
  status: String,
});

const emit = defineEmits(['approve', 'reject', 'revert']);

const isOpen = ref(false);
const buttonRef = ref(null);
const menuRef = ref(null);

const closeMenu = () => { isOpen.value = false; };
const toggleMenu = () => { isOpen.value = !isOpen.value; };

const handleClickOutside = (event) => {
  const clickedButton = buttonRef.value?.contains(event.target);
  const clickedMenu = menuRef.value?.contains(event.target);
  if (isOpen.value && !clickedButton && !clickedMenu) {
    closeMenu();
  }
};

watch(isOpen, (newOpenState) => {
  if (newOpenState) {
    document.addEventListener('mousedown', handleClickOutside);
  } else {
    document.removeEventListener('mousedown', handleClickOutside);
  }
});

onUnmounted(() => {
  document.removeEventListener('mousedown', handleClickOutside);
});

const emitApprove = () => { closeMenu(); emit('approve'); };
const emitReject = () => { closeMenu(); emit('reject'); };
const emitRevert = () => { closeMenu(); emit('revert'); };

const statusClass = (status) => ({
    'bg-green-100 text-green-800': status === 'approved',
    'bg-indigo-100 text-indigo-800': status === 'scheduled',
    'bg-red-100 text-red-800': status === 'rejected',
    'bg-yellow-100 text-yellow-800': status === 'pending',
});
</script>