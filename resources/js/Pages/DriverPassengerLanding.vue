<template>
  <MainLayout>
    <div class="min-h-screen bg-white font-sans text-gray-800">
      <section class="text-center pt-40 pb-40 px-4 hero-background -mt-16">
        <h1
          class="font-poppins text-5xl lg:text-8xl font-extrabold leading-tight mb-2 shine-inside-text"
        >
          Verified Permits,<br />Safer Rides
        </h1>

        <p class="text-xl text-gray-600 mb-8">
          <i> Streamline your Tricycle Journey </i>
        </p>

        <a
          href="#choose-your-journey"
          class="inline-block px-10 py-3 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-xl shadow-lg transform transition-all duration-300 ease-in-out hover:scale-105 mb-8"
        >
          Get Started
        </a>

        <div
          class="flex items-center justify-center space-x-4 text-sm text-green-700"
        >
          <span class="text-green-500">●</span>
          <p class="text-green-500">Instant Verification</p>
          <span class="text-blue-500">●</span>
          <p class="text-blue-500">Reliable and Secure</p>
        </div>
      </section>

      <section id="choose-your-journey" class="py-16 bg-white text-center px-4">
        <h1 class="text-4xl font-bold mb-4">Join the Platform</h1>
        <p class="text-gray-600">Become part of Cantilan's trusted transport network,</p>
        <p class="mb-10 text-gray-600">connecting LGU-verified drivers with passengers for a safer community.</p>
        <div class="grid md:grid-cols-2 gap-8 max-w-4xl mx-auto">
          <div
            class="p-8 rounded-3xl bg-white shadow-lg transition-all duration-300 ease-in-out border border-gray-100 hover:shadow-xl hover:scale-105"
          >
            <div class="flex justify-center mb-6">
              <i class="far fa-id-card text-5xl" style="color: #f53300"></i>
            </div>

            <h3 class="text-2xl font-bold text-gray-900 mb-2 text-center">
              For Drivers
            </h3>

            <p class="mb-6 text-gray-600 text-base text-center">
              Go digital, skip the lines, and connect directly with passengers.
            </p>

            <ul
              class="text-left list-none mb-8 text-gray-700 space-y-3 text-sm"
            >
              <li class="flex items-center">
                <i class="fas fa-file-alt text-green-500 mr-2 text-xl"></i>
                Apply or Renew Permits Online
              </li>
              <li class="flex items-center">
                <i class="fas fa-qrcode text-blue-500 mr-2 text-xl"></i>
                Receive Your Digital QR ID
              </li>
              <li class="flex items-center">
                <i class="fas fa-clipboard-list text-purple-500 mr-2 text-xl"></i>
                Track Permit Application Status
              </li>
              <li class="flex items-center">
                <i class="fas fa-user-check text-orange-500 mr-2 text-xl"></i>
                Accept Passenger Bookings
              </li>
            </ul>

            <Link
              :href="route('driver.register')"
              class="inline-block px-10 py-3 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-xl shadow-lg transform transition-all duration-300 ease-in-out hover:scale-105"
            >
              Register as Driver
            </Link>
          </div>

          <div
            class="p-8 rounded-3xl bg-white shadow-lg transition-all duration-300 ease-in-out border border-gray-100 hover:shadow-xl hover:scale-105"
          >
            <div class="flex justify-center mb-6">
              <i
                class="far fa-user-circle text-5xl"
                style="color: #f53300"
              ></i>
            </div>

            <h3 class="text-2xl font-bold text-gray-900 mb-2 text-center">
              For Passengers
            </h3>

            <p class="mb-6 text-gray-600 text-base text-center">
              Your guide to booking safe, convenient, and LGU-verified rides.
            </p>

            <ul
              class="text-left list-none mb-8 text-gray-700 space-y-3 text-sm"
            >
              <li class="flex items-center">
                <i class="fas fa-shield-alt text-green-500 mr-2 text-xl"></i>
                Book LGU-Verified Drivers Only
              </li>
              <li class="flex items-center">
                <i class="fas fa-qrcode text-blue-500 mr-2 text-xl"></i>
                Scan Driver QR Codes for Instant Verification
              </li>
              <li class="flex items-center">
                <i
                  class="fas fa-map-marker-alt text-orange-500 mr-2 text-xl"
                ></i>
                Find and Book Available Drivers
              </li>
              <li class="flex items-center">
                <i class="fas fa-star text-red-500 mr-2 text-xl"></i>
                Rate Your Ride & Report Concerns
              </li>
            </ul>

            <Link
              :href="route('passenger.register')"
              class="inline-block px-10 py-3 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-xl shadow-lg transform transition-all duration-300 ease-in-out hover:scale-105"
            >
              Register as Passenger
            </Link>
          </div>
        </div>
      </section>
      
      <section class="pt-20 pb-24 bg-gray-50 text-center px-4">
        <h2 class="text-3xl font-bold mb-4">Why Choose Tripass?</h2>
        <p class="mb-12 text-gray-600">
          Safety, Efficiency, and Community Trust in Every Ride.
        </p>
        <div class="grid md:grid-cols-3 gap-8 max-w-6xl mx-auto">
          <div
            class="feature-card p-8 bg-white rounded-2xl shadow-md border border-gray-100 opacity-0 animate-fadeIn delay-100 text-center"
          >
            <div
              class="flex items-center justify-center h-16 w-16 rounded-full bg-orange-100 mb-5 mx-auto"
            >
              <svg
                class="h-8 w-8 text-orange-500"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                />
              </svg>
            </div>
            <h3 class="font-bold text-lg mb-2">LGU-Verified Permits</h3>
            <p class="text-sm text-gray-600">
              Tripass requires every driver to pass a comprehensive vetting and
              inspection process. All permits are managed online and officially
              approved by the local government unit for complete legitimacy.
            </p>
          </div>

          <div
            class="feature-card p-8 bg-white rounded-2xl shadow-md border border-gray-100 opacity-0 animate-fadeIn delay-300 text-center"
          >
            <div
              class="flex items-center justify-center h-16 w-16 rounded-full bg-orange-100 mb-5 mx-auto"
            >
              <svg
                class="h-8 w-8 text-orange-500"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 4v1m6 11h2m-6.5-1.5l-2.12-2.12M18 12h2M4 12h2m10.5 6.5l-2.12 2.12M12 20v-1m0-13V4m-6.5 1.5L3.38 3.38M6 18l-2.12 2.12"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M16 8v8H8V8h8zm-2 2h-4v4h4v-4z"
                />
              </svg>
            </div>
            <h3 class="font-bold text-lg mb-2">QR Verification</h3>
            <p class="text-sm text-gray-600">
              For your safety, every official driver is issued a unique QR code.
              A quick scan instantly confirms that the driver is legitimate and
              holds a valid, active permit to operate.
            </p>
          </div>

          <div
            class="feature-card p-8 bg-white rounded-2xl shadow-md border border-gray-100 opacity-0 animate-fadeIn delay-500 text-center"
          >
            <div
              class="flex items-center justify-center h-16 w-16 rounded-full bg-orange-100 mb-5 mx-auto"
            >
              <svg
                class="h-8 w-8 text-orange-500"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
            </div>
            <h3 class="font-bold text-lg mb-2">Verified-Only Booking</h3>
            <p class="text-sm text-gray-600">
              Our system guarantees you can only book drivers with an active and
              valid LGU permit. Drivers with expired or rejected permits are
              automatically prevented from accepting rides, ensuring a safe
              journey.
            </p>
          </div>
        </div>
      </section>
      </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from "@/Layouts/MainLayout.vue";
