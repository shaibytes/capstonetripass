<template>
    <DriverLayout>
        <Head title="Active Ride" />
        
        <div class="min-h-screen flex flex-col items-center p-4 sm:p-6 lg:p-8 overflow-y-auto py-8 md:py-12">

            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl p-5 sm:p-6">

                <div class="w-full flex items-center mb-6">
                    <Link
                        :href="route('driver.schedule')"  class="flex-shrink-0 flex items-center justify-center w-10 h-10 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition"
                        aria-label="Back to Schedule"
                    >
                        <i class="fas fa-arrow-left text-xl text-orange-500"></i>
                    </Link>
                    
                    <h1 class="flex-grow text-center text-2xl font-bold text-gray-800">Active Ride</h1>
                    
                    <span :class="displayStatusClass" class="flex-shrink-0 px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full capitalize">
                        {{ displayStatusText }}
                    </span>
                </div>

                <div class="h-64 md:h-80 w-full rounded-lg overflow-hidden mb-6 shadow-inner relative z-0 border border-gray-200">
                    <l-map
                        v-if="booking.pickup_lat"
                        ref="activeRideMapRef"
                        :zoom="mapZoom"
                        :center="mapCenter"
                        :options="{ zoomControl: false, scrollWheelZoom: true, dragging: true }"
                        style="height: 100%; width: 100%;"
                    >
                        <l-tile-layer url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" attribution='&copy; OSM'></l-tile-layer>
                        <l-marker :lat-lng="[booking.pickup_lat, booking.pickup_lng]" :icon="pickupIcon"></l-marker>
                        <l-marker v-if="booking.dropoff_lat" :lat-lng="[booking.dropoff_lat, booking.dropoff_lng]" :icon="dropoffIcon"></l-marker>
                        <l-marker v-if="driverLocation" :lat-lng="driverLocation" :icon="driverIcon"></l-marker>
                    </l-map>

                    <div class="absolute top-3 left-3 right-3 z-[1000] flex justify-between gap-2">
                        <div class="bg-white text-gray-800 px-3 py-2 rounded-lg text-sm font-semibold shadow-md flex items-center">
                            <i class="fas fa-route mr-2 text-blue-600"></i> {{ distanceText }}
                        </div>
                        <div class="bg-white text-gray-800 px-3 py-2 rounded-lg text-sm font-semibold shadow-md flex items-center">
                            <i class="fas fa-clock mr-2 text-orange-600"></i> {{ etaText }}
                        </div>
                    </div>
                </div>

                <div class="flex justify-end items-center mb-4 pb-4 border-b border-gray-200">
                    <div class="text-2xl font-bold text-green-600">₱{{ booking.fare }}</div>
                </div>
                
                <div class="flex items-center justify-between text-xs text-gray-500 mb-6 px-2">
                    <div class="flex flex-col items-center text-center"><span class="w-2 h-2 rounded-full mb-1" :class="getTimelineDotClass('en_route_pickup')"></span>En Route</div>
                    <div class="flex-1 h-0.5 mx-1" :class="getTimelineLineClass('en_route_pickup', 'arrived_pickup')"></div>
                    <div class="flex flex-col items-center text-center"><span class="w-2 h-2 rounded-full mb-1" :class="getTimelineDotClass('arrived_pickup')"></span>Arrived</div>
                    <div class="flex-1 h-0.5 mx-1" :class="getTimelineLineClass('arrived_pickup', 'ongoing')"></div>
                    <div class="flex flex-col items-center text-center"><span class="w-2 h-2 rounded-full mb-1" :class="getTimelineDotClass('ongoing')"></span>Ongoing</div>
                    <div class="flex-1 h-0.5 mx-1" :class="getTimelineLineClass('ongoing', 'arrived_destination')"></div>
                    <div class="flex flex-col items-center text-center"><span class="w-2 h-2 rounded-full mb-1" :class="getTimelineDotClass('arrived_destination')"></span>Dropoff</div>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 flex items-center mb-6">
                    <div class="w-14 h-14 rounded-full mr-4 bg-gray-200 flex items-center justify-center overflow-hidden flex-shrink-0 border border-gray-200">
                        <i class="fas fa-user text-3xl text-gray-400"></i>
                    </div>
                    <div class="flex-grow">
                        <p class="font-bold text-lg text-gray-800">{{ booking.passenger?.first_name || 'N/A' }} {{ booking.passenger?.last_name || '' }}</p>
                        <p class="text-sm text-gray-500">{{ booking.passenger?.contact_number || 'No contact' }}</p>
                    </div>
                </div>

                <div class="space-y-4 mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-dot-circle w-5 mt-1 text-green-500 mr-3 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-500 uppercase font-medium">Pickup Location</p>
                            <p class="font-semibold text-gray-800">{{ booking.pickup_address }}</p>
                            <p class="text-xs text-gray-400">Scheduled: {{ formatDisplayDate(booking.scheduled_at) }}</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-map-marker-alt w-5 mt-1 text-red-500 mr-3 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-500 uppercase font-medium">Dropoff Location</p>
                            <p class="font-semibold text-gray-800">{{ booking.dropoff_address }}</p>
                        </div>
                    </div>
                </div>


                <div class="flex flex-col gap-3 mt-4 border-t border-gray-100 pt-6">
                    
                    <button v-if="booking.status === 'accepted' || booking.status === 'scheduled'" 
                            @click="startPickup(booking.id)" 
                            :disabled="isProcessing" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg shadow-blue-500/30 transition disabled:bg-gray-400 disabled:shadow-none">
                        <i class="fas fa-route mr-2"></i> Start Pickup
                    </button>
                    
                    <button v-if="booking.status === 'en_route_pickup'" 
                            @click="arriveAtPickup(booking.id)" 
                            :disabled="isProcessing" 
                            class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg shadow-orange-500/30 transition disabled:bg-gray-400 disabled:shadow-none">
                        <i class="fas fa-map-marker-alt mr-2"></i> Arrived at Pickup
                    </button>
                    
                    <button v-if="booking.status === 'arrived_pickup'" 
                            @click="beginRide(booking.id)" 
                            :disabled="isProcessing" 
                            class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg shadow-orange-500/30 transition disabled:bg-gray-400 disabled:shadow-none">
                        <i class="fas fa-car mr-2"></i> Begin Ride
                    </button>
                    
                    <button v-if="booking.status === 'ongoing'" 
                            @click="arriveAtDestination(booking.id)" 
                            :disabled="isProcessing" 
                            class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg shadow-green-500/30 transition disabled:bg-gray-400 disabled:shadow-none">
                        <i class="fas fa-flag-checkered mr-2"></i> Arrived at Destination
                    </button>
                    
                    <button v-if="booking.status === 'arrived_destination'" 
                            @click="completeRide(booking.id)" 
                            :disabled="isProcessing" 
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg shadow-green-500/30 transition disabled:bg-gray-400 disabled:shadow-none">
                        <i class="fas fa-check-circle mr-2"></i> Complete Ride
                    </button>

                    <button v-if="['accepted', 'scheduled', 'en_route_pickup'].includes(booking.status)" 
                            @click="cancelRide" 
                            :disabled="isProcessing" 
                            class="w-full text-red-600 bg-transparent hover:bg-red-50 font-medium py-2 px-4 rounded-lg transition disabled:text-gray-400 disabled:hover:bg-transparent">
                        Cancel Ride
                    </button>

                    <p v-if="errorMessage" class="mt-3 text-sm text-red-600 text-center">{{ errorMessage }}</p>
                </div>
            </div>
        </div>

        <div v-if="showCancelModal" 
             class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 transition-opacity"
             @click.self="closeCancelModal"
        >
            <div class="bg-white rounded-lg shadow-xl p-5 md:p-6 w-full max-w-sm mx-4 transform transition-all">
                <h3 class="text-lg font-bold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
                    Confirm Cancellation
                </h3>
                <p class="mt-2 text-sm text-gray-600">
                    Are you sure you want to cancel this ride? This action cannot be undone.
                </p>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button 
                        @click="closeCancelModal" 
                        :disabled="isProcessing"
                        class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition disabled:opacity-50"
                    >
                        No, Keep Ride
                    </button>
                    <button 
                        @click="confirmCancelRide" 
                        :disabled="isProcessing"
                        class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition shadow-lg shadow-red-500/30 disabled:opacity-50"
                    >
                        {{ isProcessing ? 'Cancelling...' : 'Yes, Cancel Ride' }}
                    </button>
                </div>
            </div>
        </div>

    </DriverLayout>
