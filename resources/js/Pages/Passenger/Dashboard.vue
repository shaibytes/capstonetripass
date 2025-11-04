<template>
    <PassengerLayout>
        <Head title="Dashboard" />

        <template #full_width_header>
            <div class="-mt-16">
                <div class="bg-orange-50 px-4 sm:px-6 lg:px-8 pt-20 pb-8">
                    <br></br>
                    <Link 
                        :href="route('passenger.profile.show')" 
                        class="max-w-7xl mx-auto flex items-center space-x-4"
                    >
                        <div class="flex-shrink-0">
                            <img 
                                v-if="profileData.photoUrl"
                                :src="profileData.photoUrl" 
                                alt="Profile" 
                                class="w-16 h-16 rounded-full object-cover border-4 border-white"
                            >
                            <div 
                                v-else 
                                class="w-16 h-16 rounded-full bg-orange-100 flex items-center justify-center border-4 border-white"
                            >
                                <span class="text-3xl font-bold text-orange-500">{{ profileData.initial }}</span>
                            </div>
                        </div>

                        <div>
                            <h1 class="text-xl font-bold" style="color: #f53300;">
                                {{ smartGreeting }} </h1>
                            <h2 class="text-m font-bold text-gray-800 -mt-1">
                                {{ profileData.firstName }} {{ profileData.lastName }}
                            </h2>
                            
                        </div>
                    </Link>
                <br></br>
                </div>
            </div>
        </template>

        <div class="py-6 space-y-6">


            <div 
            v-if="isProfileIncomplete" 
            class="bg-yellow-50 border-l-4 border-yellow-200 text-yellow-800 p-4 rounded-lg shadow-md flex flex-col sm:flex-row items-center justify-between gap-4"
            role="alert"
        >
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle fa-lg mr-3 text-yellow-600"></i>
                <div>
                    <p class="font-bold">Please complete your profile</p>
                    <p class="text-sm">You must provide a contact number, and address to book a ride.</p>
                </div>
            </div>
            <Link
                :href="route('passenger.profile.show')"
                class="flex-shrink-0 px-4 py-2 bg-yellow-500 text-white text-sm font-semibold rounded-md shadow hover:bg-yellow-600 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:ring-offset-2 transition w-full sm:w-auto text-center"
            >
                Go to Profile Settings
            </Link>
        </div>

            <div class="bg-white rounded-2xl shadow-lg overflow-hidden p-4">
                <div class="rounded-lg overflow-hidden border">
                    <div class="relative h-[300px] md:h-[400px] w-full">

                        <div class="absolute top-3 left-3 z-10 bg-white/90 rounded-full px-4 py-2 shadow">
                            <span class="text-xs text-gray-500">Set Location</span>
                            <p class="font-semibold text-gray-800 -mt-1">Map View</p>
                        </div>
                        
                        <div id="map-container" class="w-full h-full bg-gray-200">
                            <l-map
                                ref="mapRef"
                                :zoom="mapZoom"
                                :center="mapCenter"
                                :max-bounds="mapBounds"
                                @click="handleMapClick"
                                style="height: 100%; width: 100%;" 
                                :options="{ zoomControl: false }"
                            >
                                <l-tile-layer
                                    url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                                    layer-type="base"
                                    name="OpenStreetMap"
                                    attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                                ></l-tile-layer>

                                <l-polyline
                                    :lat-lngs="routeGeometry"
                                    color="#3b82f6"
                                    :weight="5"
                                ></l-polyline>
                                <l-marker
                                    v-if="pickupCoords"
                                    :lat-lng="pickupCoords"
                                    :draggable="true"
                                    @update:lat-lng="handleMarkerDrag('pickup', $event)"
                                >
                                    <l-tooltip>Pickup Point</l-tooltip>
                                </l-marker>

                                <l-marker
                                    v-if="dropoffCoords"
                                    :lat-lng="dropoffCoords"
                                    :draggable="true"
                                    @update:lat-lng="handleMarkerDrag('dropoff', $event)"
                                >
                                    <l-tooltip>Dropoff Point</l-tooltip>
                                </l-marker>
                            </l-map>
                        </div>

                        <button 
                            @click="panMapTo(mapCenter, 15)"
                            class="absolute bottom-4 right-4 z-10 w-12 h-12 flex items-center justify-center bg-white rounded-full shadow-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500"
                        >
                            <i v-if="isRouteLoading" class="fas fa-spinner fa-spin text-xl" style="color: #f53300"></i>
                            <i v-else class="fas fa-location-arrow text-xl" style="color: #f53300"></i> 
                        </button>
                    </div>
                </div>

                <p v-if="mapError" class="mt-2 text-sm text-red-600 px-2 pb-1">
                    {{ mapError }}
                </p>
            </div>


            <div class="bg-white rounded-2xl shadow-lg">
                <div class="px-6 py-4 flex items-center justify-between"> 
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Where to go?</h2>
                        <h3 class="text-sm font-medium text-gray-500 mt-1">Please set your location down below</h3>  
                    </div>
                    <button class="p-2">
                        <i class="fas fa-route fa-lg" style="color: #f53300"></i> 
                    </button>
                </div>

                <div class="p-6 pt-0"> 
                    <form @submit.prevent="submitBooking" class="space-y-4"> 

                        <div class="relative">
                            <div class="relative flex items-center">
                                <i class="fas fa-motorcycle text-green-500 text-xs absolute left-4 z-10 pointer-events-none"></i> 
                                <input
                                    id="pickup_address"
                                    type="text"
                                    v-model="pickupSearch"
                                    @focus="showPickupSuggestions = true"
                                    @blur="() => setTimeout(() => showPickupSuggestions = false, 200)"
                                    class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 placeholder-gray-500 text-base transition duration-150 ease-in-out"
                                    placeholder="Pickup location (Cantilan only)"
                                    autocomplete="off"
                                >
                                <i v-if="isPickupLoading" class="fas fa-spinner fa-spin text-gray-400 absolute right-4 top-1/2 -translate-y-1/2"></i>
                            </div>
                            <ul v-if="showPickupSuggestions && pickupSuggestions.length" class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                                <li
                                    v-for="suggestion in pickupSuggestions"
                                    :key="suggestion.properties.place_id"
                                    @click="selectSuggestion('pickup', suggestion)"
                                    class="px-4 py-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-100"
                                >
                                    {{ suggestion.properties.formatted }}
                                </li>
                            </ul>
                            <p v-if="form.errors.pickup_lat" class="mt-1 pl-2 text-sm text-red-600">{{ form.errors.pickup_lat }}</p>
                        </div>
                        
                        <div class="relative">
                            <div class="relative flex items-center">
                                <i class="fas fa-map-marker-alt text-orange-500 text-lg absolute left-3.5 z-10 pointer-events-none"></i>
                                <input
                                    id="dropoff_address"
                                    type="text"
                                    v-model="dropoffSearch"
                                    @focus="showDropoffSuggestions = true"
                                    @blur="() => setTimeout(() => showDropoffSuggestions = false, 200)"
                                    class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 placeholder-gray-500 text-base transition duration-150 ease-in-out"
                                    placeholder="Destination (CARCANMADCARLAN)"
                                    autocomplete="off"
                                >
                                <i v-if="isDropoffLoading" class="fas fa-spinner fa-spin text-gray-400 absolute right-4 top-1/2 -translate-y-1/2"></i>
                            </div>
                            <ul v-if="showDropoffSuggestions && dropoffSuggestions.length" class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                                <li
                                    v-for="suggestion in dropoffSuggestions"
                                    :key="suggestion.properties.place_id"
                                    @click="selectSuggestion('dropoff', suggestion)"
                                    class="px-4 py-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-100"
                                >
                                    {{ suggestion.properties.formatted }}
                                </li>
                            </ul>
                            <p v-if="form.errors.dropoff_lat" class="mt-1 pl-2 text-sm text-red-600">{{ form.errors.dropoff_lat }}</p>
                        </div>

                        <input type="hidden" v-model="form.pickup_lat">
                        <input type="hidden" v-model="form.pickup_lng">
                        <input type="hidden" v-model="form.dropoff_lat">
                        <input type="hidden" v-model="form.dropoff_lng">

                        <div class="grid grid-cols-2 gap-3">
                            <div class="relative flex items-center">
                                <i class="far fa-calendar-alt text-gray-500 absolute left-4 z-10 pointer-events-none"></i>
                                <input
                                    id="pickup_date"
                                    type="date"
                                    v-model="form.pickup_date"
                                    :min="minDate"
                                    class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 text-base transition duration-150 ease-in-out appearance-none"
                                    required
                                >
                            </div>
                            <div class="relative flex items-center">
                                <i class="far fa-clock text-gray-500 absolute left-4 z-10 pointer-events-none"></i>
                                <input
                                    id="pickup_time"
                                    type="time"
                                    v-model="form.pickup_time"
                                    class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 text-base transition duration-150 ease-in-out appearance-none"
                                    required
                                >
                            </div>
                        </div>
                        <p v-if="form.errors.scheduled_at" class="mt-1 pl-2 text-sm text-red-600">{{ form.errors.scheduled_at }}</p>


                        <div class="relative flex items-center">
                            <i class="fas fa-users text-blue-500 absolute left-4 z-10 pointer-events-none"></i>
                            <select
                                id="seats"
                                v-model="form.seats"
                                class="w-full py-3 pl-10 pr-10 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 text-base transition duration-150 ease-in-out appearance-none" 
                                required
                            >
                                <option value="1">1 Passenger</option>
                                <option value="2">2 Passengers</option>
                                <option value="3">3 Passengers</option>
                                <option value="4">4 Passengers</option>
                                
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                                <i class=" text-gray-400 text-xs"></i>
                            </div>
                        </div>
                        <p v-if="form.errors.seats" class="mt-1 pl-2 text-sm text-red-600">{{ form.errors.seats }}</p>


                        <div class="relative flex items-start"> 
                            <i class="far fa-sticky-note text-gray-500 absolute left-4 top-3.5 z-10 pointer-events-none"></i>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl focus:ring-2 focus:ring-orange-300 focus:bg-white border border-gray-100 focus:border-orange-300 text-gray-800 placeholder-gray-500 text-base transition duration-150 ease-in-out"
                                placeholder="Note (Optional)..."
                            ></textarea>
                        </div>

                        <div class="pt-2">
                            <div class="flex items-center justify-between px-4 py-3 bg-orange-50 rounded-xl">
                                <div>
                                    <span class="font-medium text-gray-700 text-sm">Estimated Fare</span>
                                    <p class="text-xs text-gray-500">
                                        ({{ distanceKm.toFixed(1) }} km)
                                    </p>
                                </div>
                                <span class="text-xl font-bold text-orange-600">
                                    ₱{{ estimatedFare }}
                                </span>
                            </div>
                        </div>

                        <div class="relative flex items-center">
                            <i class="fas fa-money-bill-wave text-green-500 absolute left-4 z-10 pointer-events-none"></i>
                            <div class="w-full py-3 pl-10 pr-4 bg-gray-100 rounded-xl border border-gray-100 text-gray-800 text-base">
                                Cash Only
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing || !pickupCoords || !dropoffCoords || !form.scheduled_at"
                            class="w-full flex items-center justify-center px-6 py-3 font-bold text-lg text-white transition-all duration-300 ease-in-out rounded-xl shadow-lg bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i class="fas fa-car mr-2"></i> {{ form.processing ? 'Requesting Ride...' : 'Book Ride Now' }}
                        </button>
                        <p v-if="form.errors.error" class="mt-1 text-sm text-red-600 text-center">{{ form.errors.error }}</p>

                    </form>
                </div>
            </div>
            </div>
    </PassengerLayout>
