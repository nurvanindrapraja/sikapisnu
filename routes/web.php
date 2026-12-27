<?php

use App\Http\Controllers\Admin\AuditLogController as AdminAuditLog;
use App\Http\Controllers\Admin\CardOrderController as AdminCardOrder;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\EventController as AdminEvent;
use App\Http\Controllers\Admin\FinancialTransactionController as AdminFinance;
use App\Http\Controllers\Admin\ImportantDocumentController as AdminImportantDocument;
use App\Http\Controllers\Admin\LetterController as AdminLetter;
use App\Http\Controllers\Admin\LocationController as AdminLocation;
use App\Http\Controllers\Admin\MemberController as AdminMember;
use App\Http\Controllers\Admin\MwcController as AdminMwc;
use App\Http\Controllers\Admin\OfficerController as AdminOfficer;
use App\Http\Controllers\Admin\ProductController as AdminProduct;
use App\Http\Controllers\Admin\ProductOrderController as AdminProductOrder;
use App\Http\Controllers\Admin\ProfileController as AdminProfile;
use App\Http\Controllers\Admin\ProgramController as AdminProgram;
use App\Http\Controllers\Admin\ReportController as AdminReport;
use App\Http\Controllers\Admin\SectionController as AdminSection;
use App\Http\Controllers\Admin\UserController as AdminUser;
use App\Http\Controllers\Admin\VerificationController as AdminVerification;
use App\Http\Controllers\Admin\WorkgroupController as AdminWorkgroup;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventPresenceController;
use App\Http\Controllers\EventProposalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LetterVerificationController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\Member\CardOrderController as MemberCardOrder;
use App\Http\Controllers\Member\DashboardController as MemberDashboard;
use App\Http\Controllers\Member\ProductOrderController as MemberProductOrder;
use App\Http\Controllers\Member\ProfileController as MemberProfile;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// Location API Route (Public for register & member profile)
Route::get('/api/locations', [LocationController::class, 'getLocations'])->name('api.locations');

// Verifikasi Surat Digital PC ISNU
Route::get('/surat/verifikasi/{code}', [LetterVerificationController::class, 'verify'])->name('surat.verifikasi');
Route::get('/surat/verifikasi/{code}/download-pdf', [LetterVerificationController::class, 'downloadPdf'])->name('surat.download-pdf');
Route::get('/surat/verifikasi/{code}/lampiran/{attachment_id}', [LetterVerificationController::class, 'downloadAttachment'])->name('surat.download-attachment');
Route::get('/surat/verifikasi/{code}/lampiran/{attachment_id}/preview', [LetterVerificationController::class, 'previewAttachment'])->name('surat.preview-attachment');

// 1. Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang', [HomeController::class, 'tentang'])->name('tentang');
Route::get('/daftar-anggota', [HomeController::class, 'daftarAnggota'])->name('daftar.anggota');

// Toko Merchandise ISNU (Publik)
Route::get('/toko', [StoreController::class, 'index'])->name('store.index');
Route::get('/toko/{slug}', [StoreController::class, 'show'])->name('store.show');

// QR Verification Routes
Route::get('/verify/{qr_token}', [VerificationController::class, 'verify'])->name('verify.card');
Route::get('/card/{qr_token}', [VerificationController::class, 'verify']);
Route::get('/qr-code/{qr_token}.png', [VerificationController::class, 'qrImage'])->name('verify.qr');

// Public Event Presensi, Konfirmasi Kehadiran (RSVP), Sertifikat & Laporan Publik Kegiatan Routes
Route::get('/presensi/{code}', [EventPresenceController::class, 'showPresenceForm'])->name('event.presence.show');
Route::post('/presensi/{code}', [EventPresenceController::class, 'submitPresence'])->name('event.presence.submit');
Route::get('/konfirmasi/{code}', [EventPresenceController::class, 'showRsvpForm'])->name('event.rsvp.show');
Route::post('/konfirmasi/{code}', [EventPresenceController::class, 'submitRsvp'])->name('event.rsvp.submit');
Route::get('/sertifikat/{token}', [EventPresenceController::class, 'downloadCertificate'])->name('event.certificate.download');
Route::get('/sertifikat/verifikasi/{token}', [EventPresenceController::class, 'verifyCertificate'])->name('event.certificate.verify');
Route::get('/kegiatan/{code}', [EventPresenceController::class, 'showPublicReport'])->name('event.public.show');

