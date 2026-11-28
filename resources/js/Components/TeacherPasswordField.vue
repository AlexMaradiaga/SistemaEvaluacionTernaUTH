<script setup lang="ts">
import { ref } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'

defineProps<{ id: string; label: string }>()
const password = defineModel<string>({ required: true })
const visible = ref(false)
</script>

<template>
    <div class="password-field">
        <label :for="id">{{ label }}</label>
        <div class="password-controls">
            <input
                :id="id"
                v-model="password"
                :type="visible ? 'text' : 'password'"
                autocomplete="new-password"
                :aria-describedby="id + '-hint'"
                minlength="12"
                required
            >
            <button
                class="btn secondary"
                type="button"
                :aria-controls="id"
                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                @click="visible = !visible"
            >
                <EyeOff v-if="visible" :size="17" aria-hidden="true" />
                <Eye v-else :size="17" aria-hidden="true" />
                {{ visible ? 'Ocultar' : 'Mostrar' }}
            </button>
        </div>
        <small :id="id + '-hint'" class="subtle">Mínimo 12 caracteres.</small>
    </div>
</template>

<style scoped>
.password-field { display: grid; gap: 6px; }
.password-controls { display: flex; gap: 8px; }
</style>