</template>

<script setup>
import { ref, watch, onUnmounted, reactive, computed } from 'vue';
import { Head, usePage, useForm, router , Link } from '@inertiajs/vue3';
import PassengerLayout from '@/Layouts/PassengerLayout.vue';
import axios from 'axios';

// Import Vue-Leaflet components
import {
  LMap,
  LTileLayer,
  LMarker,
  LTooltip,
  LPolyline // <-- 1. IMPORT LPolyline
} from "@vue-leaflet/vue-leaflet";


// === ADD THIS ONE LINE ===
const page = usePage();
// === END ADDITION ===

// --- Leaflet Icon Fix ---
import L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

Object.assign(L.Icon.Default.prototype.options, {
  iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow,
  iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34],
  tooltipAnchor: [16, -28], shadowSize: [41, 41],
});
// --- End Icon Fix ---

// === Create a separate Axios instance ===
const externalAxios = axios.create({
    withCredentials: false,
    headers: {
        'X-CSRF-TOKEN': undefined,
        'X-Requested-With': undefined
        }
});
// === END ===


// === ADDED: Logic from your 'inspo' file ===
const loggedInUser = computed(() => usePage().props.auth.user);

// === ADD THIS NEW COMPUTED PROPERTY ===
const isProfileIncomplete = computed(() => {
  const passenger = loggedInUser.value?.passenger;
  if (!passenger) {
    // If the passenger object itself doesn't exist
    return true; 
  }
  // Returns true if any of these fields are null, undefined, or an empty string
  return !passenger.contact_number || !passenger.address || !passenger.sex;
});
// === END OF ADDITION ===

