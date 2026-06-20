<template>
  <form class="module-form" @submit.prevent="submit">
    <h1>Salary Setup</h1>
    <label>Employee ID<input v-model.number="form.employee_id" type="number" required /></label>
    <label>Basic Salary<input v-model.number="form.basic_salary" type="number" min="0" required /></label>
    <label>Grade<input v-model="form.salary_grade" /></label>
    <label>Bank<input v-model="form.bank_name" /></label>
    <label>Account Number<input v-model="form.bank_account_number" /></label>
    <button type="submit">Save</button>
  </form>
</template>

<script setup>
import { reactive } from 'vue';

const form = reactive({
  employee_id: null,
  basic_salary: 0,
  salary_grade: '',
  payment_frequency: 'Monthly',
  bank_name: '',
  bank_account_number: '',
});

async function submit() {
  await fetch('/api/payroll/salary-structures', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(form),
  });
}
</script>
