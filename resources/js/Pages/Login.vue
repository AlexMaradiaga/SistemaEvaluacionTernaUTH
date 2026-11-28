<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { ArrowRight, GraduationCap } from 'lucide-vue-next'
import Button from 'primevue/button'
import ErrorList from '../Components/ErrorList.vue'
const form = useForm({ email: '', password: '' })
</script>

<template>
    <Head title="Ingreso" />
    <main class="login">
        <section class="login-hero">
            <div class="brand"><span class="brand-mark"><GraduationCap :size="28" /></span><strong>Evaluación UTH</strong></div>
            <div class="login-intro"><h1>Evaluación de trabajos de graduación</h1><p>Asesorías, rúbricas y documentos de defensa en el mismo expediente.</p></div>
            <small>Universidad Tecnológica de Honduras</small>
        </section>
        <section class="login-body">
            <form class="login-form" @submit.prevent="form.post('/ingresar', { onFinish: () => form.reset('password') })">
                <h2>Iniciar sesión</h2>
                <p class="subtle">Ingresa con la cuenta asignada por administración.</p>
                <ErrorList :errors="form.errors" />
                <label>Correo electrónico<input v-model="form.email" type="email" autocomplete="username" required placeholder="nombre@uth.hn"></label>
                <label>Contraseña<input v-model="form.password" type="password" autocomplete="current-password" required></label>
                <Button class="btn primary" type="submit" :disabled="form.processing">Ingresar <ArrowRight :size="18" /></Button>
            </form>
        </section>
    </main>
</template>
