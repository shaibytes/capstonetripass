<template>
  <Head title="Terms & Conditions" />

  <MainLayout>
    <div class="bg-white font-sans text-gray-800 -mt-16">
      <section class="bg-orange-50 pt-28 pb-12 text-center">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 class="text-4xl font-bold text-gray-900 mb-4">
            Terms and Conditions
          </h1>
          <p class="text-gray-600">
            Last Updated: October 9, 2025
          </p>
        </div>
      </section>

      <div class="py-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
          <div class="rounded-lg bg-yellow-50 border border-yellow-300 p-6 mb-12">
            <h3 class="text-lg font-bold text-yellow-900">
              <i class="fas fa-exclamation-triangle mr-2"></i>Important Disclaimer
            </h3>
            <p class="text-yellow-800 mt-2">
              This is a general template and is not legal advice. Please consult with a legal professional to ensure these Terms and Conditions are complete, accurate, and enforceable under Philippine law for your specific operations in Cantilan.
            </p>
          </div>
        
          <div class="prose prose-lg max-w-none prose-h2:font-bold prose-h2:text-gray-900 prose-a:text-orange-600 hover:prose-a:text-orange-800">
            
            <h2>1. Introduction & Agreement</h2>
            <p>
              Welcome to Tripass. These Terms and Conditions ("Terms") govern your use of the Tripass mobile application, website, and associated services (collectively, the "Service"), operated in partnership with the Local Government Unit (LGU) of Cantilan. By creating an account or using the Service, you agree to be bound by these Terms.
            </p>

            <h2>2. Definitions</h2>
            <ul>
              <li><strong>"Service"</strong> refers to the Tripass platform, which facilitates tricycle permit processing and connects Passengers with Drivers.</li>
              <li><strong>"User"</strong> means any person who accesses or uses the Service, including Drivers and Passengers.</li>
              <li><strong>"Driver"</strong> refers to a registered tricycle operator who uses the Service to manage permits and accept ride bookings.</li>
              <li><strong>"Passenger"</strong> refers to a user who registers to book rides through the Service.</li>
              <li><strong>"LGU Partner"</strong> refers to the Local Government Unit of Cantilan, Surigao del Sur.</li>
            </ul>

            <h2>3. Service Description</h2>
            <p>
              Tripass is a dual-purpose platform designed for the Cantilan community. It provides:
            </p>
            <ol>
              <li>A digital system for Drivers to apply for, manage, and renew their operational permits with the LGU Partner.</li>
              <li>A ride-booking service for Passengers to find and book rides with LGU-verified Drivers.</li>
              <li>A QR code verification system for Passengers to confirm the legitimacy and permit status of a Driver.</li>
            </ol>

            <h2>4. User Accounts & Responsibilities</h2>
            <p>
              To use the Service, you must register for an account. You agree to provide accurate, current, and complete information during registration and to update such information to keep it accurate. You are responsible for safeguarding your password and for all activities that occur under your account. Drivers are solely responsible for maintaining valid licenses, permits, and vehicle registrations as required by law and the LGU Partner.
            </p>

            <h2>5. User Conduct</h2>
            <p>
              All Users agree not to misuse the Service. This includes, but is not limited to, providing false information, creating multiple accounts, harassing other users, or using the service for any unlawful purpose. Drivers are expected to maintain professionalism, ensure their vehicle is safe, and adhere to all traffic laws. Passengers are expected to be respectful and not engage in behavior that endangers themselves or the Driver.
            </p>
            
            <h2>6. Disclaimers and Limitation of Liability</h2>
            <p>
              The Service is provided on an "as is" and "as available" basis. Tripass is a technology platform that connects users; it does not provide transportation services itself. We are not responsible for the actions, conduct, or safety of any Driver or Passenger, both on and off the platform. Our liability in connection with your use of the Service is strictly limited to the fullest extent permitted by law. The LGU Partner's verification process is based on the documents submitted by the Driver, and while we strive for accuracy, we do not guarantee the status of any Driver at any given moment.
            </p>

            <h2>7. Termination</h2>
            <p>
              We may terminate or suspend your access to the Service at our sole discretion, without prior notice or liability, for any reason, including a breach of these Terms. Upon termination, your right to use the Service will immediately cease.
            </p>

            <h2>8. Governing Law</h2>
            <p>
              These Terms shall be governed by and construed in accordance with the laws of the Republic of the Philippines, without regard to its conflict of law provisions. Any disputes arising from these Terms will be resolved in the appropriate courts located in Surigao del Sur.
            </p>

            <h2>9. Changes to Terms</h2>
            <p>
              We reserve the right to modify these Terms at any time. We will provide notice of any changes by posting the new Terms on this page and updating the "Last Updated" date. Your continued use of the Service after any such changes constitutes your acceptance of the new Terms.
            </p>

            <h2>10. Contact Us</h2>
            <p>
              If you have any questions about these Terms, please contact us through the information provided on our <a :href="route('contact')">Contact Us</a> page.
            </p>

          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, Link } from '@inertiajs/vue3';

// You might need to define this route in your web.php
const route = (name) => {
    // A simple mock for frontend display. Inertia will handle the actual routing.
    return name ? `/${name}` : '/';
};
</script>

<style scoped>
/* Scoped styles if needed */
</style>