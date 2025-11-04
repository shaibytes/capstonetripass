<template>
    <div class="min-h-screen flex flex-col items-center justify-center hero-background p-4">
        <div class="flex flex-col items-center mb-8">
            <div class="flex items-center">
                <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-gradient-to-r from-orange-500 to-red-500 shadow-md">
                    <i class="fas fa-motorcycle text-white text-lg"></i>
                </div>
                <h1 class="text-3xl font-bold ml-3 text-gray-800">Tripass</h1>
            </div>
            <p class="text-sm text-gray-500 mt-2">Portal Access</p>
            <div class="w-16 h-1 mt-2 rounded-full bg-gradient-to-r from-orange-500 to-red-500"></div>
        </div>


        <div class="bg-white shadow-2xl rounded-2xl p-10 w-full max-w-md border border-gray-100">
            <div class="flex border-b mb-8">
                <button
                    @click="activeTab = 'admin'"
                    :class="activeTab === 'admin'
                        ? 'text-orange-600 border-b-2 border-orange-600 font-semibold'
                        : 'text-gray-400 hover:text-gray-600'"
                    class="flex-1 pb-3 text-center text-sm flex items-center justify-center gap-2 transition-colors duration-300"
                    type="button"
                >
                    <i class="fas fa-user-shield"></i> Admin
                </button>
                <button
                    @click="activeTab = 'inspector'"
                    :class="activeTab === 'inspector'
                        ? 'text-orange-600 border-b-2 border-orange-600 font-semibold'
                        : 'text-gray-400 hover:text-gray-600'"
                    class="flex-1 pb-3 text-center text-sm flex items-center justify-center gap-2 transition-colors duration-300"
                    type="button"
                >
                    <i class="fas fa-user-tie"></i> Inspector
                </button>
            </div>

            <div v-if="activeTab === 'admin'">
                <h2 class="text-xl font-semibold text-gray-800 mb-1 text-center">Admin Portal</h2>
                <p class="text-sm text-gray-500 mb-6 text-center">Manage Tripass system</p>

                <form @submit.prevent="loginAdmin" class="space-y-5">
                    <div>
                        <input
                            v-model.trim="adminForm.login"
                            type="text"
                            placeholder="Username or Email"
                            autocomplete="username"
                            class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-gray-700 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition"
                        />
                        <p v-if="adminForm.errors.login" class="mt-1 text-xs text-red-600">{{ adminForm.errors.login }}</p>
                    </div>

                    <div class="relative">
                        <input
                            v-model="adminForm.password"
                            :type="showAdminPassword ? 'text' : 'password'"
                            placeholder="Password"
                            autocomplete="current-password"
                            class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-gray-700 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition pr-10"
                        />
                        <button
                            type="button"
                            @click="showAdminPassword = !showAdminPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition"
                        >
                            <i :class="showAdminPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                        </button>
                        <p v-if="adminForm.errors.password" class="mt-1 text-xs text-red-600">{{ adminForm.errors.password }}</p>
                    </div>

                    <div class="flex items-center">
                        <input id="remember_admin" type="checkbox" v-model="adminForm.remember" class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500" />
                        <label for="remember_admin" class="ml-2 block text-sm text-gray-700">Remember me</label>
                    </div>

                    <button
                        type="submit"
                        :disabled="adminForm.processing"
                        class="w-full text-white py-3 rounded-xl text-sm font-semibold transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg bg-gradient-to-r from-orange-500 to-red-500 disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <span v-if="adminForm.processing">Signing in…</span>
                        <span v-else>Login as Admin →</span>
                    </button>

                    <p v-if="flashErrorAdmin" class="text-xs text-red-600 text-center !mt-3">{{ flashErrorAdmin }}</p>
                </form>

                <div class="mt-6 text-center">
                    <Link :href="route('password.request')" class="text-xs text-orange-600 hover:underline hover:text-orange-700 transition">
                        Forgot password?
                    </Link>
                </div>
            </div>
            <div v-if="activeTab === 'inspector'">
                <h2 class="text-xl font-semibold text-gray-800 mb-1 text-center">Inspector Portal</h2>
                <p class="text-sm text-gray-500 mb-6 text-center">Manage inspections & driver compliance</p>

                <form @submit.prevent="loginInspector" class="space-y-5">
                    <div>
                        <input
                            v-model.trim="inspectorForm.email"
                            type="email"
                            placeholder="Email Address"
                            autocomplete="email"
                            class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-gray-700 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition"
                        />
                        <p v-if="inspectorForm.errors.email" class="mt-1 text-xs text-red-600">{{ inspectorForm.errors.email }}</p>
                    </div>

                    <div class="relative">
                        <input
                            v-model="inspectorForm.password"
                            :type="showInspectorPassword ? 'text' : 'password'"
                            placeholder="Password"
                            autocomplete="current-password"
                            class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-gray-700 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition pr-10"
                        />
                        <button
                            type="button"
                            @click="showInspectorPassword = !showInspectorPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition"
                        >
                            <i :class="showInspectorPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                        </button>
                        <p v-if="inspectorForm.errors.password" class="mt-1 text-xs text-red-600">{{ inspectorForm.errors.password }}</p>
                    </div>

                    <div class="flex items-center">
                        <input id="remember_inspector" type="checkbox" v-model="inspectorForm.remember" class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500" />
                        <label for="remember_inspector" class="ml-2 block text-sm text-gray-700">Remember me</label>
                    </div>

                    <button
                        type="submit"
                        :disabled="inspectorForm.processing"
                        class="w-full text-white py-3 rounded-xl text-sm font-semibold transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg bg-gradient-to-r from-orange-500 to-red-500 disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <span v-if="inspectorForm.processing">Signing in…</span>
                        <span v-else>Login as Inspector →</span>
                    </button>

                    <p v-if="flashErrorInspector" class="text-xs text-red-600 text-center !mt-3">{{ flashErrorInspector }}</p>
                </form>

                <div class="mt-6 text-center">
                    <Link :href="route('password.request')" class="text-xs text-orange-600 hover:underline hover:text-orange-700 transition">
                        Forgot password?
                    </Link>
                </div>
            </div>
            </div>
        <p class="text-xs text-gray-500 mt-8 flex items-center gap-1.5">
            <i class="fas fa-lock text-orange-500"></i> Encrypted & Secure Access
        </p>
    </div>
</template>

<style scoped>
/* Style remains unchanged */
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
</style>

<script setup>
import { ref, computed } from 'vue'
import { useForm, usePage, Link } from '@inertiajs/vue3' // 👈 Ensure Link is imported

// tab state
const activeTab = ref('admin')

// admin form (matches AdminLoginController: login, password, remember)
const adminForm = useForm({
    login: '',
    password: '',
    remember: false,
})
const showAdminPassword = ref(false)

// inspector form
const inspectorForm = useForm({
    // 3. Changed 'login' property to 'email'
    email: '',
    password: '',
    remember: false,
})
const showInspectorPassword = ref(false)

// flash errors from backend (optional)
const page = usePage()
const flashErrorAdmin = computed(() => page.props.flash?.admin_error || null)
const flashErrorInspector = computed(() => page.props.flash?.inspector_error || null)

function loginAdmin() {
    adminForm.post('/admin/login', {
        onFinish: () => adminForm.reset('password'),
    })
}

function loginInspector() {
    inspectorForm.post('/inspector/login', {
        onFinish: () => inspectorForm.reset('password'),
    })
}
</script>