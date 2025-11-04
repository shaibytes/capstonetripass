<template>
    <Link
        :href="notification.data.url || '#'"
        class="block bg-white p-4 rounded-xl shadow-sm hover:shadow-md transition-shadow duration-200 border border-gray-100"
        :class="!notification.read_at ? 'border-l-4 border-orange-500' : ''"
    >
        <div class="flex items-start">
            <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center mr-4" :class="iconBgClass">
                <i class="fas text-lg" :class="[notification.data.icon || 'fa-bell', iconClass]"></i>
            </div>

            <div class="flex-grow">
                <p class="font-semibold text-gray-800 leading-tight">{{ notification.data.title }}</p>
                <p class="text-sm text-gray-600 mt-0.5">{{ notification.data.message }}</p>
                 <p v-if="notification.data.driver_name" class="text-xs text-gray-500 mt-1">
                     Driver: {{ notification.data.driver_name }}
                 </p>
            </div>

            <div class="flex-shrink-0 ml-4 text-xs text-gray-400 whitespace-nowrap pt-1">
                {{ formattedTime }}
            </div>
        </div>
    </Link>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { format, parseISO, formatDistanceToNow } from 'date-fns';

const props = defineProps({
    notification: {
        type: Object,
        required: true,
    },
});

// Format time nicely (e.g., "5 minutes ago", "3:45 PM")
const formattedTime = computed(() => {
    try {
        const date = parseISO(props.notification.created_at);
        // Show relative time for recent, absolute time for older
        const diffInHours = (new Date() - date) / (1000 * 60 * 60);
        if (diffInHours < 24) {
            return formatDistanceToNow(date, { addSuffix: true });
        }
        return format(date, 'MMM d, h:mm a'); // Format like 'Oct 26, 3:45 PM'
    } catch (e) {
        console.error("Error formatting notification time:", props.notification.created_at, e);
        return 'Invalid date';
    }
});

// Determine icon background color based on notification content/icon
const iconBgClass = computed(() => {
    const icon = props.notification.data.icon || '';
    if (icon.includes('check') || icon.includes('flag')) return 'bg-green-100';
    if (icon.includes('star')) return 'bg-yellow-100';
    if (icon.includes('times') || icon.includes('cancel')) return 'bg-red-100';
    if (icon.includes('user') || icon.includes('route') || icon.includes('map') || icon.includes('car')) return 'bg-blue-100';
    return 'bg-gray-100'; // Default
});

// Determine icon color
const iconClass = computed(() => {
    const icon = props.notification.data.icon || '';
    if (icon.includes('check') || icon.includes('flag')) return 'text-green-600';
    if (icon.includes('star')) return 'text-yellow-600';
    if (icon.includes('times') || icon.includes('cancel')) return 'text-red-600';
     if (icon.includes('user') || icon.includes('route') || icon.includes('map') || icon.includes('car')) return 'text-blue-600';
    return 'text-gray-600'; // Default
});
</script>