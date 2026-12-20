<section class="panel form-panel">
    <form method="POST" action="{{ $user ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if ($user)
            @method('PUT')
        @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="255">
                @error('name')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required maxlength="255">
                @error('email')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="form-field">
                <label for="password">Kata sandi {{ $user ? '(kosongkan jika tidak diubah)' : '' }}</label>
                <input id="password" name="password" type="password" @if (!$user) required @endif minlength="8" autocomplete="new-password">
                @error('password')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="form-field">
                <label for="password_confirmation">Konfirmasi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @if (!$user) required @endif minlength="8" autocomplete="new-password">
            </div>
            <div class="form-field full">
                <label>Peran</label>
                <input value="Admin" readonly>
            </div>
        </div>
        <div class="form-actions">
            <a class="button button-outline" href="{{ route('users.index') }}">Batal</a>
            <button class="button button-primary" type="submit">{{ $user ? 'Simpan perubahan' : 'Tambah pengguna' }}</button>
        </div>
    </form>
</section>
