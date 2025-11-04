<template>
    <DriverLayout>
        <div class="max-w-2xl mx-auto p-4 sm:p-6 lg:p-8">
            <div class="bg-white p-8 rounded-xl shadow-md">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Permit Application</h1>
                <p class="text-gray-500 mb-8">Fill out the form to apply for a new permit or renew an existing one.</p>

                <form @submit.prevent="submit">
                    
                    <div class="space-y-6">

                        <!-- Application Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Application Type</label>
                            <div class="flex items-center space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" v-model="form.type" value="new" class="focus:ring-orange-500 h-4 w-4 text-orange-600 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-600">New Application</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" v-model="form.type" value="renewal" class="focus:ring-orange-500 h-4 w-4 text-orange-600 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-600">Renewal</span>
                                </label>
                            </div>
                            <p v-if="form.errors.type" class="mt-2 text-sm text-red-600">{{ form.errors.type }}</p>
                        </div>

                        <!-- Previous Permit Number (Conditional) -->
                        <div v-if="form.type === 'renewal'">
                            <label for="previous_number" class="block text-sm font-medium text-gray-700">Previous Permit Number</label>
                            <input type="text" v-model="form.previous_number" id="previous_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="e.g., 2024-1234">
                            <p v-if="form.errors.previous_number" class="mt-2 text-sm text-red-600">{{ form.errors.previous_number }}</p>
                        </div>

                        <!-- File Uploads -->
                        <div class="border-t pt-6 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Clearance</label>
                                <input type="file" @input="form.brgy_clearance = $event.target.files[0]" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100"/>
                                <p v-if="form.errors.brgy_clearance" class="mt-2 text-sm text-red-600">{{ form.errors.brgy_clearance }}</p>
                            </div>
                             <div>
                                <label class="block text-sm font-medium text-gray-700">OR/CR</label>
                                <input type="file" @input="form.orcr = $event.target.files[0]" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100"/>
                                <p v-if="form.errors.orcr" class="mt-2 text-sm text-red-600">{{ form.errors.orcr }}</p>
                            </div>
                             <div>
                                <label class="block text-sm font-medium text-gray-700">Driver's License</label>
                                <input type="file" @input="form.license = $event.target.files[0]" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100"/>
                                <p v-if="form.errors.license" class="mt-2 text-sm text-red-600">{{ form.errors.license }}</p>
                            </div>
                             <div>
                                <label class="block text-sm font-medium text-gray-700">Cedula</label>
                                <input type="file" @input="form.cedula = $event.target.files[0]" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100"/>
                                <p v-if="form.errors.cedula" class="mt-2 text-sm text-red-600">{{ form.errors.cedula }}</p>
                            </div>
                             <div>
                                <label class="block text-sm font-medium text-gray-700">Police Clearance</label>
                                <input type="file" @input="form.police_clearance = $event.target.files[0]" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100"/>
                                <p v-if="form.errors.police_clearance" class="mt-2 text-sm text-red-600">{{ form.errors.police_clearance }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8">
                        <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center items-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 disabled:opacity-50">
                            {{ form.processing ? 'Submitting...' : 'Submit Application' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DriverLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import DriverLayout from '@/Layouts/DriverLayout.vue';

const form = useForm({
    type: 'new',
    previous_number: '',
    brgy_clearance: null,
    orcr: null,
    license: null,
    cedula: null,
    police_clearance: null,
});

const submit = () => {
    form.post(route('driver.permit.store'), {
        forceFormData: true, // This is crucial for file uploads to work
    });
};
</script>
```

