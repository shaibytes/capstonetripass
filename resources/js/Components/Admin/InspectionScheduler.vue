<template>
    <div class="mt-8 pt-6 border-t border-gray-200">
        <h3 class="text-xl font-bold text-gray-800 mb-4">
            Schedule Permit Inspection (Step 2)
        </h3>
        <p class="text-sm text-gray-500 mb-4">
            Assign an inspector, location, and date for the physical inspection of the vehicle/gear.
        </p>

        <form @submit.prevent="submit">
            <div class="space-y-4">
                <div>
                    <label for="inspector" class="block text-sm font-medium text-gray-700">Assign Inspector</label>
                    <select id="inspector" v-model="form.assigned_inspector_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="" disabled>Select an Inspector</option>
                        <option v-for="inspector in inspectors" :key="inspector.id" :value="inspector.id">
                            {{ inspector.name }} (ID: {{ inspector.id }})
                        </option>
                    </select>
                    <p v-if="form.errors.assigned_inspector_id" class="mt-1 text-xs text-red-600">{{ form.errors.assigned_inspector_id }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="scheduled_date" class="block text-sm font-medium text-gray-700">Date</label>
                        <input id="scheduled_date" v-model="form.scheduled_date" type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <p v-if="form.errors.scheduled_date" class="mt-1 text-xs text-red-600">{{ form.errors.scheduled_date }}</p>
                    </div>
                    <div>
                        <label for="scheduled_time" class="block text-sm font-medium text-gray-700">Time</label>
                        <input id="scheduled_time" v-model="form.scheduled_time" type="time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <p v-if="form.errors.scheduled_time" class="mt-1 text-xs text-red-600">{{ form.errors.scheduled_time }}</p>
                    </div>
                </div>

                <div>
                    <label for="place" class="block text-sm font-medium text-gray-700">Inspection Location</label>
                    <input id="place" v-model="form.place" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="e.g., City Hall Annex Parking">
                    <p v-if="form.errors.place" class="mt-1 text-xs text-red-600">{{ form.errors.place }}</p>
                </div>
            </div>

            <div class="mt-6">
                <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="inline-flex justify-center rounded-md border border-transparent bg-orange-600 py-2 px-4 text-sm font-medium text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:opacity-50"
                >
                    {{ form.processing ? 'Scheduling...' : 'Confirm Schedule' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    permitId: Number,
    // Note: You must pass this data from the parent Admin/Application.vue
    inspectors: {
        type: Array,
        default: () => [],
    }
});

const form = useForm({
    assigned_inspector_id: '',
    scheduled_date: '',
    scheduled_time: '',
    place: '',
});

const submit = () => {
    // You will need to create this route later
    form.post(route('admin.inspection.schedule', props.permitId), {
        onSuccess: () => {
            alert('Inspection scheduled successfully! The driver has been notified.');
            form.reset();
            // You might emit an event here to close the modal or refresh the parent list
            // emit('scheduleConfirmed'); 
        }
    });
};
</script>