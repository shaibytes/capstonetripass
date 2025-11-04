<template>
  <div class="bg-white shadow-lg rounded-lg overflow-hidden">
    
    <div class="bg-gray-50 p-6 border-b border-gray-200">
      <div class="flex justify-between items-start">
        <h1 class="text-3xl font-bold text-gray-800">Inspection Report</h1>
        
        <div class="text-right">
          <span class="block text-sm font-medium text-gray-500 mb-1">Final Result</span>
          <span 
            v-if="result.result"
            class="inline-block px-4 py-1.5 rounded-full text-lg font-semibold"
            :class="{
              'bg-green-100 text-green-800': result.result === 'pass',
              'bg-red-100 text-red-800': result.result === 'fail'
            }"
          >
            {{ capitalize(result.result) }}
          </span>
          <span v-else class="inline-block px-4 py-1.5 rounded-full text-lg font-semibold bg-gray-100 text-gray-800">
            N/A
          </span>
        </div>
      </div>
    </div>

    <div v-if="result.result === 'fail'" class="border-b border-gray-200 bg-red-50 p-6">
      
      <div v-if="!showRescheduleForm" class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h3 class="text-lg font-semibold text-red-900">Action Required</h3>
          <p class="text-red-700 mt-1">This inspection failed. A new inspection must be scheduled.</p>
        </div>
        <button
          @click="showRescheduleForm = true"
          class="mt-4 sm:mt-0 sm:ml-4 flex-shrink-0 bg-blue-600 text-white font-bold py-2.5 px-4 rounded-lg hover:bg-blue-700 transition-colors"
        >
          <i class="fas fa-calendar-alt mr-2"></i>
          Reschedule Inspection
        </button>
      </div>
      
      <div v-else>
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Reschedule Form</h3>
        <form @submit.prevent="submitSchedule">
          <div class="space-y-4">
            
            <div>
              <label for="inspector" class="block text-sm font-medium text-gray-700">Inspector</label>
              <select
                id="inspector"
                v-model="scheduleForm.inspector_id"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              >
                <option value="" disabled>Select an inspector</option>
                <option v-for="inspector in inspectors" :key="inspector.id" :value="inspector.id">
                  {{ inspector.name }}
                </option>
              </select>
              <div v-if="scheduleForm.errors.inspector_id" class="text-sm text-red-600 mt-1">
                {{ scheduleForm.errors.inspector_id }}
              </div>
            </div>
            
            <div>
              <label for="datetime" class="block text-sm font-medium text-gray-700">Date & Time</label>
              <input
                type="datetime-local"
                id="datetime"
                v-model="scheduleForm.scheduled_at"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              />
              <div v-if="scheduleForm.errors.scheduled_at" class="text-sm text-red-600 mt-1">
                {{ scheduleForm.errors.scheduled_at }}
              </div>
            </div>

            <div>
              <label for="place" class="block text-sm font-medium text-gray-700">Place</label>
              <input
                type="text"
                id="place"
                v-model="scheduleForm.place"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              />
              <div v-if="scheduleForm.errors.place" class="text-sm text-red-600 mt-1">
                {{ scheduleForm.errors.place }}
              </div>
            </div>

            <div class="flex gap-2">
              <button
                type="button"
                @click="showRescheduleForm = false"
                class="flex-1 text-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="scheduleForm.processing"
                class="flex-1 text-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400"
              >
                Set Schedule
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="p-6 md:p-8 space-y-6">

      <h2 class="text-xl font-bold text-gray-900">Details</h2>
      <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
        <div>
          <dt class="text-sm font-medium text-gray-500">Driver</dt>
          <dd class="text-md text-gray-900">
            {{ result.schedule?.driver?.first_name ?? 'Unknown' }} {{ result.schedule?.driver?.last_name ?? '' }}
          </dd>
        </div>
        <div>
          <dt class="text-sm font-medium text-gray-500">Inspector</dt>
          <dd class="text-md text-gray-900">
            {{ result.inspector?.first_name ?? 'Unknown' }} {{ result.inspector?.last_name ?? '' }}
          </dd>
        </div>
        <div>
          <dt class="text-sm font-medium text-gray-500">Scheduled Date</dt>
          <dd class="text-md text-gray-900">
            {{ formatSubmitDate(result.schedule?.scheduled_at) }}
          </dd>
        </div>
        <div>
          <dt class="text-sm font-medium text-gray-500">Submitted On</dt>
          <dd class="text-md text-gray-900">
            {{ formatSubmitDate(result.submitted_at) }}
          </dd>
        </div>
      </dl>

      <hr class="border-gray-200">

      <h2 class="text-xl font-bold text-gray-900">Inspection Checklist</h2>
      <div v-if="result.checklist" class="border border-gray-200 rounded-lg">
        <ul class="divide-y divide-gray-200">
          <li 
            v-for="(status, item) in result.checklist" 
            :key="item"
            class="flex items-center justify-between p-4"
          >
            <span class="font-medium text-gray-800">{{ item }}</span>
            <span 
              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
              :class="status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
            >
              <i :class="status ? 'fa-check' : 'fa-times'" class="mr-1.5"></i>
              {{ status ? 'Pass' : 'Fail' }}
            </span>
          </li>
        </ul>
      </div>
      <div v-else class="text-gray-500 italic">No checklist data found.</div>

      <hr class="border-gray-200">

      <h2 class="text-xl font-bold text-gray-900">Inspector Notes</h2>
      <blockquote class="text-md text-gray-700 bg-gray-50 p-4 rounded-lg border-l-4 border-gray-300">
        {{ result.notes || 'No notes provided.' }}
      </blockquote>
    </div>

    </div>
</template>

<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
  result: Object,
  inspectors: Array,
});

const emit = defineEmits(['scheduleComplete']);

const showRescheduleForm = ref(false);

const scheduleForm = useForm({
  permit_id: props.result.schedule?.permit_id ?? null,
  inspector_id: '',
  scheduled_at: '',
  place: 'City Hall Inspection Center',
  parent_schedule_id: props.result.schedule?.id ?? null,
});

const submitSchedule = () => {
  scheduleForm.post(route('admin.inspections.store'), {
    preserveScroll: true,
    onSuccess: () => {
      emit('scheduleComplete');
    },
    onError: (errors) => {
      console.error('Failed to schedule:', errors);
    }
  });
};

// --- Helper functions ---
const capitalize = (s) => s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
const formatSubmitDate = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit'
  });
};
</script>