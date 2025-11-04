<template>
    <div class="min-h-screen bg-gray-50 text-slate-800 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">

            <Head title="Forgot Password" />

            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold" style="color:#f53300;">Tripass</h2>
                <h1 class="text-3xl font-bold mt-4">Forgot Password</h1>
                <p class="text-slate-500 mt-2">
                    Enter your account's email and we'll send you a password reset link.
                </p>
            </div>

            <div v-if="status" class="mb-4 font-medium text-sm text-green-600 bg-green-50 p-3 rounded-lg">
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i class="fas fa-envelope"></i></span>
                        <input
                            v-model.trim="form.email"
                            type="email"
                            placeholder="Email Address"
                            required
                            autofocus
                            class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition"
                        />
                    </div>
                    <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center shadow-md hover:shadow-lg hover:-translate-y-0.5"
                    style="background-color:#f53300"
                >
                    <span v-if="form.processing">Emailing Link...</span>
                    <span v-else>Email Password Reset Link</span>
                </button>
            </form>
            
            <div class="text-center mt-6 text-sm">
                <Link :href="route('home')" class="font-medium text-orange-600 hover:underline">
                    Back to Home
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';

defineProps({
    status: String, // Message for successful link send
});

const form = useForm({
    email: '',
});

const submit = () => {
    // Uses the standard Laravel route 'password.email' to send the link.
    form.post(route('password.email'));
};
</script>