</template>

<script setup>
import { Head, router, usePage, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { format } from 'date-fns';
import DriverLayout from '@/Layouts/DriverLayout.vue';
import { LMap, LTileLayer, LMarker, LTooltip, LIcon } from "@vue-leaflet/vue-leaflet";
import L from 'leaflet';
import "leaflet/dist/leaflet.css";
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

Object.assign(L.Icon.Default.prototype.options, { /* ... icon options ... */ iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow, iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], tooltipAnchor: [16, -28], shadowSize: [41, 41], });

// Placeholder custom icons (using default)
const driverIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));
const pickupIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));
const dropoffIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));

const props = defineProps({
    booking: Object, // The active booking prop from controller
});

// State for buttons and errors
const isProcessing = ref(false);
const showCancelModal = ref(false); // <-- ADDED FOR MODAL
const errorMessage = computed(() => usePage().props.errors?.error || null);

// Map State
const activeRideMapRef = ref(null);
const mapZoom = ref(15);
const driverLocation = ref(null);
const etaText = ref('...');
const distanceText = ref('...');

const mapCenter = computed(() => { /* ... (same as partial) ... */ if (driverLocation.value && props.booking.pickup_lat) { const targetLat = props.booking.status === 'ongoing' ? props.booking.dropoff_lat : props.booking.pickup_lat; const targetLng = props.booking.status === 'ongoing' ? props.booking.dropoff_lng : props.booking.pickup_lng; if (targetLat && targetLng) { return [ (driverLocation.value.lat + parseFloat(targetLat)) / 2, (driverLocation.value.lng + parseFloat(targetLng)) / 2 ]; } return [driverLocation.value.lat, driverLocation.value.lng]; } return [props.booking.pickup_lat || 0, props.booking.pickup_lng || 0]; });

