<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Attendance</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="record in records" :key="record.id">
          <td>{{ record.attendance_date }}</td>
          <td>{{ record.employee?.full_name }}</td>
          <td>{{ record.clock_in }} - {{ record.clock_out }}</td>
          <td>{{ record.status }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const records = ref([]);

async function load() {
  const response = await fetch('/api/hrm/attendance');
  const payload = await response.json();
  records.value = payload.data ?? [];
}

onMounted(load);
</script>
