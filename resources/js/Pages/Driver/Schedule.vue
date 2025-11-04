<template>
  <DriverLayout>
    <Head title="My Schedule" />

    <div class="max-w-4xl mx-auto p-4 sm:p-6 lg:p-8">
      
      <div v-if="hasActiveRide" class="mb-6">
          <Link :href="route('driver.ride.active')" class="block w-full p-4 text-center bg-gradient-to-r from-orange-500 to-red-600 text-white font-bold rounded-xl shadow-lg hover:scale-105 transition-transform">
              <i class="fas fa-exclamation-circle animate-pulse mr-2"></i>
              You have an active ride! Tap to view.
          </Link>
      </div>

     

      <h2 class="text-xl font-bold text-gray-800 mb-4">Upcoming Rides</h2>
      
      <div v-if="upcomingRides.length === 0" class="text-center bg-white p-8 rounded-xl shadow-md">
        <i class="fas fa-calendar-times text-4xl text-gray-400 mb-4"></i>
        <p class="text-gray-600">You have no upcoming rides scheduled.</p>
      </div>

      <div v-else class="space-y-4">
        <div v-for="booking in upcomingRides" :key="booking.id" class="bg-white p-4 sm:p-6 rounded-xl shadow-md border border-gray-100">
          
          <div class="mb-3">
              <p class="text-xs text-gray-500 uppercase font-semibold">Booking #{{ booking.id }}</p>
              
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                  <p class="text-lg font-semibold text-gray-900">
                      <span class="text-base font-medium text-gray-600">Passenger:</span> {{ booking.passenger?.first_name || 'N/A' }} {{ booking.passenger?.last_name || '' }}
                  </p>
                  
                  <span :class="statusClass(booking.status)" class="flex-shrink-0 px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                      {{ booking.status.replace('_', ' ') }}
                  </span>
              </div>
          </div>
          <div class="border-t pt-3 space-y-2 text-sm">
              <div class="flex items-start">
                  <i class="fas fa-map-marker-alt w-4 mt-0.5 text-green-500 mr-2 flex-shrink-0"></i>
                  <span class="text-gray-700 font-medium">{{ booking.pickup_address }}</span>
              </div>
              <div class="flex items-center text-gray-600">
                  <i class="far fa-calendar-alt w-4 text-gray-400 mr-2"></i>
                  <span>{{ formatDisplayDate(booking.scheduled_at) }}</span>
              </div>
          </div>

          <div class="flex gap-3 mt-4 border-t pt-4">
            <Link 
                :href="route('driver.ride.active')" 
                class="flex-1 inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700"
            >
              Start This Ride
            </Link>
          </div>
        </div>
      </div>
      
      <h2 class="text-xl font-bold text-gray-800 mt-8 mb-4">Completed Rides</h2>

      <div v-if="pastRides.length === 0" class="text-center bg-white p-8 rounded-xl shadow-md">
        <i class="fas fa-history text-4xl text-gray-400 mb-4"></i>
        <p class="text-gray-600">You have no completed ride history yet.</p>
      </div>

      <div v-else class="space-y-4">
        <div v-for="booking in pastRides" :key="booking.id" class="bg-white p-4 sm:p-6 rounded-xl shadow-md border border-gray-100">
          
          <div class="mb-3">
              <p class="text-xs text-gray-500 uppercase font-semibold">Booking #{{ booking.id }}</p>
              
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                  <p class="text-lg font-semibold text-gray-900">
                      <span class="text-base font-medium text-gray-600">Passenger:</span> {{ booking.passenger?.first_name || 'N/A' }} {{ booking.passenger?.last_name || '' }}
                  </p>
                  
                  <span :class="statusClass(booking.status)" class="flex-shrink-0 px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                      {{ booking.status.replace('_', ' ') }}
                  </span>
              </div>
          </div>
          <div class="border-t pt-3 space-y-2 text-sm">
              <div class="flex items-start">
                  <i class="fas fa-map-marker-alt w-4 mt-0.5 text-green-500 mr-2 flex-shrink-0"></i>
                  <span class="text-gray-700">{{ booking.pickup_address }}</span>
              </div>
              <div class="flex items-start">
                  <i class="fas fa-flag-checkered w-4 mt-0.5 text-red-500 mr-2 flex-shrink-0"></i>
                  <span class="text-gray-700">{{ booking.dropoff_address || 'N/A' }}</span>
              </div>
              <div class="flex items-center text-gray-600">
                  <i class="far fa-calendar-check w-4 text-gray-400 mr-2"></i>
                  <span>{{ formatDisplayDate(booking.completed_at || booking.created_at) }}</span>
              </div>
          </div>
          
          <div class="mt-4 border-t pt-4 text-right">
            <p v-if="booking.status === 'completed'" class="text-lg font-bold text-gray-800">
              Fare: ₱{{ booking.fare || '0.00' }}
            </p>
              <p v-if="booking.status === 'cancelled'" class="text-lg font-bold text-red-600">
              Ride Cancelled
            </p>
          </div>

        </div>
      </div>
      
    </div>
  </DriverLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import DriverLayout from '@/Layouts/DriverLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
// === Import date-fns helper ===
import { format } from 'date-fns';

const props = defineProps({
    // === PROPS UPDATED ===
    upcomingRides: Array,
    pastRides: Array,
    // =====================
    hasActiveRide: Boolean,
    summary: Object,
});

// === ALL FILTERING LOGIC REMOVED ===

// --- Date Formatting ---
const formatDisplayDate = (dateString) => {
    if (!dateString) return 'N/A';
    try { return format(new Date(dateString), 'MMM d, h:mm a'); }
    catch (e) { return 'Invalid Date'; }
};

// --- Status Styling (Updated) ---
const statusClass = (status) => {
    switch (status) {
        case 'accepted':
        case 'scheduled':
            return 'bg-blue-100 text-blue-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'cancelled':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};
</script>