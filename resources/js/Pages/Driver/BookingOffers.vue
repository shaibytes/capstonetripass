<template>
  <DriverLayout>
    <Head title="Booking Offers" />

    <div class="max-w-4xl mx-auto p-4 sm:p-6 lg:p-8">
      <h1 class="text-3xl font-bold text-gray-800 mb-6">New Booking Offers</h1>

      <div v-if="offers.length === 0" class="text-center bg-white p-8 rounded-xl shadow-md">
        <i class="fas fa-bell-slash text-4xl text-gray-400 mb-4"></i>
        <p class="text-gray-600">You have no new booking offers at the moment.</p>
        <p class="text-sm text-gray-500 mt-1">Ensure you are marked as "Available" on your dashboard to receive offers.</p>
      </div>

      <div v-else class="space-y-4">
        <div v-for="offer in offers" :key="offer.id" class="bg-white p-4 sm:p-6 rounded-xl shadow-md border border-gray-100 hover:shadow-lg transition-shadow duration-200">
          <div class="mb-3">
             <p class="text-xs text-gray-500 uppercase font-semibold">Booking #{{ offer.id }}</p>
             <p class="font-semibold text-gray-800">
                <span class="text-gray-600">From:</span> {{ offer.pickup_address }}
             </p>
             <p class="font-semibold text-gray-800">
                <span class="text-gray-600">To:</span> {{ offer.dropoff_address }}
             </p>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm mb-4 border-t pt-3">
             <div>
                <p class="text-xs text-gray-500 uppercase">Scheduled</p>
                <p class="font-medium text-gray-700">{{ formatDisplayDate(offer.scheduled_at) }}</p>
             </div>
             <div>
                <p class="text-xs text-gray-500 uppercase">Fare</p>
                <p class="font-medium text-gray-700">₱{{ offer.fare }}</p>
             </div>
              <div>
                <p class="text-xs text-gray-500 uppercase">Distance</p>
                <p class="font-medium text-gray-700">{{ offer.distance_km }} km</p>
             </div>
             <div>
                <p class="text-xs text-gray-500 uppercase">Seats</p>
                <p class="font-medium text-gray-700">{{ offer.seats }}</p>
             </div>
             <div class="col-span-2 sm:col-span-1">
                <p class="text-xs text-gray-500 uppercase">Passenger</p>
                <p class="font-medium text-gray-700">{{ offer.passenger?.first_name || 'N/A' }} {{ offer.passenger?.last_name || '' }}</p>
                </div>
          </div>

          <div class="flex gap-3 mt-4 border-t pt-4">
             <button
               @click="acceptOffer(offer.id)"
               :disabled="isProcessing === offer.id"
               class="flex-1 inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50"
             >
                <i class="fas fa-check mr-2"></i> Accept
             </button>
             <button
                @click="rejectOffer(offer.id)"
               :disabled="isProcessing === offer.id"
               class="flex-1 inline-flex justify-center items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
             >
                <i class="fas fa-times mr-2"></i> Reject
             </button>
          </div>
          <p v-if="formErrors[offer.id]" class="mt-2 text-sm text-red-600">{{ formErrors[offer.id] }}</p>

        </div>
      </div>

    </div>
  </DriverLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import DriverLayout from '@/Layouts/DriverLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3'; // Import router
import { format } from 'date-fns';

const props = defineProps({
    offers: Array,
});

// State for button disabling and error display
const isProcessing = ref(null); // Holds the ID of the offer being processed
const formErrors = reactive({}); // Holds errors per offer ID

// --- Date Formatting ---
const formatDisplayDate = (dateString) => {
    if (!dateString) return 'N/A';
    try {
        return format(new Date(dateString), 'MMM d, h:mm a'); // Format for offers page
    } catch (e) {
        return 'Invalid Date';
    }
};

// --- TODO: Implement Accept/Reject Functions ---
const acceptOffer = (bookingId) => {
    console.log("Accepting offer:", bookingId);
    isProcessing.value = bookingId;
    formErrors[bookingId] = null; // Clear previous errors
    router.post(route('driver.booking.accept', bookingId), {}, {
         preserveScroll: true,
         onSuccess: () => {
             // Offer accepted, page will refresh via controller/Inertia
             console.log('Offer accepted successfully');
         },
         onError: (errors) => {
            formErrors[bookingId] = errors.error || 'Failed to accept offer.';
             console.error('Accept Error:', errors);
         },
         onFinish: () => {
             isProcessing.value = null;
         }
    });
};

const rejectOffer = (bookingId) => {
    console.log("Rejecting offer:", bookingId);
     isProcessing.value = bookingId;
     formErrors[bookingId] = null; // Clear previous errors
     router.post(route('driver.booking.reject', bookingId), {}, {
         preserveScroll: true,
         onSuccess: () => {
            // Offer rejected, page will refresh via controller/Inertia
             console.log('Offer rejected successfully');
         },
         onError: (errors) => {
             formErrors[bookingId] = errors.error || 'Failed to reject offer.';
             console.error('Reject Error:', errors);
         },
          onFinish: () => {
             isProcessing.value = null;
         }
     });
};
</script>