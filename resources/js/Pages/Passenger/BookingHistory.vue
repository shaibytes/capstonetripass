<template>
  <PassengerLayout>

    <template #full_width_header>
      <div class="-mt-16">
        
        <div class="bg-orange-50 pt-20 pb-8">
          
          <div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8">
            
            <h1 class="text-3xl font-bold text-gray-800 mb-6">My Bookings</h1>

            <div v-if="bookings.length >= 0">
                <div class="w-full max-w-xs mx-auto p-1 flex bg-orange-50 rounded-lg">
                    <button
                        @click="selectedTab = 'active'"
                        :class="[
                            selectedTab === 'active'
                                ? 'bg-white shadow'
                                : 'text-orange-700 hover:bg-orange-50',
                            'w-1/2 rounded-md py-2 font-semibold text-sm transition-all'
                        ]"
                        :style="selectedTab === 'active' ? { color: '#f53300' } : {}"
                    >
                        Rides
                    </button>
                    <button
                        @click="selectedTab = 'history'"
                        :class="[
                            selectedTab === 'history'
                                ? 'bg-white shadow'
                                : 'text-orange-700 hover:bg-orange-200',
                            'w-1/2 rounded-md py-2 font-semibold text-sm transition-all'
                        ]"
                        :style="selectedTab === 'history' ? { color: '#f53300' } : {}"
                    >
                        History
                    </button>
                </div>
            </div>

          </div>
        </div>
      </div>
    </template>
    <div class="max-w-4xl mx-auto p-4 sm:p-6 lg:p-8">
      
      <div v-if="bookings.length === 0" class="text-center bg-white p-8 rounded-xl shadow-md">
        <i class="fas fa-history text-4xl text-gray-400 mb-4"></i>
        <p class="text-gray-600">You haven't made any bookings yet.</p>
      </div>

      <div v-else>
        
        <div>
          <div v-if="currentBookings.length > 0" class="space-y-4">
            
            <div
              v-for="booking in currentBookings"
              :key="booking.id"
              class="bg-white p-4 rounded-xl shadow-md border border-gray-100" 
            >
              <div class="flex justify-between items-center gap-4 mb-2.5"> 
                  <p class="text-sm font-semibold text-gray-800 truncate">
                      {{ formatDisplayDate(booking.scheduled_at || booking.created_at) }}
                  </p>
                  <span 
                    :class="displayStatusClass(booking.status)" 
                    class="flex-shrink-0 px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full capitalize"
                  >
                      {{ displayStatusText(booking.status) }}
                  </span>
              </div>

              <div class="space-y-2.5 mb-2.5">
                <div class="flex items-start gap-3">
                  <i class="fas fa-motorcycle text-green-500 w-4 text-center mt-1"></i>
                  <div>
                    <p class="text-xs font-medium text-gray-500">Pickup</p>
                    <p class="text-sm text-gray-800" :title="booking.pickup_address">
                      {{ booking.pickup_address }}
                    </p>
                  </div>
                </div>
                <div class="flex items-start gap-3">
                  <i class="fas fa-location-dot text-orange-500 w-4 text-center mt-1"></i>
                  <div>
                    <p class="text-xs font-medium text-gray-500">Destination</p>
                    <p class="text-sm text-gray-800" :title="booking.dropoff_address">
                      {{ booking.dropoff_address }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="border-t pt-2.5 flex justify-end items-center text-sm">
                  <Link
                      :href="route('passenger.booking.show', booking.id)"
                      class="font-medium hover:underline"
                      style="color: #f53300;"
                  >
                      View Details &rarr;
                  </Link>
              </div>
            </div>
          </div>

          <div v-else class="text-center bg-white p-8 rounded-xl shadow-md">
            <i class="fas fa-folder-open text-4xl text-gray-400 mb-4"></i>
            <p class="text-gray-600">
              {{ selectedTab === 'active' ? 'You have no active bookings.' : 'You have no past bookings.' }}
            </p>
          </div>
        </div>
      </div>

    </div>
  </PassengerLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import PassengerLayout from '@/Layouts/PassengerLayout.vue';
import { Link } from '@inertiajs/vue3';
import { format } from 'date-fns';

const props = defineProps({
    bookings: Array,
});

// --- Tab Logic ---
const selectedTab = ref('active'); 

const activeBookings = computed(() => {
    const activeStatuses = ['pending', 'unassigned', 'rejected', 'scheduled', 'accepted', 'ongoing'];
    return props.bookings
        .filter(b => activeStatuses.includes(b.status))
        .sort((a, b) => new Date(b.scheduled_at || b.created_at) - new Date(a.scheduled_at || a.created_at));
});

const pastBookings = computed(() => {
    const pastStatuses = ['completed', 'cancelled_by_passenger', 'cancelled_by_driver'];
    return props.bookings
        .filter(b => pastStatuses.includes(b.status))
        .sort((a, b) => new Date(b.scheduled_at || b.created_at) - new Date(a.scheduled_at || a.created_at));
});

const currentBookings = computed(() => {
    return selectedTab.value === 'active' ? activeBookings.value : pastBookings.value;
});
// --- End Tab Logic ---


// --- Status Display Logic (No change) ---
const displayStatusText = (status) => {
    switch (status) {
        case 'pending':
        case 'unassigned':
            return 'Pending';
        case 'scheduled':
            return 'Scheduled';
        case 'accepted':
            return 'Accepted';
        case 'ongoing':
            return 'Ongoing';
        case 'completed':
            return 'Completed';
        case 'cancelled_by_passenger':
            return 'Cancelled by You';
        case 'cancelled_by_driver':
            return 'Cancelled by Driver';
        case 'rejected':
            return 'Pending'; // Show rejected as Pending
        default:
            return status ? status.replace('_', ' ') : 'Unknown';
    }
};

const displayStatusClass = (status) => {
    // Determine class based on the *internal* status for consistency
     switch (status) {
        case 'pending':
        case 'unassigned':
        case 'rejected': // Show rejected as pending color
            return 'bg-orange-100 text-orange-800';
        case 'scheduled':
        case 'accepted':
            return 'bg-blue-100 text-blue-800';
        case 'ongoing':
            return 'bg-yellow-100 text-yellow-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'cancelled_by_passenger':
        case 'cancelled_by_driver':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};
// --- End Status Display Logic ---

// --- Date Formatting (No change) ---
const formatDisplayDate = (dateString) => {
    if (!dateString) return 'N/A';
    try {
        // Example format: Oct 25, 2025, 3:00 PM
        return format(new Date(dateString), 'MMM d, yyyy, h:mm a');
    } catch (e) {
        return 'Invalid Date';
    }
};
// --- End Date Formatting ---
</script>