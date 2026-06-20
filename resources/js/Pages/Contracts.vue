<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Contracts</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="contract in contracts" :key="contract.id">
          <td>{{ contract.employee?.full_name }}</td>
          <td>{{ contract.start_date }} - {{ contract.end_date }}</td>
          <td>{{ contract.status }}</td>
          <td>{{ contract.renewal_reminder_at }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const contracts = ref([]);

async function load() {
  const response = await fetch('/api/hrm/contracts');
  const payload = await response.json();
  contracts.value = payload.data ?? [];
}

onMounted(load);
</script>
