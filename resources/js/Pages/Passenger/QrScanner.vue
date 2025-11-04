<template>
  <div class="min-h-screen bg-gray-50 flex flex-col items-center pt-16">
    <div class="w-full max-w-lg mx-auto p-6 bg-white shadow-xl rounded-2xl">
      <h1 class="text-3xl font-bold text-center text-[#f53300] mb-4">
        QR Code Scanner
      </h1>
      <p class="text-center text-gray-600 mb-6">
        Point your camera at the driver's QR code to verify their permit.
      </p>

      <div class="w-full border-4 border-gray-200 rounded-lg overflow-hidden relative" style="min-height: 350px;">
        <div id="qr-reader" class="w-full"></div>

        <div v-if="isLoading" class="absolute inset-0 bg-gray-100 flex items-center justify-center">
          <svg class="animate-spin -ml-1 mr-3 h-8 w-8 text-[#f53300]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span class="text-gray-700">Loading Camera...</span>
        </div>
      </div>
      
      <div v-if="error" class="mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm font-medium">
          <p class="font-bold">Error:</p>
          <p>{{ error }}</p>
      </div>

      <div class="mt-6 text-center">
        <button
          @click="router.visit(route('passenger.dashboard'))"
          class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-gray-500 hover:bg-gray-600 transition duration-150 ease-in-out"
        >
          <i class="fas fa-times mr-2"></i> Close Scanner
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { Html5Qrcode } from "html5-qrcode";

const isLoading = ref(true);
const error = ref(null);
let html5QrCode = null;
const qrCodeId = 'qr-reader';
const isStopping = ref(false); 

// Function to handle the successful scan
const onScanSuccess = async (decodedText, decodedResult) => { 
  
  if (isStopping.value) return;
  isStopping.value = true;

  console.log(`QR Code scanned: ${decodedText}`);
  
  const scannedText = decodedText.trim();
  let token = null;

  // --- START FIX ---
  // We will manually parse the string instead of using new URL()

  // Try to parse as a URL
  if (scannedText.includes('/qr/')) {
    const parts = scannedText.split('/qr/');
    token = parts.pop().split('?')[0]; // Get last part, remove query params just in case
  } 
  // Fallback: check if it's just the 26-char ULID token
  // (Based on your token '01K7E9Q5076Q8GX66QZ5JX2G1S')
  else if (/^[A-Z0-9]{26}$/.test(scannedText)) { 
    token = scannedText;
  }
  // --- END FIX ---


  // Now, act on the token
  if (token) {
    try {
      if (html5QrCode && html5QrCode.isScanning) {
        await html5QrCode.stop();
      }
      // This will now navigate. It will likely cause a 404, which is the next step.
      router.visit(route('qr.show', { token: token }), {
        method: 'get'
      });
    } catch (stopError) {
      console.error("Error stopping scanner or navigating:", stopError);
      isStopping.value = false; // Reset on failure
    }
  } else {
    // If no token found, show the error
    error.value = `Scanned content is invalid or unreadable: ${scannedText}`;
    isStopping.value = false;
  }
};

// Function to handle camera error
const onScanError = (errorMessage) => {
  if (errorMessage.includes("no camera") || errorMessage.includes("Permission denied")) {
    error.value = errorMessage;
    isLoading.value = false;
  }
};


onMounted(() => {
  // Wait a tiny bit for the DOM to be stable
  setTimeout(() => {
    try {
      html5QrCode = new Html5Qrcode(qrCodeId);

      const config = {
        fps: 10, 
        qrbox: { width: 250, height: 250 }, 
        aspectRatio: 1.0, 
      };

      html5QrCode.start(
        { facingMode: "environment" },
        config,
        onScanSuccess,
        onScanError
      )
      .then(() => {
        isLoading.value = false; // Hide spinner overlay
      })
      .catch(err => {
        // Fallback 2: Try front camera
        if (err.name.includes("OverconstrainedError") || err.name.includes("NotReadableError") || err.message.includes("environment")) {
          html5QrCode.start(
              { facingMode: "user" },
              config,
              onScanSuccess,
              onScanError
            ).then(() => {
              isLoading.value = false; // Hide spinner overlay
            }).catch(err => {
              error.value = `Camera initialization failed: ${err}.`;
              isLoading.value = false;
            });
        } else {
          error.value = `Camera initialization failed: ${err}.`;
          isLoading.value = false;
        }
      });
    } catch (e) {
      error.value = `Failed to initialize QR Scanner: ${e.message}`;
      isLoading.value = false;
    }
  }, 50); // 50ms delay
});

onUnmounted(() => {
  if (html5QrCode && html5QrCode.isScanning && !isStopping.value) { 
    html5QrCode.stop().catch(err => {
      console.error("Failed to stop scanner on unmount:", err);
    });
  }
});
</script>

<style scoped>
/* Scoped styles */
#qr-reader video {
  width: 100% !important;
  height: auto !important;
  border-radius: 4px; /* Match the container */
}
</style>