const profileData = computed(() => {
  const user = loggedInUser.value;
  const passenger = user ? user.passenger : null;

  // Base/Fallback Data
  let data = {
    firstName: 'Passenger',
    lastName: 'User',
    initial: 'P',
    role: 'Passenger',
    photoUrl: null,
  };

  if (user && passenger) {
    data.firstName = passenger.first_name || 'Passenger';
    data.lastName = passenger.last_name || 'User';
    // Use first letter of firstName, or 'P' as a fallback
    data.initial = data.firstName ? data.firstName.charAt(0).toUpperCase() : 'P';
    data.role = user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : 'Passenger';

    if (passenger.profile_photo_path) {
      data.photoUrl = `/storage/${passenger.profile_photo_path}`;
    }
  }

  return data;
});
// === END ADDITION ===


// === NEW: Smart Greeting ===
const smartGreeting = computed(() => {
  const hour = new Date().getHours();
  if (hour >= 0 && hour < 12) {
    return 'Good Morning'; // 5:00 AM - 11:59 AM
  } else if (hour >= 12 && hour < 18) {
    return 'Good Afternoon'; // 12:00 PM - 5:59 PM
  } else {
    return 'Good Evening'; // 6:00 PM - 4:59 AM
  }
});
// === END NEW ===


const props = defineProps({
    geoapifyApiKey: String,
    mapCenter: {
        type: Object,
        default: () => ({ lat: 9.2711, lng: 125.9750 }),
    },
});

