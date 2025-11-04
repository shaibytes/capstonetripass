<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-75" @click.self="close">
    <div class="relative bg-white rounded-lg shadow-xl overflow-hidden max-w-2xl w-full transform transition-all">

      <div v-if="loading" class="p-10 text-center">
        <i class="fas fa-spinner fa-spin text-4xl text-gray-500"></i>
        <p class="mt-2 text-gray-600">Loading Permit Details...</p>
      </div>

      <div v-else-if="permit" class="print-area">
        
        <div class="flex items-center justify-between border-b border-gray-200 p-6 pb-3 no-print">
            <h3 class="text-2xl font-bold text-gray-800">Permit Plate Preview</h3>
            <button @click="close" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>

        <div class="max-h-[80vh] overflow-y-auto p-6">
          <div
            class="a5-landscape-plate w-full overflow-hidden rounded-2xl bg-orange-50 p-6 shadow-lg sm:p-8"
            id="permitPlateToPrint"
          >
            <div class="flex items-center justify-between mb-4">
              <div class="flex items-center space-x-3">
                <img
                  src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSHikM8ysMh55k9aMDjyQp-gVgv5IUs_9xZwA&s" 
                   alt="LGU Logo"
                  class="h-10 w-10 rounded-full object-cover shadow-md"
                />
                
                <div>
                  <p class="text-sm font-medium text-orange-700">Municipality of</p>
                  <p class="text-lg font-bold text-orange-900">Cantilan</p>
                </div>
              </div>
            </div>

            <h2
              class="my-4 text-center text-2xl font-extrabold uppercase tracking-wide text-orange-900"
            >
              Tricycle Operator Permit
            </h2>

            <div
              class="mb-6 rounded-xl bg-orange-600 p-4 text-center text-white shadow-lg"
            >
              <p class="text-sm font-medium uppercase tracking-wider">
                Permit Number
              </p>
              <p class="text-3xl font-bold tracking-tight md:text-5xl">
                {{ permit.permit_number || 'N/A' }}
              </p>
            </div>

            <div class="flex flex-col items-center justify-center gap-6 py-4">
                
                <div class="flex-shrink-0 flex flex-col items-center">
                    <qrcode-vue
                        v-if="permit.qr_payload"
                        :value="permit.qr_payload"
                        :size="250" 
                        level="H"
                        class="border-4 border-white p-2 bg-white shadow-lg"
                    />
                    <p v-else class="text-red-500 text-sm mt-2">QR Code Unavailable</p>
                </div>

                <div class="text-center">
                    <p class="text-xl font-bold text-orange-800">SCAN FOR VERIFICATION</p>
                    <p class="text-sm mt-1 text-gray-700">
                        Validity can be checked instantly using the QR code.
                    </p>
                </div>
            </div>
            
          </div>
        </div>
      </div>

      <div v-else class="p-10 text-center">
        <i class="fas fa-exclamation-triangle text-4xl text-red-500"></i>
        <p class="mt-2 text-red-700">Could not load permit details.</p>
      </div>

      <div class="bg-gray-100 px-6 py-3 flex justify-end space-x-3 no-print">
        <button @click="close" type="button" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
          Close
        </button>
        <button v-if="permit && !loading" @click="printPermit" type="button" class="px-4 py-2 bg-blue-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-blue-700">
           <i class="fas fa-print mr-1"></i> Print Plate
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import QrcodeVue from 'qrcode.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  permit: { type: Object, default: null }, 
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const close = () => {
  emit('close');
};

const printPermit = () => {
  window.print();
};

const statusClass = (status) => {
  if (status === 'active') return 'text-green-600';
  if (status === 'expired') return 'text-red-600';
  return 'text-gray-600';
};
</script>



<style scoped>
/* Adjust A5 Landscape size approximation for printing */
.a5-landscape-plate {
  box-sizing: border-box;
  padding: 10mm; 
}

/* Print-specific styles (for A5 landscape) */
@media print {
  /* Hide everything on the page */
  body * {
    visibility: visible;
  }

  /* Make the print area and its contents visible */
  .print-area, .print-area * {
    visibility: visible;
  }

 .print-area > div { /* Targeting the inner wrapper: max-h-[80vh] overflow-y-auto p-6 */
        max-height: none !important; 
        overflow: visible !important;
        padding: 0 !important;
        margin: 0 !important;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
    }

  /* Style the plate itself for printing */
  .a5-landscape-plate {
    max-width: none !important;
    width: 210mm !important; 
    height: 148mm !important; 
    border: 1px solid black !important;
    box-shadow: none !important;
    margin: 0 !important;
    overflow: hidden; 
    box-sizing: border-box !important;
    
    /* Ensure colors print (critical for orange-50 background) */
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Hide buttons and other non-printable elements */
  .no-print {
     display: none !important;
  }

  /* Set page size and remove margins for the print job */
  @page {
      size: A5 landscape;
      margin: 0 !important;
  }
}
</style>