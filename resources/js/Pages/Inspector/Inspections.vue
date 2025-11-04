<template>
  <div>
    <h1 class="text-2xl font-bold text-gray-800">My Inspections</h1>
    <p class="text-gray-600 mb-6">View all your upcoming and completed inspection appointments.</p>

    <div class="mb-6 grid grid-cols-3 gap-4">
      <div class="col-span-2">
        <label for="search" class="block text-sm font-medium text-gray-700 sr-only">Search</label>
        <div class="relative rounded-md shadow-sm">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
          <input
            type="text"
            v-model="search"
            id="search"
            class="focus:ring-orange-500 focus:border-orange-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md"
            placeholder="Search by driver name..."
          />
        </div>
      </div>
      
      <div>
        <label for="status" class="block text-sm font-medium text-gray-700 sr-only">Filter by Status</label>
        <select
          id="status"
          v-model="status"
          class="focus:ring-orange-500 focus:border-orange-500 block w-full sm:text-sm border-gray-300 rounded-md hover:bg-yellow-100 transition-colors"
        >
          <option value="">All Statuses</option>
          <option value="upcoming">Upcoming</option>
          <option value="passed">Passed</option>
          <option value="failed">Failed</option>
        </select>
      </div>
    </div>

    <div v-if="schedules.data.length === 0" class="text-center bg-white rounded-lg shadow-md border border-gray-100 p-12">
      <h3 class="mt-2 text-sm font-medium text-gray-900">
        No inspections found
      </h3>
      <p class="mt-1 text-sm text-gray-500">
        Try adjusting your search or filter.
      </p>
    </div>

    <div v-else class="space-y-4">
      <div v-for="schedule in schedules.data" :key="schedule.id" 
           class="bg-white rounded-lg shadow-md border border-gray-100 p-5">
        
        <div class="flex items-start space-x-4">
          
          <div class="flex-shrink-0 h-16 w-16 rounded-full overflow-hidden border border-gray-200">
            <img
              v-if="schedule.driver.profile_photo_url"
              :src="schedule.driver.profile_photo_url"
              :alt="schedule.driver.first_name + ' Photo'"
              class="h-full w-full object-cover"
            />
            <div v-else class="h-full w-full bg-orange-100 flex items-center justify-center">
              <span class="text-3xl font-bold text-orange-500">
                {{ getDriverInitial(schedule.driver) }}
              </span>
            </div>
          </div>

          <div class="flex-grow min-w-0">
            <div class="flex justify-between items-start">
              <h3 class="text-lg font-bold text-gray-900 truncate">
                {{ schedule.driver.first_name }} {{ schedule.driver.last_name }}
              </h3>
              <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full flex-shrink-0"
                    :class="getStatusInfo(schedule).class">
                {{ getStatusInfo(schedule).text }}
              </span>
            </div>
            <div class="mt-1 text-sm text-gray-600">
              <span>{{ schedule.permit?.type ? (schedule.permit.type.charAt(0).toUpperCase() + schedule.permit.type.slice(1) + ' Application') : 'N/A' }}</span>
            </div>
            <div class="flex justify-between items-center mt-4">
              <div class="flex items-center space-x-4 text-sm text-gray-600 truncate">
                <div class="flex items-center flex-shrink-0">
                  <i class="far fa-clock text-gray-400 w-4"></i>
                  <span class="ml-1.5">{{ formatDateTime(schedule.scheduled_at) }}</span>
                </div>
                <div class="flex items-center truncate">
                  <i class="fas fa-map-marker-alt text-gray-400 w-4 flex-shrink-0"></i>
                  <span class="ml-1.5 truncate">{{ schedule.place ?? 'N/A' }}</span>
                </div>
              </div>
              
              <Link 
                v-if="!schedule.result"
                :href="route('inspector.inspection.show', schedule.id)" 
                class="text-sm font-medium text-orange-600 hover:text-orange-700 flex-shrink-0 ml-4"
              >
                Start Inspection
              </Link>
              <button
                v-else
                @click="openResultModal(schedule)"
                type="button"
                class="text-sm font-medium text-orange-600 hover:text-red-700 flex-shrink-0 ml-4"
              >
                View Details
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div v-if="schedules.links.length > 3" class="mt-6 flex justify-center space-x-1">
    </div>

    <div v-if="showResultModal && selectedInspection" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen p-4">
        
        <div class="fixed inset-0 bg-black bg-opacity-50" @click="closeModal"></div>
        
        <div class="bg-white rounded-lg shadow-xl w-full max-w-lg z-10">
          
          <div class="p-5 border-b flex justify-between items-center">
            <h3 class="text-xl font-bold">Inspection Result</h3>
            <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
              <i class="fas fa-times fa-lg"></i>
            </button>
          </div>

          <div class="p-6 max-h-[70vh] overflow-y-auto">
            
            <div class="flex items-center space-x-4 mb-6">
              <div class="flex-shrink-0 h-16 w-16 rounded-full overflow-hidden border border-gray-200">
                <img
                  v-if="selectedInspection.driver.profile_photo_url"
                  :src="selectedInspection.driver.profile_photo_url"
                  :alt="selectedInspection.driver.first_name + ' Photo'"
                  class="h-full w-full object-cover"
                />
                <div v-else class="h-full w-full bg-orange-100 flex items-center justify-center">
                  <span class="text-3xl font-bold text-orange-500">
                    {{ getDriverInitial(selectedInspection.driver) }}
                  </span>
                </div>
              </div>
              <div>
                <h3 class="text-lg font-bold text-gray-900">
                  {{ selectedInspection.driver.first_name }} {{ selectedInspection.driver.last_name }}
                </h3>
                <p class="text-sm text-gray-600">
                  {{ selectedInspection.permit?.type ? (selectedInspection.permit.type.charAt(0).toUpperCase() + selectedInspection.permit.type.slice(1) + ' Application') : 'N/A' }}
                </p>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-y-4 gap-x-2 mb-6">
              <div>
                <p class="text-sm text-gray-500">Scheduled On</p>
                <p class="font-medium text-gray-800">{{ formatDateTime(selectedInspection.scheduled_at) }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Location</p>
                <p class="font-medium text-gray-800">{{ selectedInspection.place }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Overall Result</p>
                <span
                  class="px-3 py-1 text-sm font-bold rounded-full"
                  :class="{
                    'bg-green-100 text-green-800': selectedInspection.result.result === 'pass',
                    'bg-red-100 text-red-800': selectedInspection.result.result === 'fail',
                  }"
                >
                  {{ selectedInspection.result.result.toUpperCase() }}
                </span>
              </div>
              <div>
                <p class="text-sm text-gray-500">Submitted On</p>
                <p class="font-medium text-gray-800">{{ formatDateTime(selectedInspection.result.submitted_at) }}</p>
              </div>
            </div>
            
            <div class="space-y-4">
              <div>
                <p class="text-sm font-bold text-gray-700 mb-1">Inspector's Notes</p>
                <p class="text-base p-3 bg-gray-50 rounded-md border min-h-[50px] whitespace-pre-wrap">
                  {{ selectedInspection.result.notes || 'No notes provided.' }}
                </p>
              </div>

              <div>
                <p class="text-sm font-bold text-gray-700 mb-2">Checklist Details</p>
                
                <div v-if="!selectedInspection.result.checklist" class="text-gray-500 text-sm p-3 bg-gray-50 rounded-md border">
                  Checklist data is unavailable for this record.
                </div>
                
                <div v-else class="space-y-3">
                  <div 
                    v-for="item in checklistItems" 
                    :key="item.key"
                    class="flex items-center text-base"
                  >
                    <i 
                      class="fas w-5 text-center"
                      :class="{
                        'fa-check-circle text-green-500': selectedInspection.result.checklist[item.key] === true,
                        'fa-times-circle text-red-500': selectedInspection.result.checklist[item.key] === false,
                        'fa-minus-circle text-gray-400': selectedInspection.result.checklist[item.key] === null // For items not marked
                      }"
                    ></i>
                    <span class="ml-3 text-gray-800">{{ item.label }}</span>
                  </div>
                </div>
              </div>
              </div>

          </div>

          <div class="p-4 bg-gray-50 border-t text-right">
            <button
              @click="closeModal"
              type="button"
              class="px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-md hover:bg-gray-700"
            >
              Close
            </button>
          </div>
        </div>
      </div>
    </div>
    
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import InspectorLayout from '@/Layouts/InspectorLayout.vue';
import { throttle } from 'lodash';

