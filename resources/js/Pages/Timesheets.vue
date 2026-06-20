<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Timesheets</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="timesheet in timesheets" :key="timesheet.id">
          <td>{{ timesheet.employee?.full_name }}</td>
          <td>{{ timesheet.period_start }} - {{ timesheet.period_end }}</td>
          <td>{{ timesheet.status }}</td>
          <td>{{ totalHours(timesheet) }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const timesheets = ref([]);

function totalHours(timesheet) {
  return (timesheet.entries ?? []).reduce((total, entry) => total + Number(entry.hours_worked), 0);
}

async function load() {
  const response = await fetch('/api/hrm/timesheets');
  const payload = await response.json();
  timesheets.value = payload.data ?? [];
}

onMounted(load);
</script>
