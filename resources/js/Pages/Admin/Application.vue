<template>
    <AdminLayout title="Permit Applications">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="mb-6">
                    <h1 class="text-3xl font-bold text-gray-800">Permit Applications</h1>
                    <p class="mt-1 text-gray-500">Review and manage new and renewal applications</p>
                </div>

                <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6">
                    <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
                        <div class="relative flex-grow">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search by driver name..."
                                class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
                            />
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                        
                        <div class="flex-shrink-0">
                            <select v-model="filterType" id="appType" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
                                <option value="all">All Types</option>
                                <option value="new">New</option>
                                <option value="renewal">Renewal</option>
                            </select>
                        </div>
                        <div class="flex-shrink-0">
                            <select v-model="filterStatus" id="status" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
                                <option value="all">All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="scheduled">Scheduled</option>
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
                                Applications
                                <span class="text-gray-500 font-normal">({{ pendingReviewCount }} pending review)</span>
                            </h3>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application Type</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submission Date</th>
                                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="application in filteredApplications" :key="application.id">
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-10 w-10">
                                                    <img v-if="application.driver_photo_url" class="h-10 w-10 rounded-full object-cover" :src="application.driver_photo_url" :alt="application.driver_name">
                                                    <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                                                        {{ application.driver_initial }}
                                                    </div>
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-medium text-gray-900">{{ application.driver_name }}</div>
                                                    <div class="text-sm text-gray-500">{{ application.driver_contact }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 capitalize">
                                            <span :class="{'bg-yellow-100 text-yellow-800': application.type === 'new', 'bg-blue-100 text-blue-800': application.type === 'renewal'}"
                                                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                                <i class="fas fa-plus-circle mr-1.5" v-if="application.type === 'new'"></i>
                                                <i class="fas fa-redo-alt mr-1.5" v-if="application.type === 'renewal'"></i>
                                                {{ application.type }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span :class="statusClass(application.status)"
                                                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize">
                                                {{ application.status.replace('_', ' ') }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ application.submitted_at }}</td>
                                        <td class="px-6 py-4 text-center text-sm font-medium">
                                            <ApplicationActionMenu 
                                                :application="application" 
                                                @view="viewDetails" 
                                            />
                                        </td>
                                    </tr>
                                    <tr v-if="filteredApplications.length === 0">
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                                            No applications found matching your criteria.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
    </AdminLayout>

    <RejectionModal 
        :show="showRejectModal" 
        :applicationId="currentApplicationId"
        @close="showRejectModal = false"
        @submit="submitRejection" 
    />
    
    <ApplicationDetailsModal 
        :show="showDetailsModal" 
        :application="currentApplicationDetails" 
        @close="closeDetailsModal"
        @reject="openRejectModalFromDetails" 
    />
</template>

<script setup>
// The <script setup> block is identical to the previous step.
// All frontend filtering logic remains the same and will work.
import { ref, onMounted, onUnmounted, computed } from 'vue'; 
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue'; 
import ApplicationActionMenu from '@/Components/Admin/ApplicationActionMenu.vue'; 
import RejectionModal from '@/Components/Admin/RejectionModal.vue'; 
import ApplicationDetailsModal from '@/Components/Admin/ApplicationDetailsModal.vue'; 

const props = defineProps({
    applications: Array,
});

const search = ref('');
const filterType = ref('all');
const filterStatus = ref('all');

const filteredApplications = computed(() => {
    return props.applications.filter(app => {
        // Filter logic is unchanged and will still work
        const matchesSearch = app.driver_name.toLowerCase().includes(search.value.toLowerCase());
        const matchesType = filterType.value === 'all' || app.type === filterType.value;
        const matchesStatus = filterStatus.value === 'all' || app.status === filterStatus.value;
        
        return matchesSearch && matchesType && matchesStatus;
    });
});

const pendingReviewCount = computed(() => {
    return props.applications.filter(app => app.status === 'pending').length;
});

const clearFilters = () => {
    search.value = '';
    filterType.value = 'all';
    filterStatus.value = 'all';
};

const showRejectModal = ref(false);
const currentApplicationId = ref(null);
const showDetailsModal = ref(false);
const currentApplicationDetails = ref(null); 

let pollingInterval = null;
const refreshApplications = () => router.reload({ only: ['applications'], preserveScroll: true });
onMounted(() => { pollingInterval = setInterval(refreshApplications, 15000); });
onUnmounted(() => { clearInterval(pollingInterval); });

const statusClass = (status) => ({
    'bg-green-100 text-green-800': ['approved', 'passed', 'active'].includes(status),
    'bg-indigo-100 text-indigo-800': ['scheduled', 'rescheduled'].includes(status),
    'bg-red-100 text-red-800': ['rejected', 'failed', 'expired'].includes(status),
    'bg-yellow-100 text-yellow-800': ['pending', 'pending_reinspection'].includes(status),
});

const viewDetails = (applicationId) => {
    const url = route('admin.application.show', applicationId);
    axios.get(url)
        .then(response => {
            if (response.data && response.data.application) {
                currentApplicationDetails.value = response.data;
                showDetailsModal.value = true; 
            } else {
                alert("Error: Received invalid data from the server.");
            }
        })
        .catch(error => {
            console.error("Axios request error!", error.response || error);
            alert(`Error fetching application details. Check console (F12).`);
        });
};

const closeDetailsModal = () => {
    showDetailsModal.value = false;
    currentApplicationDetails.value = null;
};

const openRejectModalFromDetails = (applicationId) => {
    currentApplicationId.value = applicationId;
    showDetailsModal.value = false;
    showRejectModal.value = true;
};

const submitRejection = (data) => {
    router.patch(route('admin.application.reject', data.id), { rejection_reason: data.reason }, {
        preserveScroll: true,
        onSuccess: () => {
            alert(`Application ${data.id} rejected.`);
            showRejectModal.value = false;
            refreshApplications();
        },
        onError: (errors) => {
            alert(`Error rejecting application: ${Object.values(errors).join(', ')}`);
        },
    });
};
</script>