<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Bell, FileText, Globe, Image, Mail, Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

const { t, locale } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'notices' | 'gallery' | 'downloads' | 'pages' | 'contact'>('notices');

const notices = ref<Array<{ id: number; title: string; title_bn?: string | null; category: string; audience: string; is_published: boolean; attachment_url?: string | null }>>([]);
const albums = ref<Array<{ id: number; title: string; title_bn?: string | null; event_date?: string | null; is_published: boolean; images: Array<{ id: number; image_url: string; caption?: string | null }> }>>([]);
const downloads = ref<Array<{ id: number; title: string; title_bn?: string | null; category: string; is_published: boolean; file_url: string }>>([]);
const pages = ref<Array<{ id: number; slug: string; title: string; title_bn?: string | null; body: string; body_bn?: string | null; is_published: boolean }>>([]);
const contactMessages = ref<Array<{ id: number; name: string; phone: string; email?: string | null; subject: string; message: string; status: string }>>([]);

const noticeModal = ref(false);
const noticeForm = reactive({ title: '', title_bn: '', body: '', body_bn: '', category: 'general', audience: 'all', is_featured: false, is_published: true });
const noticeFile = ref<File | null>(null);

const albumModal = ref(false);
const albumForm = reactive({ title: '', title_bn: '', description: '', event_date: '' });
const uploadAlbumId = ref<number | null>(null);
const uploadFiles = ref<File[]>([]);

const downloadModal = ref(false);
const downloadForm = reactive({ title: '', title_bn: '', category: 'form', description: '' });
const downloadFile = ref<File | null>(null);

const pageModal = ref(false);
const pageForm = reactive({ slug: 'about', title: '', title_bn: '', body: '', body_bn: '', is_published: true });

