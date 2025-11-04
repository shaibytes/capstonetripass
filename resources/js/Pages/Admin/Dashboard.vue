<template>
  <AdminLayout>
    <Head title="Admin Dashboard" /> 
    <div class="space-y-6 flex flex-col h-full">
      <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4">
        <div>
          <h1 class="text-3xl font-bold text-slate-800">Welcome back, Admin!</h1>
          <p class="mt-1 text-slate-500">Here's a summary of the Tripass system.</p>
        </div>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-6">
        <template v-for="card in statCards" :key="card.title">
          <Link v-if="card.isLink" :href="route('admin.reports')" class="group bg-white pt-6 pb-4 px-4 rounded-xl shadow-sm border border-slate-200/80 hover:shadow-lg hover:-translate-y-1 transition-all duration-300 ease-in-out">
            <div class="flex justify-between items-start">
              <div class="space-y-1">
                <p class="text-sm font-medium text-slate-500">{{ card.title }}</p>
                <p class="text-2xl font-bold" :class="card.textClass">View</p>
              </div>
              <div class="flex-shrink-0 h-12 w-12 rounded-lg flex items-center justify-center" :class="card.bgClass">
                <i :class="[card.icon, 'text-2xl', card.textClass]"></i>
              </div>
            </div>
          </Link>
          <div v-else class="bg-white pt-6 pb-4 px-4 rounded-xl shadow-sm border border-slate-200/80 hover:shadow-lg hover:-translate-y-1 transition-all duration-300 ease-in-out">
            <div class="flex justify-between items-start">
              <div class="space-y-1">
                <p class="text-sm font-medium text-slate-500">{{ card.title }}</p>
                <p class="text-3xl font-bold" :class="card.textClass">{{ card.count }}</p>
              </div>
              <div class="flex-shrink-0 h-12 w-12 rounded-lg flex items-center justify-center" :class="card.bgClass">
                <i :class="[card.icon, 'text-2xl', card.textClass]"></i>
              </div>
            </div>
          </div>
        </template>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 flex-grow">

        <div class="lg:col-span-1 bg-white p-6 rounded-xl shadow-sm border border-slate-200/80 flex flex-col">
          <ApplicationStatusChart :stats="props.stats" />
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200/80 flex flex-col">
          <div class="p-6 border-b border-slate-200">
            <h2 class="text-lg font-bold text-slate-800">Activity Feed</h2>
          </div>
          <div class="p-6 space-y-4 overflow-y-auto flex-grow" style="max-height: 400px; min-height: 200px;">
            <div v-if="liveActivities.length === 0" class="text-center py-8 text-slate-400 flex flex-col items-center justify-center h-full">
              <i class="fas fa-stream text-4xl mb-3"></i>
              <p class="text-sm">No recent activity recorded.</p>
            </div>
            <div v-else v-for="activity in liveActivities" :key="activity.id" class="flex items-center space-x-3 text-sm">
                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center">
                    <i class="fas fa-history text-slate-500"></i> </div>
                <div class="flex-grow">
                    <p class="text-slate-700 leading-tight">
                        <span class="font-semibold">{{ activity.causer_name }}</span> {{ activity.description }}
                    </p>
                    <p class="text-xs text-slate-400">{{ activity.created_at_relative }}</p>
                </div>
            </div>
            </div>
           <div class="p-4 border-t border-slate-200 text-center">
                <button @click="openAuditLogModal" class="text-sm text-blue-600 hover:underline disabled:opacity-50 disabled:cursor-not-allowed" :disabled="isLoadingLogs">
                   <span v-if="isLoadingLogs"><i class="fas fa-spinner fa-spin mr-1"></i>Loading...</span>
                   <span v-else>View Full Audit Log</span>
                </button>
           </div>
        </div>
      </div>
    </div>

    <AuditLogModal
        :show="showAuditLogModal"
        :initial-logs="fullAuditLogs"
        @close="showAuditLogModal = false"
    />
  </AdminLayout>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuditLogModal from '@/Components/AuditLogModal.vue';
import ApplicationStatusChart from '@/Components/ApplicationStatusChart.vue'; // <-- ADDED IMPORT

const props = defineProps({
  stats: { type: Object, default: () => ({}) },
  latestActivities: { type: Array, default: () => [] },
  upcomingInspections: { type: Array, default: () => [] }, // This prop is no longer used by the template, but safe to leave
});

// --- State ---
const liveActivities = ref([...props.latestActivities]);
const maxLogEntries = ref(7); 
const showAuditLogModal = ref(false); 
const fullAuditLogs = ref({ data: [], links: [], from:0, to:0, total:0 }); 
const isLoadingLogs = ref(false); 

// --- Stat Cards (Unchanged) ---
const statCards = computed(() => [
  { title: 'Pending Applications', count: props.stats.pending_applications || 0, icon: 'fas fa-hourglass-half', bgClass: 'bg-yellow-100', textClass: 'text-yellow-600' },
  { title: 'For Inspection', count: props.stats.for_inspection || 0, icon: 'fas fa-search', bgClass: 'bg-blue-100', textClass: 'text-blue-600' },
  { title: 'Verified Drivers', count: props.stats.verified_drivers || 0, icon: 'fas fa-check-circle', bgClass: 'bg-green-100', textClass: 'text-green-600' },
  { title: 'Expired Permits', count: props.stats.expired_permits || 0, icon: 'fas fa-exclamation-triangle', bgClass: 'bg-red-100', textClass: 'text-red-600' },
  { title: 'Registered Users', count: props.stats.registered_users || 0, icon: 'fas fa-users', bgClass: 'bg-indigo-100', textClass: 'text-indigo-600' },
]);

// --- Open Modal Method (Unchanged) ---
const openAuditLogModal = () => {
    if (isLoadingLogs.value) return;
    fetchFullLogs(route('admin.auditlogs.index')); 
};

// --- Fetch Full Logs Method (Unchanged) ---
const fetchFullLogs = async (url) => {
    if (!url) return; 
    isLoadingLogs.value = true;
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
        fullAuditLogs.value = data; 
        showAuditLogModal.value = true; 
    } catch (error) {
        console.error('Failed to fetch full audit logs:', error);
        alert(`Could not load audit logs. Please check the console for details. Error: ${error.message}`);
    } finally {
        isLoadingLogs.value = false;
    }
};

// --- Echo Listener (Unchanged) ---
onMounted(() => {
    window.Echo.channel('admin.portal')
        .listen('.new-activity-log', (eventData) => {
            console.log('New Activity Log Received:', eventData); 

            liveActivities.value.unshift(eventData);

            if (liveActivities.value.length > maxLogEntries.value) {
                liveActivities.value.pop(); 
            }
        })
        .error((error) => {
            console.error("Echo channel error on 'admin.portal':", error);
        });
});

onUnmounted(() => {
    window.Echo.leaveChannel('admin.portal');
});

</script>