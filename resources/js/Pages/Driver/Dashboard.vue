<template>
  <DriverLayout>
    
    <template #full_width_header>
<div class="-mt-16">
        <div class="bg-orange-50 px-4 sm:px-6 lg:px-8 pt-20 pb-8 ">
            
            <div class="max-w-7xl mx-auto space-y-6">
                
                <Link 
                    :href="route('driver.profile.show')" 
                    class="flex items-center space-x-4 group"
                >
                    <div class="flex-shrink-0">
                        <img 
                            v-if="profileData.photoUrl"
                            :src="profileData.photoUrl" 
                            alt="Profile" 
                            class="w-16 h-16 rounded-full object-cover border-4 border-white shadow-sm transition-transform group-hover:scale-105"
                        >
                        <div 
                            v-else 
                            class="w-16 h-16 rounded-full bg-orange-100 flex items-center justify-center border-4 border-white shadow-sm transition-transform group-hover:scale-105"
                        >
                            <span class="text-3xl font-bold text-orange-500">{{ profileData.initial }}</span>
                        </div>
                    </div>

                    <div>
                        <h1 class="text-xl font-bold text-orange-600">
                            {{ smartGreeting }}
                        </h1>
                        <h2 class="text-2xl font-bold text-gray-800 -mt-1">
                            {{ profileData.firstName }} {{ profileData.lastName }}
                        </h2>
                    </div>
                </Link>
                
                <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
                  <p class="px-5 text-xl font-bold">Here's your Summary</p>

                  <p class="px-5 text-sm font-small text-gray-500">Ready to make today productive on the road?</p>

                  <br></br>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="text-center">
                            <p class="text-xl font-bold text-gray-800">
                                {{ bannerStats.totalTrips }}
                            </p>
                            <p class="text-sm font-small text-gray-500">Total Trips</p>
                        </div>
                        <div class="text-center">
                            
                            <p class="text-xl font-bold text-gray-800 flex items-center justify-center">
                                {{ bannerStats.averageRating }}
                                <i class="fas fa-star text-yellow-400 ml-1 text-base"></i>
                            </p>
                            <p class="text-sm font-small text-gray-500">Rating</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xl font-bold text-gray-800">
                                ₱{{ bannerStats.monthlyIncome }}
                            </p>
                            <p class="text-sm font-small text-gray-500">This Month</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </template>

    <div class="py-6 space-y-6">
         <div 
            v-if="isDriverProfileIncomplete" 
            class="bg-yellow-50 border-l-4 border-yellow-200 text-yellow-800 p-4 rounded-lg shadow-md flex flex-col sm:flex-row items-center justify-between gap-4"
            role="alert"
        >
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle fa-lg mr-3 text-yellow-600"></i>
                <div>
                    <p class="font-bold">Please complete your profile</p>
                    <p class="text-sm">You must provide a contact number, address, and other details to get verified.</p>
                </div>
            </div>
            <Link
                :href="route('driver.profile.show')"
                class="flex-shrink-0 px-4 py-2 bg-yellow-500 text-white text-sm font-semibold rounded-md shadow hover:bg-yellow-600 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:ring-offset-2 transition w-full sm:w-auto text-center"
            >
                Go to Profile Settings
            </Link>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">

               
    


    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 space-y-6">

<div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100 space-y-4">
   <!-- Updated Header with "Verified" badge -->
<div class="flex justify-between items-center">
  <h2 class="text-xl font-bold text-gray-800">Permit Status</h2>
  <span 
    v-if="permit && permit.status === 'active'" 
    class="flex items-center text-sm font-semibold text-green-600"
  >
    <span class="h-2 w-2 rounded-full mr-1.5 bg-green-500"></span>
    
    Verified
  </span>