async function loadAll(): Promise<void> {
    try {
        const calls: Array<Promise<void>> = [];
        if (auth.can('notices.manage')) {
            calls.push(
                http.get<ApiSuccessResponse<{ data: typeof notices.value }>>('/cms/notices').then((r) => {
                    notices.value = r.data.data.data ?? [];
                }),
            );
            calls.push(
                http.get<ApiSuccessResponse<{ data: typeof contactMessages.value }>>('/cms/contact-messages').then((r) => {
                    contactMessages.value = r.data.data.data ?? [];
                }),
            );
        }
        if (auth.can('gallery.manage')) {
            calls.push(
                http.get<ApiSuccessResponse<typeof albums.value>>('/cms/gallery').then((r) => {
                    albums.value = r.data.data;
                }),
            );
        }
        if (auth.can('downloads.manage')) {
            calls.push(
                http.get<ApiSuccessResponse<typeof downloads.value>>('/cms/downloads').then((r) => {
                    downloads.value = r.data.data;
                }),
            );
        }
        if (auth.can('pages.manage')) {
            calls.push(
                http.get<ApiSuccessResponse<typeof pages.value>>('/cms/pages').then((r) => {
                    pages.value = r.data.data;
                }),
            );
        }
        await Promise.all(calls);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveNotice(): Promise<void> {
    try {
        const fd = new FormData();
        fd.append('title', noticeForm.title);
        if (noticeForm.title_bn) fd.append('title_bn', noticeForm.title_bn);
        fd.append('body', noticeForm.body);
        if (noticeForm.body_bn) fd.append('body_bn', noticeForm.body_bn);
        fd.append('category', noticeForm.category);
        fd.append('audience', noticeForm.audience);
        fd.append('is_featured', noticeForm.is_featured ? '1' : '0');
        fd.append('is_published', noticeForm.is_published ? '1' : '0');
        if (noticeFile.value) fd.append('attachment', noticeFile.value);

        await http.post('/cms/notices', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        toast.success(t('common.savedSuccess'));
        noticeModal.value = false;
        noticeForm.title = '';
        noticeForm.body = '';
        noticeFile.value = null;
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function toggleNoticePublish(id: number, current: boolean): Promise<void> {
    try {
        await http.put(`/cms/notices/${id}`, { is_published: !current });
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveAlbum(): Promise<void> {
    try {
        await http.post('/cms/gallery', albumForm);
        toast.success(t('common.savedSuccess'));
        albumModal.value = false;
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function uploadImagesToAlbum(): Promise<void> {
    if (!uploadAlbumId.value || uploadFiles.value.length === 0) return;
    try {
        const fd = new FormData();
        uploadFiles.value.forEach((f) => fd.append('images[]', f));
        await http.post(`/cms/gallery/${uploadAlbumId.value}/images`, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        toast.success(t('common.savedSuccess'));
        uploadAlbumId.value = null;
        uploadFiles.value = [];
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveDownload(): Promise<void> {
    if (!downloadFile.value) return;
    try {
        const fd = new FormData();
        fd.append('title', downloadForm.title);
        if (downloadForm.title_bn) fd.append('title_bn', downloadForm.title_bn);
        fd.append('category', downloadForm.category);
        if (downloadForm.description) fd.append('description', downloadForm.description);
        fd.append('file', downloadFile.value);
        await http.post('/cms/downloads', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        toast.success(t('common.savedSuccess'));
        downloadModal.value = false;
        downloadFile.value = null;
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function editPage(p: { slug: string; title: string; title_bn?: string | null; body: string; body_bn?: string | null; is_published: boolean }): void {
    pageForm.slug = p.slug;
    pageForm.title = p.title;
    pageForm.title_bn = p.title_bn || '';
    pageForm.body = p.body;
    pageForm.body_bn = p.body_bn || '';
    pageForm.is_published = p.is_published;
    pageModal.value = true;
}

async function savePage(): Promise<void> {
    try {
        await http.post('/cms/pages', pageForm);
        toast.success(t('common.savedSuccess'));
        pageModal.value = false;
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function markMessageStatus(id: number, status: string): Promise<void> {
    try {
        await http.patch(`/cms/contact-messages/${id}`, { status });
        await loadAll();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function handleSingleFile(target: 'notice' | 'download', e: Event): void {
    const files = (e.target as HTMLInputElement).files;
    if (!files?.length) return;
    if (target === 'notice') noticeFile.value = files[0];
    else downloadFile.value = files[0];
}

function handleMultiFiles(e: Event): void {
    const files = (e.target as HTMLInputElement).files;
    uploadFiles.value = files ? Array.from(files) : [];
}

onMounted(loadAll);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.cms') }}</h1>
                <div class="flex flex-wrap gap-2">
                    <AppButton v-if="auth.can('notices.manage')" size="sm" @click="noticeModal = true">
                        <Plus class="h-4 w-4" /> Notice
                    </AppButton>
                    <AppButton v-if="auth.can('gallery.manage')" size="sm" variant="outline" @click="albumModal = true">
                        <Plus class="h-4 w-4" /> Album
                    </AppButton>
                    <AppButton v-if="auth.can('downloads.manage')" size="sm" variant="outline" @click="downloadModal = true">
                        <Plus class="h-4 w-4" /> Download
                    </AppButton>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-sm font-medium">
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5" :class="tab === 'notices' ? 'bg-primary-600 text-white' : 'bg-white text-slate-700 border border-slate-200'" @click="tab = 'notices'">
                    <Bell class="h-4 w-4" /> Notices
                </button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5" :class="tab === 'gallery' ? 'bg-primary-600 text-white' : 'bg-white text-slate-700 border border-slate-200'" @click="tab = 'gallery'">
                    <Image class="h-4 w-4" /> Gallery
                </button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5" :class="tab === 'downloads' ? 'bg-primary-600 text-white' : 'bg-white text-slate-700 border border-slate-200'" @click="tab = 'downloads'">
                    <FileText class="h-4 w-4" /> Downloads
                </button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5" :class="tab === 'pages' ? 'bg-primary-600 text-white' : 'bg-white text-slate-700 border border-slate-200'" @click="tab = 'pages'">
                    <Globe class="h-4 w-4" /> Static Pages
                </button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5" :class="tab === 'contact' ? 'bg-primary-600 text-white' : 'bg-white text-slate-700 border border-slate-200'" @click="tab = 'contact'">
                    <Mail class="h-4 w-4" /> Contact Inbox
                </button>
            </div>

            <div v-if="tab === 'notices'" class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <div v-for="n in notices" :key="n.id" class="flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
                    <div>
                        <p class="font-semibold text-slate-900">{{ locale === 'bn' && n.title_bn ? n.title_bn : n.title }}</p>
                        <p class="text-xs text-slate-500">{{ n.category }} &bull; Audience: {{ n.audience }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppBadge :tone="n.is_published ? 'success' : 'warning'">{{ n.is_published ? 'Published' : 'Draft' }}</AppBadge>
                        <AppButton size="sm" variant="outline" @click="toggleNoticePublish(n.id, n.is_published)">
                            {{ n.is_published ? 'Unpublish' : 'Publish' }}
                        </AppButton>
                    </div>
                </div>
            </div>

            <div v-else-if="tab === 'gallery'" class="grid gap-4 md:grid-cols-2">
                <div v-for="album in albums" :key="album.id" class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-slate-900">{{ album.title }}</h3>
                        <AppButton size="sm" variant="outline" @click="uploadAlbumId = album.id">+ Photos</AppButton>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ album.images.length }} photos</p>
                </div>
            </div>

            <div v-else-if="tab === 'downloads'" class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <div v-for="item in downloads" :key="item.id" class="flex items-center justify-between p-4 text-sm">
                    <div>
                        <p class="font-semibold text-slate-900">{{ item.title }}</p>
                        <p class="text-xs text-slate-500">{{ item.category }}</p>
                    </div>
                    <a :href="item.file_url" target="_blank" rel="noopener" class="text-xs font-semibold text-primary-700 hover:underline">Open File</a>
                </div>
            </div>

            <div v-else-if="tab === 'pages'" class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <div v-for="p in pages" :key="p.id" class="flex items-center justify-between p-4 text-sm">
                    <div>
                        <p class="font-semibold text-slate-900">{{ locale === 'bn' && p.title_bn ? p.title_bn : p.title }}</p>
                        <p class="font-mono text-xs text-slate-500">/public/pages/{{ p.slug }}</p>
                    </div>
                    <AppButton size="sm" variant="outline" @click="editPage(p)">{{ t('common.edit') }}</AppButton>
                </div>
            </div>

            <div v-else class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <div v-for="msg in contactMessages" :key="msg.id" class="space-y-2 p-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-slate-900">{{ msg.subject }} — {{ msg.name }} ({{ msg.phone }})</p>
                        <div class="flex items-center gap-2">
                            <AppBadge :tone="msg.status === 'new' ? 'warning' : 'success'">{{ msg.status }}</AppBadge>
                            <AppButton v-if="msg.status === 'new'" size="sm" variant="outline" @click="markMessageStatus(msg.id, 'reviewed')">Mark Reviewed</AppButton>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600">{{ msg.message }}</p>
                </div>
            </div>
        </div>

        <AppModal :open="noticeModal" title="Publish Notice" size="lg" @close="noticeModal = false">
            <form class="space-y-3" @submit.prevent="saveNotice">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput v-model="noticeForm.title" :label="t('common.nameEn')" required />
                    <AppInput v-model="noticeForm.title_bn" :label="t('common.nameBn')" />
                    <AppSelect v-model="noticeForm.category" label="Category" :options="[{ value: 'general', label: 'General' }, { value: 'admission', label: 'Admission' }, { value: 'exam', label: 'Exam' }, { value: 'holiday', label: 'Holiday' }]" />
                    <AppSelect v-model="noticeForm.audience" label="Audience" :options="[{ value: 'all', label: 'All' }, { value: 'public', label: 'Public' }, { value: 'teachers', label: 'Teachers' }, { value: 'students', label: 'Students' }, { value: 'guardians', label: 'Guardians' }]" />
                </div>
                <textarea v-model="noticeForm.body" rows="3" required placeholder="English body" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" />
                <textarea v-model="noticeForm.body_bn" rows="3" placeholder="বাংলা বিবরণ" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" />
                <input type="file" accept=".pdf,image/*" class="text-xs" @change="handleSingleFile('notice', $event)" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="noticeModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="albumModal" title="Create Gallery Album" @close="albumModal = false">
            <form class="space-y-3" @submit.prevent="saveAlbum">
                <AppInput v-model="albumForm.title" :label="t('common.nameEn')" required />
                <AppInput v-model="albumForm.title_bn" :label="t('common.nameBn')" />
                <AppInput v-model="albumForm.event_date" type="date" label="Event Date" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="albumModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="uploadAlbumId !== null" title="Upload Photos" @close="uploadAlbumId = null">
            <div class="space-y-4">
                <input type="file" multiple accept="image/*" class="text-sm" @change="handleMultiFiles" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="uploadAlbumId = null">{{ t('common.cancel') }}</AppButton><AppButton @click="uploadImagesToAlbum">Upload</AppButton></div>
            </div>
        </AppModal>

        <AppModal :open="downloadModal" title="Add Downloadable Document" @close="downloadModal = false">
            <form class="space-y-3" @submit.prevent="saveDownload">
                <AppInput v-model="downloadForm.title" :label="t('common.nameEn')" required />
                <AppInput v-model="downloadForm.title_bn" :label="t('common.nameBn')" />
                <input type="file" required accept=".pdf,.doc,.docx,image/*" class="text-xs" @change="handleSingleFile('download', $event)" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="downloadModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="pageModal" title="Edit Static Page" size="lg" @close="pageModal = false">
            <form class="space-y-3" @submit.prevent="savePage">
                <AppInput v-model="pageForm.title" :label="t('common.nameEn')" required />
                <AppInput v-model="pageForm.title_bn" :label="t('common.nameBn')" />
                <textarea v-model="pageForm.body" rows="4" required class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" />
                <textarea v-model="pageForm.body_bn" rows="4" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="pageModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
