@extends('layouts.app')

@section('title', 'Input Barang Temuan - FindBack UNIMUS')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Input Barang Temuan</h1>
            <p class="mt-1 text-sm text-slate-600">
                Laporkan barang temuan di lingkungan UNIMUS. Data akan tersimpan sebagai <strong>Draft</strong> terlebih dahulu sebelum dipublikasikan oleh Admin.
            </p>
        </div>

        @if (session('success'))
            <x-alert variant="success" title="Berhasil disimpan">
                {{ session('success') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert variant="danger" title="Periksa kembali data yang dimasukkan:">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <x-card title="Detail Barang Temuan" description="Lengkapi informasi lokasi penemuan dan pos penyimpanan agar pemilik mudah mengenali serta mengambil barang secara tatap muka.">
            <form
                action="{{ route('found-items.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf

                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Barang <span class="text-red-600">*</span>
                    </label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ is_string(old('title')) ? old('title') : '' }}"
                        maxlength="255"
                        required
                        placeholder="Contoh: Dompet Kulit Hitam / Flashdisk Sandisk 32GB"
                        @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('title') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    @error('title')
                        <p id="title-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700 mb-1">
                        Deskripsi Barang
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        maxlength="2000"
                        placeholder="Ciri umum yang aman ditampilkan di katalog (warna, merek, kondisi luar)"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('description') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >{{ is_string(old('description')) ? old('description') : '' }}</textarea>
                    @error('description')
                        <p id="description-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="found_location" class="block text-sm font-medium text-slate-700 mb-1">
                        Lokasi Ditemukan
                    </label>
                    <input
                        type="text"
                        id="found_location"
                        name="found_location"
                        value="{{ is_string(old('found_location')) ? old('found_location') : '' }}"
                        maxlength="255"
                        placeholder="Contoh: Perpustakaan Lantai 2, Meja Baca Barat"
                        @error('found_location') aria-invalid="true" aria-describedby="found-location-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('found_location') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    @error('found_location')
                        <p id="found-location-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="category_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Kategori <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="category_id"
                            name="category_id"
                            required
                            @error('category_id') aria-invalid="true" aria-describedby="category-error" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('category_id') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        >
                            <option value="">Pilih kategori</option>

                            @foreach ($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected((string) old('category_id') === (string) $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p id="category-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="security_post_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Pos Penyimpanan Barang
                        </label>
                        <select
                            id="security_post_id"
                            name="security_post_id"
                            @error('security_post_id') aria-invalid="true" aria-describedby="security-post-error" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('security_post_id') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        >
                            <option value="">Belum dititipkan / pilih pos aktif</option>

                            @foreach ($securityPosts as $post)
                                <option
                                    value="{{ $post->id }}"
                                    @selected((string) old('security_post_id') === (string) $post->id)
                                >
                                    {{ $post->name }}@if ($post->location) &mdash; {{ $post->location }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('security_post_id')
                            <p id="security-post-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="found_at" class="block text-sm font-medium text-slate-700 mb-1">
                        Tanggal dan Waktu Ditemukan <span class="text-red-600">*</span>
                    </label>
                    <input
                        type="datetime-local"
                        id="found_at"
                        name="found_at"
                        value="{{ is_string(old('found_at')) ? old('found_at') : '' }}"
                        required
                        @error('found_at') aria-invalid="true" aria-describedby="found-at-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('found_at') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    @error('found_at')
                        <p id="found-at-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="photo" class="block text-sm font-medium text-slate-700">
                        Foto Barang <span class="text-slate-400 font-normal">(Opsional, disimpan secara privat)</span>
                    </label>
                    <input
                        type="file"
                        id="photo"
                        name="photo"
                        accept=".jpg,.jpeg,.png,.webp"
                        @error('photo') aria-invalid="true" aria-describedby="photo-error" @enderror
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                    >
                    <small class="block text-xs text-slate-500">
                        Format JPG, JPEG, PNG, atau WebP. Maksimal 2 MB.
                    </small>
                    @error('photo')
                        <p id="photo-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror

                    <div id="photo-preview-wrapper" class="hidden pt-2">
                        <div class="inline-flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <img
                                id="photo-preview"
                                src=""
                                alt="Pratinjau foto barang temuan"
                                class="max-h-56 w-auto rounded-lg object-contain"
                            >
                            <div class="flex items-center justify-between gap-4 text-xs text-slate-600">
                                <span id="photo-preview-meta"></span>
                                <button
                                    type="button"
                                    id="photo-preview-clear"
                                    class="font-medium text-red-600 hover:text-red-700 underline cursor-pointer"
                                >
                                    Hapus pilihan foto
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                    <a
                        href="{{ route('catalog.index') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Kembali ke Katalog
                    </a>
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 cursor-pointer"
                    >
                        Simpan sebagai Draft
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    <script>
        (function () {
            const photoInput = document.getElementById('photo');
            const previewWrapper = document.getElementById('photo-preview-wrapper');
            const previewImg = document.getElementById('photo-preview');
            const previewMeta = document.getElementById('photo-preview-meta');
            const clearButton = document.getElementById('photo-preview-clear');

            if (!photoInput || !previewWrapper || !previewImg) {
                return;
            }

            let activeObjectUrl = null;

            function clearPreview() {
                if (activeObjectUrl) {
                    URL.revokeObjectURL(activeObjectUrl);
                    activeObjectUrl = null;
                }
                previewImg.removeAttribute('src');
                if (previewMeta) previewMeta.textContent = '';
                previewWrapper.classList.add('hidden');
            }

            photoInput.addEventListener('change', function () {
                const file = photoInput.files && photoInput.files[0];

                if (!file || !file.type.startsWith('image/')) {
                    clearPreview();
                    return;
                }

                clearPreview();
                activeObjectUrl = URL.createObjectURL(file);
                previewImg.src = activeObjectUrl;

                if (previewMeta) {
                    const sizeKb = Math.max(1, Math.round(file.size / 1024));
                    previewMeta.textContent = file.name + ' (' + sizeKb + ' KB)';
                }

                previewWrapper.classList.remove('hidden');
            });

            if (clearButton) {
                clearButton.addEventListener('click', function () {
                    photoInput.value = '';
                    clearPreview();
                });
            }
        })();
    </script>
@endsection
