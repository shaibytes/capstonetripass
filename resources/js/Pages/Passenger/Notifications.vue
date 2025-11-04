<template>
    <PassengerLayout>
        <Head title="Notifications" />

        <div class="max-w-2xl mx-auto p-4 sm:p-6 lg:p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">Notifications</h1>

            <div v-if="notificationGroups.today.length > 0" class="mb-8">
                <h2 class="text-xs font-semibold text-gray-500 uppercase mb-3 tracking-wide">Today</h2>
                <div class="space-y-3">
                    <PassengerNotification
                        v-for="notification in notificationGroups.today"
                        :key="notification.id"
                        :notification="notification"
                    />
                </div>
            </div>

            <div v-if="notificationGroups.yesterday.length > 0" class="mb-8">
                <h2 class="text-xs font-semibold text-gray-500 uppercase mb-3 tracking-wide">Yesterday</h2>
                <div class="space-y-3">
                    <PassengerNotification
                        v-for="notification in notificationGroups.yesterday"
                        :key="notification.id"
                        :notification="notification"
                    />
                </div>
            </div>

            <div v-if="notificationGroups.older.length > 0" class="mb-8">
                <h2 class="text-xs font-semibold text-gray-500 uppercase mb-3 tracking-wide">Older</h2>
                <div class="space-y-3">
                    <PassengerNotification
                        v-for="notification in notificationGroups.older"
                        :key="notification.id"
                        :notification="notification"
                    />
                </div>
            </div>

            <div v-if="allNotifications.length === 0" class="text-center bg-white p-8 rounded-xl shadow border border-gray-100">
                <i class="fas fa-bell-slash text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-600">You have no notifications yet.</p>
                <p class="text-sm text-gray-500 mt-1">Updates about your bookings will appear here.</p>
            </div>

            <div v-if="notifications.links.length > 3" class="mt-8 flex justify-center space-x-1">
                 <Link
                    v-if="(link, index) in notifications.links"
                    :key="index"
                    :href="link.url"
                    v-html="link.label"
                    class="px-4 py-2 text-sm rounded-md"
                    :class="{
                        'bg-orange-500 text-white': link.active,
                        'text-gray-700 hover:bg-gray-100': !link.active && link.url,
                        'text-gray-400 cursor-not-allowed': !link.url
                    }"
                    preserve-scroll
                 />
            </div>

        </div>
    </PassengerLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PassengerLayout from '@/Layouts/PassengerLayout.vue';
// Changed NotificationItem to PassengerNotification and updated the path
import PassengerNotification from '@/Components/PassengerNotification.vue';
import { isToday, isYesterday, parseISO } from 'date-fns';

const props = defineProps({
    notifications: Object, // This is the paginated object from Laravel
});

// Access the array of notifications within the paginated object
const allNotifications = computed(() => props.notifications.data);

// Group notifications by date
const notificationGroups = computed(() => {
    const groups = {
        today: [],
        yesterday: [],
        older: [],
    };

    allNotifications.value.forEach(notification => {
         try {
            const date = parseISO(notification.created_at); // Ensure dates are parsed correctly
            if (isToday(date)) {
                groups.today.push(notification);
            } else if (isYesterday(date)) {
                groups.yesterday.push(notification);
            } else {
                groups.older.push(notification);
            }
        } catch (e) {
            console.error("Error parsing notification date:", notification.created_at, e);
            // Optionally add to 'older' or handle the error
             groups.older.push(notification);
        }
    });

    return groups;
});
</script>