// 2. Auth Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/check-email', [AuthController::class, 'checkEmail'])->name('check.email');
Route::get('/activate/{token}', [AuthController::class, 'activateAccount'])->name('activate.account');

// Password Reset Routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// 3. Member Area Routes
Route::middleware(['auth'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', [MemberDashboard::class, 'index'])->name('dashboard');
    Route::get('/card/download', [MemberDashboard::class, 'downloadCard'])->name('card.download');
    Route::get('/cv/download', [MemberDashboard::class, 'downloadCv'])->name('cv.download');

    // Physical Card Request
    Route::post('/card-order', [MemberCardOrder::class, 'store'])->name('card_order.store');
    Route::post('/card-order/{id}/receive', [MemberCardOrder::class, 'receive'])->name('card_order.receive');

    // Profile Management
    Route::get('/profile/edit', [MemberProfile::class, 'edit'])->name('profile.edit');
    Route::post('/profile/update', [MemberProfile::class, 'update'])->name('profile.update');
    Route::post('/profile/change-password', [MemberProfile::class, 'changePassword'])->name('profile.change_password');

    Route::post('/profile/education', [MemberProfile::class, 'addEducation'])->name('profile.education.add');
    Route::put('/profile/education/{id}', [MemberProfile::class, 'updateEducation'])->name('profile.education.update');
    Route::delete('/profile/education/{id}', [MemberProfile::class, 'deleteEducation'])->name('profile.education.delete');

    Route::post('/profile/organization', [MemberProfile::class, 'addOrganization'])->name('profile.organization.add');
    Route::put('/profile/organization/{id}', [MemberProfile::class, 'updateOrganization'])->name('profile.organization.update');
    Route::delete('/profile/organization/{id}', [MemberProfile::class, 'deleteOrganization'])->name('profile.organization.delete');

    Route::post('/profile/employment', [MemberProfile::class, 'addEmployment'])->name('profile.employment.add');
    Route::put('/profile/employment/{id}', [MemberProfile::class, 'updateEmployment'])->name('profile.employment.update');
    Route::delete('/profile/employment/{id}', [MemberProfile::class, 'deleteEmployment'])->name('profile.employment.delete');

    Route::post('/profile/nu-training', [MemberProfile::class, 'addNuTraining'])->name('profile.nu_training.add');
    Route::put('/profile/nu-training/{id}', [MemberProfile::class, 'updateNuTraining'])->name('profile.nu_training.update');
    Route::delete('/profile/nu-training/{id}', [MemberProfile::class, 'deleteNuTraining'])->name('profile.nu_training.delete');

    Route::post('/profile/certification', [MemberProfile::class, 'addCertification'])->name('profile.certification.add');
    Route::put('/profile/certification/{id}', [MemberProfile::class, 'updateCertification'])->name('profile.certification.update');
    Route::delete('/profile/certification/{id}', [MemberProfile::class, 'deleteCertification'])->name('profile.certification.delete');

    // Pesanan Merchandise ISNU
    Route::post('/orders/checkout', [MemberProductOrder::class, 'checkout'])->name('orders.checkout');
    Route::get('/orders', [MemberProductOrder::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [MemberProductOrder::class, 'show'])->name('orders.show');
    Route::post('/orders/{id}/upload-payment', [MemberProductOrder::class, 'uploadPayment'])->name('orders.upload_payment');
    Route::post('/orders/{id}/confirm-received', [MemberProductOrder::class, 'confirmReceived'])->name('orders.confirm_received');
    Route::post('/orders/{id}/review', [MemberProductOrder::class, 'submitReview'])->name('orders.submit_review');

    // Toko Merchandise & Katalog Anggota di Area Member
    Route::get('/toko', [StoreController::class, 'index'])->name('store.index');
    Route::get('/toko/{slug}', [StoreController::class, 'show'])->name('store.show');
    Route::get('/katalog-anggota', [HomeController::class, 'daftarAnggota'])->name('katalog.index');

    // Usulan Kegiatan dari Anggota & Pengurus Terdaftar SIKAP
    Route::get('/usulan-kegiatan', [EventProposalController::class, 'index'])->name('event_proposals.index');
    Route::post('/usulan-kegiatan', [EventProposalController::class, 'store'])->name('event_proposals.store');
    Route::get('/usulan-kegiatan/{id}', [EventProposalController::class, 'show'])->name('event_proposals.show');
    Route::put('/usulan-kegiatan/{id}', [EventProposalController::class, 'update'])->name('event_proposals.update');
    Route::delete('/usulan-kegiatan/{id}', [EventProposalController::class, 'destroy'])->name('event_proposals.destroy');
});

// 4. Admin Area Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

    // Admin Profile & Change Password
    Route::get('/profile', [AdminProfile::class, 'index'])->name('profile.index');
    Route::put('/profile', [AdminProfile::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/change-password', [AdminProfile::class, 'changePassword'])->name('profile.change_password');

    // Verifikasi Anggota
    Route::get('/verifikasi', [AdminVerification::class, 'index'])->name('verifikasi.index');
    Route::get('/verifikasi/{id}', [AdminVerification::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{id}/verify-account', [AdminVerification::class, 'verifyAccount'])->name('verifikasi.verify_account');
    Route::post('/verifikasi/{id}/approve', [AdminVerification::class, 'approve'])->name('verifikasi.approve');
    Route::post('/verifikasi/{id}/revision', [AdminVerification::class, 'requestRevision'])->name('verifikasi.revision');
    Route::post('/verifikasi/{id}/reject', [AdminVerification::class, 'reject'])->name('verifikasi.reject');

    // Database Potensi & Anggota
    Route::get('/anggota', [AdminMember::class, 'index'])->name('anggota.index');
    Route::get('/anggota/rekap-pdf', [AdminMember::class, 'rekapPdf'])->name('anggota.rekap_pdf');
    Route::get('/anggota/{id}', [AdminMember::class, 'show'])->name('anggota.show');
    Route::get('/anggota/{id}/edit', [AdminMember::class, 'edit'])->name('anggota.edit');
    Route::get('/anggota/{id}/cv', [AdminMember::class, 'downloadCv'])->name('anggota.cv.download');
    Route::get('/anggota/{id}/card', [AdminMember::class, 'downloadCard'])->name('anggota.card.download');
    Route::put('/anggota/{id}', [AdminMember::class, 'update'])->name('anggota.update');
    Route::delete('/anggota/{id}', [AdminMember::class, 'destroy'])->name('anggota.destroy');

    // Admin Member Background History Management
    Route::post('/anggota/{id}/education', [AdminMember::class, 'addEducation'])->name('anggota.education.add');
    Route::put('/anggota/{id}/education/{eduId}', [AdminMember::class, 'updateEducation'])->name('anggota.education.update');
    Route::delete('/anggota/{id}/education/{eduId}', [AdminMember::class, 'deleteEducation'])->name('anggota.education.delete');

    Route::post('/anggota/{id}/organization', [AdminMember::class, 'addOrganization'])->name('anggota.organization.add');
    Route::put('/anggota/{id}/organization/{orgId}', [AdminMember::class, 'updateOrganization'])->name('anggota.organization.update');
    Route::delete('/anggota/{id}/organization/{orgId}', [AdminMember::class, 'deleteOrganization'])->name('anggota.organization.delete');

    Route::post('/anggota/{id}/employment', [AdminMember::class, 'addEmployment'])->name('anggota.employment.add');
    Route::put('/anggota/{id}/employment/{empId}', [AdminMember::class, 'updateEmployment'])->name('anggota.employment.update');
    Route::delete('/anggota/{id}/employment/{empId}', [AdminMember::class, 'deleteEmployment'])->name('anggota.employment.delete');

    Route::post('/anggota/{id}/nu-training', [AdminMember::class, 'addNuTraining'])->name('anggota.nu_training.add');
    Route::put('/anggota/{id}/nu-training/{nuId}', [AdminMember::class, 'updateNuTraining'])->name('anggota.nu_training.update');
    Route::delete('/anggota/{id}/nu-training/{nuId}', [AdminMember::class, 'deleteNuTraining'])->name('anggota.nu_training.delete');

    Route::post('/anggota/{id}/certification', [AdminMember::class, 'addCertification'])->name('anggota.certification.add');
    Route::put('/anggota/{id}/certification/{certId}', [AdminMember::class, 'updateCertification'])->name('anggota.certification.update');
    Route::delete('/anggota/{id}/certification/{certId}', [AdminMember::class, 'deleteCertification'])->name('anggota.certification.delete');

    // Data Sampah & Pemulihan
    Route::get('/sampah', [AdminMember::class, 'trash'])->name('sampah.index');
    Route::post('/sampah/{id}/restore', [AdminMember::class, 'restore'])->name('sampah.restore');
    Route::delete('/sampah/{id}/force-delete', [AdminMember::class, 'forceDelete'])->name('sampah.force_delete');

    // Pengurus Management
    Route::get('/pengurus', [AdminOfficer::class, 'index'])->name('pengurus.index');
    Route::post('/pengurus/{member_id}/promote', [AdminOfficer::class, 'promote'])->name('pengurus.promote');
    Route::post('/pengurus/{member_id}/demote', [AdminOfficer::class, 'demote'])->name('pengurus.demote');

    // MWC & PAC ISNU
    Route::get('/mwc', [AdminMwc::class, 'index'])->name('mwc.index');
    Route::post('/mwc', [AdminMwc::class, 'storeMwc'])->name('mwc.store');
    Route::post('/pac', [AdminMwc::class, 'storePac'])->name('pac.store');
    Route::put('/pac/{id}', [AdminMwc::class, 'updatePac'])->name('pac.update');
    Route::delete('/pac/{id}', [AdminMwc::class, 'destroyPac'])->name('pac.destroy');

    // Pemesanan Kartu Anggota Fisik
    Route::get('/card-orders', [AdminCardOrder::class, 'index'])->name('card_orders.index');
    Route::patch('/card-orders/{id}/status', [AdminCardOrder::class, 'updateStatus'])->name('card_orders.update_status');
    Route::delete('/card-orders/{id}', [AdminCardOrder::class, 'destroy'])->name('card_orders.destroy');

    // Master Lokasi Berjenjang
    Route::get('/locations', [AdminLocation::class, 'index'])->name('locations.index');
    Route::post('/locations', [AdminLocation::class, 'store'])->name('locations.store');
    Route::put('/locations/{id}', [AdminLocation::class, 'update'])->name('locations.update');
    Route::delete('/locations/{id}', [AdminLocation::class, 'destroy'])->name('locations.destroy');

    // Master Seksi PC & PAC ISNU
    Route::get('/sections', [AdminSection::class, 'index'])->name('sections.index');
    Route::post('/sections', [AdminSection::class, 'store'])->name('sections.store');
    Route::put('/sections/{id}', [AdminSection::class, 'update'])->name('sections.update');
    Route::delete('/sections/{id}', [AdminSection::class, 'destroy'])->name('sections.destroy');

    // Master Program Kerja Seksi
    Route::get('/programs', [AdminProgram::class, 'index'])->name('programs.index');
    Route::post('/programs', [AdminProgram::class, 'store'])->name('programs.store');
    Route::put('/programs/{id}', [AdminProgram::class, 'update'])->name('programs.update');
    Route::delete('/programs/{id}', [AdminProgram::class, 'destroy'])->name('programs.destroy');
    Route::get('/programs/by-section/{section_id}', [AdminProgram::class, 'getBySection'])->name('programs.by_section');

    // Master Kelompok Kerja (Pokja)
    Route::get('/workgroups', [AdminWorkgroup::class, 'index'])->name('workgroups.index');
    Route::post('/workgroups', [AdminWorkgroup::class, 'store'])->name('workgroups.store');
    Route::get('/workgroups/{id}', [AdminWorkgroup::class, 'show'])->name('workgroups.show');
    Route::put('/workgroups/{id}', [AdminWorkgroup::class, 'update'])->name('workgroups.update');
    Route::delete('/workgroups/{id}', [AdminWorkgroup::class, 'destroy'])->name('workgroups.destroy');
    Route::post('/workgroups/{id}/members', [AdminWorkgroup::class, 'addMember'])->name('workgroups.members.add');
    Route::put('/workgroups/{id}/members/{member_id}', [AdminWorkgroup::class, 'updateMember'])->name('workgroups.members.update');
    Route::delete('/workgroups/{id}/members/{member_id}', [AdminWorkgroup::class, 'removeMember'])->name('workgroups.members.remove');

    // Kegiatan & Presensi ISNU
    Route::get('/events', [AdminEvent::class, 'index'])->name('events.index');
    Route::post('/events', [AdminEvent::class, 'store'])->name('events.store');
    Route::get('/presensi/rekap', [AdminEvent::class, 'rekapPresensi'])->name('presensi.rekap');
    Route::get('/presensi/detail-kader/{member_id}', [AdminEvent::class, 'detailPresensiKader'])->name('presensi.detail_kader');
    Route::get('/events/{id}', [AdminEvent::class, 'show'])->name('events.show');
    Route::put('/events/{id}', [AdminEvent::class, 'update'])->name('events.update');
    Route::post('/events/{id}/report', [AdminEvent::class, 'uploadReport'])->name('events.upload_report');
    Route::delete('/events/{id}/photo/{index}', [AdminEvent::class, 'deletePhoto'])->name('events.delete_photo');
    Route::post('/events/{id}/media-links', [AdminEvent::class, 'addMediaLink'])->name('events.media_links.store');
    Route::delete('/events/{id}/media-links/{index}', [AdminEvent::class, 'deleteMediaLink'])->name('events.media_links.destroy');
    Route::post('/events/{id}/certificates/generate', [AdminEvent::class, 'generateCertificates'])->name('events.certificates.generate');
    Route::get('/events/{id}/certificate/preview', [AdminEvent::class, 'previewCertificate'])->name('events.certificate.preview');
    Route::get('/events/{id}/presences/{presenceId}/certificate', [AdminEvent::class, 'downloadCertificate'])->name('events.presences.certificate');
    Route::get('/events/{id}/rsvps/export-pdf', [AdminEvent::class, 'exportRsvpsPdf'])->name('events.rsvps.export_pdf');
    Route::post('/events/{id}/rsvps/sync-presences', [AdminEvent::class, 'syncRsvpsToPresences'])->name('events.rsvps.sync_presences');
    Route::post('/events/{id}/rsvps/{rsvpId}/sync-presence', [AdminEvent::class, 'syncSingleRsvpToPresence'])->name('events.rsvps.sync_single_presence');
    Route::get('/events/{id}/presences/search-members', [AdminEvent::class, 'searchMembersForPresence'])->name('events.presences.search_members');
    Route::post('/events/{id}/presences/manual', [AdminEvent::class, 'storeManualPresence'])->name('events.presences.manual_store');
    Route::get('/events/{id}/presences/export-pdf', [AdminEvent::class, 'exportPresencesPdf'])->name('events.presences.export_pdf');
    Route::delete('/events/{id}', [AdminEvent::class, 'destroy'])->name('events.destroy');

    // Usulan Kegiatan Anggota & Pengurus ISNU (Konversi ke Kegiatan Resmi oleh Ketua / Sekretaris PC ISNU)
    Route::get('/usulan-kegiatan', [EventProposalController::class, 'index'])->name('event_proposals.index');
    Route::post('/usulan-kegiatan', [EventProposalController::class, 'store'])->name('event_proposals.store');
    Route::get('/usulan-kegiatan/{id}', [EventProposalController::class, 'show'])->name('event_proposals.show');
    Route::put('/usulan-kegiatan/{id}', [EventProposalController::class, 'update'])->name('event_proposals.update');
    Route::delete('/usulan-kegiatan/{id}', [EventProposalController::class, 'destroy'])->name('event_proposals.destroy');
    Route::post('/usulan-kegiatan/{id}/approve', [EventProposalController::class, 'approveAndCreateEvent'])->name('event_proposals.approve');
    Route::post('/usulan-kegiatan/{id}/reject', [EventProposalController::class, 'reject'])->name('event_proposals.reject');

    // Laporan & Export
    Route::get('/laporan', [AdminReport::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export', [AdminReport::class, 'export'])->name('laporan.export');

    // Audit Log
    Route::get('/audit-log', [AdminAuditLog::class, 'index'])->name('audit.index');

    // Manajemen Akun User
    Route::get('/users', [AdminUser::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUser::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [AdminUser::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle-status', [AdminUser::class, 'toggleStatus'])->name('users.toggle_status');
    Route::delete('/users/{id}', [AdminUser::class, 'destroy'])->name('users.destroy');

    // Persuratan & E-TTD (Konsep Surat Template Word & E-TTD Bertahap)
    Route::match(['get', 'post', 'put'], '/letters/preview-draft', [AdminLetter::class, 'previewDraft'])->name('letters.preview-draft');
    Route::get('/letters/{id}/preview', [AdminLetter::class, 'preview'])->name('letters.preview');
    Route::delete('/letters/attachments/{attachment_id}', [AdminLetter::class, 'destroyAttachment'])->name('letters.attachments.destroy');
    Route::get('/letters/attachments/{attachment_id}/preview', [AdminLetter::class, 'previewAttachment'])->name('letters.attachments.preview');
    Route::get('/letters/attachments/{attachment_id}/download', [AdminLetter::class, 'downloadAttachment'])->name('letters.attachments.download');
    Route::resource('letters', AdminLetter::class)->parameters(['letters' => 'id']);
    Route::post('/letters/{id}/submit-secretary', [AdminLetter::class, 'submitSecretary'])->name('letters.submit-secretary');
    Route::post('/letters/{id}/sign-secretary', [AdminLetter::class, 'signSecretary'])->name('letters.sign-secretary');
    Route::post('/letters/{id}/sign-chairman', [AdminLetter::class, 'signChairman'])->name('letters.sign-chairman');
    Route::post('/letters/{id}/reject', [AdminLetter::class, 'reject'])->name('letters.reject');
    Route::get('/letters/{id}/download-pdf', [AdminLetter::class, 'downloadPdf'])->name('letters.download-pdf');

    // Arsip Dokumen Penting ISNU (MoU, PKS, Nota Kesepahaman)
    Route::get('/dokumen-penting', [AdminImportantDocument::class, 'index'])->name('important_documents.index');
    Route::post('/dokumen-penting', [AdminImportantDocument::class, 'store'])->name('important_documents.store');
    Route::put('/dokumen-penting/{id}', [AdminImportantDocument::class, 'update'])->name('important_documents.update');
    Route::delete('/dokumen-penting/{id}', [AdminImportantDocument::class, 'destroy'])->name('important_documents.destroy');
    Route::get('/dokumen-penting/{id}/preview', [AdminImportantDocument::class, 'preview'])->name('important_documents.preview');
    Route::get('/dokumen-penting/{id}/download', [AdminImportantDocument::class, 'download'])->name('important_documents.download');

    // Pengelolaan Keuangan (Uang Masuk & Uang Keluar)
    Route::get('/finances/export', [AdminFinance::class, 'export'])->name('finances.export');
    Route::get('/finances/{id}/preview', [AdminFinance::class, 'preview'])->name('finances.preview');
    Route::resource('finances', AdminFinance::class)->parameters(['finances' => 'id']);

    // Manajemen Produk Toko Merchandise (Admin PC ISNU)
    Route::patch('/products/{id}/toggle-status', [AdminProduct::class, 'toggleStatus'])->name('products.toggle_status');
    Route::resource('products', AdminProduct::class)->parameters(['products' => 'id']);

    // Manajemen Pemesanan & Pengiriman Barang (Bendahara / Wakil Bendahara)
    Route::get('/product-orders', [AdminProductOrder::class, 'index'])->name('product_orders.index');
    Route::get('/product-orders/{id}', [AdminProductOrder::class, 'show'])->name('product_orders.show');
    Route::post('/product-orders/{id}/verify-payment', [AdminProductOrder::class, 'verifyPayment'])->name('product_orders.verify_payment');
    Route::post('/product-orders/{id}/update-shipping', [AdminProductOrder::class, 'updateShipping'])->name('product_orders.update_shipping');
    Route::post('/product-orders/{id}/mark-received', [AdminProductOrder::class, 'markReceived'])->name('product_orders.mark_received');
    Route::delete('/product-orders/{id}', [AdminProductOrder::class, 'destroy'])->name('product_orders.destroy');
});
