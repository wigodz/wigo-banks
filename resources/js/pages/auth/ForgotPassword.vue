<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { Heading, InputError, TextLink } from '@/components/molecules';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

const form = useForm({
    email: '',
});

function submit() {
    form.post(email().url);
}
</script>

<template>
    <Head title="Recuperar senha" />

    <Heading
        title="Recuperar senha"
        description="Informe o e-mail da sua conta e enviaremos um código para redefinir sua senha."
    />

    <form class="flex flex-col gap-6" @submit.prevent="submit">
        <div class="grid gap-2">
            <Label for="email">E-mail</Label>
            <Input
                id="email"
                v-model="form.email"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />
            <InputError :message="form.errors.email" />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            Enviar código
        </Button>

        <div class="text-center text-sm text-muted-foreground">
            <TextLink :href="login()">Voltar para o login</TextLink>
        </div>
    </form>
</template>
