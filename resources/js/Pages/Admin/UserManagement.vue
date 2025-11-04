<template>
  <AdminLayout>
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-800">User Management</h1>
        <p class="mt-1 text-gray-500">Manage all driver, passenger, and inspector accounts.</p>
      </div>
       <button
        @click="showAddInspectorModal = true"
        class="px-4 py-2 bg-orange-600 text-white font-semibold rounded-lg shadow-md hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2"
      >
        <i class="fas fa-user-plus mr-2"></i> Add New Inspector
      </button>
    </div>

    <div v-if="$page.props.flash && $page.props.flash.success" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
        {{ $page.props.flash.success }}
      </div>
      <div v-if="$page.props.flash && $page.props.flash.error" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
        {{ $page.props.flash.error }}
      </div>
       <div v-if="$page.props.errors && $page.props.errors.error" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
        {{ $page.props.errors.error }}
      </div>

    <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6 ">
      <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        
        <div class="relative flex-grow">
          <input
            v-model="search"
            type="text"
            placeholder="Search by name or email..."
            class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
          />
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
        </div>
        
        <div class="flex-shrink-0">
          <select v-model="filterRole" id="role" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
            <option value="all">All Roles</option>
            <option value="inspector">Inspector</option>
            <option value="driver">Driver</option>
            <option value="passenger">Passenger</option>
          </select>
        </div>
        
        <div class="flex-shrink-0">
          <button @click="clearFilters" class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
            <i class="fas fa-times mr-1"></i> Clear
          </button>
        </div>
      </div>
    </div>
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
              <!-- 👇 NEW COLUMN HEADER -->
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Access Status</th>
              <!-- 👆 NEW COLUMN HEADER -->
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Joined</th>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="filteredUsers.length === 0">
              <!-- Colspan updated to 6 (for the 6 columns now present) -->
              <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                <span v-if="users.length === 0">No users found.</span>
                <span v-else>No users match your current filters.</span>
              </td>
            </tr>
            <tr v-for="user in filteredUsers" :key="user.id">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <img v-if="user.profile_photo_url" class="h-10 w-10 rounded-full object-cover" :src="user.profile_photo_url" :alt="user.name">
                    <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                      {{ user.name ? user.name[0].toUpperCase() : '?' }}
                    </div>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">{{ user.name }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                 <span :class="roleClass(user.role)" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                   {{ user.role }}
                 </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ user.email || 'N/A' }}</td>
              
              <!-- 👇 NEW ACCESS STATUS CELL -->
              <td class="px-6 py-4 whitespace-nowrap">
                  <span 
                      :class="user.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                      class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                  >
                      {{ user.is_active ? 'Active' : 'Disabled' }}
                  </span>
              </td>
              <!-- 👆 END NEW ACCESS STATUS CELL -->

              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ user.joined_at }}</td>
              
              <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2">
                <!-- 👇 TOGGLE ACCESS BUTTON (Ban/Unban) -->
                <button
                    @click="toggleAccess(user)"
                    :disabled="user.id === $page.props.auth.user.id || user.role === 'admin'"
                    :class="{
                        'opacity-50 cursor-not-allowed': user.id === $page.props.auth.user.id || user.role === 'admin',
                        'text-red-600 hover:text-red-900': user.is_active,
                        'text-green-600 hover:text-green-900': !user.is_active,
                    }"
                    class="focus:outline-none"
                    :title="user.is_active ? 'Disable Account Access' : 'Restore Account Access'"
                >
                    <i :class="user.is_active ? 'fas fa-user-slash' : 'fas fa-user-check'"></i>
                </button>
                <!-- 👆 END TOGGLE ACCESS BUTTON -->
                
                <!-- DELETE BUTTON -->
                 <button
                   @click="confirmDeleteUser(user)"
                   class="text-gray-400 hover:text-red-900 focus:outline-none"
                   title="Delete User"
                   :disabled="user.id === $page.props.auth.user.id"
                   :class="{'opacity-50 cursor-not-allowed': user.id === $page.props.auth.user.id}"
                 >
                   <i class="fas fa-trash-alt"></i>
                 </button>
                
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AddInspectorModal :show="showAddInspectorModal" @close="showAddInspectorModal = false"/>

  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue'; 
import AddInspectorModal from '@/Components/Admin/AddInspectorModal.vue';

const props = defineProps({
  users: Array,
});

// --- START: Search and Filter Logic ---
const search = ref('');
const filterRole = ref('all');

const filteredUsers = computed(() => {
  const searchLower = search.value.toLowerCase();

  return props.users.filter(user => {
    // 1. Search filter (Name or Email)
    const matchesSearch = (
      (user.name && user.name.toLowerCase().includes(searchLower)) ||
      (user.email && user.email.toLowerCase().includes(searchLower))
    );
    
    // 2. Role filter
    // Note: If you want to filter by active/inactive status as well, you would add that here.
    const matchesRole = filterRole.value === 'all' || user.role === filterRole.value;
    
    return matchesSearch && matchesRole;
  });
});

const clearFilters = () => {
  search.value = '';
  filterRole.value = 'all';
};
// --- END: Search and Filter Logic ---


// --- START: Toggle Access Logic ---
const toggleAccess = (user) => {
    if (user.role === 'admin') {
      alert("Cannot change access status for an Admin user.");
      return;
    }
    const action = user.is_active ? 'disable' : 'restore';
    const message = `Are you sure you want to ${action} access for "${user.name}" (${user.email})?`;
    
    // IMPORTANT: The route name below must match the one you defined in routes/web.php
    // (e.g., Route::put('/users/{user}/toggle-access', ...)->name('admin.users.toggleAccess');)
    if (confirm(message)) {
        router.put(route('admin.users.toggleAccess', user.id), {}, {
            preserveScroll: true,
            onError: (errors) => { 
                console.error('Toggle access error:', errors);
                alert('Failed to toggle access. Check console for details.');
            },
        });
    }
};
// --- END: Toggle Access Logic ---


// State for Add Inspector Modal visibility
const showAddInspectorModal = ref(false);

// Helper for styling roles
const roleClass = (role) => {
  switch (role) {
    case 'admin': return 'bg-red-100 text-red-800';
    case 'inspector': return 'bg-blue-100 text-blue-800';
    case 'driver': return 'bg-green-100 text-green-800';
    case 'passenger': return 'bg-yellow-100 text-yellow-800';
    default: return 'bg-gray-100 text-gray-800';
  }
};

// Function for deleting users
const confirmDeleteUser = (user) => {
  if (user.id === usePage().props.auth.user.id) {
    alert("You cannot delete your own account.");
    return;
  }
  if (confirm(`Are you sure you want to delete the user "${user.name}" (${user.email})? This action cannot be undone.`)) {
    router.delete(route('admin.users.destroy', user.id), {
        preserveScroll: true,
        onError: (errors) => { console.error('Delete error:', errors); },
    });
  }
};
</script>