<template>
<div class="min-h-screen bg-white">
 <PassengerHeader />

<main class="pt-16">
<slot name="full_width_header" />
      
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <slot />
</div>
</main>
</div>
</template>

<script setup>
import PassengerHeader from '@/Components/Passenger/PassengerHeader.vue';
</script>