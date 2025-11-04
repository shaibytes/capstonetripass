<template>
    <PassengerLayout>
        <Head title="Profile" />

        <div class="max-w-2xl mx-auto p-4 sm:p-6 lg:p-8 space-y-8">
            
            <div class="bg-white p-6 sm:p-8 shadow-xl rounded-xl border border-gray-100">
                
                <div class="text-center">
                    <h2 class="text-xl font-bold text-gray-800 mb-6">Profile Information</h2>
                    <div class="flex flex-col items-center">
                        <div class="relative inline-block">
                            
                            <img
                                v-if="photoPreviewUrl || actualPhotoUrl"
                                :src="photoPreviewUrl || actualPhotoUrl"
                                alt="Profile Photo"
                                class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-md mb-4"
                            />
                            
                            <div 
                                v-if="!photoPreviewUrl && !actualPhotoUrl" 
                                class="w-32 h-32 rounded-full bg-orange-100 flex items-center justify-center border-4 border-white shadow-md mb-4"
                            >
                                <span class="text-6xl font-bold text-orange-500">{{ userInitial }}</span>
                            </div>

                            <label for="photo-upload" class="cursor-pointer absolute -right-3 -bottom-0">
                                <div class="w-12 h-12 flex items-center justify-center rounded-full text-white shadow-lg border-4 border-white transition-transform hover:scale-110" style="background-color:#f53300;">
                                    <i class="fas fa-camera text-xl"></i>
                                </div>
                            </label>
                            
                            <input
                                type="file"
                                id="photo-upload"
                                @change="handlePhotoUpload"
                                class="hidden"
                                accept="image/png, image/jpeg"
                            />
                        </div>

                        <p class="text-sm text-gray-500 mt-6 mb-4">
                            Tap the camera icon to upload a new photo.
                        </p>
                        <p v-if="photoForm.errors.photo" class="mt-2 text-sm text-red-600">{{ photoForm.errors.photo }}</p>
                    </div>
                </div>

                <hr class="border-gray-200 my-8" />

                <form @submit.prevent="updatePersonalInfo" 
                    class="space-y-5"
                >
                    
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" id="first_name" v-model="infoForm.first_name" placeholder="First Name"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required >
                        </div>
                        <p v-if="infoForm.errors.first_name" class="mt-1 text-xs text-red-600">{{ infoForm.errors.first_name }}</p>
                    </div>

                    <div>
                        <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-1">Middle Name</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" id="middle_name" v-model="infoForm.middle_name" placeholder="Middle Name"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition">
                                </div>
                        <p v-if="infoForm.errors.middle_name" class="mt-1 text-xs text-red-600">{{ infoForm.errors.middle_name }}</p>
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" id="last_name" v-model="infoForm.last_name" placeholder="Last Name"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required >
                        </div>
                        <p v-if="infoForm.errors.last_name" class="mt-1 text-xs text-red-600">{{ infoForm.errors.last_name }}</p>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" id="email" v-model="infoForm.email"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required >
                        </div>
                        <p v-if="infoForm.errors.email" class="mt-1 text-xs text-red-600">{{ infoForm.errors.email }}</p>
                    </div>

                    <div>
                        <label for="contact_number" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-phone"></i>
                            </span>
                            <input type="tel" id="contact_number" v-model="infoForm.contact_number" placeholder="Phone Number"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required >
                        </div>
                        <p v-if="infoForm.errors.contact_number" class="mt-1 text-xs text-red-600">{{ infoForm.errors.contact_number }}</p>
                    </div>

                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <div class="relative">
                            <span class="absolute left-4 top-4 text-slate-400">
                                <i class="fas fa-map-marker-alt"></i>
                            </span>
                            <textarea id="address" v-model="infoForm.address" rows="2" placeholder="Your Address"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required ></textarea>
                        </div>
                        <p v-if="infoForm.errors.address" class="mt-1 text-xs text-red-600">{{ infoForm.errors.address }}</p>
                    </div>

                    <div>
                        <label for="sex" class="block text-sm font-medium text-gray-700 mb-1">Sex</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-venus-mars"></i>
                            </span>
                            <select id="sex" v-model="infoForm.sex"
                                :disabled="!isInfoFormEditable"
                                :class="!isInfoFormEditable ? 'bg-gray-200 cursor-not-allowed text-gray-500' : 'bg-slate-50'"
                                class="w-full pl-12 pr-4 py-3 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                                required >
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <p v-if="infoForm.errors.sex" class="mt-1 text-xs text-red-600">{{ infoForm.errors.sex }}</p>
                    </div>
                    
                    <div class="pt-4">
                        <button
                            v-if="!isInfoFormEditable"
                            type="button"
                            @click="toggleInfoEditMode"
                            class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5"
                            style="background-color:#f53300"
                        >
                            <i class="fas fa-edit"></i> Update Profile
                        </button>

                        <div v-else class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4">
                            <button
                                type="button"
                                @click="cancelInfoEdit"
                                class="w-full py-3 rounded-lg text-sm font-semibold transition-all duration-300 flex items-center justify-center gap-2 bg-gray-200 text-gray-700 hover:bg-gray-300"
                            >
                                Cancel
                            </button>
                            
                            <button
                                type="submit"
                                :disabled="infoForm.processing"
                                class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5"
                                style="background-color:#f53300"
                            >
                                <span v-if="infoForm.processing">Saving...</span>
                                <span v-else class="flex items-center gap-2"><i class="fas fa-save"></i> Save Changes</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 sm:p-8 shadow-xl rounded-xl border border-gray-100">
                <h3 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-lock text-[#f53300] mr-2"></i>
                    Update Password
                </h3>
                <p class="text-sm text-gray-600 mb-6">
                    Ensure your account is using a long, random password to stay secure.
                </p>
                <button
                    type="button"
                    @click="openPasswordModal"
                    class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5"
                    style="background-color:#f53300"
                >
                    <i class="fas fa-key mr-1"></i>
                    Change Password
                </button>
            </div>
        </div>

        <div v-if="showPasswordModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="closePasswordModal" class="absolute inset-0 bg-black bg-opacity-75 transition-opacity"></div>
            
            <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md m-4 transition-all transform scale-100">
                <div class="flex items-start justify-between p-5 border-b border-gray-200 rounded-t-xl">
                    <h3 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-lock text-[#f53300] mr-3"></i>
                        Change Password
                    </h3>
                    <button
                        type="button"
                        @click="closePasswordModal"
                        class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                    >
                        <i class="fas fa-times w-5 h-5"></i>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>

                <form @submit.prevent="updatePassword" class="space-y-5 p-6">
                    
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input
                                :type="showCurrentPassword ? 'text' : 'password'"
                                id="current_password"
                                v-model="passwordForm.current_password"
                                autocomplete="current-password"
                                placeholder="Current Password"
                                class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                            />
                            <button
                                type="button"
                                @click="showCurrentPassword = !showCurrentPassword"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500"
                            >
                                <i :class="showCurrentPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                        <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-red-600">{{ passwordForm.errors.current_password }}</p>
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-key"></i>
                            </span>
                            <input
                                :type="showNewPassword ? 'text' : 'password'"
                                id="password"
                                v-model="passwordForm.password"
                                autocomplete="new-password"
                                placeholder="New Password"
                                class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                            />
                            <button
                                type="button"
                                @click="showNewPassword = !showNewPassword"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500"
                            >
                                <i :class="showNewPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                        <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-red-600">{{ passwordForm.errors.password }}</p>
                    </div>
                    
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fas fa-key"></i>
                            </span>
                            <input
                                :type="showConfirmPassword ? 'text' : 'password'"
                                id="password_confirmation"
                                v-model="passwordForm.password_confirmation" 
                                autocomplete="new-password"
                                placeholder="Confirm New Password"
                                class="w-full pl-12 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 transition"
                            />
                            <button
                                type="button"
                                @click="showConfirmPassword = !showConfirmPassword"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500"
                            >
                                <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>

                            </button>
                        </div>
                        <p v-if="passwordForm.errors.password_confirmation" class="mt-1 text-xs text-red-600">{{ passwordForm.errors.password_confirmation }}</p>
                    </div>

                    <div class="pt-4">
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="w-full py-3 rounded-lg text-sm font-semibold text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5"
                            style="background-color:#f53300"
                        >
                            <span v-if="passwordForm.processing">Saving...</span>
                            <span v-else class="flex items-center gap-2"><i class="fas fa-key"></i> Save New Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </PassengerLayout>
</template>



<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PassengerLayout from '@/Layouts/PassengerLayout.vue';
import { useToast } from 'vue-toastification';

// --- Global Data ---
const page = usePage();
const user = computed(() => page.props.auth.user);
const passenger = computed(() => user.value.passenger);
const toast = useToast();

// --- Profile Photo Logic ---
const actualPhotoUrl = computed(() => 
    passenger.value?.profile_photo_path
        ? `/storage/${passenger.value.profile_photo_path}?v=${new Date().getTime()}`
        : null
);

const userInitial = computed(() =>
    passenger.value?.first_name ? passenger.value.first_name[0].toUpperCase() : 'P'
);

const photoPreviewUrl = ref(null);

const photoForm = useForm({
    photo: null,
});

// --- Personal Information Logic ---
const isInfoFormEditable = ref(false);

const infoForm = useForm({
    first_name: passenger.value.first_name,
    middle_name: passenger.value.middle_name,
    last_name: passenger.value.last_name,
    email: user.value.email,
    contact_number: passenger.value.contact_number,
    address: passenger.value.address,
    sex: passenger.value.sex || 'Female',
});

function handlePhotoUpload(event) {
    const file = event.target.files[0];
    if (file) {
        photoForm.photo = file;
        photoPreviewUrl.value = URL.createObjectURL(file);

        photoForm.post(route('passenger.profile.photo.update'), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Photo updated successfully!");
                photoForm.reset();
                photoPreviewUrl.value = null; 
            },
            onError: (errors) => {
                console.error("Photo Error:", errors);
                if(errors.photo) toast.error(errors.photo);
                photoPreviewUrl.value = null; 
                photoForm.reset();
            }
        });
    }
}

