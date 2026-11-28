<script setup lang="ts">
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import Button from 'primevue/button'
import AppShell from '../Components/AppShell.vue'
import ErrorList from '../Components/ErrorList.vue'
import TeacherPasswordField from '../Components/TeacherPasswordField.vue'
import type { Teacher } from '../types'

defineProps<{ teachers: Teacher[] }>()
const editing = ref(false)
const form = useForm({ name: '', email: '', password: '' }).dontRemember('password')
const teacherForPassword = ref<number | null>(null)
const passwordForm = useForm({ password: '' }).dontRemember('password')

function closeCreate() {
    editing.value = false
    form.resetAndClearErrors()
}

function selectTeacherForPassword(id: number | null) {
    passwordForm.resetAndClearErrors()
    teacherForPassword.value = id
}

function savePassword(id: number) {
    passwordForm.patch(`/docentes/${id}/contrasena`, {
        preserveScroll: true,
        onSuccess: () => selectTeacherForPassword(null),
    })
}
</script>
<template>
    <Head title="Docentes" />
    <AppShell>
        <div class="page-heading">
            <div><h1>Docentes</h1><p>Registra a las personas que podrás asignar a asesorías y defensas.</p></div>
            <Button v-if="!editing" type="button" class="btn primary" :disabled="passwordForm.processing" @click="selectTeacherForPassword(null); editing = true"><Plus :size="18" /> Registrar docente</Button>
        </div>
        <section v-if="editing" class="card editor">
            <h2>Registrar docente</h2>
            <form class="form-grid" @submit.prevent="form.post('/docentes', { onSuccess: closeCreate })">
                <ErrorList class="wide" :errors="form.errors" />
                <label>Nombre completo<input v-model="form.name" maxlength="160" required></label>
                <label>Correo electrónico<input v-model="form.email" type="email" maxlength="200" required></label>
                <TeacherPasswordField id="teacher-password" v-model="form.password" label="Contraseña" />
                <div class="actions wide">
                    <Button class="btn primary" type="submit" :disabled="form.processing" label="Guardar docente" />
                    <Button class="btn secondary" type="button" :disabled="form.processing" label="Cancelar" @click="closeCreate" />
                </div>
            </form>
        </section>
        <section class="card directory">
            <div class="directory-head"><h2>Directorio de docentes</h2></div>
            <p v-if="teachers.length === 0" class="empty subtle">Aún no se han registrado docentes.</p>
            <div v-else class="table-scroll">
                <table class="listing">
                    <thead><tr><th>Nombre</th><th>Correo</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <template v-for="teacher in teachers" :key="teacher.id">
                            <tr>
                                <td><strong>{{ teacher.name }}</strong></td>
                                <td>{{ teacher.email }}</td>
                                <td>
                                    <Button
                                        type="button"
                                        class="btn secondary"
                                        label="Cambiar contraseña"
                                        :aria-label="'Cambiar contraseña de ' + teacher.name"
                                        :aria-expanded="teacherForPassword === teacher.id"
                                        :disabled="editing || passwordForm.processing"
                                        @click="selectTeacherForPassword(teacherForPassword === teacher.id ? null : teacher.id)"
                                    />
                                </td>
                            </tr>
                            <tr v-if="teacherForPassword === teacher.id">
                                <td colspan="3">
                                    <h3>Cambiar contraseña de {{ teacher.name }}</h3>
                                    <form class="form-grid" @submit.prevent="savePassword(teacher.id)">
                                        <ErrorList class="wide" :errors="passwordForm.errors" />
                                        <TeacherPasswordField id="new-teacher-password" v-model="passwordForm.password" label="Nueva contraseña" />
                                        <div class="actions wide">
                                            <Button type="submit" class="btn primary" :disabled="passwordForm.processing" label="Guardar nueva contraseña" />
                                            <Button type="button" class="btn secondary" :disabled="passwordForm.processing" label="Cancelar" @click="selectTeacherForPassword(null)" />
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </AppShell>
</template>
