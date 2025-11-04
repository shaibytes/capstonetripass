<template>
  <AdminLayout title="Permit Management">
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Permit Management</h1>
      <p class="mt-1 text-gray-500">View all active and expired driver permits.</p>
    </div>

    <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6 ">
      <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        
        <div class="relative flex-grow">
          <input
            v-model="search"
            type="text"
            placeholder="Search by Permit # or Driver Name..."
            class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
          />
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
        </div>
        
        <div class="flex-shrink-0">
          <select v-model="filterStatus" id="status" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
            <option value="all">All Statuses</option>
            <option value="active">Active</option>
            <option value="expired">Expired</option>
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
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Permit #</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th> 
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="filteredPermits.length === 0">
               <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                  <span v-if="permits.length === 0">No permits found.</span>
                  <span v-else>No permits match your current filters.</span>
               </td>
            </tr>
            <tr v-for="permit in filteredPermits" :key="permit.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900" :class="{'line-through text-gray-500': permit.status === 'expired'}">{{ permit.permit_number || 'N/A' }}</td>
              
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <img v-if="permit.driver_photo_url" class="h-10 w-10 rounded-full object-cover" :src="permit.driver_photo_url" :alt="permit.driver_name">
                    <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                      {{ permit.driver_initial }}
                    </div>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">{{ permit.driver_name || 'Unknown' }}</div>
                    <div class="text-sm text-gray-500">{{ permit.driver_contact || 'N/A' }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm">
                 <span :class="statusClass(permit.status)" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                   {{ permit.status }}
                 </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm" :class="permit.status === 'expired' ? 'text-red-600 font-medium' : 'text-gray-500'">{{ permit.expiry_date || 'N/A' }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                <button @click="openPermitModal(permit.id)" class="text-orange-600 hover:text-orange-900 font-semibold">
                  View Plate
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <PermitPlateModal
      :show="showPermitModal"
      :permit="selectedPermitDetails"
      :loading="isLoadingPermit"
      @close="closePermitModal"
    />

  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, computed } from 'vue'; 
import axios from 'axios';
import PermitPlateModal from '@/Components/Admin/PermitPlateModal.vue';

const props = defineProps({
  permits: Array, // Combined list from controller
});

// --- Search and Filter Logic ---
const search = ref('');
const filterStatus = ref('all');

const filteredPermits = computed(() => {
  return props.permits.filter(permit => {
    const searchLower = search.value.toLowerCase();
    
    // 1. Search filter: Check Permit # or Driver Name
    const matchesSearch = (
      (permit.permit_number && permit.permit_number.toLowerCase().includes(searchLower)) ||
      (permit.driver_name && permit.driver_name.toLowerCase().includes(searchLower))
    );
    
    // 2. Status filter
    const matchesStatus = filterStatus.value === 'all' || permit.status === filterStatus.value;
    
    return matchesSearch && matchesStatus;
  });
});

const clearFilters = () => {
  search.value = '';
  filterStatus.value = 'all';
};
// --- End Search and Filter Logic ---


// Modal state
const showPermitModal = ref(false);
const selectedPermitDetails = ref(null);
const isLoadingPermit = ref(false);

// Method to open modal 
const openPermitModal = async (permitId) => {
  if (!permitId) return;
  selectedPermitDetails.value = null;
  isLoadingPermit.value = true;
  showPermitModal.value = true;
  try {
    // The route hit here is the one handled by PermitPlateController@show
    const response = await axios.get(route('admin.permits.plate.show', permitId));
    selectedPermitDetails.value = response.data;
  } catch (error) {
    console.error("Error fetching permit details:", error);
    selectedPermitDetails.value = null;
    alert('Failed to load permit details.');
  } finally {
    isLoadingPermit.value = false;
  }
};

// Method to close modal
const closePermitModal = () => {
  showPermitModal.value = false;
  selectedPermitDetails.value = null;
};

// Helper function for styling permit status
const statusClass = (status) => {
  switch (status) {
    case 'active': return 'bg-green-100 text-green-800';
    case 'expired': return 'bg-red-100 text-red-800';
    default: return 'bg-gray-100 text-gray-800';
  }
};
</script>