// --- UI State ---
const mapError = ref('');

// --- Map State ---
const mapRef = ref(null);
const mapZoom = ref(15);
const mapCenter = ref([props.mapCenter.lat, props.mapCenter.lng]);
const mapBounds = ref([ [8.95, 125.90], [9.45, 126.20] ]);

const pickupCoords = ref(null);
const dropoffCoords = ref(null);
const distanceKm = ref(0);

// === NEW: Route State ===
const routeGeometry = ref([]); // Holds [[lat,lng], [lat,lng], ...]
const isRouteLoading = ref(false);
// === END NEW ===


// --- Form State ---
const form = useForm({
    pickup_lat: null, pickup_lng: null, dropoff_lat: null, dropoff_lng: null,
    pickup_address: '', dropoff_address: '',
    pickup_date: '', pickup_time: '', scheduled_at: '',
    seats: 1, notes: '',
    distance_km: 0, // <-- ADD THIS
    fare: '0.00',
});

// --- Autocomplete State ---
const pickupSearch = ref('');
const dropoffSearch = ref('');
const pickupSuggestions = ref([]);
const dropoffSuggestions = ref([]);
const isPickupLoading = ref(false);
const isDropoffLoading = ref(false);
const showPickupSuggestions = ref(false);
const showDropoffSuggestions = ref(false);
const searchCache = ref({});
let debounceTimeout = null;

