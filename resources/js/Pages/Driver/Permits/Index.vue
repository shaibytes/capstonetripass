<template>
  <DriverLayout>
    <Head title="Permit History" />
    <div class="max-w-4xl mx-auto p-4 sm:p-6 lg:p-8">
      <h1 class="text-3xl font-bold text-gray-800 mb-2">Permit History</h1>
      <p class="mt-1 text-gray-500 mb-6">Track your permit applications and view active details.</p>

      <div v-if="permits.length === 0" class="text-center py-12 bg-white rounded-xl shadow-lg border border-gray-100">
        <i class="fas fa-file-alt text-5xl text-gray-300 mb-4"></i>
        <h3 class="mt-2 text-sm font-semibold text-gray-900">No Applications Found</h3>
        <p class="mt-1 text-sm text-gray-500">
          Get started by applying for your permit.
        </p>
        <div class="mt-6">
          <Link :href="route('driver.permit.apply')" class="inline-flex items-center rounded-md bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600">
            <i class="fas fa-plus-circle -ml-0.5 mr-1.5 h-5 w-5"></i>
            Apply for Permit
          </Link>
        </div>
      </div>

      <div v-else class="space-y-6">
        <div v-for="permit in permits" :key="permit.id" class="bg-white p-6 rounded-xl shadow-lg border border-gray-100">
          
          <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start">
            <div>
              <div class="flex items-center space-x-3">
                <span
                  class="px-3 py-1 text-sm font-semibold rounded-full capitalize flex items-center"
                  :class="getStatusClasses(permit.status)"
                >
                  <span class="h-2 w-2 rounded-full mr-1.5" :class="getStatusDotColor(permit.status)"></span>
                  {{ formatStatus(permit.status) }}
                </span>
                <span class="text-gray-500 text-sm capitalize">({{ permit.type }})</span>
              </div>
              <p class="text-sm text-gray-500 mt-2">
                Submitted: <span class="font-medium text-gray-700">{{ permit.created_at }}</span>
              </p>
            </div>
            
            <div class="text-left sm:text-right mt-4 sm:mt-0">
              <p class="text-sm font-medium text-gray-500">Permit #</p>
              <p class="text-lg font-bold text-gray-900">{{ permit.permit_number || 'N/A' }}</p>
            </div>
          </div>
          
          <div class="border-t border-gray-100 mt-4 pt-4 text-right">
            
            <div v-if="permit.status === 'active'">
              <p class="text-sm text-gray-500 float-left italic">
                Expires on: <span class="font-semibold">{{ permit.expiry_date }}</span>
              </p>
              <button 
                @click="openPermitModal(permit)"
                type="button" 
                class="inline-flex items-center px-4 py-2 bg-orange-50 text-orange-700 font-semibold rounded-lg hover:bg-orange-100"
              >
                View E-Permit
              </button>
            </div>
            
            <div v-else-if="!['rejected', 'expired', 'failed'].includes(permit.status)">
               <p class="text-sm text-gray-500 italic">Your application is currently in process.</p>
            </div>
            
            <div v-else>
               <p class="text-sm text-red-600 italic">This application was {{ permit.status }}. You may apply for a new permit.</p>
            </div>
            
          </div>

        </div>

        <div v-if="!hasOpenApplication" class="mt-8 text-center">
          <Link :href="route('driver.permit.apply')" class="inline-flex items-center rounded-md bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600">
            <i class="fas fa-plus-circle -ml-0.5 mr-1.5 h-5 w-5"></i>
            Apply for New Permit or Renewal
          </Link>
        </div>
      </div>
    </div>

    <div
      v-if="showPermitModal && selectedPermit"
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
                {{ selectedPermit.permit_number || 'N/A' }}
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
                      {{ selectedPermit.approved_at }}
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
                    {{ selectedPermit.expiry_date }}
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
  </DriverLayout>
</template>

<script setup>
import DriverLayout from '@/Layouts/DriverLayout.vue';
import { defineProps, computed, ref } from 'vue';
import { Link, usePage, Head } from '@inertiajs/vue3';

// --- Modal State ---
const showPermitModal = ref(false);
const selectedPermit = ref(null); // To hold the permit data for the modal

// --- Props ---
const props = defineProps({
    permits: {
        type: Array,
        required: true,
        default: () => []
    },
    qr: Object, // QR prop is now passed from the controller
});

