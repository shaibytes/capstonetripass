<template>
  <div class="h-full flex flex-col">
    <h2 class="text-lg font-bold text-slate-800 mb-4">Permit Status Overview</h2>
    <div class="relative flex-grow flex items-center justify-center">
      <div class="relative w-100 h-100">
        <Doughnut :data="chartData" :options="chartOptions" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { 
  Chart as ChartJS, 
  Title, 
  Tooltip, 
  Legend, 
  ArcElement 
} from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, ArcElement);

const props = defineProps({
  stats: {
    type: Object,
    required: true,
    default: () => ({
      pending_applications: 0,
      for_inspection: 0,
      verified_drivers: 0,
      expired_permits: 0,
    })
  }
});

const chartData = computed(() => {
  return {
    labels: [
      'Pending', 
      'For Inspection', 
      'Verified', 
      'Expired'
    ],
    datasets: [
      {
        // MODIFIED: Changed to lighter 400-level colors
        backgroundColor: [
          '#FACC15', // Yellow-400
          '#60A5FA', // Blue-400
          '#34D399', // Green-400
          '#F87171', // Red-400
        ],
        data: [
          props.stats.pending_applications || 0,
          props.stats.for_inspection || 0,
          props.stats.verified_drivers || 0,
          props.stats.expired_permits || 0,
        ]
      }
    ]
  };
});

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom',
    }
  }
};
</script>