// --- Computed Properties & Functions ---

// === REMOVED: haversineDistance function ===
// We now get distance from the routing API

// --- Fare Calculation ---
// Justified by ₱60/liter gas price
const rates = {
    // Pays for the driver's time/gas to go to the passenger
    baseFare: 50.00,  
    // The first 1km is covered by the base fare
    includedKm: 1.0, 
    // (Based on ₱1.50/km fuel + ₱6.50/km for maintenance/profit)
    perKmRate: 8.00, 
    // Surcharge for a 2nd passenger
    extraPassengerRate: 10.00,
    minPassengers: 1, 
    // 20% surcharge for late-night trips (10PM - 5AM)
    nightDifferential: 1.2 
};

// This is now computed based on the user's selected time
const isNightTrip = computed(() => {
    if (!form.pickup_time) return false;
    try {
        const [hour] = form.pickup_time.split(':').map(Number);
        // Night is 10 PM (22) to 4:59 AM (< 5)
        return (hour >= 22 || hour < 5);
    } catch (e) {
        return false;
    }
});

const estimatedFare = computed(() => {
    // 1. Calculate distance cost
    // Uses 'distanceKm' ref from your "Map State"
    const chargeableDistance = Math.max(0, distanceKm.value - rates.includedKm);
    const distanceCost = chargeableDistance * rates.perKmRate;

    // 2. Calculate passenger cost
    // Uses 'form.seats' from your "useForm" object
    const numPassengers = parseInt(form.seats) || 1;
    const extraPassengers = Math.max(0, numPassengers - rates.minPassengers);
    const passengerCost = extraPassengers * rates.extraPassengerRate;

    // 3. Calculate sub-total
    let totalFare = rates.baseFare + distanceCost + passengerCost;

    // 4. Apply night differential (now works automatically)
    if (isNightTrip.value) {
        totalFare = totalFare * rates.nightDifferential;
    }

    // 5. Return final fare
    return Math.max(rates.baseFare, totalFare).toFixed(2);
});

// Minimum Date
const minDate = computed(() => new Date().toISOString().slice(0, 10));

// Combine Date and Time
function combineDateTime() { if (form.pickup_date && form.pickup_time) { form.scheduled_at = `${form.pickup_date}T${form.pickup_time}`; } else { form.scheduled_at = ''; } }

watch(() => form.pickup_date, combineDateTime);
watch(() => form.pickup_time, combineDateTime);


// --- API / MAP Logic ---

// Reverse Geocode Function (for map clicks)
async function getAddressFromCoords(lat, lng) {
    if (!props.geoapifyApiKey) return 'Address unavailable';
    const url = `https://api.geoapify.com/v1/geocode/reverse?lat=${lat}&lon=${lng}&apiKey=${props.geoapifyApiKey}`;
    try {
        const response = await externalAxios.get(url, { headers: { 'X-Requested-With': null } });
        if (response.data?.features?.length > 0) {
            return response.data.features[0].properties.formatted;
        }
        return 'Address not found';
    } catch (error) {
        console.error('Reverse geocoding failed:', error.response || error.message || error);
        return 'Error fetching address';
    }
}