// --- Dynamic UI Logic (Copied from partial) ---
const statusOrder = [ 'accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination', 'completed' ];
const getDynamicStatusText = (status) => { /* ... (same as partial) ... */ switch (status) { case 'accepted': case 'scheduled': return 'Ride Confirmed'; case 'en_route_pickup': return 'En Route to Pickup'; case 'arrived_pickup': return 'Arrived at Pickup'; case 'ongoing': return 'Ride Ongoing'; case 'arrived_destination': return 'Arrived at Destination'; case 'completed': return 'Completed'; default: return status.replace('_', ' '); } };
const getStatusIconClass = (status) => { /* ... (same as partial) ... */ switch (status) { case 'en_route_pickup': return 'fas fa-motorcycle text-orange-500'; case 'arrived_pickup': return 'fas fa-map-marker-alt text-green-500'; case 'ongoing': return 'fas fa-car text-blue-500'; case 'arrived_destination': return 'fas fa-flag-checkered text-red-500'; case 'accepted': case 'scheduled': return 'fas fa-check-circle text-blue-500'; default: return 'fas fa-info-circle text-gray-500'; } };
const getTimelineDotClass = (stepStatus) => { /* ... (same as partial) ... */ const currentStatusIndex = statusOrder.indexOf(props.booking.status); const stepIndex = statusOrder.indexOf(stepStatus); if (stepIndex <= currentStatusIndex) { return 'bg-green-500'; } return 'bg-gray-300'; };
const getTimelineLineClass = (fromStatus, toStatus) => { /* ... (same as partial) ... */ const currentStatusIndex = statusOrder.indexOf(props.booking.status); const fromIndex = statusOrder.indexOf(fromStatus); if (currentStatusIndex >= fromIndex) { return 'bg-green-500'; } return 'bg-gray-300'; };

// --- ADDED: Missing Badge Computed Properties ---
const displayStatusText = computed(() => getDynamicStatusText(props.booking.status));

const displayStatusClass = computed(() => {
  switch (displayStatusText.value) {
    case 'Ride Confirmed':
    case 'En Route to Pickup':
    case 'Arrived at Pickup': 
        return 'bg-blue-100 text-blue-800';
    case 'Ride Ongoing': 
    case 'Arrived at Destination': 
        return 'bg-yellow-100 text-yellow-800';
    case 'Completed': 
        return 'bg-green-100 text-green-800';
    default: 
        return 'bg-gray-100 text-gray-800';
  }
});
// --- END OF ADDED SECTION ---

