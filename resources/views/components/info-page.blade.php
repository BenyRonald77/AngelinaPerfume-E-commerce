{{-- Halaman informasi toko (privasi, syarat, pengembalian): judul, tanggal berlaku, pembuka, lalu bagian berisi butir --}}
@props(['title', 'description', 'since' => null, 'intro' => null, 'sections' => []])

<x-layouts.shop :title="$title" :description="$description">
    <article class="mx-auto flex max-w-3xl flex-col gap-10 px-4 pb-20 pt-10 sm:px-6">
        <header class="flex flex-col gap-3">
            <h1 class="font-display text-[34px] leading-tight sm:text-[44px]">{{ $title }}</h1>
            @if ($since)
                <p class="text-[15px] text-ink-soft">Berlaku sejak {{ $since }}</p>
            @endif
            @if ($intro)
                <p class="text-[17px] leading-relaxed">{{ $intro }}</p>
            @endif
        </header>

        @foreach ($sections as [$heading, $items])
            <section class="flex flex-col gap-3">
                <h2 class="text-xl font-bold">{{ $heading }}</h2>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-[17px] leading-relaxed">
                    @foreach ($items as $item)
                        <li>{!! $item !!}</li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        {{ $slot }}
    </article>
</x-layouts.shop>
