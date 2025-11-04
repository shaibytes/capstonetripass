<template>
    <PassengerLayout>
        <Head :title="'Booking #' + booking.id" />

        <div v-if="shouldShowTrackingUI" class="min-h-screen flex flex-col items-center p-4 sm:p-6 lg:p-8 overflow-y-auto py-8 md:py-12">

        

            <div class="bg-white rounded-xl shadow-md w-full max-w-2xl p-6 sm:p-8">

                  <div class="w-full max-w-2xl flex items-center mb-6">
                <Link
                    :href="route('passenger.bookings.history')"
                    class="flex-shrink-0 flex items-center justify-center w-10 h-10 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition"
                    aria-label="Back to bookings"
                >
                    <i class="fas fa-arrow-left text-xl" style="color: #f53300;"></i>
                </Link>
                
                <h1 class="flex-grow text-center text-2xl font-bold" style="color: #f53300;">Ride Tracking</h1>
                
                <span :class="displayStatusClass" class="flex-shrink-0 px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full capitalize">
                    {{ displayStatusText }}
                </span>
            </div>

                <div class="h-[300px] md:h-[40vh] w-full rounded-lg overflow-hidden mb-6 shadow-inner relative z-0">
                    <div id="tracking-map-container" class="w-full h-full bg-gray-200">
                        <l-map
                            ref="trackingMapRef"
                            :zoom="mapZoom"
                            :center="mapCenter"
                            style="height: 100%; width: 100%;"
                            :options="{ zoomControl: true, scrollWheelZoom: true }"
                        >
                            <l-tile-layer
                                url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a>'
                            ></l-tile-layer>
                            <l-marker v-if="booking.pickup_lat" :lat-lng="[booking.pickup_lat, booking.pickup_lng]" :icon="pickupIcon">
                                <l-tooltip>Pickup: {{ booking.pickup_address }}</l-tooltip>
                            </l-marker>
                            <l-marker v-if="booking.dropoff_lat" :lat-lng="[booking.dropoff_lat, booking.dropoff_lng]" :icon="dropoffIcon">
                                <l-tooltip>Destination: {{ booking.dropoff_address }}</l-tooltip>
                            </l-marker>
                            <l-marker v-if="driverLocation && !isRideOver" :lat-lng="driverLocation" :icon="driverIcon">
                                <l-tooltip>Your Driver</l-tooltip>
                            </l-marker>
                        </l-map>
                    </div>
                </div>

                <div v-if="booking.driver" class="bg-gray-50 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-lg text-gray-800 mb-3">Driver Details</h3>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            
                            <div class="w-14 h-14 rounded-full mr-4 flex-shrink-0 overflow-hidden border border-gray-200">
                                <img 
                                    v-if="booking.driver.profile_photo_path"
                                    :src="'/storage/' + booking.driver.profile_photo_path" 
                                    :alt="booking.driver.first_name" 
                                    class="w-full h-full object-cover"
                                >
                                <div v-else class="w-full h-full bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-user text-3xl text-gray-400"></i>
                                </div>
                            </div>

                            <div class="flex-grow">
                                <p class="font-bold text-gray-800">{{ booking.driver.first_name }} {{ booking.driver.last_name }}</p>
                    
                                <p v-if="booking.driver.contact_number" class="text-sm text-gray-600 mt-1">
                                    <i class="fas fa-phone-alt text-xs mr-1 text-gray-400"></i>
                                    {{ booking.driver.contact_number }}
                                </p>
                            </div>
                        </div>
                        <div v-if="['accepted', 'scheduled', 'en_route_pickup'].includes(liveBookingStatus)" class="text-right flex-shrink-0 pl-3">
                            <p class="text-2xl font-bold text-green-600">{{ eta }}</p>
                            <p class="text-xs text-gray-500">{{ driverDistanceAway }} away</p>
                        </div>
                        <div v-if="liveBookingStatus === 'arrived_pickup'" class="text-right flex-shrink-0 pl-3">
                            <p class="text-lg font-bold text-green-600">Has Arrived!</p>
                        </div>
                    </div>
                </div>
                <div class="mb-5">
                    <h3 class="font-semibold mb-4 text-lg text-gray-800">Ride Status</h3>
                    <div class="timeline-container">
                        <div v-for="step in timelineSteps" :key="step.status" class="timeline-item" :class="getTimelineStepClass(step)">
                            <div class="timeline-icon-wrapper">
                                <i :class="[step.icon, getTimelineIconClass(step)]" class="w-5 text-center transition-colors duration-300"></i>
                            </div>
                            <div class="timeline-content">
                                <span class="font-medium" :class="getTimelineTextClass(step)">{{ step.label }}</span>
                                <span v-if="booking[step.timestampField]" class="text-xs text-gray-400 ml-2">({{ formatTime(booking[step.timestampField]) }})</span>
                                <span v-if="step.eta && isStatusPending(step.status)" class="text-xs text-gray-400 ml-2">(ETA: {{ eta }})</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-3">Trip Details</h3>
                    <div class="text-sm space-y-3">
                        <div class="flex items-start">
                            <i class="fas fa-motorcycle w-4 mt-1 text-green-500 mr-2 flex-shrink-0"></i>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Pickup</p>
                                <p class="font-medium text-gray-700">{{ booking.pickup_address }}</p>
                                <p class="text-xs text-gray-400">Scheduled: {{ formatDisplayDate(booking.scheduled_at) }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-map-marker-alt w-4 mt-1 text-orange-500 mr-2 flex-shrink-0"></i>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Destination</p>
                                <p class="font-medium text-gray-700">{{ booking.dropoff_address }}</p>
                            </div>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-gray-600">Distance:</span>
                            <span class="font-bold text-gray-800">{{ booking.distance_km }} km</span>
                        </div>
                        <div class="bg-green-100 p-3 rounded-lg mt-3">
                            <div class="flex justify-between items-center">
                                <span class="text-green-700 font-semibold">Total Fare:</span>
                                <span class="font-bold text-lg text-green-800">₱{{ booking.fare }} ({{ booking.payment_method }})</span>
                            </div>
                        </div>
                    </div>
                </div>

                <button v-if="canCancelRide" @click="cancelRide" class="w-full py-3 mb-4 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 shadow-lg shadow-red-500/30 transition">
                    Cancel Ride
                </button>

                <div v-if="liveBookingStatus === 'completed'" class="border-t pt-5 mt-5 text-center">
                    <h3 class="font-semibold text-lg mb-3">
                        {{ hasRated ? 'Your Feedback' : 'How was your ride?' }}
                    </h3>
                    <div class="flex justify-center items-center space-x-2 mb-4">
                        <button
                            v-for="star in [1, 2, 3, 4, 5]"
                            :key="star"
                            @click="feedbackForm.rating = star"
                            :disabled="hasRated || feedbackForm.processing"
                            class="cursor-pointer disabled:cursor-not-allowed"
                        >
                            <i
                                class="fas fa-star text-3xl transition-colors"
                                :class="[
                                    star <= feedbackForm.rating ? 'text-yellow-400' : 'text-gray-300',
                                    !hasRated && 'hover:text-yellow-300'
                                ]"
                            ></i>
                        </button>
                    </div>
                    <p v-if="feedbackForm.errors.rating" class="text-red-500 text-sm">{{ feedbackForm.errors.rating }}</p>
                    <textarea
                        v-model="feedbackForm.feedback"
                        rows="3"
                        class="w-full p-3 bg-white border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
                        placeholder="Add a comment (optional)..."
                        :disabled="hasRated || feedbackForm.processing"
                    ></textarea>
                    <button
                        v-if="!hasRated"
                        @click="submitFeedback"
                        :disabled="feedbackForm.processing || feedbackForm.rating === 0"
                        class="w-full py-3 mt-3 bg-orange-500 text-white font-semibold rounded-lg hover:bg-orange-600 disabled:opacity-50 transition"
                    >
                        {{ feedbackForm.processing ? 'Submitting...' : 'Submit Feedback' }}
                    </button>
                    <div v-if="hasRated" class="w-full py-3 mt-3 bg-gray-100 text-gray-500 font-semibold rounded-lg cursor-not-allowed">
                        <i class="fas fa-check-circle text-green-500 mr-2"></i> Feedback Submitted
                    </div>
                    <button
                        @click="openReportModal"
                        class="mt-4 text-sm text-red-600 hover:underline"
                    >
                        <i class="fas fa-exclamation-triangle mr-1"></i> Report driver
                    </button>
                </div>

              
                
            </div>
        </div>

        <div v-else class="h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8">
            
            <div class="bg-white p-6 sm:p-8 rounded-xl shadow-md w-full max-w-2xl">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h1 class="text-2xl font-bold" style="color: #f53300;">Booking Details</h1>
                    </div>
                    <span :class="displayStatusClass" class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full capitalize">
                        {{ displayStatusText }}
                    </span>
                </div>

                <dl class="space-y-3 border-t pt-6">
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Pickup</dt>
                        <dd class="text-sm font-medium text-gray-800 text-right">{{ booking.pickup_address }}</dd>
                    </div>
                    <div classs="flex justify-between">
                        <dt class="text-sm text-gray-500">Destination</dt>
                        <dd class="text-sm font-medium text-gray-800 text-right">{{ booking.dropoff_address }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Scheduled Time</dt>
                        <dd class="text-sm font-medium text-gray-800">{{ formattedScheduledAt }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Distance</dt>
                        <dd class="text-sm font-medium text-gray-800">{{ booking.distance_km }} km</dd>
                    </div>
                    <div class="flex justify-between border-t pt-3 mt-3">
                        <dt class="text-base font-semibold text-gray-600">Total Fare</dt>
                        <dd class="text-base font-bold text-gray-800">₱{{ booking.fare }}</dd>
                    </div>
                </dl>

                <div class="mt-6">
                    <div v-if="displayStatusText === 'Pending'" class="text-center text-orange-600 bg-orange-50 p-4 rounded-lg flex items-center justify-center">
                        <i class="fas fa-spinner fa-spin mr-3"></i>
                        Searching for an available driver...
                    </div>
                    
                    <div v-if="isRideOver && booking.cancellation_reason" class="text-red-600 bg-red-50 p-4 rounded-lg flex items-start">
                        <i class="fas fa-exclamation-circle w-5 mt-1 mr-3 flex-shrink-0"></i>
                        <div>
                            <strong class="font-semibold">Reason:</strong>
                            <p>{{ booking.cancellation_reason }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-5 text-center">
                    <Link
                        :href="route('passenger.bookings.history')"
                        class="inline-flex items-center text-gray-600 hover:text-gray-900 mb-4 transition"
                    >
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to My Bookings
                    </Link>
                </div>
            </div>
        </div>

        <ReportModal
            :show="showReportModal"
            :booking="booking"
            @close="showReportModal = false"
        />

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
                        :disabled="router.processing"
                        class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition disabled:opacity-50"
                    >
                        No, Keep Ride
                    </button>
                    <button 
                        @click="confirmCancelRide" 
                        :disabled="router.processing"
                        class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition shadow-lg shadow-red-500/30 disabled:opacity-50"
                    >
                        {{ router.processing ? 'Cancelling...' : 'Yes, Cancel Ride' }}
                    </button>
                </div>
            </div>
        </div>
    </PassengerLayout>
</template>

<script setup>
// --- Imports ---
import { computed, ref, onMounted, onUnmounted, nextTick, watch, reactive } from 'vue';
import { Head, Link, router, usePage, useForm } from '@inertiajs/vue3';
import { format } from 'date-fns';
import PassengerLayout from '@/Layouts/PassengerLayout.vue';
import { LMap, LTileLayer, LMarker, LTooltip, LIcon, LPolyline } from "@vue-leaflet/vue-leaflet";
import L from 'leaflet';
import "leaflet/dist/leaflet.css";
import axios from 'axios';
// --- (Leaflet Icon Fix code) ---
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

import ReportModal from '@/Components/ReportModal.vue';

Object.assign(L.Icon.Default.prototype.options, { iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow, iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], tooltipAnchor: [16, -28], shadowSize: [41, 41], });
const pickupIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));
const dropoffIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));
const driverIcon = ref(L.icon({ ...L.Icon.Default.prototype.options }));
// --- End Icon Fix ---

