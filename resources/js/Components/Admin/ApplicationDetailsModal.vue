<template>
    <div v-if="show && localApplication && driverDetails" class="fixed inset-0 z-50 overflow-y-auto">
        
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="closeModal"></div>
        
        <div class="flex items-start justify-center min-h-screen p-4 sm:p-6">
            
            <div class="bg-white rounded-lg overflow-hidden shadow-xl transform transition-all my-8 w-full max-w-6xl flex flex-col" style="max-height: 90vh;">
                
                <div class="flex-shrink-0 flex justify-between items-center px-6 py-4 bg-white border-b border-gray-200">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Permit Application Review</h1>
                                           </div>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-600 p-2 rounded-full hover:bg-gray-100 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <div class="flex-grow overflow-y-auto p-6 sm:p-8">
                    
                    <h2 class="text-xl font-semibold text-gray-800 mb-5">Applicant Details</h2>
                    <div class="flex flex-col md:flex-row gap-6 md:gap-8 items-center md:items-start">
                        
                        <div class="flex-shrink-0">
                            <img v-if="driverDetails.photo_url" :src="driverDetails.photo_url" :alt="driverDetails.name" class="h-36 w-36 rounded-full object-cover shadow-md border border-gray-200">
                            <div v-else class="h-36 w-36 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-5xl font-semibold shadow-md border border-gray-200">
                                {{ driverDetails.initial }}
                            </div>
                        </div>
                        
                        <div class="flex-grow w-full">
                            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Full Name</dt>
                                    <dd class="mt-1 text-lg font-semibold text-gray-900">{{ driverDetails.name }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Email Address</dt>
                                    <dd class="mt-1 text-md text-gray-800 break-words">{{ driverDetails.email }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Contact Number</dt>
                                    <dd class="mt-1 text-md text-gray-800">{{ driverDetails.contact }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Sex</dt>
                                    <dd class="mt-1 text-md text-gray-800 capitalize">{{ driverDetails.sex || 'N/A' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-sm font-medium text-gray-500">Address</dt>
                                    <dd class="mt-1 text-md text-gray-800">{{ driverDetails.address }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                    
                    <hr class="my-6 sm:my-8 border-gray-200">
                    
                    <h2 class="text-xl font-semibold text-gray-800 mb-5">Permit Details</h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="px-20 text-sm font-medium text-gray-500 mb-1">Status</dt>
                            <dd class="px-20 mt-1">
                                <StatusActionMenu
                                    :status="localApplication.status"
                                    @approve="approveDocuments"
                                    @reject="triggerRejectModal"
                                    @revert="revertToPending"
                                />
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Submitted On</dt>
                            <dd class="mt-1 text-lg font-semibold text-gray-900 capitalize">{{ submittedDate }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Application Type</dt>
                            <dd class="mt-1 text-lg font-semibold text-gray-900 capitalize">{{ localApplication.type }}</dd>
                        </div>
                    </dl>

                    <hr class="my-6 sm:my-8 border-gray-200">

                    <h2 class="text-xl font-semibold text-gray-800 mb-5">Uploaded Documents</h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                        <div v-for="doc in localApplication.documents" :key="doc.id">
                            <a :href="storagePath(doc.path)" target="_blank" class="block rounded-lg border border-gray-200 overflow-hidden group hover:shadow-lg transition-all duration-200">
                                <div class="aspect-[4/3] w-full bg-gray-50 flex items-center justify-center relative">
                                    <img v-if="isImage(doc.mime)" :src="storagePath(doc.path)" :alt="doc.doc_type" class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105">
                                    <div v-else class="h-full w-full bg-gray-100 flex items-center justify-center rounded-md text-gray-500 group-hover:bg-gray-200 transition-colors">
                                        <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all flex items-center justify-center">
                                        <svg class="h-8 w-8 text-white opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </div>
                                </div>
                                <div class="p-2.5 bg-white border-t border-gray-100">
                                    <p class="font-medium text-sm text-gray-800 truncate" :title="doc.doc_type">{{ doc.doc_type }}</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div> <div class="flex-shrink-0 bg-gray-50 px-6 sm:px-8 py-6 border-t border-gray-200 rounded-b-lg">
                    
                    <div v-if="isApproved || isScheduled">
                        <h2 class="text-xl font-semibold text-gray-800 mb-6">Schedule Inspection</h2>
                        <form @submit.prevent="submitSchedule">
                            <fieldset :disabled="isScheduled || scheduleForm.processing" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="inspector" class="block text-sm font-medium text-gray-700">Assign Inspector</label>
                                    <select v-model="scheduleForm.inspector_id" id="inspector" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100">
                                        <option disabled :value="null">Select an inspector</option>
                                        <option v-for="inspector in inspectors" :key="inspector.id" :value="inspector.id">{{ inspector.name }}</option>
                                    </select>
                                    <p v-if="scheduleForm.errors.inspector_id" class="mt-1 text-sm text-red-600">{{ scheduleForm.errors.inspector_id }}</p>
                                </div>
                                <div>
                                    <label for="scheduled_at" class="block text-sm font-medium text-gray-700">Date & Time</label>
                                    <input v-model="scheduleForm.scheduled_at" type="datetime-local" id="scheduled_at" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100">
                                    <p v-if="scheduleForm.errors.scheduled_at" class="mt-1 text-sm text-red-600">{{ scheduleForm.errors.scheduled_at }}</p>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="place" class="block text-sm font-medium text-gray-700">Place of Inspection</label>
                                    <input v-model="scheduleForm.place" type="text" id="place" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100">
                                    <p v-if="scheduleForm.errors.place" class="mt-1 text-sm text-red-600">{{ scheduleForm.errors.place }}</p>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="notes" class="block text-sm font-medium text-gray-700">Notes (Optional)</label>
                                    <textarea v-model="scheduleForm.notes" id="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100"></textarea>
                                    <p v-if="scheduleForm.errors.notes" class="mt-1 text-sm text-red-600">{{ scheduleForm.errors.notes }}</p>
                                </div>
                            </fieldset>
                            
                            <div class="mt-6 flex justify-end">
                                <div v-if="!isScheduled" >
                                    <button type="submit" :disabled="scheduleForm.processing" class="px-6 py-2 font-semibold rounded-md text-white bg-orange-600 hover:bg-orange-700 shadow-md disabled:opacity-50 transition-colors">
                                        {{ scheduleForm.processing ? 'Scheduling...' : 'Schedule Inspection' }}
                                    </button>
                                </div>
                                <div v-else>
                                    <p class="text-sm text-gray-600 font-medium">✅ Inspection already scheduled.</p>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div v-else class="text-center">
                        <p class="text-sm text-gray-500">Approve the application's documents to enable inspection scheduling.</p>
                    </div>
                </div>

            </div> </div>
    </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import StatusActionMenu from '@/Components/Admin/StatusActionMenu.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    application: { type: Object, default: null },
});
const emit = defineEmits(['close', 'reject']);

const localApplication = ref(null);
const driverDetails = ref(null);
const inspectors = ref([]); 

const scheduleForm = useForm({
    inspector_id: null,
    scheduled_at: '',
    place: 'City Hall Inspection Center',
    notes: '',
});

watch(() => props.application, (newData) => {
    if (newData && newData.application) {
        localApplication.value = newData.application;
        driverDetails.value = newData.driver_details;
        inspectors.value = newData.inspectors; 
        
        if (localApplication.value.schedules && localApplication.value.schedules.length > 0) {
            const latestSchedule = localApplication.value.schedules[0]; 
            scheduleForm.inspector_id = latestSchedule.assigned_inspector_id;
            scheduleForm.scheduled_at = latestSchedule.scheduled_at ? latestSchedule.scheduled_at.slice(0, 16) : ''; 
            scheduleForm.place = latestSchedule.place;
            scheduleForm.notes = latestSchedule.notes;
        } else {
            scheduleForm.reset(); 
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(9, 0, 0, 0);
            scheduleForm.scheduled_at = tomorrow.toISOString().slice(0, 16);
        }
    } else {
        localApplication.value = null;
        driverDetails.value = null;
        inspectors.value = [];
    }
}, { deep: true, immediate: true });

const isApproved = computed(() => localApplication.value?.status === 'approved');
const isScheduled = computed(() => localApplication.value?.status === 'scheduled');

const submittedDate = computed(() => {
    if (!localApplication.value?.submitted_at) return 'N/A';
    return new Date(localApplication.value.submitted_at).toLocaleDateString('en-US', {
        year: 'numeric', month: 'long', day: 'numeric'
    });
});

const closeModal = () => emit('close');

const approveDocuments = () => {
    router.patch(route('admin.application.approve', localApplication.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (localApplication.value) localApplication.value.status = 'approved';
        },
    });
};

const triggerRejectModal = () => {
    emit('reject', localApplication.value.id);
    closeModal();
};

const revertToPending = () => {
    if (!confirm('Are you sure you want to revert this application to pending? Any existing inspection schedules will be deleted.')) return;
    router.patch(route('admin.application.revert', localApplication.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (localApplication.value) localApplication.value.status = 'pending';
            closeModal();
            router.reload({ only: ['applications'] });
        },
    });
};

const submitSchedule = () => {
    scheduleForm.post(route('admin.application.schedule', localApplication.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (localApplication.value) localApplication.value.status = 'scheduled';
            alert('Inspection scheduled successfully!');
            closeModal();
            router.reload({ only: ['applications'] });
        },
    });
};

const isImage = (mime) => mime && mime.startsWith('image/');
const storagePath = (path) => `/storage/${path}`;
</script>