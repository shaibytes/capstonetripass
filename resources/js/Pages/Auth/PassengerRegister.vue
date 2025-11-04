<template>
  <div class="min-h-screen bg-gray-50 text-slate-800 flex items-center justify-center p-4">
    <div class="w-full max-w-2xl bg-white rounded-2xl shadow-xl p-8">
      
      <div class="text-center mb-8">
        <h2 class="text-2xl font-bold" style="color:#f53300;">Tripass</h2>
        <h1 class="text-3xl font-bold mt-4">Passenger Registration</h1>
        <p class="text-slate-500">Create your account to get started.</p>
      </div>

      <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
        
        <div>
          <div class="relative">
             <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-signature"></i></span>
            <input v-model.trim="form.first_name" placeholder="First name" class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
          </div>
          <p v-if="form.errors.first_name" class="mt-1 text-xs text-red-600">{{ form.errors.first_name }}</p>
        </div>
        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-signature"></i></span>
            <input v-model.trim="form.middle_name" placeholder="Middle name (optional)" class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
          </div>
        </div>
        <div>
          <div class="relative">
             <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-signature"></i></span>
            <input v-model.trim="form.last_name" placeholder="Last name" class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
          </div>
          <p v-if="form.errors.last_name" class="mt-1 text-xs text-red-600">{{ form.errors.last_name }}</p>
        </div>
        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-envelope"></i></span>
            <input v-model.trim="form.email" type="email" placeholder="Email" class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
          </div>
          <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>
        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-lock"></i></span>
            <input v-model="form.password" :type="showPassword ? 'text' : 'password'" placeholder="Password" class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
            <button type="button" @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500">
              <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
            </button>
          </div>
          <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-lock"></i></span>
            <input v-model="form.password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" placeholder="Confirm Password" class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition" />
            <button type="button" @click="showConfirmPassword = !showConfirmPassword" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500">
              <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
            </button>
          </div>
        </div>

        <div class="md:col-span-2 mt-4 space-y-3">
          <button 
            type="submit" 
            :disabled="form.processing || !form.first_name || !form.last_name || !form.email || !form.password || !form.password_confirmation" 
            class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center shadow-md hover:shadow-lg hover:-translate-y-0.5" 
            style="background-color:#f53300"
          >
            <span v-if="form.processing">Registering…</span>
            <span v-else>Create Account</span>
          </button>
          
          <Link :href="route('home')" class="w-full block text-center py-3 rounded-lg text-sm font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-[#f53300] hover:text-white hover:border-[#f53300] transition-colors duration-300">
            Back to Home
          </Link>
        </div>
      </form>

      <div class="text-center mt-6 text-sm">
        <p class="text-slate-600">
          Already have an Account?
          <Link :href="route('passenger.login')" class="font-semibold text-orange-600 hover:underline">Login Here</Link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';

const showPassword = ref(false);
const showConfirmPassword = ref(false);
const form = useForm({
  email:'', password:'', password_confirmation:'',
  first_name:'', middle_name:'', last_name:'',
  remember:false,
});
const submit = () => form.post(route('passenger.register'), {
  onFinish: () => form.reset('password','password_confirmation')
});
</script>