// --- Props & Initial State ---
const props = defineProps({
    booking: Object,
});

const liveBookingStatus = ref(props.booking.status);
const driverLocation = ref(props.booking.driver?.last_known_lat ? { lat: parseFloat(props.booking.driver.last_known_lat), lng: parseFloat(props.booking.driver.last_known_lng) } : null);
const eta = ref('...');
const driverDistanceAway = ref('...');
const trackingMapRef = ref(null);
const mapZoom = ref(15); // This will be used as initial zoom, but adjustMapBounds will take over

// --- Feedback/Report State ---
const showReportModal = ref(false);
const showCancelModal = ref(false);
const feedbackForm = useForm({
    rating: 0,
    feedback: '',
});

// --- Computed Properties ---

// --- 
// --- CHANGE 1: Updated mapCenter to better center between the two points initially
// ---
const mapCenter = computed(() => {
    // If we have both pickup and dropoff, find the center between them
    if (props.booking.pickup_lat && props.booking.dropoff_lat) {
        return [
            (parseFloat(props.booking.pickup_lat) + parseFloat(props.booking.dropoff_lat)) / 2,
            (parseFloat(props.booking.pickup_lng) + parseFloat(props.booking.dropoff_lng)) / 2
        ];
    }
    // Otherwise, default to pickup location or a hardcoded fallback
    return [props.booking.pickup_lat || 9.2711, props.booking.pickup_lng || 125.9750];
});

