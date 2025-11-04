<template>
  <div class="min-h-screen bg-white">
    
    <DriverTopBar /> 
    <main class="pt-16">
<slot name="full_width_header" />
      
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <slot />
</div>
</main>

</div>
</template>

<script setup>
import { ref } from 'vue';
import DriverTopBar from '@/Components/DriverNav.vue'; // This is now your combined component

// The isMenuOpen state and related imports/logic are no longer needed
// because DriverTopBar (DriverNav.vue) now manages its own internal sidebar state.
// const isMenuOpen = ref(false);
</script>