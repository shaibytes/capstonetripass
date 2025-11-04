<template>
  <div class="w-60 bg-white shadow-lg h-screen flex flex-col flex-shrink-0">
    <div class="flex items-center p-4 border-b border-gray-200">
      <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-orange-500 to-red-600 rounded-lg">
        <i class="fas fa-motorcycle text-white text-xl"></i>
      </div>
      <div class="ml-3">
        <div class="text-xl font-bold text-gray-800">Tripass</div>
        <div class="text-xs text-gray-500">Admin Panel</div>
      </div>
    </div>

    <nav class="mt-4 flex-grow overflow-y-auto">
      <ul class="space-y-1 px-4">
        <li v-for="item in navItems" :key="item.name">
          <div v-if="item.isHeader" class="px-4 py-2 mt-3 text-xs font-bold text-gray-400 uppercase tracking-wider">
            {{ item.label }}
          </div>

          <Link
            v-else
            :href="route(item.route.name)"
            :class="[
              'flex items-center transition-colors duration-200 px-4 py-2.5 text-gray-600 hover:bg-gray-100 rounded-lg',
              { 'active-link': route().current(item.route.name) } // Conditionally apply 'active-link' class
            ]"
          >
            <i :class="[item.icon, 'text-base w-5 h-5 text-center']"></i>
            <span class="ml-3 font-medium text-sm">{{ item.label }}</span>
          </Link>

        </li>
      </ul>
    </nav>

    <div class="p-4 border-t border-gray-200">
        <Link
            :href="route('admin.logout')" 
            method="post" 
            as="button"
            class="w-full flex items-center transition-colors duration-200 px-4 py-2.5 text-gray-600 hover:bg-gray-100 rounded-lg"
        >
            <i class="fas fa-sign-out-alt text-base w-5 h-5 text-center"></i>
            <span class="ml-3 font-medium text-sm">Logout</span>
        </Link>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

// Data is unchanged, it's already correct
const navItems = ref([
  { name: 'Dashboard', label: 'Dashboard', icon: 'fas fa-th-large', route: { name: 'admin.dashboard' } },
  { name: 'WorkflowHeader', label: 'Core Workflow', isHeader: true },
  { name: 'Applications', label: 'Applications', icon: 'fas fa-file-alt', route: { name: 'admin.application' } },
  { name: 'Inspections', label: 'Inspections', icon: 'fas fa-search', route: { name: 'admin.inspections' } },
  // --- MOVED PAYMENTS BEFORE VERIFICATION ---
  { name: 'Payments', label: 'Payments', icon: 'fas fa-cash-register', route: { name: 'admin.payments' } },
  { name: 'ManagementHeader', label: 'Management', isHeader: true },
  { name: 'PermitManagement', label: 'Permit Management', icon: 'fas fa-id-card-alt', route: { name: 'admin.permits' } },
  { name: 'UserManagement', label: 'User Management', icon: 'fas fa-users-cog', route: { name: 'admin.users' } },
  { name: 'Bookings', label: 'Booking Logs', icon: 'fas fa-calendar-alt', route: { name: 'admin.bookings' } },
  { name: 'Reports', label: 'Messages', icon: 'fas fa-chart-pie', route: { name: 'admin.reports' } }
]);
</script>

<style scoped>
.active-link {
  background-color: #f53300 !important; /* ✅ Changed to your specified color */
  color: white !important;
}

.active-link i {
  color: white !important;
}
</style>