defineOptions({ layout: InspectorLayout });

const props = defineProps({
  schedules: Object,
  filters: Object, 
});

// --- Modal State ---
const showResultModal = ref(false);
const selectedInspection = ref(null);

const openResultModal = (schedule) => {
  selectedInspection.value = schedule;
  showResultModal.value = true;
};

const closeModal = () => {
  showResultModal.value = false;
  selectedInspection.value = null;
};

// --- Checklist Items (for modal) ---
const checklistItems = [
    { key: 'drivers_license', label: "Driver's License" },
    { key: 'vehicle_color_orange', label: "Vehicle color = Orange" },
    { key: 'signal_left', label: "Signal light left" },
    { key: 'signal_right', label: "Signal light right" },
    { key: 'brake_light', label: "Brake light" },
    { key: 'side_mirror_left', label: "Side mirror left" },
    { key: 'side_mirror_right', label: "Side mirror right" },
    { key: 'tail_light', label: "Tail light" },
    { key: 'or_cr', label: "O.R. & C.R" },
];

// --- Search & Filter State ---
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');

watch([search, status], throttle(() => {
  router.get(route('inspector.inspections.index'), {
    search: search.value,
    status: status.value,
  }, {
    preserveState: true,
    replace: true,
  });
}, 300)); 


// --- Helper Functions ---

/**
 * Helper function to format the full date and time.
 */
const formatDateTime = (dateTimeString) => {
  if (!dateTimeString) return 'N/A';
  try {
    const date = new Date(dateTimeString);
    return date.toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      hour12: true,
    });
  } catch (e) {
    return dateTimeString;
  }
};

/**
 * Helper to manage status logic in one place.
 */
const getStatusInfo = (schedule) => {
  if (schedule.result) {
    if (schedule.result.result === 'pass') {
      return { text: 'Passed', class: 'bg-green-100 text-green-800' };
    }
    if (schedule.result.result === 'fail') {
      return { text: 'Failed', class: 'bg-red-100 text-red-800' };
    }
  }
  if (schedule.status === 'confirmed') {
    return { text: 'Confirmed', class: 'bg-blue-100 text-blue-800' };
  }
  if (schedule.status === 'pending' || schedule.status === 'scheduled' || schedule.status === 'rescheduled') {
     return { text: 'Upcoming', class: 'bg-yellow-100 text-yellow-800' };
  }
  
  return { 
    text: schedule.status.charAt(0).toUpperCase() + schedule.status.slice(1), 
    class: 'bg-gray-100 text-gray-800' 
  };
};

/**
 * Helper to generate a single initial for the fallback.
 */
const getDriverInitial = (driver) => {
  if (!driver?.first_name) return '?';
  return driver.first_name[0].toUpperCase();
};
</script>