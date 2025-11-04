<template>
  <div>
    <div class="mb-8">
      <p class="text-md text-gray-600">{{ greeting }},</p>
      <h1 class="text-2xl font-bold">
        <span class="bg-clip-text text-transparent bg-gradient-to-r from-orange-500 to-red-600">
          Inspector {{ inspectorFirstName }}!
        </span>
      </h1>
    </div>

    <div class="mb-8">
      <h2 class="text-xl font-bold text-gray-800">Today's Summary</h2>
      <p class="mt-1 text-sm text-gray-500">Here's your overview for today.</p>

      <div class="grid grid-cols-2 gap-4 mt-4 sm:grid-cols-4">
        <div class="bg-white p-4 rounded-lg shadow-md border border-gray-100 flex items-center justify-between">
          <div>
            <p class="text-2xl font-bold text-gray-800">{{ liveStats.total }}</p>
            <p class="text-sm text-gray-500">Total Today</p>
          </div>
          <div class="flex items-center justify-center h-10 w-10 bg-gray-100 rounded-full">
            <i class="fas fa-clipboard-list text-lg text-gray-500"></i>
          </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-md border border-gray-100 flex items-center justify-between">
          <div>
            <p class="text-2xl font-bold text-green-600">{{ liveStats.passed }}</p>
            <p class="text-sm text-gray-500">Passed</p>
          </div>
          <div class="flex items-center justify-center h-10 w-10 bg-green-100 rounded-full">
            <i class="fas fa-check-circle text-lg text-green-600"></i>
          </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-md border border-gray-100 flex items-center justify-between">
          <div>
            <p class="text-2xl font-bold text-red-600">{{ liveStats.failed }}</p>
            <p class="text-sm text-gray-500">Failed</p>
          </div>
          <div class="flex items-center justify-center h-10 w-10 bg-red-100 rounded-full">
            <i class="fas fa-times-circle text-lg text-red-600"></i>
          </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-md border border-gray-100 flex items-center justify-between">
          <div>
            <p class="text-2xl font-bold text-blue-600">{{ liveStats.pending }}</p>
            <p class="text-sm text-gray-500">Pending</p>
          </div>
          <div class="flex items-center justify-center h-10 w-10 bg-blue-100 rounded-full">
            <i class="fas fa-clock text-lg text-blue-600"></i>
          </div>
        </div>
      </div>
    </div>

    <div>
      <h2 class="text-xl font-bold text-gray-800 mb-4">Upcoming Inspections</h2>
      
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div 
          v-for="inspection in liveInspections" 
          :key="inspection.id"
          class="bg-white p-5 rounded-lg shadow-md border border-gray-100 flex flex-col"
        >
          <div class="flex justify-between items-start mb-3">
            
            <div class="flex items-center space-x-3">
              
              <div class="flex-shrink-0 h-12 w-12 rounded-full overflow-hidden border-2 border-gray-200">
                <img
                  v-if="inspection.driver_profile_photo_url"
                  :src="inspection.driver_profile_photo_url"
                  :alt="inspection.driver_name + ' Photo'"
                  class="h-full w-full object-cover"
                />
                <div v-else class="h-full w-full bg-orange-100 flex items-center justify-center">
                  <span class="text-xl font-bold text-orange-500">
                    {{ inspection.driver_initial }}
                  </span>
                </div>
              </div>
              
              <div>
                <h3 class="font-bold text-lg text-gray-900">{{ inspection.driver_name }}</h3>
              </div>
            </div>

            <span class="text-xs font-medium bg-yellow-100 text-yellow-800 px-2.5 py-1 rounded-full capitalize">
              {{ inspection.status }}
            </span>
          </div>
          <div class="space-y-2 mb-4">
            <div class="flex items-center text-sm text-gray-600">
              <i class="fas fa-calendar-alt w-5 text-gray-400 mr-2"></i>
              <span>{{ inspection.scheduled_at_formatted }}</span>
            </div>
            <div class="flex items-center text-sm text-gray-600">
              <i class="fas fa-map-marker-alt w-5 text-gray-400 mr-2"></i>
              <span>{{ inspection.place }}</span>
            </div>
          </div>

          <Link 
            :href="route('inspector.inspection.show', inspection.id)"
            class="block w-full text-center bg-orange-500 text-white font-bold py-3 px-4 rounded-lg hover:bg-orange-600 transition-colors mt-auto"
          >
            View Details
          </Link>
        </div>

        <div v-if="liveInspections.length === 0" class="col-span-1 md:col-span-2">
          <div class="bg-white text-center p-8 rounded-lg shadow-md border border-gray-100">
            <i class="fas fa-check-circle text-4xl text-green-500 mb-3"></i>
            <h3 class="font-bold text-lg text-gray-800">All Caught Up!</h3>
            <p class="text-gray-500">You have no pending inspections.</p>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, onMounted, onUnmounted } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import InspectorLayout from '@/Layouts/InspectorLayout.vue';
import axios from 'axios';

defineOptions({ layout: InspectorLayout });

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({ total: 0, passed: 0, failed: 0, pending: 0 }),
  },
  upcomingInspections: {
    type: Array,
    default: () => [],
  },
});

const liveStats = reactive(props.stats);
const liveInspections = reactive(props.upcomingInspections);
const isLoading = ref(false);
let intervalId = null;

const refreshStats = () => {
  isLoading.value = true;
  axios.get(route('inspector.stats'))
    .then(response => {
      Object.assign(liveStats, response.data.stats); 
      liveInspections.length = 0;
      liveInspections.push(...response.data.upcomingInspections);
    })
    .catch(error => {
      console.error("Error fetching stats:", error);
    })
    .finally(() => {
      isLoading.value = false;
    });
};

onMounted(() => {
  intervalId = setInterval(refreshStats, 10000);
});

onUnmounted(() => {
  clearInterval(intervalId);
});

const greeting = computed(() => {
  const hour = new Date().getHours();
  if (hour < 12) {
    return 'Good morning';
  } else if (hour < 18) {
    return 'Good afternoon';
  } else {
    return 'Good evening';
  }
});

const inspectorFirstName = computed(() => {
  return usePage().props.auth.user?.inspector?.first_name ?? 'User';
});

// --- ✅ REMOVED: The handleImageError function is no longer needed. ---
</script>