// --- Modal Function ---
const openPermitModal = (permit) => {
    selectedPermit.value = permit;
    showPermitModal.value = true;
};

// --- Computed Properties for Modal ---
const loggedInUser = computed(() => usePage().props.auth.user);

// Get driver's photo, first name, last name
const profileData = computed(() => {
    const user = loggedInUser.value; 
    const driver = user ? user.driver : null;
    let data = {
        firstName: 'Driver',
        lastName: '',
        initial: 'D',
        photoUrl: null,
    };
    if (driver && (driver.first_name || driver.last_name)) {
        data.firstName = driver.first_name || '';
        data.lastName = driver.last_name || '';
        if (data.firstName) {
            data.initial = data.firstName.charAt(0).toUpperCase();
        }
        if (driver.profile_photo_path) {
            data.photoUrl = `/storage/${driver.profile_photo_path}`;
        }
    }
    return data;
});

// Get driver's middle name, sex, address
const fullDriverData = computed(() => {
    const driver = loggedInUser.value?.driver;
    if (!driver) return { middle_name: '', sex: '', address: '' };
    return {
        middle_name: driver.middle_name || '',
        sex: driver.sex || 'N/A',
        address: driver.address || 'N/A'
    };
});

// Get the QR code for the modal
const qrImgSrc = computed(() => {
    if (!props.qr?.payload) return 'https://placehold.co/256x256/EEE/333?text=QR+Not+Found'; 
    return `https://api.qrserver.com/v1/create-qr-code/?size=256x256&data=${encodeURIComponent(props.qr.payload)}`;
});

// --- Page Logic ---

// Checks if the latest permit is in an "open" state
const hasOpenApplication = computed(() => {
    if (props.permits.length === 0) {
        return false;
    }
    const latestStatus = props.permits[0].status;
    // These are all "open" or "active" statuses.
    return ['pending', 'approved', 'scheduled', 'rescheduled', 'ready_for_verification', 'active'].includes(latestStatus);
});

// --- Formatting Functions ---
const formatStatus = (status) => {
    switch(status) {
        case 'pending': return 'Pending Review';
        case 'approved': return 'Documents Approved';
        case 'scheduled': return 'Inspection Scheduled';
        case 'rescheduled': 'Inspection Rescheduled';
        case 'ready_for_verification': return 'Inspection Passed';
        case 'failed': return 'Inspection Failed';
        case 'active': return 'Permit Active';
        case 'rejected': return 'Application Rejected';
        case 'expired': return 'Permit Expired';
        default: return status.replace('_', ' ');
    }
}

const getStatusClasses = (status) => {
    const base = 'inline-flex items-center rounded-full px-3 py-0.5 text-sm font-semibold ';
    switch(status) {
        case 'active': return base + 'bg-green-100 text-green-700';
        case 'pending': return base + 'bg-yellow-100 text-yellow-700';
        case 'approved': return base + 'bg-yellow-100 text-yellow-700';
        case 'scheduled': return base + 'bg-blue-100 text-blue-700';
        case 'rescheduled': return base + 'bg-blue-100 text-blue-700';
        case 'ready_for_verification': return base + 'bg-lime-100 text-lime-700';
        case 'failed': return base + 'bg-red-100 text-red-700';
        case 'rejected': return base + 'bg-red-100 text-red-700';
        case 'expired': return base + 'bg-red-100 text-red-700';
        default: return base + 'bg-gray-100 text-gray-800';
    }
}

const getStatusDotColor = (status) => {
    switch(status) {
        case 'active': return 'bg-green-500';
        case 'pending': return 'bg-yellow-500';
        case 'approved': return 'bg-yellow-500';
        case 'scheduled': return 'bg-blue-500';
        case 'rescheduled': return 'bg-blue-500';
        case 'ready_for_verification': return 'bg-lime-500';
        case 'failed': return 'bg-red-500';
        case 'rejected': return 'bg-red-500';
        case 'expired': return 'bg-red-500';
        default: return 'bg-gray-500';
    }
}

const formatType = (type) => {
    return type.charAt(0).toUpperCase() + type.slice(1);
}

const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    // Use Intl for robust date formatting
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return date.toLocaleDateString('en-US', options);
}
</script>