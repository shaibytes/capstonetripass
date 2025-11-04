<template>
  <AdminLayout>
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Booking Logs</h1>
      <p class="mt-1 text-gray-500">View the history of all completed and cancelled rides.</p>
    </div>

    <div v-if="$page.props.flash?.success" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
        {{ $page.props.flash.success }}
    </div>
    <div v-if="$page.props.flash?.error" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
        {{ $page.props.flash.error }}
    </div>

    <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6">
      <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        
        <div class="relative flex-grow">
          <input
            v-model="search"
            type="text"
            placeholder="Search by driver or passenger name..."
            class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
          />
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
        </div>
        
        <div class="flex-shrink-0">
          <select v-model="filterStatus" id="status" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
            <option value="all">All Statuses</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
            <option value="ongoing">Ongoing</option>
            <option value="pending">Pending/Offered</option>
          </select>
        </div>
        
        <div class="flex-shrink-0">
            <button @click="clearFilters" class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                <i class="fas fa-times mr-1"></i> Clear Filters
            </button>
        </div>
      </div>
    </div>
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Passenger</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & <br> Time</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pick-up Location</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Destination</th>
              <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Fare</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="!bookings || filteredBookings.length === 0">
               <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                   <span v-if="!bookings || bookings.data.length === 0">No booking logs found.</span>
                   <span v-else>No bookings match your current filters.</span>
               </td>
            </tr>
            <tr v-for="booking in filteredBookings" :key="booking.id">
              <td class="px-3 py-4">
                <div v-if="booking.driver_name.trim()" class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <img v-if="booking.driver_photo_url" class="h-10 w-10 rounded-full object-cover" :src="booking.driver_photo_url" :alt="booking.driver_name">
                    <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                      {{ booking.driver_initial }}
                    </div>
                  </div>
                  <div class="ml-2"> <div class="text-sm font-medium text-gray-900">{{ booking.driver_name }}</div>
                  </div>
                </div>
                 <div v-else class="text-sm text-gray-500 italic">N/A</div>
              </td>
              <td class="px-3 py-4">
                  <div v-if="booking.passenger_name.trim()" class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <img v-if="booking.passenger_photo_url" class="h-10 w-10 rounded-full object-cover" :src="booking.passenger_photo_url" :alt="booking.passenger_name">
                      <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                        {{ booking.passenger_initial }}
                      </div>
                    </div>
                    <div class="ml-2"> <div class="text-sm font-medium text-gray-900">{{ booking.passenger_name }}</div>
                    </div>
                  </div>
                  <div v-else class="text-sm text-gray-500 italic">N/A</div>
              </td>
              
              <td class="px-3 py-4 text-sm text-gray-500 max-w-date-fixed"> 
                  {{ booking.scheduled_at_formatted || 'N/A' }}
              </td>
              
              <td class="px-6 py-4 text-sm text-gray-500 max-w-location-fixed truncate" :title="booking.pickup_address">{{ booking.pickup_address || 'N/A' }}</td>
              <td class="px-6 py-4 text-sm text-gray-500 max-w-location-fixed truncate" :title="booking.dropoff_address">{{ booking.dropoff_address || 'N/A' }}</td>
              
               <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold text-right">{{ booking.fare_formatted }}</td>
               <td class="px-6 py-4 whitespace-nowrap">
                 <span :class="statusClass(booking.status)" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                    {{ booking.status ? booking.status.replace(/_/g, ' ') : 'Unknown' }}
                 </span>
               </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="bookings && bookings.links.length > 3" class="p-4 border-t">
        <div class="flex flex-wrap justify-center space-x-1">
          <template v-for="(link, index) in bookings.links" :key="index">
            <span
              v-if="!link.url"
              v-html="link.label"
              class="px-3 py-1 text-sm rounded-md text-gray-400 cursor-not-allowed"
            />
            <Link
              v-else
              :href="link.url"
              v-html="link.label"
              class="px-3 py-1 text-sm rounded-md"
              :class="{
                'bg-orange-500 text-white': link.active,
                'text-gray-700 hover:bg-gray-100': !link.active
              }"
              preserve-scroll
              preserve-state
            />
          </template>
        </div>
      </div>

    </div>
  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue'; 

const props = defineProps({
  bookings: Object,
});

// --- Client-Side Filter State and Logic (UNCHANGED) ---
const search = ref('');
const filterStatus = ref('all');

const rawBookings = computed(() => props.bookings?.data || []);

const filteredBookings = computed(() => {
    const searchLower = search.value.toLowerCase();
    
    return rawBookings.value.filter(booking => {
        const matchesSearch = (
            (booking.driver_name && booking.driver_name.toLowerCase().includes(searchLower)) ||
            (booking.passenger_name && booking.passenger_name.toLowerCase().includes(searchLower))
        );
        const status = booking.status || 'unknown';
        const matchesStatus = filterStatus.value === 'all' || isStatusGroupMatch(status, filterStatus.value);
        return matchesSearch && matchesStatus;
    });
});

const isStatusGroupMatch = (status, filterValue) => {
    switch (filterValue) {
        case 'completed':
            return status === 'completed';
        case 'cancelled':
            return ['cancelled_by_passenger', 'cancelled_by_driver', 'rejected'].includes(status);
        case 'ongoing':
            return ['accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination'].includes(status);
        case 'pending':
            return ['pending', 'offered', 'unassigned'].includes(status);
        default:
            return true;
    }
};

const clearFilters = () => {
    search.value = '';
    filterStatus.value = 'all';
};
// --- End Client-Side Filter State and Logic ---


const statusClass = (status) => {
     switch (status) {
        case 'pending': case 'offered': case 'unassigned':
            return 'bg-yellow-100 text-yellow-800';
        case 'accepted': case 'scheduled': case 'en_route_pickup': case 'arrived_pickup':
            return 'bg-blue-100 text-blue-800';
        case 'ongoing': case 'arrived_destination':
             return 'bg-indigo-100 text-indigo-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'cancelled_by_passenger': case 'cancelled_by_driver': case 'rejected':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};
</script>

<style scoped>
/* Define custom widths for better table balance */

/* 1. Date/Time Column: Ensure enough space for the date to wrap neatly (e.g., 10rem / 160px) */
.max-w-date-fixed { max-width: 10rem; }

/* 2. Location Columns: Slightly reduced width for pickup/dropoff */
.max-w-location-fixed { max-width: 14rem; } 
</style>