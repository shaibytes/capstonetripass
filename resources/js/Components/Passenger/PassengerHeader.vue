<template>
  <div>
    <header
      :class="[
        'fixed top-0 left-0 right-0 z-40 flex h-16 items-center justify-between px-6 transition-transform duration-300 ease-in-out',
        'bg-white shadow-sm', // <-- Added bg-white and a subtle shadow
        showHeader ? 'translate-y-0' : '-translate-y-full'
      ]"
    >
      <div class="flex items-center">
        <Link 
          :href="route('passenger.dashboard')" 
          class="flex items-center space-x-2" 
          style="color: #f53300;"
        >
          <i class="fas fa-motorcycle text-xl"></i>
          <span class="font-bold text-xl">Tripass</span>
        </Link>
      </div>

      <div class="flex items-center space-x-3 sm:space-x-6">
        <button
          @click="openQrScanner"
          class="flex items-center justify-center h-10 w-10 bg-white rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2"
          aria-label="Scan QR code"
        >
          <i class="fas fa-qrcode text-lg" style="color: #f53300;"></i>
        </button>

        <Link
          :href="route('passenger.notifications')"
          class="relative flex items-center justify-center h-10 w-10 bg-white rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2"
          aria-label="View notifications"
        >
          <i class="fas fa-bell text-lg" style="color: #f53300;"></i>
          <span
            v-if="hasUnreadNotifications"
            class="absolute -top-1 -right-1 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"
          ></span>
        </Link>

        <button
          @click="isSidebarOpen = !isSidebarOpen"
          class="flex h-10 w-10 items-center justify-center bg-white rounded-lg
                 hover:bg-gray-100 focus:outline-none focus:ring-2
                 focus:ring-gray-400 focus:ring-offset-2"
          aria-label="Toggle side menu"
        >
          <i class="fas fa-bars text-lg" style="color: #f53300;"></i>
        </button>
      </div>
    </header>

    <div
      v-if="isSidebarOpen"
      @click="isSidebarOpen = false"
      class="fixed inset-0 bg-black bg-opacity-50 z-40 transition-opacity duration-300 ease-in-out"
    ></div>

    <aside
      :class="[
        'fixed top-0 right-0 h-full w-64 bg-white shadow-xl z-50 transform transition-transform duration-300 ease-in-out',
        isSidebarOpen ? 'translate-x-0' : 'translate-x-full'
      ]"
    >
      <div class="relative flex items-center justify-center p-4">
        <br></br>
        
        <button @click="isSidebarOpen = false" class="absolute right-4 text-gray-500 hover:text-gray-800">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <nav class="mt-4 flex flex-col justify-between h-[calc(100%-4rem)]">
        <ul class="space-y-1 px-4 mb-4">
          <li v-for="item in navItems" :key="item.name">
            <Link
              :href="route(item.route.name)"
              @click="isSidebarOpen = false"
              :class="[
                'flex items-center transition-colors duration-200 px-4 py-3 text-gray-600 hover:bg-gray-100 rounded-lg',
                { 'active-link': route().current(item.route.name) }
              ]"
            >
              <i :class="[item.icon, 'text-base w-5 h-5 text-center']"></i>
              <span class="ml-4 font-medium text-sm">{{ item.label }}</span>
            </Link>
          </li>
        </ul>

        <div class="p-4 border-t">
          <div class="flex items-center space-x-3 mb-4">
            <div class="flex-shrink-0 h-10 w-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-500 font-bold overflow-hidden">
              <img
                v-if="profileData.photoUrl"
                :src="profileData.photoUrl"
                :alt="profileData.firstName + ' Profile'"
                class="h-full w-full object-cover"
              />
              <span v-else>
                {{ profileData.initial }}
              </span>
            </div>

            <div>
              <p class="text-sm font-semibold text-gray-800">{{ profileData.firstName }} {{ profileData.lastName }}</p>
              <p class="text-xs text-gray-500">{{ profileData.role }}</p>
            </div>
          </div>

          <Link
            :href="route('passenger.profile.show')"
            @click="isSidebarOpen = false"
            class="flex items-center w-full transition-colors duration-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg mb-1"
          >
            <i class="fas fa-user-cog text-base w-5 h-5 text-center"></i>
            <span class="ml-4">Profile Settings</span>
          </Link>

          <Link
            :href="route('passenger.logout')"
            method="post"
            as="button"
            type="button"
            class="flex items-center w-full transition-colors duration-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg"
          >
            <i class="fas fa-sign-out-alt text-base w-5 h-5 text-center"></i>
            <span class="ml-4">Logout</span>
          </Link>
        </div>
      </nav>
    </aside>
  </div>
</template>
        

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const loggedInUser = computed(() => usePage().props.auth.user);
const isSidebarOpen = ref(false);
const hasUnreadNotifications = computed(() => usePage().props.auth.hasUnreadNotifications);

// --- Smart Header Logic ---
const showHeader = ref(true);
let lastScrollY = 0;
const headerHeight = 64; // Header height is h-16 (4rem or 64px)

const handleScroll = () => {
    const currentScrollY = window.scrollY;

    // Hide header if scrolling down and scrolled past the initial header height
    if (currentScrollY > lastScrollY && currentScrollY > headerHeight) {
        showHeader.value = false;
    } 
    // Show header if scrolling up OR if user is at the very top
    else if (currentScrollY < lastScrollY || currentScrollY <= 0) {
        showHeader.value = true;
    }

    lastScrollY = currentScrollY;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
// --------------------------


// Function to handle the QR scan request
const openQrScanner = () => {
  router.visit(route('passenger.qr.scan')); // This will now work
};

// Profile Data (Pointed to PASSENGER)
const profileData = computed(() => {
  const user = loggedInUser.value;
  const passenger = user ? user.passenger : null;

  // Base/Fallback Data
  let data = {
    firstName: 'Passenger',
    lastName: 'User',
    initial: 'P',
    role: 'Passenger',
    photoUrl: null,
  };

  if (user && passenger) {
    data.firstName = passenger.first_name || 'Passenger';
    data.lastName = passenger.last_name || 'User';
    data.initial = data.firstName ? data.firstName[0].toUpperCase() : 'P';
    data.role = user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : 'Passenger';

    if (passenger.profile_photo_path) {
      data.photoUrl = `/storage/${passenger.profile_photo_path}`;
    }
  }

  return data;
});

// Navigation Links (Pointed to PASSENGER routes)
const navItems = ref([
  { name: 'Dashboard', label: 'Dashboard', icon: 'fas fa-th-large', route: { name: 'passenger.dashboard' } },
  { name: 'My Bookings', label: 'My Bookings', icon: 'fas fa-calendar-check', route: { name: 'passenger.bookings.history' } },
]);
</script>

<style scoped>
/* Active link styling (copied from your DriverHeader) */
.active-link {
  background-color: #fff7ed; /* Tailwind bg-orange-50 equivalent */
  color: #f53300;/* Primary Brand Color */
}
.active-link i {
  color: #f53300;/* Apply brand color to the icon as well */
}
</style>