const toggleInfoEditMode = () => {
    isInfoFormEditable.value = true;
};

const cancelInfoEdit = () => {
    isInfoFormEditable.value = false;
    photoPreviewUrl.value = null; 
    infoForm.reset(); 
    infoForm.clearErrors(); 
};

// Client-side validations (no change)
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
}

function isValidPhoneNumber(phone) {
    const re = /^09[0-9]{9}$/;
    return re.test(String(phone));
}

// ✅ MODIFIED: This function now saves ONLY text info
function updatePersonalInfo() {
    
    // ✅ NEW LOGIC: Check for required fields
    const requiredFields = [
        { key: 'first_name', name: 'First Name' },
        { key: 'last_name', name: 'Last Name' },
        { key: 'email', name: 'Email Address' },
        { key: 'contact_number', name: 'Phone Number' },
        { key: 'address', name: 'Address' },
        { key: 'sex', name: 'Sex' },
    ];

    for (const field of requiredFields) {
        const value = infoForm[field.key];
        // Check if value is null, undefined, or a string that is only whitespace
        if (!value || (typeof value === 'string' && !value.trim())) {
            toast.error(`${field.name} is required.`);
            return; // Stop the submission
        }
    }
    // --- End of new logic ---


    // ✅ Existing client-side checks
    if (!isValidEmail(infoForm.email)) {
        toast.error("Please enter a valid email address.");
        return;
    }
    if (!isValidPhoneNumber(infoForm.contact_number)) {
        toast.error("Phone number must be 11 digits and start with 09.");
        return;
    }

    // ✅ Submit using .patch()
    infoForm.patch(route('passenger.profile.info.update'), { 
        preserveScroll: true,
        onSuccess: () => {
            isInfoFormEditable.value = false;
            toast.success("Profile updated successfully!");
        },
        onError: (errors) => {
            console.error("Validation Errors:", errors);
            for (const key in errors) {
                if (errors.hasOwnProperty(key)) {
                    toast.error(errors[key]);
                }
            }
        }
    });
}

// --- Change Password Logic (No changes) ---
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const showPasswordModal = ref(false);

const openPasswordModal = () => {
    showPasswordModal.value = true;
};

const closePasswordModal = () => {
    showPasswordModal.value = false;
    passwordForm.reset(); 
    passwordForm.clearErrors(); 
};

function updatePassword() {
    passwordForm.put(route('passenger.password.update'), { 
        preserveScroll: true,
        onSuccess: () => {
            closePasswordModal(); 
            toast.success("Password updated successfully!");
        },
        onError: (errors) => {
            console.error(errors);
            passwordForm.current_password = '';
            passwordForm.password = '';
            passwordForm.password_confirmation = '';
            for (const key in errors) {
                if (errors.hasOwnProperty(key)) {
                    toast.error(errors[key]);
                }
            }
        },
    });
}
</script>