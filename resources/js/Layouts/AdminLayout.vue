<template>
  <div class="flex h-screen bg-white overflow-hidden">
    <AdminNav />

    <main class="flex-1 overflow-y-auto">
      <div class="p-8">
        <slot />
      </div>
    </main>
  </div>
</template>

<script setup>
import AdminNav from '@/Components/Adminnav.vue';
</script>