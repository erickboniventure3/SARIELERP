<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Employees</h1>
      <button type="button" @click="load">Refresh</button>
    </header>

    <table class="data-table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Department</th>
          <th>Position</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="employee in employees" :key="employee.id">
          <td>{{ employee.employee_code }}</td>
          <td>{{ employee.full_name }}</td>
          <td>{{ employee.department?.name }}</td>
          <td>{{ employee.position?.title }}</td>
          <td>{{ employee.employment_status }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const employees = ref([]);

async function load() {
  const response = await fetch('/api/hrm/employees');
  const payload = await response.json();
  employees.value = payload.data ?? [];
}

onMounted(load);
</script>
