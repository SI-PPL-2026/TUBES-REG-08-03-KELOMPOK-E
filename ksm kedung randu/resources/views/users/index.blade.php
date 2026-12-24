@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">AKUN SISTEM</p>
            <h1>Manajemen Pengguna</h1>
        </div>
        <a class="button button-primary" href="{{ route('users.create') }}">＋ Tambah pengguna</a>
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Nama</th><th>Email</th><th>Peran</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge">Admin</span></td>
                            <td class="table-actions">
                                <a class="button button-outline button-small" href="{{ route('users.edit', $user) }}">Ubah</a>
                                @unless (auth()->user()->is($user))
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">Hapus</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding: 16px">{{ $users->links() }}</div>
    </section>
@endsection
