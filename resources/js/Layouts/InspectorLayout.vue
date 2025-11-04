<template>
  <div class="min-h-screen bg-white">
    <InspectorNav />
    
    <main class="pt-16">
      <div class="container mx-auto p-6 sm:p-8">
        <slot />
      </div>
    </main>
  </div>
</template>

<script setup>
import InspectorNav from '@/Components/InspectorNav.vue';
</script>