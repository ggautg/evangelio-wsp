<script setup>
import { reactive, ref } from 'vue';
import { api } from '../api';
import { initials } from '../format';

defineProps({
    friends: { type: Array, default: () => [] },
});

const emit = defineEmits(['changed']);

const form = reactive({ name: '', phone: '' });
const error = ref('');
const saving = ref(false);
const busyId = ref(null);
const editingId = ref(null);
const editForm = reactive({ name: '', phone: '' });

async function submit() {
    saving.value = true;
    error.value = '';

    try {
        await api.createFriend({ ...form, active: true });
        form.name = '';
        form.phone = '';
        emit('changed');
    } catch (exception) {
        error.value = exception.message;
    } finally {
        saving.value = false;
    }
}

async function toggle(friend) {
    busyId.value = friend.id;
    error.value = '';

    try {
        await api.updateFriend(friend.id, {
            name: friend.name,
            phone: friend.phone,
            active: !friend.active,
            notes: friend.notes,
        });
        emit('changed');
    } catch (exception) {
        error.value = exception.message;
    } finally {
        busyId.value = null;
    }
}

function startEdit(friend) {
    editingId.value = friend.id;
    editForm.name = friend.name;
    editForm.phone = friend.phone;
    error.value = '';
}

function cancelEdit() {
    editingId.value = null;
    editForm.name = '';
    editForm.phone = '';
}

async function saveEdit(friend) {
    busyId.value = friend.id;
    error.value = '';

    try {
        await api.updateFriend(friend.id, {
            name: editForm.name,
            phone: editForm.phone,
            active: friend.active,
            notes: friend.notes,
        });
        cancelEdit();
        emit('changed');
    } catch (exception) {
        error.value = exception.message;
    } finally {
        busyId.value = null;
    }
}

async function remove(friend) {
    if (!window.confirm(`¿Eliminar a ${friend.name} de la lista?`)) {
        return;
    }

    busyId.value = friend.id;
    error.value = '';

    try {
        await api.deleteFriend(friend.id);
        emit('changed');
    } catch (exception) {
        error.value = exception.message;
    } finally {
        busyId.value = null;
    }
}
</script>

<template>
    <section class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow">Destinatarios</p>
                <h2 class="mt-1 font-serif text-2xl font-semibold">Mis amigos</h2>
                <p class="mt-1 text-sm text-ink-soft">Las personas que reciben el evangelio cada día.</p>
            </div>
            <span class="rounded-full bg-paper-deep px-3 py-1 text-xs font-semibold text-ink-soft">
                {{ friends.length }} en total
            </span>
        </div>

        <form class="mt-6 grid gap-3 sm:grid-cols-[1fr_1fr_auto]" @submit.prevent="submit">
            <input
                v-model="form.name"
                class="field"
                type="text"
                placeholder="Nombre"
                maxlength="120"
                required
            />
            <input
                v-model="form.phone"
                class="field"
                type="tel"
                placeholder="5491122334455"
                inputmode="tel"
                maxlength="30"
                required
            />
            <button type="submit" class="btn-primary" :disabled="saving">
                {{ saving ? 'Agregando…' : 'Agregar' }}
            </button>
        </form>
        <p class="mt-2 text-xs text-ink-soft">
            Número completo con código de país, sin espacios ni “+”. Ejemplo: 5491122334455.
        </p>

        <p v-if="error" class="mt-3 rounded-xl border border-brand/20 bg-brand/5 px-3 py-2 text-sm text-brand">
            {{ error }}
        </p>

        <ul v-if="friends.length" class="mt-6 divide-y divide-black/5">
            <li v-for="friend in friends" :key="friend.id" class="py-3.5">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-paper-deep font-serif text-sm font-semibold text-brand">
                        {{ initials(friend.name) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-ink">{{ friend.name }}</p>
                        <p class="text-sm text-ink-soft">+{{ friend.phone }}</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium" :class="friend.active ? 'text-brand' : 'text-ink-soft'">
                            {{ friend.active ? 'Activo' : 'Pausado' }}
                        </span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="friend.active"
                            :aria-label="`${friend.active ? 'Pausar' : 'Activar'} a ${friend.name}`"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="friend.active ? 'bg-brand' : 'bg-black/15'"
                            :disabled="busyId === friend.id"
                            @click="toggle(friend)"
                        >
                            <span
                                class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
                                :class="friend.active ? 'translate-x-5' : 'translate-x-1'"
                            ></span>
                        </button>

                        <button
                            type="button"
                            class="rounded-lg px-2 py-1 text-xs font-medium text-ink-soft transition hover:bg-brand/5 hover:text-brand"
                            :disabled="busyId === friend.id"
                            @click="startEdit(friend)"
                        >
                            Editar
                        </button>

                        <button
                            type="button"
                            class="rounded-lg px-2 py-1 text-xs font-medium text-ink-soft transition hover:bg-brand/5 hover:text-brand"
                            :disabled="busyId === friend.id"
                            @click="remove(friend)"
                        >
                            Eliminar
                        </button>
                    </div>
                </div>

                <form
                    v-if="editingId === friend.id"
                    class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-center"
                    @submit.prevent="saveEdit(friend)"
                >
                    <input
                        v-model="editForm.name"
                        class="field"
                        type="text"
                        placeholder="Nombre"
                        maxlength="120"
                        required
                    />
                    <input
                        v-model="editForm.phone"
                        class="field"
                        type="tel"
                        placeholder="5491122334455"
                        inputmode="tel"
                        maxlength="30"
                        required
                    />
                    <button type="submit" class="btn-primary" :disabled="busyId === friend.id">
                        {{ busyId === friend.id ? 'Guardando…' : 'Guardar' }}
                    </button>
                    <button type="button" class="btn-ghost" :disabled="busyId === friend.id" @click="cancelEdit">
                        Cancelar
                    </button>
                </form>
            </li>
        </ul>

        <div v-else class="mt-8 rounded-2xl border border-dashed border-black/10 bg-white/50 p-8 text-center">
            <p class="font-serif text-lg">Tu lista está vacía.</p>
            <p class="mt-1 text-sm text-ink-soft">Agregá el primer número para empezar a compartir.</p>
        </div>
    </section>
</template>
