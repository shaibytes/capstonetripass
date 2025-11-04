<template>
  <div>
    <Navbar />
    <main class="pt-20"> <!-- add top padding to avoid overlap -->
      <slot />
    </main>

    <Footer />
  </div>
</template>

<script setup>
import Navbar from "@/Components/Navbar.vue";
import Footer from "@/Components/Footer.vue";
</script>
