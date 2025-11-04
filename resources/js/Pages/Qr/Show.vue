<template>
  <div class="min-h-screen bg-white p-6"> 
    <div class="max-w-md mx-auto bg-white rounded-lg shadow-lg overflow-hidden">
      
      <div v-if="pageStatus === 'verified'" class="p-6 bg-green-50 text-green-900 text-center">
        <div class="flex justify-center mb-3">
          <span class="inline-flex items-center justify-center h-16 w-16 rounded-full bg-green-100">
            <svg class="h-10 w-10 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
          </span>
        </div>
        <h2 class="text-2xl font-bold">Verification Complete</h2>
        <p class="text-green-700">Driver Status: Verified</p>
      </div>

      <div v-else-if="pageStatus === 'pending'" class="p-6 bg-yellow-50 text-yellow-900 text-center">
        <div class="flex justify-center mb-3">
          <span class="inline-flex items-center justify-center h-16 w-16 rounded-full bg-yellow-100">
            <svg class="h-10 w-10 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </span>
        </div>
        <h2 class="text-2xl font-bold">Verification Pending</h2>
        <p class="text-yellow-700">The driver's application is currently under review.</p>
      </div>
      
      <div v-else class="p-6 bg-red-50 text-red-900 text-center">
        <div class="flex justify-center mb-3">
          <span class="inline-flex items-center justify-center h-16 w-16 rounded-full bg-red-100">
            <svg class="h-10 w-10 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
          </span>
        </div>
        <h2 class="text-2xl font-bold">Driver Unverified</h2>
        <p class="text-red-700">This driver's permit is not active or not on record.</p>
      </div>

      <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Driver Information</h3>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
          <div class="col-span-1">
            <dt class="text-sm font-medium text-gray-500">Driver ID</dt>
            <dd class="text-sm font-semibold text-gray-900">{{ driverIdFormatted }}</dd>
          </div>
          
          <div class="col-span-1">
            <dt class="text-sm font-medium text-gray-500">Permit Status</dt>
            <dd class="text-sm font-semibold capitalize" :class="statusClass">
              {{ statusText }}
            </dd>
          </div>
          
          <template v-if="pageStatus === 'verified' && expiry_date">
            <div class="col-span-1">
              <dt class="text-sm font-medium text-gray-500">Issued Date</dt>
              <dd class="text-sm text-gray-900">{{ issued_date || 'Jan 15, 2024' }}</dd>
            </div>
            <div class="col-span-1">
              <dt class="text-sm font-medium text-gray-500">Expiry Date</dt>
              <dd class="text-sm text-gray-900">{{ expiry_date }}</dd>
            </div>
          </template>
        </dl>
      </div>

      <div v-if="pageStatus === 'verified'" class="p-6 bg-yellow-50 border-t border-yellow-200">
        <h3 class="text-lg font-semibold text-yellow-900 mb-4">Additional Information</h3>
        <div class="space-y-3">
          <div class="flex justify-between items-center">
            <span class="text-sm font-medium text-yellow-800">Trips Completed</span>
            <span class="text-lg font-bold text-yellow-900">{{ trips_completed || 'N/A' }}</span>
          </div>
          
          <div class="flex justify-between items-center">
            <span class="text-sm font-medium text-yellow-800">Rating</span>
            <div v-if="rating" class="flex items-center space-x-1">
              <span v-for="i in 5" :key="i">
                <svg class="h-5 w-5" :class="i <= Math.round(rating) ? 'text-yellow-400' : 'text-gray-300'" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.963a1 1 0 00.95.69h4.168c.969 0 1.371 1.24.588 1.81l-3.372 2.45a1 1 0 00-.364 1.118l1.287 3.963c.3.921-.755 1.688-1.54 1.118l-3.372-2.45a1 1 0 00-1.176 0l-3.372 2.45c-.784.57-1.839-.197-1.54-1.118l1.287-3.963a1 1 0 00-.364-1.118L2.06 9.39c-.783-.57-.38-1.81.588-1.81h4.168a1 1 0 00.95-.69L9.049 2.927z" />
                </svg>
              </span>
              <span class="text-sm font-semibold text-yellow-800 ml-1">{{ rating ? rating.toFixed(1) : 'N/A' }}</span>
            </div>
            <div v-else class="text-sm text-yellow-700">No Rating</div>
          </div>
        </div>
      </div>

      <div v-else-if="pageStatus === 'unverified'" class="p-6 bg-red-50 border-t border-red-200">
        <h3 class="text-lg font-semibold text-red-900 mb-2 text-center">Driver Unverified</h3>
        <p class="text-sm text-red-800 text-center">
          This driver has not completed the verification process, or their permit is expired or invalid. Do not ride if you feel unsafe.
        </p>
      </div>

    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

// --- Base Properties from Controller ---
const driver_id = computed(() => page.props.driver_id)
const permit_status = computed(() => page.props.permit_status) // e.g., 'active', 'pending', 'expired', 'no_record'
const expiry_date = computed(() => page.props.expiry_date)

// --- NEW PROPERTIES (You must add these in the controller) ---
const trips_completed = computed(() => page.props.trips_completed)
const rating = computed(() => page.props.rating)
const issued_date = computed(() => page.props.issued_date) // Example from image


// --- 1. NEW: Smart Status Logic ---
// This computed property determines the overall page state
const pageStatus = computed(() => {
  const status = permit_status.value;
  
  if (status === 'active') {
    return 'verified';
  }
  
  // List of all "in-progress" statuses
  if (['pending', 'ready_for_verification', 'approved'].includes(status)) {
    return 'pending';
  }
  
  // All other cases are 'unverified'
  // (e.g., 'expired', 'rejected', 'no_record', or null)
  return 'unverified';
});

// --- 2. NEW: Formatted Driver ID ---
// Added padStart(5, '0') for 5-digit ID formatting
const driverIdFormatted = computed(() => {
  const paddedId = String(driver_id.value).padStart(5, '0');
  return `DRV-${paddedId}`;
});

// --- 3. NEW: Human-Friendly Status Text ---
const statusText = computed(() => {
  const statusMap = {
    'active': 'Active',
    'pending': 'Pending',
    'ready_for_verification': 'Ready for Verification',
    'approved': 'Approved (Pending Payment)',
    'expired': 'Expired',
    'rejected': 'Rejected',
    'no_record': 'Unverified',
  };
  return statusMap[permit_status.value] || 'Unverified';
});

// --- 4. NEW: Dynamic CSS Class for Status Text ---
const statusClass = computed(() => {
  switch (pageStatus.value) {
    case 'verified':
      return 'text-green-600';
    case 'pending':
      return 'text-yellow-600';
    case 'unverified':
      return 'text-red-600';
    default:
      return 'text-gray-700';
  }
});

</script>