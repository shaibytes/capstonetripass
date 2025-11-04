<template>
  <Transition name="modal-fade">
    <div
      v-if="show"
      class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4"
      aria-labelledby="modal-title"
      role="dialog"
      aria-modal="true"
    >
      <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="$emit('close')"></div>

      <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-4xl flex flex-col max-h-[90vh]">

        <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4 border-b border-gray-200 flex-shrink-0">
          <div class="sm:flex sm:items-start">
            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
              <i class="fas fa-history text-blue-600"></i>
            </div>
            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
              <h3 id="modal-title" class="text-base font-semibold leading-6 text-gray-900">
                Full Audit Log
              </h3>
              <div class="mt-2">
                <p class="text-sm text-gray-500">
                  Showing recent system activities.
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="px-4 sm:px-6 py-4 flex-grow overflow-y-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 sticky top-0 z-10">
              <tr>
                <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">User</th>
                <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Action</th>
                <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
              <tr v-if="loading" >
                <td colspan="3" class="p-6 text-center text-gray-400">
                  <i class="fas fa-spinner fa-spin mr-2"></i>Loading...
                </td>
              </tr>
              <tr v-else-if="!logs || logs.data.length === 0"> 
                <td colspan="3" class="p-6 text-center text-gray-400">No logs found.</td>
              </tr>
              <tr v-else v-for="log in logs.data" :key="log.id">
                <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">{{ log.causer?.username ?? 'System' }}</td>
                <td class="px-3 py-3 text-sm font-medium text-gray-800">{{ log.description }}</td>
                <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">{{ formatTimestamp(log.created_at) }}</td>
                </tr>
            </tbody>
          </table>
        </div>

        <div v-if="logs && logs.links && logs.links.length > 3" class="bg-gray-50 px-4 py-3 sm:px-6 flex items-center justify-between border-t flex-shrink-0">
          <div class="text-sm text-gray-700">
            Showing {{ logs.from }} to {{ logs.to }} of {{ logs.total }} results
          </div>
          <div class="flex justify-end space-x-1 mt-0">
            <a
              v-for="(link, index) in logs.links"
              :key="index"
              :href="link.url"
              @click.prevent="fetchPage(link.url)"
              :disabled="!link.url || loading"
              v-html="link.label"
              class="px-3 py-1 text-sm rounded-md"
              :class="{
                  'bg-blue-600 text-white': link.active,
                  'text-gray-700 hover:bg-gray-200': !link.active && link.url && !loading,
                  'text-gray-400 cursor-not-allowed': !link.url || loading,
                  'pointer-events-none': !link.url || loading
              }"
            />
          </div>
        </div>

        <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-200 flex-shrink-0">
          <button type="button" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto" @click="$emit('close')">
            Close
          </button>
        </div>

      </div> 
    </div>
  </Transition>
</template>

<script setup>
import { ref, watch } from 'vue';
import { format, parseISO } from 'date-fns';

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  initialLogs: {
    type: Object,
    default: () => ({ data: [], links: [], from: 0, to: 0, total: 0 }),
  },
});

const emit = defineEmits(['close']);

const logs = ref(props.initialLogs);
const loading = ref(false);

const formatTimestamp = (isoString) => {
    try {
        return format(parseISO(isoString), 'MMM d, yyyy h:mm a');
    } catch {
        return 'Invalid Date';
    }
};

// Fetch specific page using standard fetch API
const fetchPage = async (url) => {
    if (!url || loading.value) return;

    loading.value = true;
    try {
        const response = await fetch(url, {
             headers: {
                 'Accept': 'application/json',
                 'X-Requested-With': 'XMLHttpRequest',
             }
        });
        if (!response.ok) {
            throw new Error(`Network response was not ok (${response.status})`);
        }
        const data = await response.json();
        logs.value = data;
    } catch (error) {
        console.error("Error fetching logs page:", error);
        alert('Failed to load logs page. Please check console.');
    } finally {
        loading.value = false;
    }
};

watch(() => props.initialLogs, (newLogs) => {
    logs.value = newLogs || { data: [], links: [], from: 0, to: 0, total: 0 };
}, { immediate: true });

</script>

<style scoped>
/* Transition styles remain the same */
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-fade-enter-active .relative.transform,
.modal-fade-leave-active .relative.transform {
  transition: all 0.3s ease-in-out;
}
.modal-fade-enter-from .relative.transform,
.modal-fade-leave-to .relative.transform {
  opacity: 0;
  transform: translateY(10px) scale(0.95);
}
.modal-fade-enter-to .relative.transform,
.modal-fade-leave-from .relative.transform {
    opacity: 1;
    transform: translateY(0) scale(1);
}
</style>