<template>
    <Link
        :href="notification.data.url || '#'"
        class="block bg-white p-4 rounded-xl shadow-sm hover:shadow-md transition-shadow duration-200 border border-gray-100"
        :class="!notification.read_at ? 'border-l-4 border-blue-500' : ''" >
        <div class="flex items-start">
            <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center mr-4 bg-blue-100">
                 <i class="fas text-lg text-blue-600" :class="[notification.data.icon || 'fa-calendar-check']"></i>
            </div>

            <div class="flex-grow">
                <p class="font-semibold text-gray-800 leading-tight">{{ notification.data.title }}</p>
                <p class="text-sm text-gray-600 mt-0.5">{{ notification.data.message }}</p>
                 <div v-if="notification.data.scheduled_at || notification.data.driver_name" class="text-xs text-gray-500 mt-1 space-x-2">
                    <span v-if="notification.data.driver_name"><i class="fas fa-user mr-1"></i>{{ notification.data.driver_name }}</span>
                    <span v-if="notification.data.scheduled_at"><i class="fas fa-clock mr-1"></i>{{ formatScheduleTime(notification.data.scheduled_at) }}</span>
                 </div>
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

// Format relative/absolute time
const formattedTime = computed(() => {
    try {
        const date = parseISO(props.notification.created_at);
        const diffInHours = (new Date() - date) / (1000 * 60 * 60);
        if (diffInHours < 24) {
            return formatDistanceToNow(date, { addSuffix: true });
        }
        return format(date, 'MMM d, h:mm a');
    } catch (e) {
        return 'Invalid date';
    }
});

// Format the schedule time from the notification data
const formatScheduleTime = (isoString) => {
    try {
        return format(parseISO(isoString), 'MMM d, h:mm a');
    } catch (e) {
        return 'Invalid schedule time';
    }
};

// Styling (simplified for inspector - mainly blue theme)
const iconBgClass = computed(() => 'bg-blue-100');
const iconClass = computed(() => 'text-blue-600');

</script>