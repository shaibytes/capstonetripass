<template>
  <nav class="bg-white fixed top-0 left-0 w-full z-50 font-sans shadow-md">
    <div class="max-w-7xl mx-auto px-6 lg:px-8">
      <div class="flex justify-between h-16 items-center relative">
        
        <!-- Logo -->
        <Link v-bind:href="route('home')" class="flex items-center space-x-2">
          <i class="fas fa-motorcycle text-xl text-[#f53300]"></i>
          <span class="text-2xl font-bold text-[#f53300]">Tripass</span>
        </Link>

        
        <!-- Desktop Nav Links (Center) -->
        <div class="hidden md:flex absolute left-1/2 -translate-x-1/2 space-x-6 font-roboto font-medium text-gray-700">
          <Link
            v-bind:href="route('home')"
            v-bind:class="{ 'font-bold text-[#f53300]': isActive('home') }"
            class="hover:text-[#f53300] transition duration-150 ease-in-out"
          >
            Home
          </Link>
          <Link
            v-bind:href="route('about')"
            v-bind:class="{ 'font-bold text-[#f53300]': isActive('about') }"
            class="hover:text-[#f53300] transition duration-150 ease-in-out"
          >
            About Us
          </Link>
          <Link
            v-bind:href="route('contact')"
            v-bind:class="{ 'font-bold text-[#f53300]': isActive('contact') }"
            class="hover:text-[#f53300] transition duration-150 ease-in-out"
          >
            Contact Us
          </Link>
        </div>

        
        <!-- Desktop Auth Buttons (Right) -->
        <div class="hidden md:flex items-center font-roboto font-medium">
          <Link
            v-bind:href="route('driver.login')"
            class="ml-6 px-4 py-2 border border-[#f53300] text-[#f53300] rounded-full hover:bg-[#f53300] hover:text-white transition shadow-sm"
          >
            Login Driver
          </Link>
          <Link
            v-bind:href="route('passenger.login')"
            class="ml-2 px-4 py-2 bg-[#f53300] text-white rounded-full hover:bg-orange-600 transition shadow-md"
          >
            Login Passenger
          </Link>
        </div>

        
        <!-- Mobile Menu Button -->
        <div class="md:hidden relative z-50">
          <!-- CHANGED: text-gray-700 to text-[#f53300] -->
          <button v-on:click="isOpen = !isOpen" class="h-10 w-10 flex items-center justify-center rounded-full hover:bg-gray-100 focus:outline-none text-[#f53300] transition">
            <i class="fas text-lg" v-bind:class="isOpen ? 'fa-times' : 'fa-bars'"></i>
          </button>
        </div>
      </div>
    </div>

    
    <!-- Mobile Overlay -->
    <Transition name="fade">
      <div v-if="isOpen" v-on:click="isOpen = false" class="fixed inset-0 bg-black bg-opacity-50 z-40 md:hidden"></div>
    </Transition>

    
    <!-- Mobile Sidebar Menu -->
    <Transition name="slide">
      <div v-if="isOpen" class="fixed top-0 right-0 h-full w-72 bg-white z-50 shadow-2xl md:hidden">
        <div class="flex flex-col p-6 space-y-4 font-roboto font-medium text-gray-700">
          
          
          <!-- Close Button -->
          <div class="flex justify-end items-center mb-2">
            <button v-on:click="isOpen = false" class="h-10 w-10 flex items-center justify-center rounded-full hover:bg-gray-100 text-gray-700">
              <i class="fas fa-times text-lg"></i>
            </button>
          </div>
          
          
          <!-- Mobile Nav Links -->
          <Link 
            v-bind:href="route('home')" 
            v-on:click="isOpen = false"
            v-bind:class="{
                'text-[#f53300] font-bold bg-gray-100': isActive('home'),
                'text-gray-700': !isActive('home')
            }"
            class="flex items-center p-3 rounded-lg hover:bg-gray-100 hover:text-[#f53300] transition duration-150 ease-in-out">
            <i 
              class="fas fa-home mr-3" 
              v-bind:class="{'text-[#f53300]': isActive('home'), 'text-gray-500': !isActive('home')}"
            ></i>
            <span>Home</span>
          </Link>
          <Link 
            v-bind:href="route('about')" 
            v-on:click="isOpen = false"
            v-bind:class="{
                'text-[#f53300] font-bold bg-gray-100': isActive('about'),
                'text-gray-700': !isActive('about')
            }"
            class="flex items-center p-3 rounded-lg hover:bg-gray-100 hover:text-[#f53300] transition duration-150 ease-in-out">
            <i 
              class="fas fa-info-circle mr-3" 
              v-bind:class="{'text-[#f53300]': isActive('about'), 'text-gray-500': !isActive('about')}"
            ></i>
            <span>About Us</span>
          </Link>
          <Link 
            v-bind:href="route('contact')" 
            v-on:click="isOpen = false"
            v-bind:class="{
                'text-[#f53300] font-bold bg-gray-100': isActive('contact'),
                'text-gray-700': !isActive('contact')
            }"
            class="flex items-center p-3 rounded-lg hover:bg-gray-100 hover:text-[#f53300] transition duration-150 ease-in-out">
            <i 
              class="fas fa-envelope mr-3" 
              v-bind:class="{'text-[#f53300]': isActive('contact'), 'text-gray-500': !isActive('contact')}"
            ></i>
            <span>Contact Us</span>
          </Link>

          <hr class="my-4 border-t border-gray-200" />

          
          <!-- Mobile Auth Buttons -->
          <Link
            v-bind:href="route('driver.login')"
            class="px-4 py-2 text-center border border-[#f53300] text-[#f53300] rounded-full hover:bg-[#f53300] hover:text-white transition shadow-sm"
          >
            Login Driver
          </Link>
          <Link
            v-bind:href="route('passenger.login')"
            class="px-4 py-2 text-center bg-[#f53300] text-white rounded-full hover:bg-orange-600 transition shadow-md"
          >
            Login Passenger
          </Link>
        </div>
      </div>
    </Transition>
  </nav>
</template>

<script setup>
import { ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3"; 

const isOpen = ref(false);
const page = usePage(); 

/**
 * Checks if the current page URL path contains the route segment.
 * @param {string} routeSegment - The route name segment (e.g., 'home', 'about', 'contact').
 * @returns {boolean} True if the link is active.
 */
const isActive = (routeSegment) => {
  // Get the current path (e.g., '/about'), stripping any query parameters
  const currentPath = page.url.split('?')[0];

  if (routeSegment === 'home') {
    // Special case: 'home' is only active if the path is exactly '/'
    return currentPath === '/';
  }

  // Generic case: Check if the current path includes the segment (e.g., '/about' includes 'about')
  return currentPath.includes(`/${routeSegment}`);
};
</script>

<style scoped>
/* Mobile overlay transition */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease-in-out;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* Mobile sidebar transition */
.slide-enter-active,
.slide-leave-active {
  transition: transform 0.3s ease-in-out;
}
.slide-enter-from,
.slide-leave-to {
  transform: translateX(100%);
}
.slide-enter-to,
.slide-leave-from {
  transform: translateX(0);
}
</style>