// === 'completed' is now part of the tracking UI ===
const trackingStatuses = [
    'accepted',
    'scheduled',
    'en_route_pickup',
    'arrived_pickup',
    'ongoing',
    'arrived_destination',
    'completed'
];
const shouldShowTrackingUI = computed(() => trackingStatuses.includes(liveBookingStatus.value));

// Helper to know when ride is finished
const isRideOver = computed(() => {
    return ['completed', 'cancelled_by_passenger', 'cancelled_by_driver'].includes(liveBookingStatus.value);
});

// Check if already rated
const hasRated = computed(() => props.booking.rating !== null);

// Status Display Logic
const displayStatusText = computed(() => { switch (liveBookingStatus.value) { case 'pending': case 'unassigned': case 'offered': case 'rejected': return 'Pending'; case 'scheduled': case 'accepted': return 'Ride Confirmed'; case 'en_route_pickup': return 'Driver En Route'; case 'arrived_pickup': 'Driver at Pickup'; case 'ongoing': return 'Ride Ongoing'; case 'arDrived_destination': return 'Arrived at Destination'; case 'completed': return 'Completed'; case 'cancelled_by_passenger': return 'Cancelled by You'; case 'cancelled_by_driver': return 'Cancelled by Driver'; default: return liveBookingStatus.value ? liveBookingStatus.value.replace(/_/g, ' ') : 'Unknown'; } });
const displayStatusClass = computed(() => { switch (displayStatusText.value) { case 'Pending': return 'bg-orange-100 text-orange-800'; case 'Ride Confirmed': case 'Driver En Route': case 'Driver at Pickup': return 'bg-blue-100 text-blue-800'; case 'Ride Ongoing': case 'Arrived at Destination': return 'bg-yellow-100 text-yellow-800'; case 'Completed': return 'bg-green-100 text-green-800'; case 'Cancelled by You': case 'Cancelled by Driver': return 'bg-red-100 text-red-800'; default: return 'bg-gray-100 text-gray-800'; } });

