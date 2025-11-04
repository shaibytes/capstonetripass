<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-75" @click.self="closeModal">
    <div class="bg-white rounded-lg shadow-xl overflow-hidden max-w-2xl w-full transform transition-all"> 
      <form @submit.prevent="submit">
        <div class="px-6 py-4 bg-white border-b">
          <h2 class="text-xl font-bold text-gray-800">Add New Inspector</h2>
        </div>

        <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
           <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
              <input v-model="form.first_name" type="text" id="first_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
              <p v-if="form.errors.first_name" class="mt-1 text-xs text-red-600">{{ form.errors.first_name }}</p>
            </div>
             <div>
               <label for="middle_name" class="block text-sm font-medium text-gray-700">Middle Name <span class="text-gray-500">(Optional)</span></label>
               <input v-model="form.middle_name" type="text" id="middle_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                <p v-if="form.errors.middle_name" class="mt-1 text-xs text-red-600">{{ form.errors.middle_name }}</p>
             </div>
             <div>
              <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
              <input v-model="form.last_name" type="text" id="last_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
               <p v-if="form.errors.last_name" class="mt-1 text-xs text-red-600">{{ form.errors.last_name }}</p>
            </div>
             <div>
               <label for="contact_number" class="block text-sm font-medium text-gray-700">Contact Number</label>
               <input v-model="form.contact_number" type="tel" id="contact_number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="e.g., 09123456789">
                <p v-if="form.errors.contact_number" class="mt-1 text-xs text-red-600">{{ form.errors.contact_number }}</p>
             </div>
             <div class="md:col-span-2">
               <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
               <input v-model="form.address" type="text" id="address" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
               <p v-if="form.errors.address" class="mt-1 text-xs text-red-600">{{ form.errors.address }}</p>
             </div>
          </div>

           <div class="border-t pt-4 mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
               <div class="md:col-span-2">
                 <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                 <input v-model="form.email" type="email" id="email" required autocomplete="off" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                 <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
               </div>
                <div>
                   <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                   <input v-model="form.password" type="password" id="password" required autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                   <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                </div>
                 <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                    <input v-model="form.password_confirmation" type="password" id="password_confirmation" required autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                 </div>
           </div>
        </div>

        <div class="px-6 py-3 bg-gray-50 flex justify-end space-x-3">
          <button type="button" @click="closeModal" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
            Cancel
          </button>
          <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-green-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50">
            {{ form.processing ? 'Saving...' : 'Add Inspector' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({
  show: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

// ✅ ADDED contact_number back to form state
const form = useForm({
  first_name: '',
  middle_name: '',
  last_name: '',
  contact_number: '', // <-- Added back
  address: '',
  email: '',
  password: '',
  password_confirmation: '',
});

const closeModal = () => {
  emit('close');
};

// Reset form when modal closes
watch(() => props.show, (newVal) => {
  if (!newVal) {
    setTimeout(() => {
        form.reset();
        form.clearErrors();
    }, 200);
  }
});

// Submit function remains the same
const submit = () => {
  form.post(route('admin.inspectors.store'), {
    preserveScroll: true,
    onSuccess: () => {
      closeModal();
    },
    onError: (errors) => {
      console.error("Inspector creation error:", errors);
    }
  });
};
</script>