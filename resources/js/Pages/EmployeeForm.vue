<template>
  <form class="module-form" @submit.prevent="submit">
    <h1>Employee Profile</h1>
    <label>Employee Code<input v-model="form.employee_code" required /></label>
    <label>Full Name<input v-model="form.full_name" required /></label>
    <label>Email<input v-model="form.email" type="email" /></label>
    <label>Phone<input v-model="form.phone" /></label>
    <label>Status
      <select v-model="form.employment_status">
        <option>Active</option>
        <option>On Leave</option>
        <option>Suspended</option>
        <option>Resigned</option>
        <option>Terminated</option>
      </select>
    </label>
    <button type="submit">Save</button>
  </form>
</template>

<script setup>
import { reactive } from 'vue';

const form = reactive({
  employee_code: '',
  full_name: '',
  email: '',
  phone: '',
  employment_status: 'Active',
});

async function submit() {
  await fetch('/api/hrm/employees', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(form),
  });
}
</script>
