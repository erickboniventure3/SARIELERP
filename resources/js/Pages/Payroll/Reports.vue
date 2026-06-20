<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Payroll Reports</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <pre>{{ summary }}</pre>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const summary = ref({});

async function load() {
  const response = await fetch('/api/payroll/reports/summary');
  summary.value = await response.json();
}

onMounted(load);
</script>
