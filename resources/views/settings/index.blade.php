@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">PREFERENSI SISTEM</p>
            <h1>Pengaturan</h1>
        </div>
    </div>

    <div class="settings-page-grid">
        <section class="panel settings-card">
            <h2>Preferensi laporan</h2>
            <p>Atur filter awal yang digunakan saat halaman Laporan dan Rekapitulasi dibuka. Preferensi ini berlaku untuk sistem pada semua perangkat.</p>

            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                <div class="settings-fields">
                    <div class="form-field">
                        <label for="report_default_direction">Arus barang default</label>
                        <select id="report_default_direction" name="report_default_direction" required>
                            <option value="in" @selected(old('report_default_direction', $settings->report_default_direction) === 'in')>Barang masuk</option>
                            <option value="out" @selected(old('report_default_direction', $settings->report_default_direction) === 'out')>Barang keluar</option>
                            <option value="all" @selected(old('report_default_direction', $settings->report_default_direction) === 'all')>Semua arus</option>
                        </select>
                        @error('report_default_direction')<small class="field-error">{{ $message }}</small>@enderror
                        <small class="settings-hint">Dapat diubah lagi langsung dari filter laporan.</small>
                    </div>
                    <div class="form-field">
                        <label for="report_default_grouping">Tampilan rekap default</label>
                        <select id="report_default_grouping" name="report_default_grouping" required>
                            <option value="monthly" @selected(old('report_default_grouping', $settings->report_default_grouping) === 'monthly')>Bulanan</option>
                            <option value="daily" @selected(old('report_default_grouping', $settings->report_default_grouping) === 'daily')>Harian</option>
                        </select>
                        @error('report_default_grouping')<small class="field-error">{{ $message }}</small>@enderror
                        <small class="settings-hint">Menentukan pengelompokan yang tampil pertama kali.</small>
                    </div>
                </div>

                <div class="settings-actions">
                    <button class="button button-primary" type="submit">Simpan pengaturan</button>
                </div>
            </form>
        </section>

        <aside class="settings-info-grid" aria-label="Informasi aplikasi">
            <section class="panel settings-info-card">
                <span aria-hidden="true">ID</span>
                <div>
                    <h2>Bahasa aplikasi</h2>
                    <p>Bahasa Indonesia</p>
                </div>
            </section>
            <section class="panel settings-info-card">
                <span aria-hidden="true">◷</span>
                <div>
                    <h2>Zona waktu</h2>
                    <p>{{ config('app.timezone') }}</p>
                </div>
            </section>
            <section class="panel settings-info-card">
                <span aria-hidden="true">i</span>
                <div>
                    <h2>Akses sistem</h2>
                    <p>Sistem dapat dibuka langsung tanpa login. Pengaturan di halaman ini berlaku bersama untuk seluruh pengguna sistem.</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