// Autocomplete Fetch Function (Unchanged from last step)
async function fetchSuggestions(searchText, type) {
    if (searchText.length < 4) {
        if (type === 'pickup') pickupSuggestions.value = [];
        if (type === 'dropoff') dropoffSuggestions.value = [];
        return;
    }

    if (type === 'pickup') isPickupLoading.value = true; else isDropoffLoading.value = true;

    const cacheKey = `${type}:${searchText.toLowerCase()}`;
    if (searchCache.value[cacheKey]) {
        if (type === 'pickup') pickupSuggestions.value = searchCache.value[cacheKey];
        else dropoffSuggestions.value = searchCache.value[cacheKey];
        isPickupLoading.value = false; isDropoffLoading.value = false;
        return;
    }

    let filterQuery = '';
    if (type === 'pickup') {
        filterQuery = `&filter=circle:${props.mapCenter.lng},${props.mapCenter.lat},15000`;
    } else {
        filterQuery = `&filter=rect:125.9,9.1,126.1,9.45`;
    }
    
    const biasQuery = `&bias=proximity:${props.mapCenter.lng},${props.mapCenter.lat}`;
    const url = `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(searchText)}&apiKey=${props.geoapifyApiKey}&limit=5&filter=countrycode:ph${filterQuery}${biasQuery}`;
    
    try {
        const response = await externalAxios.get(url);
        const results = response.data.features || [];
        
        if (type === 'pickup') pickupSuggestions.value = results;
        else dropoffSuggestions.value = results;
        
        searchCache.value[cacheKey] = results;
    } catch (error) {
        console.error("Geoapify autocomplete error:", error);
        mapError.value = "Could not fetch addresses.";
    } finally {
        if (type === 'pickup') isPickupLoading.value = false;
        if (type === 'dropoff') isDropoffLoading.value = false;
    }
}

// === NEW: Fetch Route Geometry ===
async function fetchRouteGeometry() {
    if (!pickupCoords.value || !dropoffCoords.value || !props.geoapifyApiKey) {
        routeGeometry.value = [];
        distanceKm.value = 0;
        return;
    }

    isRouteLoading.value = true;
    mapError.value = '';

    const lat1 = pickupCoords.value.lat;
    const lon1 = pickupCoords.value.lng;
    const lat2 = dropoffCoords.value.lat;
    const lon2 = dropoffCoords.value.lng;

    // Use 'motorcycle' mode, as it's the best fit for a tricycle
    const url = `https://api.geoapify.com/v1/routing?waypoints=${lat1},${lon1}|${lat2},${lon2}&mode=motorcycle&apiKey=${props.geoapifyApiKey}`;

    try {
        const response = await externalAxios.get(url);
        if (response.data.features?.length > 0) {
            const routeData = response.data.features[0];
            
            // 1. Get accurate road distance (in meters)
            const distanceMeters = routeData.properties.distance;
            distanceKm.value = distanceMeters / 1000;

            // 2. Get route geometry (comes as [lng, lat] pairs)
            const lngLatPairs = routeData.geometry.coordinates[0];
            
            // 3. Convert to [lat, lng] for Leaflet
            routeGeometry.value = lngLatPairs.map(pair => [pair[1], pair[0]]);

            // 4. Fit map to the route
            if (mapRef.value?.leafletObject && routeGeometry.value.length > 0) {
                mapRef.value.leafletObject.flyToBounds(routeGeometry.value, { padding: [50, 50] });
            }

        } else {
            mapError.value = "Could not find a route.";
            routeGeometry.value = [];
            distanceKm.value = 0;
        }
    } catch (error) {
        console.error("Geoapify routing error:", error);
        mapError.value = "Error fetching route. Please try again.";
        routeGeometry.value = [];
        distanceKm.value = 0;
    } finally {
        isRouteLoading.value = false;
    }
}

// --- Watchers for Debouncing (Unchanged) ---
watch(pickupSearch, (newValue) => {
    if (newValue === form.pickup_address) return; 
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => { fetchSuggestions(newValue, 'pickup'); }, 500);
});
watch(dropoffSearch, (newValue) => {
    if (newValue === form.dropoff_address) return;
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => { fetchSuggestions(newValue, 'dropoff'); }, 500);
});

// --- Pan Map Function ---
function panMapTo(coords, zoom = 16) {
    if (mapRef.value?.leafletObject) {
        mapRef.value.leafletObject.flyTo(coords, zoom);
    }
}

