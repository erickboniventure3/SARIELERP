<template>
  <main class="module-page">
    <header class="page-header">
      <h1>Leave Requests</h1>
      <button type="button" @click="load">Refresh</button>
    </header>
    <table class="data-table">
      <tbody>
        <tr v-for="request in requests" :key="request.id">
          <td>{{ request.employee?.full_name }}</td>
          <td>{{ request.leave_type?.name }}</td>
          <td>{{ request.start_date }} - {{ request.end_date }}</td>
          <td>{{ request.status }}</td>
          <td><button type="button" @click="approve(request.id)">Approve</button></td>
        </tr>
      </tbody>
    </table>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const requests = ref([]);

async function load() {
  const response = await fetch('/api/hrm/leave-requests');
  const payload = await response.json();
  requests.value = payload.data ?? [];
}

async function approve(id) {
  await fetch(`/api/hrm/leave-requests/${id}/approve`, { method: 'POST', headers: { Accept: 'application/json' } });
  await load();
}

onMounted(load);
</script>
