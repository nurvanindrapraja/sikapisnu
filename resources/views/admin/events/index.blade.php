@extends('layouts.admin')

@section('title', 'Manajemen Kegiatan ISNU & Presensi - SIKAP ISNU')
@section('header_title', 'Kegiatan & Presensi ISNU')

@section('content')
<div class="d-flex justify-content-between align-items-start align-items-md-center gap-2 mb-4">
    <div class="min-w-0">
        <h4 class="fw-bold text-dark m-0"><i class="bi bi-calendar-event-fill text-success me-2"></i> Manajemen Kegiatan & Presensi Kehadiran</h4>
        <p class="text-secondary small m-0 mt-1">Rencanakan kegiatan ISNU, kelola link presensi berdurasi, LPJ, dan dokumentasi foto</p>
    </div>
    @if(auth()->user()->canManageAnyProgramOrEvent())
    <button type="button"
            class="btn btn-sm btn-isnu-primary px-3 py-2 rounded-pill shadow-sm d-inline-flex align-items-center justify-content-center btn-mobile-icon"
            data-bs-toggle="modal"
            data-bs-target="#modalAddEvent"
            title="Rencanakan Kegiatan Baru"
            aria-label="Rencanakan Kegiatan Baru">
        <i class="bi bi-plus-lg"></i>
        <span class="d-none d-md-inline ms-1">Rencanakan Kegiatan Baru</span>
    </button>
    @endif
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<!-- Banner Cepat Link Konfirmasi Kehadiran Setelah Membuat Kegiatan -->
<div x-data="{
        created: null,
        copiedRsvp: false,
        copiedPresence: false,
        copyText(text, target) {
            navigator.clipboard.writeText(text);
            this[target] = true;
            setTimeout(() => this[target] = false, 2500);
        }
    }"
    @event-created.window="created = $event.detail; copiedRsvp = false; copiedPresence = false"
    x-show="created"
    x-cloak
    class="alert alert-primary border-primary-subtle bg-primary-subtle rounded-4 shadow-sm mb-4 p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
            <h6 class="fw-bold text-primary-emphasis mb-1">
                <i class="bi bi-check-circle-fill text-success me-1"></i>
                Kegiatan "<span x-text="created?.title"></span>" Berhasil Dibuat!
            </h6>
            <p class="small text-secondary mb-0">Bagikan link konfirmasi kehadiran (RSVP) di bawah ini untuk memantau estimasi jumlah peserta yang akan hadir.</p>
        </div>
        <button type="button" class="btn-close" @click="created = null" aria-label="Tutup"></button>
    </div>

    <div class="row g-2 mt-2">
        <template x-if="created?.rsvpEnabled && created?.rsvpUrl">
            <div class="col-md-7">
                <div class="bg-white rounded-3 p-2.5 border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <small class="text-muted d-block fw-semibold">Link Konfirmasi Kehadiran (RSVP):</small>
                        <code class="small text-primary text-break" x-text="created.rsvpUrl"></code>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <button type="button" @click="copyText(created.rsvpUrl, 'copiedRsvp')" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                            <i class="bi" :class="copiedRsvp ? 'bi-check2-all' : 'bi-clipboard-fill'"></i>
                            <span x-text="copiedRsvp ? 'Disalin!' : 'Salin Link'"></span>
                        </button>
                        <a :href="created.rsvpUrl" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" title="Buka halaman konfirmasi">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </template>
        <div :class="(created?.rsvpEnabled && created?.rsvpUrl) ? 'col-md-5' : 'col-12'">
            <div class="bg-white rounded-3 p-2.5 border d-flex flex-wrap align-items-center justify-content-between gap-2 h-100">
                <div class="small text-muted">
                    Kelola presensi &amp; pantau estimasi peserta di halaman detail kegiatan.
                </div>
                <a :href="created?.showUrl" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                    <i class="bi bi-eye-fill me-1"></i> Lihat Detail Kegiatan
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Card Filter & Table -->
<div class="card border-0 shadow-sm rounded-4 mb-4" x-data="{
    search: '{{ request('search') }}',
    owner_key: '{{ request('owner_key') ?: (request('section_id') ? 'section:' . request('section_id') : (request('workgroup_id') ? 'workgroup:' . request('workgroup_id') : '')) }}',
    method: '{{ request('method') }}',
    status: '{{ request('status') }}',
    loading: false,
    fetchEvents() {
        this.loading = true;
        const params = new URLSearchParams();
        if (this.search) params.append('search', this.search);
        if (this.owner_key) params.append('owner_key', this.owner_key);
        if (this.method) params.append('method', this.method);
        if (this.status) params.append('status', this.status);

        fetch(`{{ route('admin.events.index') }}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.text())
        .then(html => {
            document.getElementById('eventListContainer').innerHTML = html;
            this.loading = false;
        })
        .catch(err => {
            console.error(err);
            this.loading = false;
        });
    }
}" @refresh-events.window="fetchEvents()">
    <div class="card-header bg-white border-0 p-3 p-md-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-3">
                <div class="input-group input-group-sm search-box">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" x-model="search" @input.debounce.400ms="fetchEvents()" class="form-control bg-light border-start-0" placeholder="Cari kegiatan / lokasi...">
                </div>
            </div>
            <div class="col-md-3">
                <select x-model="owner_key" @change="fetchEvents()" class="form-select form-select-sm bg-light">
                    <option value="">-- Semua Seksi / Pokja Pengampu --</option>
                    @if($sections->isNotEmpty())
                        <optgroup label="Seksi / Bidang">
                            @foreach($sections as $sec)
                                <option value="section:{{ $sec->id }}">[{{ $sec->level }}] {{ $sec->name }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if($workgroups->isNotEmpty())
                        <optgroup label="Kelompok Kerja (Pokja)">
                            @foreach($workgroups as $wg)
                                <option value="workgroup:{{ $wg->id }}">[Pokja {{ $wg->level }}] {{ $wg->name }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
            <div class="col-md-2">
                <select x-model="method" @change="fetchEvents()" class="form-select form-select-sm bg-light">
                    <option value="">-- Semua Metode --</option>
                    <option value="luring">Luring (Offline)</option>
                    <option value="daring">Daring (Online)</option>
                </select>
            </div>
            <div class="col-md-2">
                <select x-model="status" @change="fetchEvents()" class="form-select form-select-sm bg-light">
                    <option value="">-- Semua Status --</option>
                    <option value="planned">Direncana (Mendatang)</option>
                    <option value="completed">Terlaksana (Selesai)</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-2 text-end">
                <button type="button" @click="search=''; owner_key=''; method=''; status=''; fetchEvents()" class="btn btn-sm btn-outline-secondary w-100 rounded-pill">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </button>
            </div>
        </div>

        <div x-show="loading" class="progress mt-3" style="height: 3px;" x-cloak>
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%"></div>
        </div>
    </div>

    <div class="card-body p-0" id="eventListContainer">
        @include('admin.events.partials.event_list')
    </div>
</div>

<!-- Modal Tambah Kegiatan Baru -->
@php
    $eventFormOwners = $formSections->map(fn($s) => [
        'key' => 'section:' . $s->id,
        'name' => $s->name,
        'programs' => $s->programs->map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'code' => $p->code,
        ])->values(),
    ])->concat($formWorkgroups->map(fn($w) => [
        'key' => 'workgroup:' . $w->id,
        'name' => $w->name,
        'programs' => $w->programs->map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'code' => $p->code,
        ])->values(),
    ]))->values();
    $defaultEventOwnerKey = ($formSections->count() + $formWorkgroups->count()) === 1
        ? ($eventFormOwners->first()['key'] ?? '')
        : '';
@endphp
<div class="modal fade" id="modalAddEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form action="{{ route('admin.events.store') }}" method="POST" x-data="{
                method: 'luring',
                eventDate: '{{ date('Y-m-d') }}',
                startTime: '08:00',
                endTime: '12:00',
                rsvpEnabled: true,
                selectedOwnerKey: '{{ $defaultEventOwnerKey }}',
                selectedProgramId: '',
                ownersData: {{ Js::from($eventFormOwners) }},
                get filteredPrograms() {
                    if (!this.selectedOwnerKey) {
                        return this.ownersData.flatMap(o => o.programs);
                    }
                    const found = this.ownersData.find(o => o.key === this.selectedOwnerKey);
                    return found ? found.programs : [];
                },
                loading: false,
                updatePresenceTimes() {
                    if (this.eventDate) {
                        this.$refs.presenceStart.value = `${this.eventDate}T${this.startTime}`;
                        this.$refs.presenceEnd.value = `${this.eventDate}T${this.endTime}`;
                    }
                },
                async submitForm() {
                    this.loading = true;
                    const formData = new FormData(this.$el);
                    try {
                        const res = await fetch(this.$el.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: formData
                        });
                        const data = await res.json();
                        this.loading = false;
                        if (res.ok && data.success) {
                            const modalEl = document.getElementById('modalAddEvent');
                            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                            modal.hide();
                            this.$el.reset();
                            this.rsvpEnabled = true;
                            this.selectedOwnerKey = '{{ $defaultEventOwnerKey }}';
                            this.selectedProgramId = '';
                            window.dispatchEvent(new CustomEvent('show-toast', { detail: { title: 'Berhasil!', message: data.message, type: 'success' } }));
                            window.dispatchEvent(new CustomEvent('event-created', {
                                detail: {
                                    title: data.event_title,
                                    rsvpEnabled: data.rsvp_enabled,
                                    rsvpUrl: data.rsvp_url,
                                    presenceUrl: data.presence_url,
                                    showUrl: data.event_show_url
                                }
                            }));
                            window.dispatchEvent(new CustomEvent('refresh-events'));
                        } else {
                            window.dispatchEvent(new CustomEvent('show-toast', { detail: { title: 'Gagal!', message: data.message || 'Terjadi kesalahan.', type: 'error' } }));
                        }
                    } catch (err) {
                        this.loading = false;
                        console.error(err);
                        window.dispatchEvent(new CustomEvent('show-toast', { detail: { title: 'Gagal!', message: 'Terjadi kesalahan server.', type: 'error' } }));
                    }
                }
            }" x-init="updatePresenceTimes()" @submit.prevent="submitForm()">
                @csrf
                <div class="modal-header bg-isnu text-white border-0 p-3">
                    <h6 class="modal-title fw-bold"><i class="bi bi-calendar-plus-fill me-1"></i> Rencanakan Kegiatan ISNU Baru</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" :disabled="loading"></button>
                </div>
                <div x-show="loading" class="progress rounded-0" style="height: 3px;" x-cloak>
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%"></div>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Nama Kegiatan / Acara <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="Contoh: Majelis Ta'lim & Halqah Kebangsaan ISNU Kota Surabaya" required :disabled="loading">
                        </div>

                        <!-- Pilihan Seksi / Bidang / Pokja Pengampu -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Seksi / Bidang / Pokja Pengampu <span class="text-secondary small">(Opsional)</span></label>
                            <select name="owner_key" class="form-select" x-model="selectedOwnerKey" @change="selectedProgramId = ''" :disabled="loading">
                                @if($defaultEventOwnerKey === '')
                                    <option value="">-- Tanpa Seksi / Pokja Pengampu Khusus --</option>
                                @endif
                                @if($formSections->isNotEmpty())
                                    <optgroup label="Seksi / Bidang">
                                        @foreach($formSections as $sec)
                                            <option value="section:{{ $sec->id }}">
                                                [{{ $sec->level }}] {{ $sec->name }} @if($sec->pac) ({{ $sec->pac->display_name }}) @endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($formWorkgroups->isNotEmpty())
                                    <optgroup label="Kelompok Kerja (Pokja)">
                                        @foreach($formWorkgroups as $wg)
                                            <option value="workgroup:{{ $wg->id }}">
                                                [Pokja {{ $wg->level }}] {{ $wg->name }} @if($wg->pac) ({{ $wg->pac->display_name }}) @endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>

                        <!-- Pilihan Program Kerja dari Seksi / Pokja -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Program Kerja Terkait <span class="text-secondary small">(Opsional)</span></label>
                            <select name="program_id" class="form-select" x-model="selectedProgramId" :disabled="loading">
                                <option value="">-- Tanpa Program Khusus --</option>
                                <template x-for="prog in filteredPrograms" :key="prog.id">
                                    <option :value="prog.id" x-text="`[${prog.code || 'PRG'}] ${prog.name}`"></option>
                                </template>
                            </select>
                            <div class="form-text small text-muted" x-show="!selectedOwnerKey">Pilih seksi / pokja terlebih dahulu untuk memfilter program kerja.</div>
                        </div>

                        <!-- Inputan RAB Kegiatan (Tidak Wajib) -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Rencana Anggaran Biaya (RAB) <span class="text-secondary small fw-normal">(Tidak Wajib)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                                <input type="number" step="0.01" min="0" name="budget" class="form-control" placeholder="Contoh: 15000000 (tanpa titik)" :disabled="loading">
                            </div>
                            <div class="form-text small text-muted">Masukkan estimasi rencana anggaran biaya (RAB) untuk kegiatan ini jika ada.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi Singkat Kegiatan</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Tuliskan tujuan / tema / ringkasan agenda kegiatan..." :disabled="loading"></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Metode Pelaksanaan <span class="text-danger">*</span></label>
                            <select name="method" class="form-select" x-model="method" required :disabled="loading">
                                <option value="luring">Luring (Tatap Muka / Offline)</option>
                                <option value="daring">Daring (Virtual / Online)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Lokasi Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="form-control" placeholder="Contoh: Gedung PCNU Surabaya / Zoom Meeting" required :disabled="loading">
                        </div>

                        <div class="col-12" x-show="method === 'daring'" x-cloak>
                            <label class="form-label fw-semibold">Link Meeting Daring (Zoom / Google Meet) <span class="text-danger">*</span></label>
                            <input type="url" name="meeting_link" class="form-control" placeholder="https://us02web.zoom.us/j/... atau https://meet.google.com/..." :required="method === 'daring'" :disabled="loading">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="date" name="event_date" class="form-control" x-model="eventDate" @change="updatePresenceTimes()" required :disabled="loading">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" class="form-control" x-model="startTime" @change="updatePresenceTimes()" required :disabled="loading">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" class="form-control" x-model="endTime" @change="updatePresenceTimes()" required :disabled="loading">
                        </div>

                        <div class="col-12"><hr class="my-2 text-secondary"></div>
                        <div class="col-12">
                            <h6 class="fw-bold text-success m-0"><i class="bi bi-clock-history me-1"></i> Pengaturan Masa Aktif Link Presensi Kehadiran</h6>
                            <p class="text-muted small mb-0">Tentukan rentang waktu link presensi dapat dibuka oleh anggota/pengurus. Di luar masa ini, form presensi otomatis tidak dapat diakses.</p>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Waktu Mulai Presensi Aktif <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="presence_start_at" x-ref="presenceStart" class="form-control" required :disabled="loading">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Waktu Berakhir Presensi <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="presence_end_at" x-ref="presenceEnd" class="form-control" required :disabled="loading">
                        </div>

                        <div class="col-12"><hr class="my-2 text-secondary"></div>
                        <div class="col-12">
                            <h6 class="fw-bold text-primary m-0"><i class="bi bi-calendar2-check-fill me-1"></i> Link Konfirmasi Kehadiran (Estimasi Jumlah Peserta)</h6>
                            <p class="text-muted small mb-0">Sistem otomatis membuatkan link unik konfirmasi kehadiran (RSVP) agar panitia mengetahui estimasi jumlah peserta yang akan hadir sebelum acara dimulai.</p>
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <input type="hidden" name="rsvp_enabled" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="addEventRsvpEnabled" name="rsvp_enabled" value="1" x-model="rsvpEnabled" :disabled="loading">
                                <label class="form-check-label fw-semibold" for="addEventRsvpEnabled">
                                    Aktifkan Link Konfirmasi Kehadiran (RSVP)
                                </label>
                                <div class="form-text small text-muted">Link langsung tersedia dan siap dibagikan setelah kegiatan disimpan.</div>
                            </div>
                        </div>

                        <div class="col-md-6" x-show="rsvpEnabled">
                            <label class="form-label fw-semibold">Batas Akhir Konfirmasi <span class="text-secondary small fw-normal">(Opsional)</span></label>
                            <input type="datetime-local" name="rsvp_deadline_at" class="form-control" :disabled="loading">
                            <div class="form-text small text-muted">Kosongkan jika konfirmasi dibuka hingga kegiatan selesai/dibatalkan.</div>
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <input type="hidden" name="certificate_enabled" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="addEventCertificateEnabled" name="certificate_enabled" value="1" checked :disabled="loading">
                                <label class="form-check-label fw-semibold" for="addEventCertificateEnabled">
                                    Sediakan Sertifikat Peserta (PDF)
                                </label>
                                <div class="form-text small text-muted">Peserta yang mengisi presensi otomatis mendapatkan nomor &amp; file PDF sertifikat.</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Kegiatan <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required :disabled="loading">
                                <option value="planned">Direncana (Mendatang)</option>
                                <option value="completed">Terlaksana (Selesai)</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal" :disabled="loading">Batal</button>
                    <button type="submit" class="btn btn-sm btn-isnu-primary fw-bold rounded-pill px-4" :disabled="loading">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" x-show="loading" x-cloak></span>
                        <i class="bi bi-check-lg me-1" x-show="!loading"></i>
                        <span x-text="loading ? 'Menyimpan...' : 'Simpan Kegiatan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