// Date/Time Formatting
const formattedScheduledAt = computed(() => formatDisplayDate(props.booking.scheduled_at));
const formatDisplayDate = (dateString) => { if (!dateString) return 'N/A'; try { return format(new Date(dateString), 'MMM d, yyyy, h:mm a'); } catch (e) { return 'Invalid Date'; } };
const formatTime = (dateString) => { if (!dateString) return ''; try { return format(new Date(dateString), 'h:mm a'); } catch(e) { return ''; }};

// --- MODIFIED CANCEL LOGIC ---
const canCancelRide = computed(() => !isRideOver.value && ['accepted', 'scheduled', 'pending', 'offered', 'unassigned', 'en_route_pickup'].includes(liveBookingStatus.value));

// This function now just *opens* the modal
const cancelRide = () => {
    showCancelModal.value = true;
};

// --- NEW MODAL FUNCTIONS ---
const closeCancelModal = () => {
    showCancelModal.value = false;
};

const confirmCancelRide = () => {
    router.post(route('passenger.booking.cancel', props.booking.id), {
        preserveScroll: true,
        onError: (errors) => {
            alert(errors.error || 'Failed to cancel booking.');
            closeCancelModal(); // Close modal even on error
        },
        onSuccess: () => {
            closeCancelModal(); // Close modal on success
        }
    });
};
// --- END OF NEW FUNCTIONS ---


