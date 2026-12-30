<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <!-- Takes room only when there is a message; the form grows by one line. -->
    <p v-if="message" class="text-sm text-destructive">
        {{ message }}
    </p>
</template>