// --- MODIFIED: Select Suggestion Handler ---
function selectSuggestion(type, suggestion) {
    const coords = { lat: suggestion.properties.lat, lng: suggestion.properties.lon };
    const address = suggestion.properties.formatted;
    mapError.value = '';

    if (type === 'pickup') {
        form.pickup_lat = coords.lat;
        form.pickup_lng = coords.lng;
        form.pickup_address = address;
        pickupSearch.value = address;
        pickupCoords.value = coords;
        pickupSuggestions.value = [];
        showPickupSuggestions.value = false;
        panMapTo([coords.lat, coords.lng]);
        
    } else { // 'dropoff'
        form.dropoff_lat = coords.lat;
        form.dropoff_lng = coords.lng;
        form.dropoff_address = address;
        dropoffSearch.value = address;
        dropoffCoords.value = coords;
        dropoffSuggestions.value = [];
        showDropoffSuggestions.value = false;
        panMapTo([coords.lat, coords.lng]);
    }

    // Recalculate route and distance
    fetchRouteGeometry();
}


// --- MODIFIED: Map Click Handler ---
async function handleMapClick(event) {
    mapError.value = '';
    const coords = event.latlng;

    if (!pickupCoords.value) {
        pickupCoords.value = coords; 
        form.pickup_lat = coords.lat; 
        form.pickup_lng = coords.lng;
        form.pickup_address = 'Fetching address...';
        form.pickup_address = await getAddressFromCoords(coords.lat, coords.lng);
        pickupSearch.value = form.pickup_address;

    } else if (!dropoffCoords.value) {
        dropoffCoords.value = coords; 
        form.dropoff_lat = coords.lat; 
        form.dropoff_lng = coords.lng;
        form.dropoff_address = 'Fetching address...';
        form.dropoff_address = await getAddressFromCoords(coords.lat, coords.lng);
        dropoffSearch.value = form.dropoff_address;
        
        // Fetch route
        fetchRouteGeometry();

    } else {
        // Reset pickup, clear dropoff and route
        pickupCoords.value = coords; 
        form.pickup_lat = coords.lat; 
        form.pickup_lng = coords.lng;
        dropoffCoords.value = null; 
        form.dropoff_lat = null; 
        form.dropoff_lng = null; 
        form.dropoff_address = '';
        distanceKm.value = 0;
        routeGeometry.value = []; // Clear route line
        
        form.pickup_address = 'Fetching address...';
        form.pickup_address = await getAddressFromCoords(coords.lat, coords.lng);
        pickupSearch.value = form.pickup_address;
        dropoffSearch.value = '';
    }
}

// --- MODIFIED: Marker Drag Handler ---
async function handleMarkerDrag(type, newCoords) {
   mapError.value = '';
    const coords = newCoords;

    if (type === 'pickup') {
        pickupCoords.value = coords; 
        form.pickup_lat = coords.lat; 
        form.pickup_lng = coords.lng;
        form.pickup_address = 'Fetching address...';
        form.pickup_address = await getAddressFromCoords(coords.lat, coords.lng);
        pickupSearch.value = form.pickup_address;

    } else { // Dropoff
        dropoffCoords.value = coords; 
        form.dropoff_lat = coords.lat; 
        form.dropoff_lng = coords.lng;
        form.dropoff_address = 'Fetching address...';
        form.dropoff_address = await getAddressFromCoords(coords.lat, coords.lng);
        dropoffSearch.value = form.dropoff_address;
    }
    
    // Recalculate route and distance
    fetchRouteGeometry();
}

// --- Submission Logic ---
const submitBooking = () => {
    combineDateTime();
    if (!form.pickup_lat || !form.dropoff_lat || !form.scheduled_at) {
        alert('Please select pickup, destination, date, and time.');
        return;
    }
    
    // === FIX: ADDED THESE TWO LINES BACK ===
    form.distance_km = distanceKm.value;
    form.fare = estimatedFare.value;
    // =======================================

    form.post(route('passenger.booking.store'), {
        onSuccess: () => { /* Controller redirects */ },
        onError: (errors) => {
            console.error('Booking Error:', errors);
            if(errors.pickup_lat) mapError.value = errors.pickup_lat;
            else if (errors.dropoff_lat) mapError.value = errors.dropoff_lat;
            // You might want to display distance/fare errors too if they exist
            else if (errors.distance_km) mapError.value = errors.distance_km;
            else if (errors.fare) mapError.value = errors.fare;
        },
    });
};
</script>

<style>
@import "leaflet/dist/leaflet.css";

.leaflet-container { 
    z-index: 0; 
}
</style>