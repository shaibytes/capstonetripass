<template>
  <AdminLayout>
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Complaints & Inbox</h1> <p class="mt-1 text-gray-500">Manage complaints and view contact messages.</p> </div>

    <div class="border-b border-gray-200 mb-6">
      <nav class="flex -mb-px space-x-6" aria-label="Tabs">
        <button
          @click="activeTab = 'complaints'"
          :class="[
            'px-3 py-3 font-medium text-sm border-b-2 flex items-center gap-2',
            activeTab === 'complaints'
              ? 'border-orange-500 text-orange-600'
              : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
          ]"
        >
          <i class="fas fa-exclamation-triangle"></i> Complaints
        </button>

        <button
          @click="activeTab = 'inbox'"
          :class="[
            'px-3 py-3 font-medium text-sm border-b-2 flex items-center gap-2',
            activeTab === 'inbox'
              ? 'border-orange-500 text-orange-600'
              : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
          ]"
        >
          <i class="fas fa-inbox"></i> Inbox
        </button>
      </nav>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-md">

      <div v-if="$page.props.flash?.success" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded-md">
        {{ $page.props.flash.success }}
      </div>
      <div v-if="$page.props.flash?.error" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded-md">
        {{ $page.props.flash.error }}
      </div>
       <div v-if="$page.props.errors && Object.keys($page.props.errors).length > 0 && !showReplyModal" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded-md">
           Reply failed. Please check the form in the modal.
       </div>

      <div> 
        <h2 class="text-xl font-semibold mb-4">
            {{ activeTab === 'complaints' ? 'Passenger Complaints' : 'Contact Message Inbox' }}
            <span class="text-sm font-normal text-gray-500 ml-2">({{ filteredReports.length }} new)</span>
        </h2>

        <div v-if="filteredReports.length === 0" class="text-center text-gray-500 py-12">
            <i class="fas fa-envelope-open-text text-4xl mb-3 text-gray-400"></i>
            <p>No new {{ activeTab === 'complaints' ? 'complaints' : 'messages' }} found.</p>
        </div>

        <div v-else class="space-y-6">
            <div v-for="report in filteredReports" :key="report.type + '-' + report.id" class="p-4 border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow duration-200">
                <div class="flex justify-between items-start flex-wrap gap-2">
                    <div>
                        <p class="font-semibold text-gray-800">{{ report.sender_name }}</p>
                        <p class="text-sm text-gray-500">{{ report.sender_email }}</p>
                        <p class="text-xs text-gray-400 mt-1">Received: {{ report.received_at }}</p>
                    </div>
                    <span :class="statusClass(report.status)" class="px-2.5 py-1 text-xs font-medium rounded-full capitalize leading-tight">
                        {{ report.status.replace('_', ' ') }}
                    </span>
                </div>

                <div v-if="report.type === 'complaint' && report.context" class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded-md text-xs text-yellow-800 space-y-1">
                    <p v-for="(value, key) in report.context" :key="key" class="break-words">
                        <strong>{{ key }}:</strong> {{ value || 'N/A' }}
                    </p>
                </div>

                <p class="mt-3 text-sm text-gray-700 whitespace-pre-wrap bg-gray-50 p-3 rounded-md border border-gray-100">{{ report.message }}</p>

                <div class="mt-4 text-right">
                    <button
                       @click="openReplyModal(report)"
                       :disabled="report.status === 'replied'"
                       class="px-4 py-1.5 bg-blue-600 text-white text-xs font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span v-if="report.status === 'replied'">
                            <i class="fas fa-check-circle mr-1"></i> Replied
                        </span>
                        <span v-else>
                            <i class="fas fa-reply mr-1"></i> Reply via Email
                        </span>
                    </button>
                </div>
            </div>
        </div>
      </div>
    </div>

    <ReplyModal
        :show="showReplyModal"
        :report="selectedReport"
        @close="closeReplyModal"
    />

  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ReplyModal from '@/Components/Admin/ReplyModal.vue';

const props = defineProps({
  reports: Array,
});

// Default to 'complaints' tab
const activeTab = ref('complaints');

// Filter reports based on the active tab (unchanged logic)
const filteredReports = computed(() => {
  const targetType = activeTab.value === 'inbox' ? 'contact' : 'complaint';
  // Still filters by 'new' status as per previous logic
  return props.reports.filter(r => r.type === targetType && r.status === 'new');
});

// Modal State (unchanged)
const showReplyModal = ref(false);
const selectedReport = ref(null);

const openReplyModal = (report) => {
  selectedReport.value = report;
  showReplyModal.value = true;
};

const closeReplyModal = () => {
  showReplyModal.value = false;
  selectedReport.value = null;
};

// Helper for status badge styling (unchanged)
const statusClass = (status) => {
    switch (status) {
        case 'new': return 'bg-yellow-100 text-yellow-800 border border-yellow-200';
        case 'replied': return 'bg-green-100 text-green-800 border border-green-200';
        case 'archived': return 'bg-gray-100 text-gray-800 border border-gray-200';
        default: return 'bg-gray-100 text-gray-800 border border-gray-200';
    }
};
</script>