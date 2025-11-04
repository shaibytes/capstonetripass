<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="close"></div>

        <div class="relative bg-white rounded-lg shadow-xl overflow-hidden max-w-lg w-full transform transition-all">
            
            <div v-if="submissionSuccess" class="p-6 text-center">
            <div class="flex justify-center items-center w-12 h-12 mx-auto bg-green-100 rounded-full">
                    <i class="fas fa-check text-green-600 text-2xl"></i>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Report Submitted</h3>
                <p class="mt-1 text-sm text-gray-500">Your report has been received. We will review it shortly.</p>
                <div class="mt-5">
                    <button
                        type="button"
                        @click="close"
                        class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Close
                    </button>
                </div>
            </div>

            <form v-else @submit.prevent="submitReport">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">Report Driver</h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="report_reason" class="block text-sm font-medium text-gray-700">Reason for report</label>
                                    <select
                                        id="report_reason"
                                        v-model="form.report_reason"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                                    >
                                        <option value="" disabled>Select a reason...</option>
                                        <option value="driver_no_show">Driver did not show up</option>
                                        <option value="unsafe_driving">Unsafe driving</option>
                                        <option value="driver_misconduct">Driver misconduct (rude, etc.)</option>
                                        <option value="overcharging">Overcharging / Fare issue</option>
                                        <option value="other">Other (please specify below)</option>
                                    </select>
                                    <p v-if="form.errors.report_reason" class="mt-1 text-sm text-red-600">{{ form.errors.report_reason }}</p>
                                </div>
                                <div>
                                    <label for="report_details" class="block text-sm font-medium text-gray-700">Please provide details</label>
                                    <textarea
                                        id="report_details"
                                        v-model="form.report_details"
                                        rows="4"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                                        placeholder="Describe what happened..."
                                    ></textarea>
                                    <p v-if="form.errors.report_details" class="mt-1 text-sm text-red-600">{{ form.errors.report_details }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-4 sm:flex sm:flex-row-reverse">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 disabled:opacity-50 sm:ml-3 sm:w-auto sm:text-sm"
                    >
                        {{ form.processing ? 'Submitting...' : 'Submit Report' }}
                    </button>
                    <button
                        type="button"
                        @click="close"
                        :disabled="form.processing"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm"
                    >
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>


<script setup>
import { useForm } from '@inertiajs/vue3';
import { watch, ref } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    booking: {
        type: Object,
        required: true,
    }
});

const emit = defineEmits(['close']);

// Local state to track success, independent of Inertia re-renders
const submissionSuccess = ref(false);

const form = useForm({
    report_reason: '',
    report_details: '',
});

const close = () => {
    emit('close');
};

// Reset form AND success state when modal is closed
watch(() => props.show, (newVal) => {
    if (!newVal) {
        setTimeout(() => {
            form.reset();
            form.clearErrors();
            submissionSuccess.value = false; // <-- Reset success state
        }, 200);
    } else {
        submissionSuccess.value = false; // <-- Reset on open
    }
});

const submitReport = () => {
    if (!props.booking?.id) return;
    
    form.post(route('passenger.booking.report', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Manually set our local success state to true.
            submissionSuccess.value = true;
        },
        onError: (errors) => {
            console.error("Report submission error:", errors);
        }
    });
};
</script>