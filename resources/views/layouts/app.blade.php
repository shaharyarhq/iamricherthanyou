<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;family=Sora:wght@600;700;800&amp;display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('vendor/bprogress/bprogress.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

    <title>{{ $title ?? config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>

<body class="bg-[#FFFBF8] text-ink antialiased">
    {{ $slot }}

    @livewireScripts

    <script type="module">
        import {
            BProgress
        } from "/vendor/bprogress/bprogress.js";

        if (localStorage.getItem('theme') === 'dark' ||
            (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }

        BProgress.configure({
            speed: 180,
            showSpinner: false,
        });

        document.addEventListener('livewire:init', () => {

            BProgress.configure({
                // speed: 180,
                showSpinner: true,
            });

            Livewire.hook('commit', ({
                component,
                commit,
                respond,
                succeed,
                fail
            }) => {
                BProgress.start();

                succeed(({
                    snapshot,
                    effect
                }) => {
                    queueMicrotask(() => {
                        BProgress.done();
                        // BProgress.remove();
                    });
                });
            });


        });
    </script>
</body>

</html>