// Driver Online Status
const isDriverOnline = computed(() => props.booking.driver?.available || false);

// Timeline Logic
const statusOrder = [ 'pending', 'offered', 'unassigned', 'rejected', 'accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination', 'completed', 'cancelled_by_passenger', 'cancelled_by_driver' ];


// --- UPDATED THIS COMPUTED PROPERTY ---
// ---
const timelineSteps = computed(() => [
    { status: 'accepted', label: 'Ride Confirmed', icon: 'fas fa-check-circle', timestampField: 'accepted_at' },
    { status: 'en_route_pickup', label: 'Driver En Route', icon: 'fas fa-route', eta: true, timestampField: 'en_route_pickup_at' },
    { status: 'arrived_pickup', label: 'Driver at Pick-up', icon: 'fas fa-map-marker-alt', timestampField: 'arrived_pickup_at' },
    { status: 'ongoing', label: 'Ride Ongoing', icon: 'fas fa-car', timestampField: 'ongoing_at' },
    { status: 'arrived_destination', label: 'Arrived at Destination', icon: 'fas fa-flag-checkered', timestampField: 'arrived_destination_at' }
]);


const getCurrentStatusIndex = computed(() => statusOrder.indexOf(liveBookingStatus.value));
const getTimelineStepClass = (step) => { const stepIndex = statusOrder.indexOf(step.status); return stepIndex > getCurrentStatusIndex.value ? 'opacity-40' : ''; };
const getTimelineIconClass = (step) => { const stepIndex = statusOrder.indexOf(step.status); if (stepIndex < getCurrentStatusIndex.value) return 'text-green-500'; if (stepIndex === getCurrentStatusIndex.value) return 'text-blue-500 animate-pulse'; return 'text-gray-400'; };
const getTimelineTextClass = (step) => { const stepIndex = statusOrder.indexOf(step.status); return stepIndex > getCurrentStatusIndex.value ? 'text-gray-500' : 'text-gray-800'; };
const isStatusPending = (stepStatus) => { const stepIndex = statusOrder.indexOf(stepStatus); return stepIndex >= getCurrentStatusIndex.value; }

// --- Echo Listener Logic ---
let echoChannel = null;
function listenForBookingUpdates() { const channelName = `booking.${props.booking.id}`; console.log(`[ECHO] Attempting to listen on private channel: ${channelName}`); window.Echo.leave(channelName); window.Echo.private(channelName) .listen('.App\\Events\\BookingStatusUpdated', (event) => { console.log('[ECHO] BookingStatusUpdated Event RECEIVED:', event); if (event.bookingId === props.booking.id) { liveBookingStatus.value = event.newStatus; if(event.timestampField) { props.booking[event.timestampField] = event.timestampValue; } } }) .listen('.App\\Events\\DriverLocationUpdated', (event) => { console.log('[ECHO] DriverLocationUpdated Event RECEIVED:', event); if (event.bookingId === props.booking.id) { driverLocation.value = { lat: event.latitude, lng: event.longitude }; eta.value = event.etaText || '...'; driverDistanceAway.value = event.distanceText || '...'; nextTick(adjustMapBounds); } }) .error((error) => { console.error(`[ECHO] Channel error on ${channelName}:`, error); }); }
function stopListening() { const channelName = `booking.${props.booking.id}`; console.log(`Leaving channel: ${channelName}`); window.Echo.leave(channelName); }

