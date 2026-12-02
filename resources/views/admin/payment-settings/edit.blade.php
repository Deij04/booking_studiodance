@extends('layout.dashboard')

@section('content')
<div class="mx-auto max-w-3xl px-6 py-10 text-white">
    <h1 class="text-2xl font-semibold text-[#f2c83f]">Metode Pembayaran</h1>
    <p class="mt-2 text-sm text-white/60">Perubahan akan langsung tampil pada halaman pembayaran pelanggan.</p>
    @if(session('success'))<div class="mt-5 rounded-xl border border-green-700 bg-green-900/20 p-4 text-green-200">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mt-5 rounded-xl border border-red-700 bg-red-900/20 p-4 text-red-200">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form class="mt-6 space-y-5 rounded-2xl border border-white/10 bg-[#191817] p-6" method="POST" action="{{ route('admin.payment-settings.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <label class="block text-sm">Nama bank<input class="mt-2 block w-full rounded-lg border border-white/10 bg-black/30 p-3" name="bank_name" value="{{ old('bank_name', $settings->bank_name) }}"></label>
        <label class="block text-sm">Nomor rekening<input class="mt-2 block w-full rounded-lg border border-white/10 bg-black/30 p-3" name="bank_account_number" value="{{ old('bank_account_number', $settings->bank_account_number) }}"></label>
        <label class="block text-sm">Nama pemilik rekening<input class="mt-2 block w-full rounded-lg border border-white/10 bg-black/30 p-3" name="bank_account_name" value="{{ old('bank_account_name', $settings->bank_account_name) }}"></label>
        <div><label class="block text-sm" for="qris_image">Gambar QRIS (JPG, PNG, atau WebP; maks. 2 MB)</label><input class="mt-2 block w-full rounded-lg border border-white/10 bg-black/30 p-3" id="qris_image" name="qris_image" type="file" accept="image/jpeg,image/png,image/webp">@if($settings->qris_image)<img class="mt-4 max-h-56 rounded-lg bg-white p-3" src="{{ str_starts_with($settings->qris_image, 'payment-methods/') ? route('payment-image', basename($settings->qris_image)) : asset($settings->qris_image) }}" alt="QRIS saat ini">@endif</div>
        <button class="rounded-lg bg-[#f2c83f] px-5 py-3 font-semibold text-black" type="submit">Simpan perubahan</button>
    </form>
</div>
@endsection
