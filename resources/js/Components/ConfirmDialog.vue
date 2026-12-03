<script setup lang="ts">
import Modal from '@/Components/Modal.vue';

withDefaults(
    defineProps<{
        open: boolean;
        title?: string;
        message: string;
        confirmLabel?: string;
        processing?: boolean;
        danger?: boolean;
    }>(),
    { title: 'Please confirm', confirmLabel: 'Confirm', processing: false, danger: true },
);

defineEmits<{ 'update:open': [value: boolean]; confirm: [] }>();
</script>

<template>
    <Modal :open="open" :title="title" width="sm" @update:open="$emit('update:open', $event)">
        <p class="text-[13px] leading-relaxed text-slate-600">{{ message }}</p>

        <template #footer>
            <button type="button" class="pw-btn-secondary" @click="$emit('update:open', false)">Cancel</button>
            <button
                type="button"
                :class="danger ? 'pw-btn-danger' : 'pw-btn-primary'"
                :disabled="processing"
                @click="$emit('confirm')"
            >
                {{ processing ? 'Working…' : confirmLabel }}
            </button>
        </template>
    </Modal>
</template>
