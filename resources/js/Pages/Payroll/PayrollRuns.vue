<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Payroll Runs</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="run in runs" :key="run.id">
          <td>{{ run.period?.name }}</td>
          <td>{{ run.status }}</td>
          <td>{{ run.gross_total }}</td>
          <td>{{ run.deduction_total }}</td>
          <td>{{ run.net_total }}</td>
          <td><button type="button" @click="approve(run.id)">Approve</button></td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const runs = ref([]);

async function load() {
  const response = await fetch('/api/payroll/runs');
  const payload = await response.json();
  runs.value = payload.data ?? [];
}

async function approve(id) {
  await fetch(`/api/payroll/runs/${id}/approve`, { method: 'POST', headers: { Accept: 'application/json' } });
  await load();
}

onMounted(load);
</script>