</div>

    <div v-if="!permit" class="text-center py-8">
        <i class="fas fa-file-alt text-5xl text-gray-300 mb-4"></i>
        <h3 class="font-semibold text-gray-700">No Permit Found</h3>
        <p class="text-sm text-gray-500 mt-1 mb-4">Apply for your first permit to get started.</p>
        <Link :href="route('driver.permit.apply')" class="inline-flex items-center px-6 py-2 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-lg shadow-md hover:scale-105 transition-transform">
            <i class="fas fa-plus-circle mr-2"></i> Apply Now
        </Link>
    </div>

    <div v-else class="space-y-4">
        <div class="flex justify-between items-center">
            <span
    class="px-3 py-1 text-sm font-semibold rounded-full capitalize flex items-center"
    :class="{
        'bg-green-100 text-green-700': permit.status === 'active',
        'bg-yellow-100 text-yellow-700': ['pending', 'approved'].includes(permit.status),
        'bg-blue-100 text-blue-700': ['scheduled', 'rescheduled'].includes(permit.status),
        'bg-lime-100 text-lime-700': permit.status === 'ready_for_verification',
        'bg-red-100 text-red-700': ['rejected', 'expired', 'failed'].includes(permit.status),
    }"
>
                {{ permit.status.replace('_', ' ') }}
            </span>
        </div>

        <div v-if="permit.status === 'active'" class="space-y-4">
            <div class="bg-green-50 p-4 rounded-lg flex items-center space-x-3">
                <div class="flex-shrink-0 bg-green-500 rounded-full h-8 w-8 flex items-center justify-center">
                    <i class="fas fa-check text-white"></i>
                </div>
                <p class="font-semibold text-green-800">Your permit to operate has been approved</p>
            </div>
            <div class="text-sm space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-500">Date Approved:</span>
                    <span class="font-semibold text-gray-800">{{ permit.approved_at }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Expiry Date:</span>
                    <span class="font-semibold text-gray-800">{{ permit.expiry_date }}</span>
                </div>
            </div>
            <button 
    @click="showPermitModal = true"
    type="button" 
    class="block w-full text-center px-4 py-2 bg-orange-50 text-orange-700 font-semibold rounded-lg hover:bg-orange-100"
>
    View Permit Details
</button>
        </div>

        <div v-else-if="permit.status === 'pending'" class="space-y-4">
            <div class="bg-yellow-50 p-4 rounded-lg flex items-center space-x-3">
                <i class="fas fa-hourglass-half text-yellow-500 text-2xl"></i>
                <div>
                    <p class="font-semibold text-yellow-800">Application Submitted</p>
                    <p class="text-sm text-yellow-700">Your documents are under review by the admin.</p>
                </div>
            </div>
        </div>

        <div v-else-if="permit.status === 'approved'" class="space-y-4">
            <div class="bg-yellow-50 p-4 rounded-lg flex items-center space-x-3">
                <i class="fas fa-file-check text-yellow-500 text-2xl"></i>
                <div>
                    <p class="font-semibold text-yellow-800">Documents Approved</p>
                    <p class="text-sm text-yellow-700">Awaiting inspection schedule from the admin.</p>
                </div>
            </div>
            <Link :href="route('driver.permit.status')" class="block w-full text-center px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200">
                Track Status
            </Link>
        </div>
            <div v-else-if="['scheduled', 'rescheduled'].includes(permit.status)" class="space-y-4">
              <div class="bg-blue-50 p-4 rounded-lg flex items-center space-x-3">
                  <i class="fas fa-calendar-alt text-blue-500 text-2xl"></i>
                  <div>
                      <p class="font-semibold text-blue-800">Inspection Scheduled</p>
                      <p v-if="permit.schedule" class="text-sm text-blue-700">
                          Your inspection is on <strong>{{ permit.schedule.date }}</strong>.
                      </p>
                  </div>
              </div>
              <button 
                  @click="showScheduleModal = true"
                  type="button" 
                  class="block w-full text-center px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200"
              >
                  View Details
              </button>
            </div>
        
        <div v-else-if="permit.status === 'ready_for_verification'" class="space-y-4">
    <div class="bg-lime-50 p-4 rounded-lg flex items-center space-x-3">
        <i class="fas fa-receipt text-lime-500 text-2xl"></i>
        <div>
            <p class="font-semibold text-lime-800">Inspection Passed</p>
            <p class="text-sm text-lime-700">Please proceed to the municipal hall for payment.</p>
        </div>
    </div>
    <button 
        @click="showPaymentModal = true"
        type="button" 
        class="block w-full text-center px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200"
    >
        View Payment Details
    </button>
</div>

        <div v-else-if="permit.status === 'failed'" class="space-y-4">
            <div class="bg-yellow-50 p-4 rounded-lg flex items-center space-x-3">
                <i class="fas fa-exclamation-triangle text-yellow-500 text-2xl"></i>
                <div>
                    <p class="font-semibold text-yellow-800">Inspection Failed</p>
                    <p class="text-sm text-yellow-700">Your vehicle did not pass inspection. Check details to proceed.</p>
                </div>
            </div>
            <Link :href="route('driver.permit.status')" class="block w-full text-center px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200">
                View Inspection Details
            </Link>
        </div>

        <div v-else-if="['rejected', 'expired'].includes(permit.status)" class="space-y-4">
            <div class="bg-red-50 p-4 rounded-lg flex items-center space-x-3">
                <i class="fas fa-times-circle text-red-500 text-2xl"></i>
                <div>
                    <p class="font-semibold text-red-800">
                        <span v-if="permit.status === 'rejected'">Application Rejected</span>
                        <span v-else>Permit Expired</span>
                    </p>
                    <p v-if="permit.status === 'rejected' && permit.rejection_reason" class="text-sm text-red-700">
                        Reason: {{ permit.rejection_reason }}
                    </p>
                    <p v-else class="text-sm text-red-700">
                        Please submit a new application to continue.
                    </p>
                </div>
            </div>
            <Link :href="route('driver.permit.apply')" class="inline-flex items-center justify-center w-full px-6 py-2 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-lg shadow-md hover:scale-105 transition-transform">
                <i class="fas fa-plus-circle mr-2"></i> 
                <span v-if="permit.status === 'rejected'">Apply Again</span>
                <span v-else>Renew Permit</span>
            </Link>
        </div>

    </div>
</div>

<div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100 space-y-4">

    <div v-if="isPermitActive" class="space-y-4">
        <div class="flex items-start sm:items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Booking Availability</h2>
                <p class="text-sm text-gray-500 mt-1">Set your status to start receiving ride requests.</p>
            </div>
            <div class="flex items-center space-x-3 flex-shrink-0 ml-4">
                <span class="font-semibold text-sm transition-colors" :class="{ 'text-green-600': isOnline, 'text-gray-500': !isOnline }">
                    {{ isOnline ? 'ONLINE' : 'OFFLINE' }}
                </span>
                <button @click="toggleStatus" role="switch" :aria-checked="isOnline" class="relative inline-flex h-7 w-14 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2" :class="isOnline ? 'bg-green-500' : 'bg-gray-300'">
                    <span aria-hidden="true" class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-lg ring-0 transition duration-200 ease-in-out" :class="isOnline ? 'translate-x-7' : 'translate-x-0'"></span>
                </button>
            </div>
        </div>
        
        <div 
            v-if="isOnline" 
            class="bg-orange-50 border border-orange-100 text-orange-700 p-3 rounded-lg flex items-center space-x-3"
        >
            <i class="fas fa-check-circle text-orange-500 text-lg"></i>
            <span class="text-sm font-semibold">You're currently available for bookings.</span>
        </div>
    </div>

    <div v-else>
        <h2 class="text-xl font-bold text-gray-800">Booking Availability</h2>
        <div class="mt-4 bg-red-50 border border-red-100 text-red-700 p-4 rounded-lg flex items-center space-x-3">
            <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
            <div>
                <p class="text-sm font-semibold">You can't receive bookings at the moment.</p>
                <p class="text-sm">Your permit is not currently active.</p>
            </div>
        </div>
    </div>

</div>
              </div>
      
      </div>
    </div>

    <div 
    v-if="showScheduleModal && permit.schedule" 
    @click="showScheduleModal = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75 p-4 transition-opacity duration-300"
>
    <div 
        @click.stop 
        class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6"
    >
        <div class="flex justify-between items-center pb-3 border-b border-gray-200">
            <h3 class="text-2xl font-bold text-gray-800">Inspection Details</h3>
            <button @click="showScheduleModal = false" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>

        <div class="pt-5 space-y-4">
            
            <div>
                <div class="flex items-center text-sm font-medium text-gray-500">
                    <i class="fas fa-calendar-alt text-gray-300 w-5 mr-2"></i>
                    <span>Date</span>
                </div>
                <p class="mt-1 text-base font-semibold text-gray-900 ml-7">
                    {{ permit.schedule.date }}
                </p>
            </div>

            <div>
                <div class="flex items-center text-sm font-medium text-gray-500">
                    <i class="fas fa-clock text-gray-300 w-5 mr-2"></i>
                    <span>Time</span>
                </div>
                <p class="mt-1 text-base font-semibold text-gray-900 ml-7">
                    {{ permit.schedule.time }}
                </p>
            </div>

            <div>
                <div class="flex items-center text-sm font-medium text-gray-500">
                    <i class="fas fa-map-marker-alt text-gray-300 w-5 mr-2"></i>
                    <span>Location</span>
                </div>
                <p class="mt-1 text-base font-semibold text-gray-900 ml-7">
                    {{ permit.schedule.place }}
                </p>
            </div>

            <div>
                <div class="flex items-center text-sm font-medium text-gray-500">
                    <i class="fas fa-user-shield text-gray-300 w-5 mr-2"></i>
                    <span>Assigned Inspector</span>
                </div>
                <p class="mt-1 text-base font-semibold text-gray-900 ml-7">
                    {{ permit.schedule.inspector }}
                </p>
            </div>

        </div>
</div>
</div>
            <div 
    v-if="showPaymentModal && permit.invoice" 
    @click="showPaymentModal = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75 p-4 transition-opacity duration-300"
>
    <div 
        @click.stop 
        class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6"
    >
        <div class="flex justify-between items-center pb-3 border-b border-gray-200">
            <h3 class="text-2xl font-bold text-gray-800">Payment Details</h3>
            <button @click="showPaymentModal = false" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
<div>
        <div class="py-4 space-y-3 max-h-60 overflow-y-auto">
            <p class="text-sm text-gray-600">Please pay the following fees at the municipal hall:</p>
            <div class="border rounded-lg overflow-hidden">
                <ul class="divide-y divide-gray-100">
                    <li 
                        v-for="item in permit.invoice.items" 
                        :key="item.id" 
                        class="flex justify-between items-center p-3"
                    >
                        <span class="text-sm text-gray-700">{{ item.description }}</span>
                        <span class="text-sm font-semibold text-gray-900">₱{{ item.amount }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="pt-4 border-t border-gray-200 space-y-2">
            <div class="flex justify-between items-center">
                <span class="text-base font-semibold text-gray-600">Total Amount:</span>
                <span class="text-lg font-bold text-gray-900">₱{{ permit.invoice.total_amount }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-base font-semibold text-gray-600">Balance Due:</span>
                <span 
                    class="text-lg font-bold"
                    :class="permit.invoice.status === 'paid' ? 'text-green-600' : 'text-orange-600'"
                >
                    ₱{{ permit.invoice.balance }}
                </span>
            </div>
        </div>
        
    </div>

    </div>
    </div>

<div
  v-if="showPermitModal"
  @click="showPermitModal = false"
  class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75 p-4 transition-opacity duration-300"
>
  <div
    @click.stop
    class="w-full max-w-lg rounded-2xl bg-white shadow-xl"
  >
    <div
      class="flex items-center justify-between border-b border-gray-200 p-6 pb-3"
    >
      <h3 class="text-2xl font-bold text-gray-800">E-Permit</h3>
      <button
        @click="showPermitModal = false"
        class="text-gray-400 hover:text-gray-600"
      >
        <i class="fas fa-times text-xl"></i>
      </button>
    </div>

    <div class="max-h-[80vh] overflow-y-auto p-6">
      <div
        class="w-full overflow-hidden rounded-2xl bg-orange-50 p-6 shadow-lg sm:p-8"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <img
              src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSHikM8ysMh55k9aMDjyQp-gVgv5IUs_9xZwA&s"
              alt="LGU Logo"
              class="h-12 w-12 rounded-full object-cover shadow-md"
              onerror="this.src='https://placehold.co/100x100/EBF4FF/333?text=Logo'"
            />
            <div>
              <p class="text-sm font-medium text-orange-700">Municipality of</p>
              <p class="text-lg font-bold text-orange-900">Cantilan</p>
            </div>
          </div>
        </div>

        <h2
          class="my-6 text-center text-3xl font-extrabold uppercase tracking-wide text-orange-900"
        >
          Tricycle Permit
        </h2>

        <div
          class="mb-6 rounded-xl bg-orange-600 p-4 text-center text-white shadow-lg"
        >
          <p class="text-sm font-medium uppercase tracking-wider">
            Permit Number
          </p>
          <p class="text-3xl font-bold tracking-tight">
            {{ permit.permit_number }}
          </p>
        </div>

        <div class="sm:flex sm:space-x-6">
          
          <div class="mx-auto w-1/2 flex-shrink-0 sm:mx-0 sm:w-1/3">
            <img
              v-if="profileData.photoUrl"
              :src="profileData.photoUrl"
              alt="Driver Photo"
              class="aspect-square w-full rounded-lg border-4 border-white object-cover shadow-md"
            />
            <div
              v-else
              class="flex aspect-square w-full items-center justify-center rounded-lg border-4 border-white bg-gray-100 shadow-md"
            >
              <span class="text-gray-400">No Photo</span>
            </div>
          </div>

          <div class="mt-6 flex-1 space-y-3 sm:mt-0">
            <div
              class="rounded-lg border border-orange-100 bg-white p-3 shadow-sm"
            >
              <p class="text-xs font-medium uppercase text-orange-600">
                Permit Holder
              </p>
              <p class="text-base font-semibold capitalize text-gray-800">
                {{ profileData.firstName }} {{ fullDriverData.middle_name }}
                {{ profileData.lastName }}
              </p>
            </div>

            <div
              class="rounded-lg border border-orange-100 bg-white p-3 shadow-sm"
            >
              <p class="text-xs font-medium uppercase text-orange-600">
                Address
              </p>
              <p class="text-base font-semibold text-gray-800">
                {{ fullDriverData.address }}
              </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div
                class="rounded-lg border border-orange-100 bg-white p-3 shadow-sm"
              >
                <p class="text-xs font-medium uppercase text-orange-600">Sex</p>
                <p class="text-base font-semibold capitalize text-gray-800">
                  {{ fullDriverData.sex }}
                </p>
              </div>
              <div
                class="rounded-lg border border-orange-100 bg-white p-3 shadow-sm"
              >
                <p class="text-xs font-medium uppercase text-orange-600">
                  Date Issued
                </p>
                <p class="text-base font-semibold text-gray-800">
                  {{ permit.approved_at }}
                </p>
              </div>
            </div>

            <div
              class="rounded-lg border border-red-200 bg-red-50 p-3 shadow-sm"
            >
              <p class="text-xs font-medium uppercase text-red-700">
                Expiry Date
              </p>
              <p class="text-lg font-bold text-red-800">
                {{ permit.expiry_date }}
              </p>
            </div>
          </div>
        </div>

        <div
          class="mt-6 flex items-center space-x-4 rounded-lg border border-orange-100 bg-white p-4 shadow-sm"
        >
          <img
            :src="qrImgSrc"
            alt="Permit QR Code"
            class="h-16 w-16 flex-shrink-0 rounded-md"
          />
          <div>
            <p class="font-bold text-orange-800">Scan to Verify</p>
            <p class="text-sm text-gray-600">
              This is an official digital tricycle permit.
            </p>
          </div>
        </div>
      </div>
      </div>
    </div>
  </div>
</div>
  </div>
  
  </DriverLayout>
</template>

<script setup>
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import DriverLayout from '@/Layouts/DriverLayout.vue';
import axios from 'axios';


const showScheduleModal = ref(false);
const showPaymentModal = ref(false); // <-- ADD THIS
const showPermitModal = ref(false);


// 2. ADD THIS COMPUTED PROPERTY for extra driver details
const fullDriverData = computed(() => {
    const driver = loggedInUser.value?.driver;
    if (!driver) return { middle_name: '', sex: '', address: '' };
    return {
        middle_name: driver.middle_name || '',
        sex: driver.sex || 'N/A',
        address: driver.address || 'N/A'
    };
});


// --- Existing Props ---
const props = defineProps({
    driver: Object,
    qr: Object,
    permit: Object,
    stats: Object,
    notifications: Array,
    bannerStats: Object, 
});

// --- KEY CORRECTION: AXIOS CONFIGURATION ---
// Configure axios globally ONLY when the component is mounted to ensure the DOM is ready


// --- Existing Computed Properties ---
// Use loggedInUser for availability status
const loggedInUser = computed(() => usePage().props.auth.user);


// === ADD THIS NEW COMPUTED PROPERTY ===
const isDriverProfileIncomplete = computed(() => {
  const driver = loggedInUser.value?.driver;
  if (!driver) {
    // If the driver object itself doesn't exist (shouldn't happen, but safe)
    return true; 
  }
  // Checks if any of these fields are null, undefined, or an empty string
  // You can customize this list to match your driver's requirements
  return !driver.contact_number || !driver.address || !driver.sex;
});
// Assuming loggedInUser.value?.driver?.available is the correct path from Inertia's prop
const isOnline = computed(() => loggedInUser.value?.driver?.available || false); 


// --- ADD THESE NEW COMPUTED PROPERTIES ---

// 1. Smart Greeting
const smartGreeting = computed(() => {
  const hour = new Date().getHours();
  if (hour >= 5 && hour < 12) { // 5:00 AM - 11:59 AM
    return 'Good Morning';
  } else if (hour >= 12 && hour < 18) { // 12:00 PM - 5:59 PM
    return 'Good Afternoon';
  } else { // 6:00 PM - 4:59 AM
    return 'Good Evening';
  }
});

// 2. Profile Data for Greeting
const profileData = computed(() => {
    // We already have this from your existing code
    const user = loggedInUser.value; 
    const driver = user ? user.driver : null; // Get the nested driver object

    // Fallback data
    let data = {
        firstName: props.driver?.name || 'Driver', // Use prop.driver.name as a fallback
        lastName: '',
        initial: 'D',
        photoUrl: null,
    };

    if (driver && (driver.first_name || driver.last_name)) {
        // If the driver object has first_name/last_name (like the passenger)
        data.firstName = driver.first_name || '';
        data.lastName = driver.last_name || '';
        if (data.firstName) {
            data.initial = data.firstName.charAt(0).toUpperCase();
        }
        
        // Check for profile photo
        if (driver.profile_photo_path) {
            data.photoUrl = `/storage/${driver.profile_photo_path}`;
        }
    } else if (props.driver?.name) {
        // Fallback to parsing the 'name' prop from your old greeting
        const nameParts = props.driver.name.split(' ');
        data.firstName = nameParts[0];
        if (nameParts.length > 1) {
            data.lastName = nameParts.slice(1).join(' ');
        }
        data.initial = data.firstName.charAt(0).toUpperCase();
    }

    return data;
});



// --- Geolocation State ---
let locationWatchId = null; // Stores the ID from watchPosition
const geolocationError = ref(''); // Stores any geolocation errors
let lastLocationSendTime = 0; // Timestamp of the last successful send
const LOCATION_SEND_INTERVAL = 30000; // Min interval in milliseconds (30 seconds)

// --- Function to send location to backend ---
async function sendLocationToBackend(latitude, longitude) {
    const now = Date.now();
    // Throttle: Only send if enough time has passed since the last send
    if (now - lastLocationSendTime < LOCATION_SEND_INTERVAL) {
        return;
    }

    // console.log(`Attempting to send location: ${latitude}, ${longitude}`); // Keep or remove console log
    try {
        const response = await axios.post(route('driver.api.location.update'), { 
            latitude: latitude,
            longitude: longitude
        });
        // console.log('Location sent successfully:', response.data); // Keep or remove console log
        geolocationError.value = ''; // Clear previous errors on success
        lastLocationSendTime = now; // Update last send time
    } catch (error) {
        // The common 'Unauthenticated' error will be caught here
        console.error('Failed to send location:', error.response?.data || error.message);
        geolocationError.value = `Failed to update location: ${error.response?.data?.message || 'Check browser console for details'}`;
    }
}

// --- Function to start watching location ---
function startWatchingLocation() {
    if (!navigator.geolocation) {
        geolocationError.value = "Geolocation is not supported by this browser.";
        console.error(geolocationError.value);
        return;
    }

    if (locationWatchId !== null) {
        // console.log("Already watching location."); // Keep or remove console log
        return; // Avoid starting multiple watchers
    }

    // console.log("Starting location watch..."); // Keep or remove console log
    geolocationError.value = ''; // Clear previous errors

    locationWatchId = navigator.geolocation.watchPosition(
        (position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            sendLocationToBackend(lat, lng); // Throttle handled inside
        },
        (error) => {
            console.error("Geolocation Error: ", error.message);
            geolocationError.value = `Geolocation Error: ${error.message}`;
            // If permission denied, stop trying
            if (error.code === error.PERMISSION_DENIED) {
                stopWatchingLocation();
            }
        },
        { // Options for watchPosition
            enableHighAccuracy: true, 
            timeout: 15000, 
            maximumAge: 0 
        }
    );
}

// --- Function to stop watching location ---
function stopWatchingLocation() {
    if (locationWatchId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(locationWatchId);
        locationWatchId = null;
        // console.log("Stopped watching location."); // Keep or remove console log
    }
}

// --- Watcher for Driver Availability Status ---
watch(isOnline, (newValue) => {
    // console.log(`Driver availability changed: ${newValue}`); // Keep or remove console log
    if (newValue) {
        startWatchingLocation();
    } else {
        stopWatchingLocation();
    }
}, { immediate: true }); // Use immediate to check initial value

// --- Lifecycle Hook: Cleanup ---
onUnmounted(() => {
    // Clean up watcher when component is destroyed (e.g., user navigates away)
    stopWatchingLocation();
});
// --- End Geolocation Logic ---


// --- Existing Toggle Status Function ---
const toggleStatus = () => {
    // Inertia handles this POST request (it automatically includes the CSRF token)
    router.post(route('driver.toggle.availability'), {}, {
        preserveScroll: true,
        onError: (errors) => {
            console.error("Failed to update availability status:", errors);
        },
    });
};


// --- ADD THIS NEW COMPUTED PROPERTY ---
const isPermitActive = computed(() => {
    return props.permit && props.permit.status === 'active';
});

// --- Other Existing Logic (permitStatusInfo, qrImgSrc, downloadQr) ---




const qrImgSrc = computed(() => { /* ... unchanged ... */
    if (!props.qr?.payload) return ''; return `https://api.qrserver.com/v1/create-qr-code/?size=256x256&data=${encodeURIComponent(props.qr.payload)}`;
});
const downloadQr = () => { /* ... unchanged ... */
    if (!qrImgSrc.value) return; const link = document.createElement('a'); link.href = qrImgSrc.value; link.download = `tripass-qr-${props.driver?.name || 'driver'}.png`; document.body.appendChild(link); link.click(); document.body.removeChild(link);
};
</script>