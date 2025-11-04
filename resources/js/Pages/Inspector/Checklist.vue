<template>
  <div>
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center gap-3">
        <Link
          :href="route('inspector.dashboard')"
          class="p-2 rounded-full hover:bg-gray-100"
        >
          <i class="fas fa-arrow-left text-gray-600"></i>
        </Link>
        <div class="flex items-center gap-2">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Inspection Details</h1>
            <p class="text-sm text-gray-500">
              {{ inspection.driver.first_name }} {{ inspection.driver.last_name }}
            </p>
          </div>
        </div>
      </div>
      
      </div>

    <div class="mb-6">
      <div class="bg-white p-5 rounded-lg shadow-md border border-gray-100">
        <div class="flex justify-between items-start">
          <h3 class="text-lg font-bold text-gray-800">Driver Information</h3>
          <span class="text-xs font-medium bg-blue-100 text-blue-800 px-2.5 py-1 rounded-full">
            In Progress
          </span>
        </div>

        <div class="grid grid-cols-2 gap-4 mt-4">
          <div>
            <p class="text-sm text-gray-500">Name:</p>
            <p class="font-medium text-gray-800">
              {{ inspection.driver.first_name }} {{ inspection.driver.last_name }}
            </p>
          </div>
          <div>
            <p class="text-sm text-gray-500">Type:</p>
            <p class="font-medium text-gray-800">{{ inspection.permit.type }} Application</p>
          </div>
          <div>
            <p class="text-sm text-gray-500">Location:</p>
            <p class="font-medium text-gray-800">{{ inspection.place }}</p>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white p-5 rounded-lg shadow-md border border-gray-100">
      <h3 class="text-lg font-bold text-gray-800">Inspection Checklist</h3>
      <p class="text-sm text-gray-500 mb-4">Tap items to mark as Pass or Fail.</p>

      <div class="mb-5">
        <div class="flex justify-between text-sm font-medium text-gray-700 mb-1">
          <span>Inspection Progress</span>
          <span>{{ progressPercentage }}% Complete</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-2.5">
          <div
            class="bg-blue-600 h-2.5 rounded-full transition-all duration-300"
            :style="{ width: progressPercentage + '%' }"
          ></div>
        </div>
        <p class="text-sm text-gray-500 mt-1">
          {{ itemsCompleted }} of {{ totalItems }} items completed
        </p>
      </div>
      <div class="space-y-3">
        <div v-for="item in checklistItems" :key="item.key">
          <ChecklistItem
            :label="item.label"
            v-model="form.checklist[item.key]"
          />
        </div>
      </div>
      <div class="mt-6">
        <label for="notes" class="block text-sm font-medium text-gray-700">
          Additional Notes
        </label>
        <textarea
          v-model="form.notes"
          id="notes"
          rows="4"
          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
          placeholder="Right signal light needs replacement..."
        ></textarea>
      </div>

      <div class="mt-6">
        <button
          type="button"
          @click="submitResult(isPassingInspection)"
          :disabled="!isComplete || form.processing"
          class="w-full inline-flex justify-center items-center px-4 py-3 border border-transparent text-sm font-medium rounded-md shadow-sm text-white disabled:bg-gray-400 transition-colors"
          :class="{
            'bg-green-600 hover:bg-green-700': isPassingInspection,
            'bg-red-600 hover:bg-red-700': !isPassingInspection
          }"
        >
          <i 
            class="fas mr-2"
            :class="isPassingInspection ? 'fa-check' : 'fa-times'"
          ></i>
          {{ isPassingInspection ? 'Submit as Pass' : 'Submit as Fail' }}
        </button>
      </div>
      <p v-if="!isComplete" class="text-xs text-center text-gray-500 mt-2">
        Please complete all checklist items to submit.
      </p>
      <div v-if="Object.keys(form.errors).length > 0" class="mt-4 p-3 bg-red-50 text-red-700 rounded-md text-sm">
          <p class="font-bold mb-2">Submission Error:</p>
          <ul>
            <li v-for="(error, key) in form.errors" :key="key">
              - {{ error }}
            </li>
          </ul>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import InspectorLayout from '@/Layouts/InspectorLayout.vue';
import ChecklistItem from '@/Components/ChecklistItem.vue';

defineOptions({ layout: InspectorLayout });

const props = defineProps({
  inspection: {
    type: Object,
    required: true,
  },
});

const checklistItems = [
    { key: 'drivers_license', label: "Driver's License" },
    { key: 'vehicle_color_orange', label: "Vehicle color = Orange" },
    { key: 'signal_left', label: "Signal light left" },
    { key: 'signal_right', label: "Signal light right" },
    { key: 'brake_light', label: "Brake light" },
    { key: 'side_mirror_left', label: "Side mirror left" },
    { key: 'side_mirror_right', label: "Side mirror right" },
    { key: 'tail_light', label: "Tail light" },
    { key: 'or_cr', label: "O.R. & C.R" },
];

const form = useForm({
  notes: '',
  checklist: reactive(
    checklistItems.reduce((acc, item) => {
      acc[item.key] = null;
      return acc;
    }, {})
  ),
});

const totalItems = computed(() => checklistItems.length);
const itemsCompleted = computed(() => {
  return Object.values(form.checklist).filter(status => status !== null).length;
});
const progressPercentage = computed(() => {
  if (totalItems.value === 0) return 0;
  return Math.round((itemsCompleted.value / totalItems.value) * 100);
});
const isComplete = computed(() => {
  return itemsCompleted.value === totalItems.value;
});


const isPassingInspection = computed(() => {
  // .some() is efficient. It stops checking as soon as it finds one `false`.
  return !Object.values(form.checklist).some(status => status === false);
});


const submitResult = (isPassing) => {
  if (!isComplete.value) return;

  form
    .transform(data => ({
        ...data,
        passed: isPassing,
    }))
    .post(route('inspector.inspection.store', props.inspection.id), {
        onError: (errors) => {
            console.error("Submission Error:", errors);
        },
        onSuccess: () => {
            // Controller will handle the redirect
        }
    });
};
</script>