// --- Date Formatting (Copied from partial) ---
const formatDisplayDate = (dateString) => { if (!dateString) return 'N/A'; try { return format(new Date(dateString), 'MMM d, yyyy, h:mm a'); } catch (e) { return 'Invalid Date'; } };

// --- MODIFIED: Ride Action Functions ---
// (Removed confirmMessage)
function handleRideAction(actionRoute, bookingId) {
    isProcessing.value = true;
    router.post(route(actionRoute, bookingId), {}, {
        preserveScroll: true,
        onError: (errors) => { console.error(`Error processing ${actionRoute}:`, errors); },
        onFinish: () => { isProcessing.value = false; }
    });
}
const startPickup = (id) => handleRideAction('driver.booking.startPickup', id);
const arriveAtPickup = (id) => handleRideAction('driver.booking.arrivePickup', id);
const beginRide = (id) => handleRideAction('driver.booking.beginRide', id);
const arriveAtDestination = (id) => handleRideAction('driver.booking.arriveDestination', id);
const completeRide = (id) => handleRideAction('driver.booking.complete', id);

// --- REPLACED 'cancelRide' with modal logic ---
const cancelRide = () => {
    // This function just opens the modal
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    showCancelModal.value = false;
};

const confirmCancelRide = () => {
    isProcessing.value = true;
    router.post(route('driver.booking.cancel', props.booking.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            closeCancelModal();
        },
        onError: (errors) => {
            console.error("Cancel error:", errors);
            alert(errors.error || 'Failed to cancel booking.');
            closeCancelModal();
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
// --- END OF REPLACEMENT ---


// --- Echo Listener Logic (Copied from partial, watches props.booking.status) ---
let echoChannel = null;
function listenForDriverLocation() { /* ... (same as partial) ... */ if (!props.booking.id) { return; } const channelName = `booking.${props.booking.id}`; if (echoChannel) { window.Echo.leave(echoChannel.name); } echoChannel = window.Echo.private(channelName); console.log(`[ActiveRidePage] Listening on private channel: ${channelName}`); echoChannel.listen('.App\\Events\\DriverLocationUpdated', (event) => { console.log('[ActiveRidePage] DriverLocationUpdated Event RECEIVED:', event); if (event.bookingId === props.booking.id) { driverLocation.value = { lat: event.latitude, lng: event.longitude }; etaText.value = event.etaText || '...'; distanceText.value = event.distanceText || '...'; nextTick(adjustMapBounds); } }).error((error) => { console.error(`[ActiveRidePage] Channel error on ${channelName}:`, error); }); }
function stopListening() { /* ... (same as partial) ... */ if (echoChannel) { console.log(`[ActiveRidePage] Leaving channel: ${echoChannel.name}`); window.Echo.leave(echoChannel.name); echoChannel = null; } }
function adjustMapBounds() { /* ... (same as partial) ... */ const map = activeRideMapRef.value?.leafletObject; if (!map) return; const bounds = L.latLngBounds(); if (driverLocation.value) { bounds.extend(driverLocation.value); } if (props.booking.pickup_lat && props.booking.pickup_lng) { bounds.extend([props.booking.pickup_lat, props.booking.pickup_lng]); } if (props.booking.dropoff_lat && props.booking.dropoff_lng && ['ongoing', 'arrived_destination'].includes(props.booking.status)) { bounds.extend([props.booking.dropoff_lat, props.booking.dropoff_lng]); } if (bounds.isValid() && (bounds.getNorthEast()?.distanceTo(bounds.getSouthWest()) > 10)) { map.flyToBounds(bounds, { padding: [20, 20], maxZoom: 16 }); } else if (driverLocation.value) { map.flyTo([driverLocation.value.lat, driverLocation.value.lng], 16); } }

onMounted(() => {
    if (props.booking.driver?.last_known_lat) { driverLocation.value = { lat: parseFloat(props.booking.driver.last_known_lat), lng: parseFloat(props.booking.driver.last_known_lng) }; }
    listenForDriverLocation();
    nextTick(adjustMapBounds);
});
onUnmounted(() => { stopListening(); });
watch(() => props.booking.status, (newStatus) => { // Watch prop status
    if (!['accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination'].includes(newStatus)) { stopListening(); }
    nextTick(adjustMapBounds);
});
</script>