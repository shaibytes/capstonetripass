<template>
  <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto" @click.self="close">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75"></div>

    <div class="flex items-start justify-center min-h-screen p-4 sm:p-6">
      <div class="bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all my-8 w-full max-w-2xl">

        <div class="p-4 sm:px-6 bg-white border-b border-gray-200">
          <div class="flex justify-between items-start">
            <div>
              <h3 class="text-lg font-medium text-gray-900">
                Reply to {{ report?.type === 'contact' ? 'Contact Message' : 'Complaint' }}
              </h3>
              <p v-if="report" class="text-sm text-gray-500 mt-1">
                From: {{ report.sender_name }} ({{ report.sender_email }})
              </p>
            </div>
            <button @click="close" class="text-gray-400 hover:text-gray-600">
              <i class="fas fa-times fa-lg"></i>
            </button>
          </div>
        </div>

        <form @submit.prevent="submitReply">
          <div class="p-4 sm:p-6 space-y-4 max-h-[60vh] overflow-y-auto">
             <div>
                <label class="block text-sm font-medium text-gray-700">Original Message:</label>
                <div class="mt-1 p-3 bg-gray-50 border border-gray-200 rounded-md text-sm text-gray-600 whitespace-pre-wrap">
                    {{ report?.message || 'Loading...' }}
                </div>
             </div>

             <div v-if="report?.type === 'complaint' && report.context">
                 <h4 class="text-sm font-medium text-gray-700">Complaint Context:</h4>
                 <div class="mt-1 p-3 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                     <ul class="list-disc list-inside">
                         <li v-for="(value, key) in report.context" :key="key">
                             <strong>{{ key }}:</strong> {{ value || 'N/A' }}
                         </li>
                     </ul>
                 </div>
             </div>

             <div>
               <label for="reply_message" class="block text-sm font-medium text-gray-700">Your Reply:</label>
               <textarea
                 id="reply_message"
                 v-model="replyForm.reply_message"
                 rows="5"
                 class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                 placeholder="Type your email reply here..."
                 required
               ></textarea>
               <p v-if="replyForm.errors.reply_message" class="mt-1 text-xs text-red-600">
                 {{ replyForm.errors.reply_message }}
               </p>
             </div>
          </div>

          <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t">
            <button
              type="submit"
              :disabled="replyForm.processing || !replyForm.reply_message"
              class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-orange-600 text-base font-medium text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50"
            >
              {{ replyForm.processing ? 'Sending...' : 'Send Reply' }}
            </button>
            <button
              type="button"
              @click="close"
              class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm"
            >
              Cancel
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  report: { // Expecting the report object with id, type, message, sender_*, context
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['close']);

const replyForm = useForm({
  reply_message: '',
});

// Reset form when modal opens or report changes
watch(() => props.report, (newReport) => {
  if (newReport && props.show) {
    replyForm.reset();
    replyForm.clearErrors();
  }
});

const close = () => {
  if (!replyForm.processing) {
    emit('close');
  }
};

const submitReply = () => {
  if (!props.report) return;

  replyForm.post(route('admin.reports.reply', { type: props.report.type, id: props.report.id }), {
    preserveScroll: true,
    onSuccess: () => {
      // Parent component will handle UI update based on flash message or reload
      close(); // Close the modal on success
    },
    onError: (errors) => {
      console.error("Reply error:", errors);
      // Errors are automatically displayed by the form
    }
  });
};
</script>