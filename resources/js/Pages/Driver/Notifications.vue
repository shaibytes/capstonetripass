<template>
  <DriverLayout>
    <h1 class="text-3xl font-bold text-gray-800">Notifications</h1>
    <p class="mt-1 text-gray-500">View all system messages and alerts.</p>

    <div class="mt-6 space-y-3">
      
      <div v-if="notifications.data.length === 0" class="bg-white shadow-sm rounded-lg p-6 text-center text-gray-500">
        You don't have any notifications yet.
      </div>

      <template v-for="notification in notifications.data" :key="notification.id">
        
        <Link
          v-if="notification.data.url"
          :href="notification.data.url"
          class="block p-4 bg-white shadow-sm rounded-lg hover:bg-gray-50"
        >
          <div class="flex items-start space-x-4">
            <span
              :class="getIconStyle(notification.data.icon)"
              class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center"
            >
              <i :class="`fa-solid ${notification.data.icon || 'fa-bell'}`"></i>
            </span>
            
            <div class="flex-1 min-w-0">
              <div class="flex justify-between items-center">
                <p class="text-sm font-semibold text-gray-900 truncate">
                  {{ notification.data.title }}
                </p>
                <p class="flex-shrink-0 ml-2 text-xs text-gray-400 whitespace-nowrap">
                  {{ formatTimeAgo(notification.created_at) }}
                </p>
              </div>
              <p class="text-sm text-gray-600 mt-1">
                {{ notification.data.message }}
              </p>
            </div>
          </div>
        </Link>
        
        <div
          v-else
          class="p-4 bg-white shadow-sm rounded-lg"
        >
          <div class="flex items-start space-x-4">
            <span
              :class="getIconStyle(notification.data.icon)"
              class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center"
            >
              <i :class="`fa-solid ${notification.data.icon || 'fa-bell'}`"></i>
            </span>
            
            <div class="flex-1 min-w-0">
              <div class="flex justify-between items-center">
                <p class="text-sm font-semibold text-gray-900 truncate">
                  {{ notification.data.title }}
                </p>
                <p class="flex-shrink-0 ml-2 text-xs text-gray-400 whitespace-nowrap">
                  {{ formatTimeAgo(notification.created_at) }}
                </p>
              </div>
              <p class="text-sm text-gray-600 mt-1">
                {{ notification.data.message }}
              </p>
            </div>
          </div>
        </div>
      </template>

    </div>
    
    <div v-if="notifications.links.length > 3" class="mt-6 flex justify-between items-center">
       <div class="flex flex-wrap -mb-1">
            <template v-for="(link, key) in notifications.links" :key="key">
                <div
                    v-if="link.url === null"
                    class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded"
                    v-html="link.label"
                />
                <Link
                    v-else
                    class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500"
                    :class="{ 'bg-blue-600 text-white': link.active }"
                    :href="link.url"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>

  </DriverLayout>
</template>

<script setup>
import DriverLayout from '@/Layouts/DriverLayout.vue';
import { Link } from '@inertiajs/vue3';
import { formatDistanceToNow } from 'date-fns'; // Make sure you ran `npm install date-fns`

// Define the prop passed from DriverNotificationController
defineProps({
  notifications: Object,
});

/**
 * Returns a Tailwind CSS class string for the icon
 * based on the icon name from the database.
 * * This function works perfectly for this new design too!
 */
const getIconStyle = (iconName) => {
  switch (iconName) {
    // Booking / Ride Status
    case 'fa-car':
    case 'fa-map-location-dot':
    case 'fa-map-pin':
    case 'fa-user-check':
    case 'fa-flag-checkered':
      return 'bg-blue-100 text-blue-600';
    
    // Success / Confirmation
    case 'fa-check':
    case 'fa-id-card':
    case 'fa-file-lines':
      return 'bg-green-100 text-green-600';
    
    // Feedback / Rating
    case 'fa-star':
      return 'bg-yellow-100 text-yellow-600';
    
    // Warning / Error
    case 'fa-triangle-exclamation':
      return 'bg-red-100 text-red-600';
      
    // Default
    default:
      return 'bg-gray-100 text-gray-500';
  }
};

// Helper function for display
const formatTimeAgo = (dateString) => {
  if (!dateString) return '';
  return formatDistanceToNow(new Date(dateString), { addSuffix: true });
};
</script>