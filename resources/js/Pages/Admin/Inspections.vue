<template>
  <AdminLayout>
    <div>
      <h1 class="text-3xl font-bold text-gray-800">Inspections Management</h1>
      <p class="mt-1 text-gray-500 mb-6">Review and manage all scheduled inspections.</p>

      <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6">
        <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
          
          <div class="relative flex-grow">
            <input
              v-model="search"
              type="text"
              placeholder="Search by driver or inspector..."
              class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
            />
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <i class="fas fa-search text-gray-400"></i>
            </div>
          </div>
          
          <div class="flex-shrink-0">
            <select v-model="filterStatus" id="status" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
              <option value="all">All Statuses</option>
              <option value="scheduled">Scheduled</option>
              <option value="passed">Passed</option>
              <option value="failed">Failed</option>
              <option value="rescheduled">Rescheduled</option>
              <option value="pending_reinspection">Pending Re-inspection</option>
            </select>
          </div>
          
          <div class="flex-shrink-0">
            <button @click="clearFilters" class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
              <i class="fas fa-times mr-1"></i> Clear
            </button>
          </div>
        </div>
      </div>

      <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div class="p-6">
          
          <div class="mb-4">
              <h3 class="text-xl font-semibold text-gray-800">
                  Scheduled Inspections
              </h3>
          </div>

          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                  <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Scheduled Date</th>
                  <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Inspector</th>
                  <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                
                <tr v-if="filteredPermits.length === 0">
                  <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                    <span v-if="livePermits.length === 0">No inspections found.</span>
                    <span v-else>No inspections match your current filters.</span>
                  </td>
                </tr>
                
                <tr v-for="permit in filteredPermits" :key="permit.id">
                  
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="flex-shrink-0 h-10 w-10">
                        <img v-if="permit.driver_photo_url" class="h-10 w-10 rounded-full object-cover" :src="permit.driver_photo_url" :alt="permit.driver_name">
                        <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                          {{ permit.driver_initial }}
                        </div>
                      </div>
                      <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900">{{ permit.driver_name }}</div>
                        <div class="text-sm text-gray-500">{{ permit.driver_contact }}</div>
                      </div>
                    </div>
                  </td>
                  
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span
                      :class="statusClass(permit.status)"
                      class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full capitalize"
                    >
                      {{ permit.status.replace('_', ' ') }}
                    </span>
                  </td>
                  
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                    {{ formatScheduleDate(permit.scheduled_at) }}
                  </td>

                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                    {{ permit.inspector_name }}
                  </td>

                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button
                      v-if="isCompleted(permit.status) && permit.result_id"
                      @click="openDetails(permit.result_id)"
                      class="text-blue-600 hover:text-blue-900"
                      title="View Inspection Details"
                    >
                      <i class="fas fa-eye"></i> View
                    </button>
                    <button
                      v-else
                      disabled
                      class="text-gray-400 cursor-not-allowed"
                      title="Results not yet submitted"
                    >
                      <i class="fas fa-eye-slash"></i> View
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75">
      <div class="relative bg-gray-100 rounded-lg shadow-xl w-full max-w-4xl p-8 m-4 max-h-[90vh] overflow-y-auto">
        <button
          @click="closeModal"
          class="absolute top-4 right-4 text-gray-400 hover:text-gray-600"
        >
          <i class="fas fa-times fa-2x"></i>
        </button>
        
        <div v-if="isLoading" class="flex justify-center items-center h-64">
          <i class="fas fa-spinner fa-spin text-4xl text-blue-500"></i>
        </div>
        
        <InspectionDetails 
          v-if="selectedResult" 
          :result="selectedResult"
          :inspectors="inspectors" 
          @scheduleComplete="handleScheduleComplete"
        />
      </div>
    </div>

  </AdminLayout>
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted, computed } from 'vue';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import InspectionDetails from '@/Components/Admin/InspectionDetails.vue';

const props = defineProps({
  permits: Array,
  inspectors: Array,
});

const livePermits = reactive(props.permits);
let intervalId = null;

const search = ref('');
const filterStatus = ref('all');

const filteredPermits = computed(() => {
  return livePermits.filter(permit => {
    const searchLower = search.value.toLowerCase();
    
    const matchesSearch = (
      permit.driver_name.toLowerCase().includes(searchLower) ||
      (permit.inspector_name && permit.inspector_name.toLowerCase().includes(searchLower))
    );
    
    const matchesStatus = filterStatus.value === 'all' || permit.status === filterStatus.value;
    
    return matchesSearch && matchesStatus;
  });
});

// ✅ ADDED THIS TO MATCH THE APPLICATIONS PAGE STYLE
const scheduledCount = computed(() => {
    return livePermits.filter(
        permit => permit.status === 'scheduled' || permit.status === 'rescheduled'
    ).length;
});

const clearFilters = () => {
  search.value = '';
  filterStatus.value = 'all';
};

const isModalOpen = ref(false);
const selectedResult = ref(null);
const isLoading = ref(false);

const openDetails = (resultId) => {
  if (!resultId) return;
  isLoading.value = true;
  selectedResult.value = null; 
  isModalOpen.value = true;

  axios.get(route('admin.inspections.show', resultId))
    .then(response => {
      selectedResult.value = response.data;
    })
    .catch(error => console.error("Error fetching inspection details:", error))
    .finally(() => isLoading.value = false);
};

const closeModal = () => {
  isModalOpen.value = false;
  selectedResult.value = null;
};

const handleScheduleComplete = () => {
  closeModal();
  refreshTable();
};

const refreshTable = () => {
  axios.get(route('admin.inspections.data'))
    .then(response => {
      livePermits.length = 0; 
      livePermits.push(...response.data);
    })
    .catch(error => {
      console.error("Error refreshing inspection data:", error);
    });
};

onMounted(() => {
  intervalId = setInterval(refreshTable, 10000);
});

onUnmounted(() => {
  clearInterval(intervalId);
});

const isCompleted = (status) => ['passed', 'failed'].includes(status);
const capitalize = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const formatScheduleDate = (dateString) => {
  if (!dateString) {
    return 'N/A';
  }
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
};
const statusClass = (status) => {
  switch (status) {
    case 'passed':
      return 'bg-green-100 text-green-800';
    case 'failed':
      return 'bg-red-100 text-red-800';
    case 'scheduled':
      return 'bg-blue-100 text-blue-800';
    case 'rescheduled':
      return 'bg-purple-100 text-purple-800';
    case 'pending':
    case 'pending_reinspection':
      return 'bg-yellow-100 text-yellow-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
};
</script>