import { Link } from "@inertiajs/vue3";
</script>

<style scoped>
/* NOTE: The following rule should be moved to a global CSS file (e.g., app.css)
   to ensure it applies to the whole page.
   html {
     scroll-behavior: smooth;
   }
*/

/* --- Styles for the shine animation INSIDE the text --- */
.shine-inside-text {
  color: transparent;
  background-image: linear-gradient(
      90deg,
      transparent 20%,
      rgba(255, 184, 31, 0.6) 50%,
      transparent 80%
    ),
    linear-gradient(to right, #f97316, #ef4444);
  background-clip: text;
  -webkit-background-clip: text;
  background-size: 200% 100%, 100% 100%;
  background-position: 200% 0, 0 0;
  animation: shine-clip 8s infinite linear;
  animation-delay: 2s;
}

@keyframes shine-clip {
  to {
    background-position: -200% 0, 0 0;
  }
}

/* --- Animation keyframes --- */
@keyframes slideInLeft {
  from {
    opacity: 0;
    transform: translateX(-40px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}
@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(40px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}
@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

.animate-slideInLeft {
  animation: slideInLeft 1s ease forwards;
}
.animate-slideInRight {
  animation: slideInRight 1s ease forwards;
}
.animate-fadeIn {
  animation: fadeIn 1s ease forwards;
}

.delay-100 {
  animation-delay: 0.2s;
}
.delay-300 {
  animation-delay: 0.6s;
}
.delay-500 {
  animation-delay: 1s;
}

.hero-background {
  background-color: #fff9f6;
  background-image: radial-gradient(
      ellipse at 80% 80%,
      rgba(255, 127, 80, 0.15) 0%,
      transparent 50%
    ),
    radial-gradient(
      ellipse at 20% 20%,
      rgba(255, 165, 0, 0.15) 0%,
      transparent 50%
    );
}

.font-poppins {
  font-family: "Poppins", sans-serif;
}

/* --- Gradient Outline Button Styles --- */
.gradient-outline-btn {
  /* Initial state: Transparent background, vivid orange text, gradient border */
  background-color: transparent; /* Changed to transparent */
  color: #f53300; /* Vivid Orange Text Color */
  border: 3px solid transparent; /* Transparent border to hold border-image */
  padding: 10px 40px;
  border-image: linear-gradient(to right, #f97316, #ef4444) 1;
  border-image-slice: 1; /* Ensure border-image covers the whole border */
  border-radius: 0.75rem; /* Match Tailwind rounded-xl */
  /* Re-added transition, shadow, and transform that were removed from the template */
  transition: all 0.3s ease-in-out;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1),
    0 4px 6px -2px rgba(0, 0, 0, 0.05); /* Tailwind shadow-lg equivalent */
  transform: scale(1); /* Initial scale */
}

.gradient-outline-btn:hover {
  /* On hover: maintain gradient border, slightly change background, and scale up */
  background-color: rgba(255, 255, 255, 0.7); /* Subtle white background on hover */
  color: #f53300; /* Text color remains vibrant orange */
  border-color: transparent; /* Keep border transparent as border-image takes over */
  border-image: linear-gradient(to right, #f97316, #ef4444) 1; /* Keep gradient border */
  border-image-slice: 1;
  transform: scale(1.05); /* Scale up on hover */
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2); /* Enhanced shadow on hover */
}

/* New style for the card hover glow */
#choose-your-journey .grid > div:hover {
  box-shadow: 0 20px 25px -5px rgba(249, 115, 22, 0.3), /* Orange glow */
    0 8px 10px -6px rgba(249, 115, 22, 0.2); /* Smaller orange glow */
  transform: scale(1.05); /* Keep the existing scale effect */
}

/* START: NEW STYLE FOR "WHY CHOOSE TRIPASS" CARD HOVER ANIMATION */
.feature-card {
  transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
}

.feature-card:hover {
  transform: translateY(-10px) scale(1.03);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1),
    0 8px 10px -6px rgba(0, 0, 0, 0.1);
}
/* END: NEW STYLE */
</style>
