<script setup lang="ts">
defineProps<{ errors: Record<string, string> }>()
</script>
<template>
    <ul v-if="Object.keys(errors).length" class="alert warning errors" role="alert">
        <li v-for="(error, key) in errors" :key="key">{{ error }}</li>
    </ul>
</template>
