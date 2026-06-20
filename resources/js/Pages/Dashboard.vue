<template>
  <main class="module-page">
    <header class="page-header">
      <h1>HR Dashboard</h1>
      <button type="button" @click="load">Refresh</button>
    </header>

    <section class="metric-grid">
      <article><span>Total Staff</span><strong>{{ summary.staff_total ?? 0 }}</strong></article>
      <article><span>Active Staff</span><strong>{{ summary.active_staff ?? 0 }}</strong></article>
      <article><span>Contracts Expiring</span><strong>{{ summary.contracts_expiring_soon ?? 0 }}</strong></article>
      <article><span>Attendance This Month</span><strong>{{ summary.attendance_this_month ?? 0 }}</strong></article>
    </section>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const summary = ref({});

async function load() {
  const response = await fetch('/api/hrm/reports/summary');
  summary.value = await response.json();
}

onMounted(load);
</script>
