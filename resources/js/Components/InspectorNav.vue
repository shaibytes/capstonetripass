<template>
  <div>
    <header class="fixed top-0 left-0 right-0 z-40 flex h-16 items-center justify-between bg-white px-4 shadow-md">
      <div class="flex items-center space-x-4">
        <Link 
          :href="route('inspector.dashboard')" 
          class="flex items-center space-x-2 transition-colors"
          aria-label="Go to Dashboard"
        >
          <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-orange-500 to-red-600 rounded-lg">
            <i class="fas fa-motorcycle text-white text-xl"></i>
          </div>
          <div>
            <span class="block text-xl font-black text-[#f53300] leading-tight">Tripass</span>
            <span class="block text-xs text-gray-500 leading-tight">Inspector Portal</span>
          </div>
        </Link>
      </div>
      <div class="flex items-center space-x-3 sm:space-x-6">
        <Link
          :href="route('inspector.notifications')"
          class="relative hover:text-orange-500" aria-label="View notifications"
        >
          <i class="fas fa-bell text-lg" style="color: #f53300;"></i> <span 
            v-if="hasUnreadNotifications"
            class="absolute -top-1 -right-1 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"
          ></span>
        </Link>
        <button 
          @click="isSidebarOpen = !isSidebarOpen" 
          class="flex h-9 w-9 items-center justify-center rounded-full hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2" aria-label="Toggle side menu"
        >
          <i class="fas fa-bars text-lg" style="color: #f53300;"></i> </button>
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
      <div class="flex items-center justify-end p-4 border-b">
        <button @click="isSidebarOpen = false" class="text-gray-500 hover:text-gray-800">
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
            <div class="flex-shrink-0 h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-700 font-bold overflow-hidden">
              <img 
                v-if="profileData.photoUrl" 
                :src="profileData.photoUrl" 
                :alt="profileData.firstName + ' ' + profileData.lastName + ' Profile'" 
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
            :href="route('inspector.profile.show')" 
            @click="isSidebarOpen = false"
            class="flex items-center w-full transition-colors duration-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg mb-1"
          >
            <i class="fas fa-user-cog text-base w-5 h-5 text-center"></i>
            <span class="ml-4">Profile Settings</span>
          </Link>
          
          <Link 
            :href="route('inspector.logout')" 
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
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const isSidebarOpen = ref(false); 

//notifications 
const hasUnreadNotifications = computed(() => usePage().props.auth.hasUnreadNotifications);


// ✅ UPDATED PROFILE DATA LOGIC
const profileData = computed(() => {
  const fallback = {
    firstName: 'Inspector',
    lastName: 'User', // CHANGED: Added last name
    initial: 'I',
    role: 'Inspector',
    photoUrl: null,
  };

  const user = usePage().props.auth?.user;
  if (!user) {
    return fallback;
  }

  const inspector = user.inspector;
  if (!inspector) {
    // Attempt to split the main user name if no inspector profile exists
    const nameParts = (user.name || '').split(' ');
    fallback.firstName = nameParts[0] || 'Inspector';
    fallback.lastName = nameParts.slice(1).join(' ') || 'User';
    fallback.initial = fallback.firstName[0]?.toUpperCase() || 'I';
    return fallback;
  }

  const firstName = inspector.first_name || 'Inspector';
  
  return {
    firstName: firstName,
    lastName: inspector.last_name || 'User', // CHANGED: Added last name
    initial: firstName[0]?.toUpperCase() || 'I',
    role: user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : 'Inspector',
    photoUrl: inspector.profile_photo_path ? `/storage/${inspector.profile_photo_path}` : null,
  };
});

const navItems = ref([
  { name: 'Dashboard', label: 'Dashboard', icon: 'fas fa-th-large', route: { name: 'inspector.dashboard' } },
  { name: 'Inspections', label: 'Inspections', icon: 'fas fa-calendar-alt', route: { name: 'inspector.inspections.index' } },
  
]);
</script>

<style scoped>
.active-link {
  background-color: #fff7ed; /* Tailwind bg-orange-50 */
  color: #f53300;           /* Primary Brand Color */
}
.active-link i {
  color: #f53300;           /* Apply brand color to the icon as well */
}
</style>