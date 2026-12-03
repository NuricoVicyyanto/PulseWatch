<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { SharedData } from '@/types';
import { statusTone } from '@/lib/format';

interface PageData {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    is_public: boolean;
    show_incidents: boolean;
    show_uptime: boolean;
    monitors: string[];
    announcements?: Array<{
        id: string;
        title: string;
        body: string;
        type: string;
        is_published: boolean;
        starts_at: string | null;
        ends_at: string | null;
    }>;
}

const props = defineProps<{
    page: PageData | null;
    monitors: Array<{ id: string; name: string; status: string }>;
}>();

const shared = usePage<SharedData>();
const slug = computed(() => shared.props.currentWorkspace?.slug ?? '');

const form = useForm({
    name: props.page?.name ?? '',
    slug: props.page?.slug ?? '',
    description: props.page?.description ?? '',
    is_public: props.page?.is_public ?? true,
    show_incidents: props.page?.show_incidents ?? true,
    show_uptime: props.page?.show_uptime ?? true,
    monitors: props.page?.monitors ?? [] as string[],
});

const announcementForm = useForm({
    title: '',
    body: '',
    type: 'maintenance',
    is_published: true,
    starts_at: '',
    ends_at: '',
});

function publishAnnouncement(): void {
    if (!props.page) {
        return;
    }

    announcementForm.post(`/workspaces/${slug.value}/status-pages/${props.page.id}/announcements`, {
        preserveScroll: true,
        onSuccess: () => announcementForm.reset(),
    });
}

function removeAnnouncement(id: string): void {
    if (!props.page) {
        return;
    }

    router.delete(`/workspaces/${slug.value}/status-pages/${props.page.id}/announcements/${id}`, {
        preserveScroll: true,
    });
}

function autoSlug(): void {
    if (props.page || form.slug) {
        return;
    }

    form.slug = form.name
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);
}

watch(() => form.name, autoSlug);

function toggleMonitor(id: string): void {
    const index = form.monitors.indexOf(id);

    if (index === -1) {
        form.monitors.push(id);
    } else {
        form.monitors.splice(index, 1);
    }
}

