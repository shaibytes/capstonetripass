<template>
  <div class="min-h-screen bg-gray-50 text-slate-800 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
      
      <div class="text-center mb-8">
        <h2 class="text-2xl font-bold" style="color:#f53300;">Tripass</h2>
        <h1 class="text-3xl font-bold mt-4">Passenger Login</h1>
        <p class="text-slate-500">Welcome back! Please enter your details.</p>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
              <i class="fas fa-envelope"></i>
            </span>
            <input
              v-model.trim="form.email"
              type="email"
              placeholder="Email"
              autocomplete="email"
              class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition"
            />
          </div>
          <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>

        <div>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
              <i class="fas fa-lock"></i>
            </span>
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Password"
              autocomplete="current-password"
              class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500"
            >
              <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
            </button>
          </div>
          <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
        </div>
        
        <div class="flex justify-between items-center text-sm">
          <label class="flex items-center gap-2 text-slate-600 select-none">
            <input type="checkbox" v-model="form.remember" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500" />
            Remember me
          </label>
          <Link :href="route('password.request')" class="font-medium text-orange-600 hover:underline">Forgot password?</Link>
        </div>

        <button
          type="submit"
          :disabled="form.processing || !form.email || !form.password"
          class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5"
          style="background-color:#f53300"
        >
          <span v-if="form.processing">Signing in…</span>
          <span v-else>Login</span>
        </button>
        
        <Link 
          :href="route('home')"
          class="w-full block text-center py-3 rounded-lg text-sm font-semibold bg-slate-200 text-slate-700 hover:bg-[#f53300] hover:text-white transition-colors duration-300"
        >
          Back to Home
        </Link>
      </form>

      <div class="text-center mt-8 text-sm">
        <p class="text-slate-600">
          Don't have an Account?
          <Link :href="route('passenger.register')" class="font-semibold text-orange-600 hover:underline">
            Register Here
          </Link>
        </p>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';

const showPassword = ref(false);

// UPDATED: The form object now uses 'email' instead of 'login'
const form = useForm({
  email: '',
  password: '',
  remember: false
});

const submit = () => {
  form.post(route('passenger.login'), {
    onFinish: () => form.reset('password')
  });
};
</script>