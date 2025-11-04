<template>
  <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto" @click.self="close">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75"></div>
    <div class="flex items-start justify-center min-h-screen p-4 sm:p-6">
      <div class="bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all my-8 w-full max-w-4xl">

        <div class="p-6 sm:px-8 bg-white border-b border-gray-200">
          <div class="flex justify-between items-start">
            <div>
              <h1 v-if="invoice" class="text-2xl font-bold text-gray-900">
                Payment Details
              </h1>
              <p v-if="invoice && invoice.driver" class="text-sm text-gray-500 mt-1">
                Applicant: <span class="font-medium text-gray-700">{{ invoice.driver.first_name }} {{ invoice.driver.last_name }}</span>
              </p>
            </div>
            <button @click="close" class="text-gray-400 hover:text-gray-600">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
          </div>
        </div>

        <div v-if="invoice" class="p-6 sm:px-8 max-h-[70vh] overflow-y-auto">
          <div class="grid gap-8" :class="invoice.status === 'paid' ? 'grid-cols-1 md:grid-cols-1' : 'grid-cols-1 md:grid-cols-2'">

            <div>
              <h2 class="text-lg font-semibold text-gray-800 mb-4">Invoice Details</h2>
              <div class="border rounded-lg overflow-hidden">
                 <table class="min-w-full divide-y divide-gray-200">
                   <thead class="bg-gray-50">
                     <tr>
                       <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                       <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                     </tr>
                   </thead>
                   <tbody class="bg-white divide-y divide-gray-200">
                     <tr v-for="item in invoice.items" :key="item.id">
                       <td class="px-4 py-3 text-sm text-gray-700">{{ item.description }}</td>
                       <td class="px-4 py-3 text-sm text-gray-900 text-right">₱{{ parseFloat(item.amount).toFixed(2) }}</td>
                     </tr>
                   </tbody>
                   <tfoot class="bg-gray-50">
                     <tr>
                       <td class="px-4 py-3 text-right text-sm font-bold text-gray-900">Total Amount</td>
                       <td class="px-4 py-3 text-right text-sm font-bold text-gray-900">₱{{ parseFloat(invoice.total_amount).toFixed(2) }}</td>
                     </tr>
                     <tr>
                       <td class="px-4 py-3 text-right text-sm font-medium text-gray-700">Amount Paid</td>
                       <td class="px-4 py-3 text-right text-sm font-medium text-gray-700">₱{{ parseFloat(invoice.amount_paid).toFixed(2) }}</td>
                     </tr>
                     <tr>
                       <td class="px-4 py-3 text-right text-lg font-bold" :class="invoice.status === 'paid' ? 'text-green-600' : 'text-orange-600'">Balance Due</td>
                       <td class="px-4 py-3 text-right text-lg font-bold" :class="invoice.status === 'paid' ? 'text-green-600' : 'text-orange-600'">₱{{ parseFloat(invoice.balance).toFixed(2) }}</td>
                     </tr>
                   </tfoot>
                 </table>
              </div>

              <h2 class="text-lg font-semibold text-gray-800 mt-6 mb-4">Payment History</h2>
               <div v-if="invoice.payments && invoice.payments.length > 0" class="space-y-2">
                  <div v-for="payment in invoice.payments" :key="payment.id" class="bg-gray-50 p-3 rounded-md border">
                     <div class="flex justify-between items-center">
                        <span class="font-bold text-green-700">₱{{ parseFloat(payment.amount).toFixed(2) }}</span>
                        <span class="text-xs text-gray-500">O.R. #{{ payment.official_receipt_number }}</span>
                     </div>
                     <p class="text-xs text-gray-600 mt-1">Paid on {{ new Date(payment.paid_at).toLocaleDateString() }} via {{ payment.payment_method }}</p>
                     <p v-if="payment.notes" class="text-xs text-gray-500 italic mt-1">Notes: {{ payment.notes }}</p>
                  </div>
                </div>
                <div v-else class="text-sm text-gray-500 italic">No payments have been logged yet.</div>
            </div>

            <div v-if="invoice.status !== 'paid'">
              <h2 class="text-lg font-semibold text-gray-800 mb-4">
                  Log New Payment
              </h2>
              <fieldset class="space-y-4">
                  <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">Amount to Pay</label>
                    <input v-model="form.amount" type="number" step="0.01" id="amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100 disabled:text-gray-500">
                    <p v-if="form.errors.amount" class="mt-1 text-sm text-red-600">{{ form.errors.amount }}</p>
                  </div>

                  <div>
                    <label for="or_number" class="block text-sm font-medium text-gray-700">Official Receipt (O.R.) Number</label>
                    <input v-model="form.official_receipt_number" type="text" id="or_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100 disabled:text-gray-500">
                    <p v-if="form.errors.official_receipt_number" class="mt-1 text-sm text-red-600">{{ form.errors.official_receipt_number }}</p>
                  </div>

                  <div>
                    <label for="paid_at" class="block text-sm font-medium text-gray-700">Payment Date</label>
                    <input v-model="form.paid_at" type="date" id="paid_at" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100 disabled:text-gray-500">
                    <p v-if="form.errors.paid_at" class="mt-1 text-sm text-red-600">{{ form.errors.paid_at }}</p>
                  </div>

                  <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700">Payment Method</label>
                    <select v-model="form.payment_method" id="payment_method" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100 disabled:text-gray-500">
                      <option>Cash</option>
                      <option>GCash</option>
                      <option>Bank Transfer</option>
                    </select>
                    <p v-if="form.errors.payment_method" class="mt-1 text-sm text-red-600">{{ form.errors.payment_method }}</p>
                  </div>

                  <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">Notes (Optional)</label>
                    <textarea v-model="form.notes" id="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm disabled:bg-gray-100 disabled:text-gray-500"></textarea>
                    <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
                  </div>
              </fieldset>
            </div>
            
            <div v-else class="p-6 bg-green-50 rounded-lg border border-green-200 flex items-center justify-center h-full">
                <div class="text-center">
                    <i class="fas fa-check-circle text-4xl text-green-600 mb-2"></i>
                    <h3 class="text-xl font-bold text-green-800">Invoice Fully Paid!</h3>
                    <p class="text-sm text-green-700 mt-1">This invoice has been settled in full. No further action is required.</p>
                </div>
            </div>

          </div>
        </div>

        <div class="bg-gray-50 px-8 py-4 border-t flex justify-end">
          <button
            v-if="invoice && invoice.status !== 'paid'"
            type="button"
            @click="submitPayment"
            :disabled="form.processing"
            class="px-6 py-2 font-semibold rounded-md text-white bg-orange-600 hover:bg-orange-700 shadow-md disabled:opacity-50"
          >
            {{ form.processing ? 'Saving...' : 'Log Payment' }}
          </button>
           <button
              v-else
              type="button"
              @click="close"
              class="px-6 py-2 font-semibold rounded-md text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 shadow-sm"
            >
              Close
            </button>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
  show: { type: Boolean, default: false },
  invoice: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const getTodayDate = () => new Date().toISOString().split('T')[0];

const form = useForm({
  amount: 0.00,
  official_receipt_number: '',
  payment_method: 'Cash',
  notes: '',
  paid_at: getTodayDate(),
});

// Watch invoice prop to reset form
watch(() => props.invoice, (newInvoice) => {
  if (newInvoice) {
    form.reset();
    // Set amount only if not paid
    form.amount = newInvoice.status !== 'paid' ? parseFloat(newInvoice.balance).toFixed(2) : 0.00;
    form.paid_at = getTodayDate();
  }
});

const close = () => {
  emit('close');
};

const submitPayment = () => {
  if (!props.invoice || props.invoice.status === 'paid') return; // Prevent submission if paid

  form.post(route('admin.payments.store', props.invoice.id), {
    preserveScroll: true,
    onSuccess: () => {
      close(); // Close modal on success
    },
    onError: (errors) => {
      console.error('Payment form errors:', errors);
    }
  });
};
</script>