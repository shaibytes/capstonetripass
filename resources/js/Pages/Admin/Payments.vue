<template>
  <AdminLayout>
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Permit Payments</h1>
      <p class="mt-1 text-gray-500">View and manage unpaid invoices for permit applications.</p>
    </div>

    <div v-if="$page.props.flash && $page.props.flash.success" class="mb-4 bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg">
      {{ $page.props.flash.success }}
    </div>

    <div class="bg-white overflow-hidden sm:rounded-lg p-6 mb-6">
      <div class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        
        <div class="relative flex-grow">
          <input
            v-model="search"
            type="text"
            placeholder="Search by Permit ID or Driver Name..."
            class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
          />
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
        </div>
        
        <div class="flex-shrink-0">
          <select v-model="filterStatus" id="status" class="rounded-lg border-gray-300 focus:ring-orange-500 focus:border-orange-500">
            <option value="all">All Statuses</option>
            <option value="unpaid">Unpaid</option>
            <option value="partially_paid">Partially Paid</option>
            <option value="paid">Paid</option>
          </select>
        </div>
        
        <div class="flex-shrink-0">
          <button @click="clearFilters" class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
            <i class="fas fa-times mr-1"></i> Clear
          </button>
        </div>
      </div>
    </div>
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Permit ID</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th> 
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance Due</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Application Date</th>
              <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="filteredInvoices.length === 0">
              <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                <span v-if="invoices.length === 0">No invoices found.</span>
                <span v-else>No invoices match your current filters.</span>
              </td>
            </tr>
            <tr v-for="invoice in filteredInvoices" :key="invoice.invoice_id">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ invoice.permit_id }}</td>
              
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="flex-shrink-0 h-10 w-10">
                    <img v-if="invoice.driver_photo_url" class="h-10 w-10 rounded-full object-cover" :src="invoice.driver_photo_url" :alt="invoice.driver_name">
                    <div v-else class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-600 font-semibold">
                      {{ invoice.driver_initial }}
                    </div>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">{{ invoice.driver_name }}</div>
                    <div class="text-sm text-gray-500">{{ invoice.driver_contact }}</div>
                  </div>
                </div>
              </td>

              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="statusClass(invoice.status)" class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full capitalize">
                  {{ invoice.status.replace('_', ' ') }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-700">₱ {{ invoice.balance }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ invoice.application_date }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                <button
                  @click="openPaymentModal(invoice.invoice_id)"
                  class="font-semibold"
                  :class="{
                    'text-orange-600 hover:text-orange-900': invoice.status !== 'paid',
                    'text-blue-600 hover:text-blue-800': invoice.status === 'paid'
                  }"
                >
                  <span v-if="invoice.status === 'paid'">
                      <i class="fas fa-eye mr-1"></i> View Payment
                  </span>
                  <span v-else>
                      <i class="fas fa-receipt mr-1"></i> Log Payment
                  </span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AdminLayout>

  <PaymentDetailsModal
    :show="showModal"
    :invoice="selectedInvoice"
    @close="closePaymentModal"
  />
</template>

<script setup>
import { ref, computed } from 'vue'; 
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PaymentDetailsModal from '@/Components/Admin/PaymentDetailsModal.vue';
import axios from 'axios';

const props = defineProps({
  invoices: Array,
});

// Search and Filter Logic
const search = ref('');
const filterStatus = ref('all');

const filteredInvoices = computed(() => {
  return props.invoices.filter(invoice => {
    const searchLower = search.value.toLowerCase();
    const matchesSearch = (
      String(invoice.permit_id).includes(searchLower) ||
      (invoice.driver_name && invoice.driver_name.toLowerCase().includes(searchLower))
    );
    
    const matchesStatus = filterStatus.value === 'all' || invoice.status === filterStatus.value;
    
    return matchesSearch && matchesStatus;
  });
});

const clearFilters = () => {
  search.value = '';
  filterStatus.value = 'all';
};

// Modal Logic
const showModal = ref(false);
const selectedInvoice = ref(null);
const isLoading = ref(false);

const openPaymentModal = (invoiceId) => {
  if (isLoading.value) return;
  
  isLoading.value = true;
  axios.get(route('admin.payments.show', invoiceId))
    .then(response => {
      selectedInvoice.value = response.data;
      showModal.value = true;
    })
    .catch(error => {
      console.error("Failed to fetch invoice details:", error);
      alert('Could not load invoice details.');
    })
    .finally(() => {
      isLoading.value = false;
    });
};

const closePaymentModal = () => {
  showModal.value = false;
  selectedInvoice.value = null;
};

const statusClass = (status) => {
  switch (status) {
    case 'paid':
      return 'bg-green-100 text-green-800';
    case 'unpaid':
    case 'pending': 
      return 'bg-yellow-100 text-yellow-800';
    case 'partially_paid':
      return 'bg-blue-100 text-blue-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
};
</script>