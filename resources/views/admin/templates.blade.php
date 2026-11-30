@extends('layouts.admin')

@section('title', "Kelola Template — Admin HOLD' MOMENT")

@section('admin-content')
    <div>
        <h1 class="page-title">Template</h1>
        <p class="text-brand-muted text-sm mt-1">Tambah template dari frame PNG, lalu kelola desain yang tampil di kamera.</p>
    </div>

    <div class="card mt-6 p-6">
        <h2 class="font-bold">Tambah Template</h2>
        <p class="text-xs text-brand-muted mt-1">Upload satu PNG frame dengan lubang transparan (4 lubang = 2x2, 6 lubang = 2x3). Layout dan posisi slot dideteksi otomatis. Memakai nama yang sudah ada akan memperbarui template tersebut.</p>
        <form id="strip-form" enctype="multipart/form-data" class="mt-4 grid md:grid-cols-3 gap-3 text-sm items-end">
            @csrf
            <div>
                <label for="strip-name" class="label text-xs">Nama template</label>
                <input id="strip-name" type="text" name="name" required placeholder="Nama template" class="input py-2.5">
            </div>
            <div>
                <label for="strip-frame" class="label text-xs">Frame PNG</label>
                <input id="strip-frame" type="file" name="frame" accept="image/png" required class="mt-1.5 w-full text-sm font-normal">
            </div>
            <button type="submit" id="strip-btn" class="btn btn-primary btn-md">Tambah</button>
        </form>
        <p id="strip-msg" class="text-sm mt-4" role="status"></p>
    </div>

    <script>
    (function () {
        const form = document.getElementById('strip-form');
        const btn  = document.getElementById('strip-btn');
        const msg  = document.getElementById('strip-msg');
        function say(t, color) { msg.textContent = t; msg.style.color = color || ''; }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            btn.disabled = true; btn.textContent = 'Memproses...';
            say('Sedang diproses, mohon tunggu...');
            try {
                const res = await fetch("{{ route('admin.strip.store') }}", {
                    method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' }
                });
                const j = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const first = j.errors ? Object.values(j.errors)[0][0] : null;
                    say(j.error || first || j.message || 'Gagal memproses frame.', '#b00020');
                    btn.disabled = false; btn.textContent = 'Tambah';
                    return;
                }
                say(j.message, '#0a7a2f');
                form.reset();
                setTimeout(() => location.reload(), 1500);
            } catch (err) {
                say('Gagal menghubungi server.', '#b00020');
                btn.disabled = false; btn.textContent = 'Tambah';
            }
        });
    })();
    </script>

    <div class="card mt-6 overflow-hidden">
        <div class="px-6 pt-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-lg">Daftar Template</h2>
                <span class="text-xs text-brand-muted">{{ $templates->total() }} template</span>
            </div>
        </div>
        <div class="overflow-x-auto px-6">
            <table class="admin-table">
                <caption class="sr-only">Daftar template photostrip beserta aksi edit dan hapus</caption>
                <thead>
                    <tr>
                        <th scope="col" class="pr-4">ID</th>
                        <th scope="col" class="pr-4">Preview</th>
                        <th scope="col" class="pr-4">Nama</th>
                        <th scope="col" class="pr-4">Layout</th>
                        <th scope="col" class="pr-4">File</th>
                        <th scope="col" class="pr-4">Dibuat</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $t)
                        <tr>
                            <td class="pr-4 font-mono text-brand-muted">#{{ $t->id }}</td>
                            <td class="pr-4">
                                @if($t->background_image)
                                    <img src="{{ asset('storage/' . $t->background_image) }}" class="h-16 w-12 object-cover rounded border border-brand-line" alt="Background template {{ $t->name }}">
                                @elseif($t->frame_image)
                                    <img src="{{ asset('storage/' . $t->frame_image) }}" class="h-16 w-12 object-cover rounded border border-brand-line bg-brand-card-light" alt="Frame template {{ $t->name }}">
                                @elseif($t->layout_type === 'receipt')
                                    <img src="{{ asset('images/receipt-thumb.png') }}" class="h-16 w-12 object-cover rounded border border-brand-line" alt="Thumbnail struk">
                                @else
                                    <span class="text-brand-muted" aria-hidden="true">—</span>
                                @endif
                            </td>
                            <td class="pr-4 font-semibold">{{ $t->name }}</td>
                            <td class="pr-4"><span class="badge-{{ $t->layout_type === 'receipt' ? 'ok' : 'new' }}">{{ ucfirst($t->layout_type) }}</span></td>
                            <td class="pr-4 text-xs text-brand-muted">
                                @if($t->background_image) bg: {{ Str::limit($t->background_image, 28) }}<br>@endif
                                @if($t->frame_image) fr: {{ Str::limit($t->frame_image, 28) }} @endif
                                @if(!$t->background_image && !$t->frame_image) <span aria-hidden="true">—</span> @endif
                            </td>
                            <td class="pr-4 text-brand-muted">
                                <time datetime="{{ $t->created_at->toIso8601String() }}">{{ $t->created_at->format('d M Y') }}</time>
                            </td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('admin.templates.edit', $t->id) }}" class="chip px-3 py-1 text-xs">Edit</a>
                                    <form method="POST" action="{{ route('admin.templates.destroy', $t->id) }}"
                                          onsubmit="return confirm('Hapus template {{ $t->name }}? Foto yang memakainya jadi tanpa desain.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="chip px-3 py-1 text-xs text-red-700 hover:border-red-400 hover:text-red-800">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-brand-muted">Belum ada template.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 pt-4 pb-6">{{ $templates->links() }}</div>
    </div>
@endsection