// ---
// --- CHANGE 2: Updated adjustMapBounds to *always* include both points
// ---
function adjustMapBounds() {
    const map = trackingMapRef.value?.leafletObject;
    if (!map) return;

    const bounds = L.latLngBounds();
    
    // Always add pickup if it exists
    if (props.booking.pickup_lat) {
        bounds.extend([props.booking.pickup_lat, props.booking.pickup_lng]);
    }
    
    // Always add dropoff if it exists (removed the status check)
    if (props.booking.dropoff_lat) {
        bounds.extend([props.booking.dropoff_lat, props.booking.dropoff_lng]);
    }
    
    // Add driver location if they are on the way
    if (driverLocation.value && !isRideOver.value) {
        bounds.extend([driverLocation.value.lat, driverLocation.value.lng]);
    }
    
    // Check if the bounds are valid and have more than one point (or a small area)
    if (bounds.isValid() && (bounds.getNorthEast()?.distanceTo(bounds.getSouthWest()) > 10)) {
        // Fit all points into view
        map.flyToBounds(bounds, { padding: [60, 60], maxZoom: 16 });
    } else if (driverLocation.value && !isRideOver.value) {
        // Fallback: Just center on driver
        map.flyTo([driverLocation.value.lat, driverLocation.value.lng], 16);
    } else if (props.booking.pickup_lat) {
        // Fallback: Just center on pickup
        map.flyTo([props.booking.pickup_lat, props.booking.pickup_lng], 16);
    }
}

// --- Lifecycle Hooks ---
onMounted(() => {
    listenForBookingUpdates();
    if (shouldShowTrackingUI.value) {
        // Use nextTick to ensure the map container is rendered
        nextTick(() => {
            // A short delay can also help ensure Leaflet has initialized
            setTimeout(adjustMapBounds, 100);
        });
    }
    // Initialize form state if booking is already rated
    if (hasRated.value) {
        feedbackForm.rating = props.booking.rating;
        // feedbackForm.feedback = props.booking.feedback?.feedback || ''; 
    }
});
onUnmounted(() => { stopListening(); });
watch(liveBookingStatus, (newStatus, oldStatus) => { const trackingEnded = ['completed', 'cancelled_by_passenger', 'cancelled_by_driver'].includes(newStatus); if (trackingEnded && trackingStatuses.includes(oldStatus)) { stopListening(); } if (trackingStatuses.includes(newStatus) && !trackingStatuses.includes(oldStatus)) { listenForBookingUpdates(); } 
    // Re-adjust bounds when status changes (e.g., from 'accepted' to 'en_route_pickup')
    nextTick(adjustMapBounds);
});


function openReportModal() {
    console.log("Open Report Modal triggered");
    showReportModal.value = true;
}

function submitFeedback() {
    if (feedbackForm.rating === 0) {
        alert('Please select a star rating first.');
        return;
    }
    feedbackForm.post(route('passenger.booking.feedback', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            alert('Thank you for your feedback!');
        },
        onError: (errors) => {
            console.error("Feedback error:", errors);
            alert(errors.error || 'Failed to submit feedback.');
        }
    });
}
</script>

<style scoped>
/* Keep existing styles */
.hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
.hide-scrollbar::-webkit-scrollbar { display: none; }
.leaflet-container { z-index: 0; }

/*
* TIMELINE STYLES
*/
.timeline-container {
    position: relative;
    padding-left: 1.25rem; /* Space for the line and icons */
}

/* The vertical line */
.timeline-container::before {
    content: '';
    position: absolute;
    left: 20px; /* Aligns with the icon center */
    top: 0.5rem;
    bottom: 0.5rem;
    width: 2px;
    background-color: #e5e7eb; /* gray-200 */
    transform: translateX(-50%);
}

.timeline-item {
    position: relative;
    display: flex;
    align-items: flex-start;
    margin-bottom: 0.75rem; /* space-y-3 */
}

.timeline-item:last-child {
    margin-bottom: 0;
}

/* Wrapper for the icon 'dot' */
.timeline-icon-wrapper {
    position: absolute;
    left: 20px; /* Same as line */
    transform: translateX(-50%);
    z-index: 1;
    background-color: white; /* To cover the line */
    padding: 4px 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* The text content to the right of the line */
.timeline-content {
    padding-left: 2.5rem; /* Space past the icon */
    padding-top: 2px; /* Align text with icon */
    flex-grow: 1;
}
</style>