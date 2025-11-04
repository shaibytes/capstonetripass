<template>
  <Head title="Contact Us" />

  <MainLayout>
    <div class="bg-white font-sans text-gray-800 -mt-16">
      <section class="bg-orange-50 pt-28 pb-12 text-center">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 class="text-4xl font-bold text-gray-900 mb-4">
            Get in Touch
          </h1>
          <p class="text-lg text-gray-600 max-w-3xl mx-auto">
            We're here to help. Whether you have a question, feedback, or need support, please don't hesitate to reach out.
          </p>
        </div>
      </section>

      <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="grid lg:grid-cols-5 gap-10 xl:gap-16">

            <div class="lg:col-span-2">
              <h2 class="text-3xl font-bold text-gray-900 mb-4">Contact Information</h2>
              <p class="text-gray-600 mb-8">
                Find us at our office or send us a message through our digital channels. We look forward to hearing from you.
              </p>

              <div class="space-y-6">
                <div class="flex items-start">
                  <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-xl bg-gradient-to-r from-orange-500 to-red-600 text-white mr-4">
                    <i class="fas fa-map-marker-alt text-xl"></i>
                  </div>
                  <div>
                    <h4 class="font-bold text-lg text-gray-800">Address</h4>
                    <p class="text-gray-600">Ortega Street, Cantilan, 8317 Surigao del Sur</p>
                  </div>
                </div>

                <div class="flex items-start">
                  <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-xl bg-gradient-to-r from-orange-500 to-red-600 text-white mr-4">
                    <i class="fas fa-envelope text-xl"></i>
                  </div>
                  <div>
                    <h4 class="font-bold text-lg text-gray-800">Email Us</h4>
                    <p class="text-gray-600 hover:text-orange-600 transition-colors">tripasscapstone@gmail.com</p>
                  </div>
                </div>

                <div class="flex items-start">
                  <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-xl bg-gradient-to-r from-orange-500 to-red-600 text-white mr-4">
                    <i class="fas fa-phone-alt text-xl"></i>
                  </div>
                  <div>
                    <h4 class="font-bold text-lg text-gray-800">Call Us</h4>
                    <p class="text-gray-600">(086) 212 5233</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="lg:col-span-3">
              <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Send Us a Message</h2>

                <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">
                    {{ $page.props.flash.error }}
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                  <div>
                    <label for="name" class="block mb-2 text-sm font-medium text-gray-700">Full Name</label>
                    <input 
                      type="text" 
                      id="name" 
                      v-model="form.name" 
                      class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500" 
                      placeholder="Juan Dela Cruz" 
                      required
                    >
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                  </div>
                  <div>
                    <label for="email" class="block mb-2 text-sm font-medium text-gray-700">Email Address</label>
                    <input 
                      type="email" 
                      id="email" 
                      v-model="form.email" 
                      class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500" 
                      placeholder="you@example.com" 
                      required
                    >
                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                  </div>
                  <div>
                    <label for="message" class="block mb-2 text-sm font-medium text-gray-700">Your Message</label>
                    <textarea 
                      id="message" 
                      v-model="form.message" 
                      rows="5" 
                      class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500" 
                      placeholder="Let us know how we can help..." 
                      required
                    ></textarea>
                    <p v-if="form.errors.message" class="mt-1 text-sm text-red-600">{{ form.errors.message }}</p>
                  </div>
                  <div>
                    <button 
                      type="submit" 
                      :disabled="form.processing"
                      class="w-full px-8 py-3 bg-gradient-to-r from-orange-500 to-red-600 text-white font-semibold rounded-xl shadow-lg transform transition-all duration-300 ease-in-out hover:scale-105 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 disabled:opacity-50"
                    >
                      <span v-if="form.processing">Sending...</span>
                      <span v-else>Send Message</span>
                    </button>
                  </div>
                </form>

              </div>
            </div>
            
          </div>
        </div>
      </section>

      <section class="bg-orange-50 py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-center text-gray-900 mb-8">Our Location</h2>
            <div class="overflow-hidden rounded-2xl shadow-lg border border-gray-200">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3936.967644704584!2d125.97468857501067!3d9.336130490738018!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3303d71edd6c4369%3A0xc269291b4426a680!2sTribunal%20-%20Cantilan%20Town%20Hall!5e0!3m2!1sen!2sph!4v1760004817813!5m2!1sen!2sph"
                    class="w-full h-96 border-0" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
      </section>

    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, useForm } from '@inertiajs/vue3';

// 1. Initialize the form data with useForm
const form = useForm({
  name: '',
  email: '',
  message: ''
});

// 2. Define the submit function
const submit = () => {
    // 3. Use form.post() which automatically includes the CSRF token
    form.post(route('contact.store'), {
        // Since the controller redirects back with a flash message, 
        // we reset the form data on success.
        onSuccess: () => {
            form.reset();
        },
        // Error handling is automatic (errors are available via form.errors)
    });
};
</script>

<style scoped>
/* You can add any component-specific styles here if needed */
</style>