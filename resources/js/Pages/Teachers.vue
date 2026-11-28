<script setup lang="ts">
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import Button from 'primevue/button'
import AppShell from '../Components/AppShell.vue'
import ErrorList from '../Components/ErrorList.vue'
import type { Teacher } from '../types'
defineProps<{ teachers: Teacher[] }>()
const editing = ref(false)
const form = useForm({ name: '', email: '', password: '' })
function save() {
    form.post('/docentes', { onSuccess: () => { form.reset(); editing.value = false } })
}
</script>
<template>
    <Head title="Docentes" />
    <AppShell>
        <div class="page-heading">
            <div><h1>Docentes</h1><p>Registra a las personas que podrás asignar a asesorías y defensas.</p></div>
            <Button v-if="!editing" type="button" class="btn primary" @click="editing = true"><Plus :size="18" /> Registrar docente</Button>
        </div>
        <section v-if="editing" class="card editor">
            <h2>Registrar docente</h2>
            <form class="form-grid" @submit.prevent="save">
                <ErrorList class="wide" :errors="form.errors" />
                <label>Nombre completo<input v-model="form.name" maxlength="160" required></label>
                <label>Correo electrónico<input v-model="form.email" type="email" maxlength="200" required></label>
                <label>Contraseña<input v-model="form.password" type="password" autocomplete="new-password" minlength="12" required><small>Mínimo 12 caracteres.</small></label>
                <div class="actions wide"><Button class="btn primary" type="submit" :disabled="form.processing" label="Guardar docente" /><Button class="btn secondary" type="button" label="Cancelar" @click="editing = false; form.reset(); form.clearErrors()" /></div>
            </form>
        </section>
        <section class="card directory">
            <div class="directory-head"><h2>Directorio de docentes</h2></div>
            <p v-if="teachers.length === 0" class="empty subtle">Aún no se han registrado docentes.</p>
            <div v-else class="table-scroll">
                <table class="listing"><thead><tr><th>Nombre</th><th>Correo</th></tr></thead><tbody><tr v-for="teacher in teachers" :key="teacher.id"><td><strong>{{ teacher.name }}</strong></td><td>{{ teacher.email }}</td></tr></tbody></table>
            </div>
        </section>
    </AppShell>
</template>
