<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Payslips</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="payslip in payslips" :key="payslip.id">
          <td>{{ payslip.payslip_number }}</td>
          <td>{{ payslip.employee?.full_name }}</td>
          <td>{{ payslip.item?.net_salary }}</td>
          <td>{{ payslip.generated_at }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const payslips = ref([]);

async function load() {
  const response = await fetch('/api/payroll/payslips');
  const payload = await response.json();
  payslips.value = payload.data ?? [];
}

onMounted(load);
</script>