function submit(): void {
    if (props.page) {
        form.put(`/workspaces/${slug.value}/status-pages/${props.page.id}`, { preserveScroll: true });
    } else {
        form.post(`/workspaces/${slug.value}/status-pages`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="page ? 'Edit status page' : 'New status page'" />

    <AppLayout>
        <div class="mb-5">
            <Link :href="`/workspaces/${slug}/status-pages`" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-slate-500 hover:text-slate-800">
                <AppIcon name="arrow-left" class="h-3.5 w-3.5" />
                Back to status pages
            </Link>
        </div>

        <PageHeader
            :title="page ? 'Edit status page' : 'New status page'"
            description="Choose which monitors to publish. Configuration, headers and error details stay private."
        />

        <form class="mt-6 grid max-w-4xl gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <section class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Page details</h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="pw-label" for="name">Page name</label>
                            <input id="name" v-model="form.name" type="text" required class="pw-input" :class="{ 'pw-input-error': form.errors.name }" placeholder="Acme Cloud Status" />
                            <p v-if="form.errors.name" class="pw-error">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="pw-label" for="slug">Public URL slug</label>
                            <div class="flex items-center gap-2">
                                <span class="shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 font-mono text-[11.5px] text-slate-500">/status/</span>
                                <input id="slug" v-model="form.slug" type="text" required class="pw-input font-mono text-[12.5px]" :class="{ 'pw-input-error': form.errors.slug }" placeholder="acme-status" />
                            </div>
                            <p v-if="form.errors.slug" class="pw-error">{{ form.errors.slug }}</p>
                        </div>

                        <div>
                            <label class="pw-label" for="description">Description</label>
                            <textarea id="description" v-model="form.description" rows="3" class="pw-input" placeholder="Live availability for Acme Cloud products and APIs." />
                            <p v-if="form.errors.description" class="pw-error">{{ form.errors.description }}</p>
                        </div>
                    </div>
                </section>

                <section class="pw-card p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-[14px] font-semibold text-slate-900">Published monitors</h2>
                            <p class="mt-0.5 text-[12px] text-slate-500">Only name, status and uptime are exposed publicly.</p>
                        </div>
                        <span class="text-[12px] text-slate-500">{{ form.monitors.length }} selected</span>
                    </div>

                    <div v-if="monitors.length" class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        <label v-for="monitor in monitors" :key="monitor.id" class="flex cursor-pointer items-center justify-between gap-3 px-3.5 py-3 hover:bg-slate-50">
                            <span class="flex items-center gap-3">
                                <input type="checkbox" :checked="form.monitors.includes(monitor.id)" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @change="toggleMonitor(monitor.id)" />
                                <span class="text-[13px] font-medium text-slate-800">{{ monitor.name }}</span>
                            </span>
                            <StatusBadge :status="statusTone(monitor.status)" />
                        </label>
                    </div>

                    <p v-else class="mt-4 rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-6 text-center text-[12.5px] text-slate-500">
                        Create a monitor first, then publish it here.
                    </p>
                    <p v-if="form.errors.monitors" class="pw-error">{{ form.errors.monitors }}</p>
                </section>

                <section v-if="page" class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Maintenance announcements</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Published announcements appear at the top of the public page while active.</p>

                    <ul v-if="page.announcements?.length" class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        <li v-for="announcement in page.announcements" :key="announcement.id" class="flex items-start justify-between gap-3 px-3.5 py-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[12.5px] font-medium text-slate-900">{{ announcement.title }}</p>
                                    <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium capitalize text-slate-600">{{ announcement.type }}</span>
                                    <span v-if="!announcement.is_published" class="text-[10.5px] text-amber-600">Draft</span>
                                </div>
                                <p class="mt-1 line-clamp-2 text-[11.5px] text-slate-500">{{ announcement.body }}</p>
                            </div>
                            <button type="button" class="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Delete announcement" @click="removeAnnouncement(announcement.id)">
                                <AppIcon name="trash" class="h-3.5 w-3.5" />
                            </button>
                        </li>
                    </ul>

                    <form class="mt-4 grid gap-3 sm:grid-cols-2" @submit.prevent="publishAnnouncement">
                        <div class="sm:col-span-2">
                            <label class="pw-label" for="announcement-title">Title</label>
                            <input id="announcement-title" v-model="announcementForm.title" type="text" required class="pw-input" :class="{ 'pw-input-error': announcementForm.errors.title }" placeholder="Scheduled database maintenance" />
                            <p v-if="announcementForm.errors.title" class="pw-error">{{ announcementForm.errors.title }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="pw-label" for="announcement-body">Message</label>
                            <textarea id="announcement-body" v-model="announcementForm.body" rows="2" required class="pw-input" :class="{ 'pw-input-error': announcementForm.errors.body }" placeholder="We will perform maintenance on Saturday 02:00–04:00 UTC." />
                            <p v-if="announcementForm.errors.body" class="pw-error">{{ announcementForm.errors.body }}</p>
                        </div>
                        <div>
                            <label class="pw-label" for="announcement-type">Type</label>
                            <select id="announcement-type" v-model="announcementForm.type" class="pw-select">
                                <option value="maintenance">Maintenance</option>
                                <option value="info">Information</option>
                                <option value="incident">Incident</option>
                            </select>
                        </div>
                        <div>
                            <label class="pw-label" for="announcement-start">Starts at (optional)</label>
                            <input id="announcement-start" v-model="announcementForm.starts_at" type="datetime-local" class="pw-input" />
                        </div>
                        <div>
                            <label class="pw-label" for="announcement-end">Ends at (optional)</label>
                            <input id="announcement-end" v-model="announcementForm.ends_at" type="datetime-local" class="pw-input" />
                            <p v-if="announcementForm.errors.ends_at" class="pw-error">{{ announcementForm.errors.ends_at }}</p>
                        </div>
                        <label class="flex items-center gap-2 self-end pb-2 text-[12px] text-slate-600">
                            <input v-model="announcementForm.is_published" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                            Publish immediately
                        </label>
                        <button type="submit" class="pw-btn-secondary sm:col-span-2" :disabled="announcementForm.processing">
                            {{ announcementForm.processing ? 'Publishing…' : 'Add announcement' }}
                        </button>
                    </form>
                </section>
            </div>

            <div class="space-y-6">
                <section class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Visibility</h2>

                    <label class="mt-4 flex items-start gap-3">
                        <input v-model="form.is_public" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                        <span>
                            <span class="block text-[12.5px] font-medium text-slate-900">Public page</span>
                            <span class="block text-[11.5px] text-slate-500">Anyone with the link can view it.</span>
                        </span>
                    </label>

                    <label class="mt-4 flex items-start gap-3">
                        <input v-model="form.show_uptime" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                        <span>
                            <span class="block text-[12.5px] font-medium text-slate-900">Show 90-day uptime</span>
                            <span class="block text-[11.5px] text-slate-500">Display per-monitor availability.</span>
                        </span>
                    </label>

                    <label class="mt-4 flex items-start gap-3">
                        <input v-model="form.show_incidents" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                        <span>
                            <span class="block text-[12.5px] font-medium text-slate-900">Show incident history</span>
                            <span class="block text-[11.5px] text-slate-500">Last 30 days of incidents.</span>
                        </span>
                    </label>
                </section>

                <section class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Privacy guarantee</h2>
                    <ul class="mt-3 space-y-2 text-[12px] leading-relaxed text-slate-600">
                        <li v-for="item in ['No monitor URLs', 'No request headers or tokens', 'No request bodies', 'No internal error details']" :key="item" class="flex items-start gap-2">
                            <AppIcon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" />
                            {{ item }}
                        </li>
                    </ul>
                </section>

                <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : page ? 'Save status page' : 'Create status page' }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
