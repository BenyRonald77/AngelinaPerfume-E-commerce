@php
    use App\Models\Setting;
    use App\Support\Brand;
    use App\Support\WhatsApp;

    $brand = Brand::name();
    $email = trim((string) Setting::get('kontak_email'));
    $rows = [
        ['Nama toko', e($brand)],
        ['WhatsApp', ($wa = WhatsApp::link("Halo {$brand}, saya mau tanya."))
            ? '<a href="'.e($wa).'" target="_blank" rel="noopener" class="font-semibold underline underline-offset-4">'.e(WhatsApp::display()).'</a>'
            : e(WhatsApp::display())],
        ['Email', $email !== ''
            ? '<a href="mailto:'.e($email).'" class="font-semibold underline underline-offset-4">'.e($email).'</a>'
            : '[EMAIL TOKO]'],
        ['Alamat', nl2br(e(Setting::orPlaceholder('kontak_alamat', '[ALAMAT TOKO]')))],
        ['Jam operasional', e(Setting::orPlaceholder('kontak_jam', '[JAM OPERASIONAL]'))],
    ];
    if ($shopee = Brand::shopeeUrl()) {
        $rows[] = ['Shopee', '<a href="'.e($shopee).'" target="_blank" rel="noopener" class="font-semibold underline underline-offset-4">'.e(basename($shopee)).'</a>'];
    }
@endphp

<x-info-page title="Kontak" :description="'Hubungi '.$brand.': WhatsApp, email, alamat, dan jam operasional.'"
             :intro="'Ada pertanyaan soal produk, pesanan, atau komplain? Hubungi kami lewat salah satu kontak berikut.'">
    <dl class="flex flex-col divide-y divide-dusty-pink/50 rounded-2xl border border-dusty-pink bg-white px-5 text-[17px]">
        @foreach ($rows as [$label, $value])
            <div class="flex flex-col gap-1 py-4 sm:flex-row sm:gap-6">
                <dt class="font-bold sm:w-44 sm:shrink-0">{{ $label }}</dt>
                <dd class="leading-relaxed">{!! $value !!}</dd>
            </div>
        @endforeach
    </dl>

    <p class="text-[15px] text-ink-soft">
        Lihat juga <a href="{{ route('syarat') }}" class="font-semibold underline underline-offset-4">Syarat & Ketentuan</a>,
        <a href="{{ route('pengembalian') }}" class="font-semibold underline underline-offset-4">Kebijakan Pengembalian</a>, dan
        <a href="{{ route('privasi') }}" class="font-semibold underline underline-offset-4">Kebijakan Privasi</a>.
    </p>
</x-info-page>
