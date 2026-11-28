<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import Button from 'primevue/button'
import ErrorList from './ErrorList.vue'
import type { Header, Teacher } from '../types'

const props = defineProps<{ initial?: Header; id?: number; teachers: Teacher[] }>()
const emit = defineEmits<{ close: [] }>()
const form = useForm<Header>({
    student: props.initial?.student ?? '',
    account: props.initial?.account ?? '',
    career: props.initial?.career ?? '',
    topic: props.initial?.topic ?? '',
    city: props.initial?.city ?? 'Tegucigalpa',
    defense_date: props.initial?.defense_date ?? '',
    professional_id: props.initial?.professional_id ?? null,
    technical_id: props.initial?.technical_id ?? null,
    jury_id: props.initial?.jury_id ?? null,
})
function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') }
    if (props.id) form.patch(`/expedientes/${props.id}`, options)
    else form.post('/expedientes', options)
}
</script>
<template>
    <section class="card editor">
        <h2>{{ id ? 'Editar encabezado' : 'Nuevo expediente' }}</h2>
        <p v-if="teachers.length < 2" class="alert warning">Se requieren dos personas distintas para asignar las asesorías.</p>
        <form class="form-grid" @submit.prevent="submit">
            <ErrorList class="wide" :errors="form.errors" />
            <label>Nombre completo del egresado<input v-model="form.student" required maxlength="160" autocomplete="off"></label>
            <label>Número de cuenta<input v-model="form.account" required maxlength="30" autocomplete="off"></label>
            <label>Carrera<input v-model="form.career" required maxlength="160"></label>
            <label>Ciudad<input v-model="form.city" required maxlength="100"></label>
            <label class="wide">Tema del trabajo de graduación<textarea v-model="form.topic" required maxlength="500" rows="2"></textarea></label>
            <label>Asesor profesional
                <select v-model="form.professional_id" aria-label="Asesor profesional" required><option :value="null" disabled>Seleccionar asesor profesional</option><option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option></select>
            </label>
            <label>Asesor técnico
                <select v-model="form.technical_id" aria-label="Asesor técnico" required><option :value="null" disabled>Seleccionar asesor técnico</option><option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option></select>
            </label>
            <label>Tercer evaluador
                <select v-model="form.jury_id" aria-label="Tercer evaluador"><option :value="null">Por asignar</option><option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option></select>
            </label>
            <label>Fecha de defensa<input v-model="form.defense_date" type="date"></label>
            <div class="actions wide">
                <Button type="submit" class="btn primary" :disabled="form.processing || teachers.length < 2" :label="id ? 'Guardar encabezado' : 'Crear expediente'" />
                <Button type="button" class="btn secondary" label="Cancelar" @click="$emit('close')" />
            </div>
        </form>
    </section>
</template>
