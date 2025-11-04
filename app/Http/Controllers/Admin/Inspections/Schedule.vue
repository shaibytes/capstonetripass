<template>
  <div class="min-h-screen bg-gradient-to-br from-white to-orange-50 p-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-6">
      <h1 class="text-xl font-semibold mb-1">Schedule Inspection</h1>
      <p class="text-sm text-gray-500 mb-6">Permit #{{ permit.id }} (status: {{ permit.status }})</p>

      <div v-if="error" class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-700">
        {{ error }}
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <!-- Inspector dropdown -->
        <div>
          <label class="block text-sm mb-1">Inspector</label>
          <select v-model="form.inspector_id"
                  class="w-full px-3 py-2 border rounded text-sm bg-white">
            <option :value="null">Select inspector…</option>
            <option v-for="i in inspectors" :key="i.id" :value="i.id">
              {{ i.name }}
            </option>
          </select>
          <p v-if="form.errors.inspector_id" class="text-xs text-red-600 mt-1">{{ form.errors.inspector_id }}</p>
        </div>

        <!-- Date -->
        <div>
          <label class="block text-sm mb-1">Date (YYYY-MM-DD)</label>
          <input v-model="form.date" type="date"
                 class="w-full px-3 py-2 border rounded text-sm bg-white"/>
          <p v-if="form.errors.date" class="text-xs text-red-600 mt-1">{{ form.errors.date }}</p>
        </div>

        <!-- Time -->
        <div>
          <label class="block text-sm mb-1">Time (HH:MM)</label>
          <input v-model="form.time" type="time"
                 class="w-full px-3 py-2 border rounded text-sm bg-white"/>
          <p v-if="form.errors.time" class="text-xs text-red-600 mt-1">{{ form.errors.time }}</p>
        </div>

        <!-- Place -->
        <div>
          <label class="block text-sm mb-1">Place</label>
          <input v-model="form.place" placeholder="e.g., City Hall Parking"
                 class="w-full px-3 py-2 border rounded text-sm"/>
          <p v-if="form.errors.place" class="text-xs text-red-600 mt-1">{{ form.errors.place }}</p>
        </div>

        <div class="flex items-center gap-2">
          <button :disabled="form.processing"
                  class="px-4 py-2 rounded text-white disabled:opacity-60"
                  style="background:#fb533c">
            <span v-if="form.processing">Scheduling…</span>
            <span v-else>Schedule</span>
          </button>
          <Link :href="`/admin/applications/${permit.id}`" class="px-3 py-2 rounded border">Back</Link>
        </div>

        <ul v-if="hasErrors" class="text-red-600 text-sm list-disc list-inside">
          <li v-for="(m, k) in form.errors" :key="k">{{ m }}</li>
        </ul>
      </form>
    </div>
  </div>
</template>

<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const { permit, inspectors, error } = usePage().props

const form = useForm({
  permit_id: permit.id,
  inspector_id: null,
  date: '',
  time: '',
  place: '',
})

const submit = () => form.post('/admin/inspections/schedule')

const hasErrors = computed(() => Object.keys(form.errors).length)
</script>
