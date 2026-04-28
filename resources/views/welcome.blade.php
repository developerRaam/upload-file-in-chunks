<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <link href="https://unpkg.com/filepond/dist/filepond.min.css" rel="stylesheet" />
        <script src="https://unpkg.com/filepond/dist/filepond.min.js"></script>
    </head>
    <body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] flex p-6 lg:p-8 items-center lg:justify-center min-h-screen flex-col">
        <div>
            <input type="file" class="filepond" name="file" />
        </div>

        <script>
            const csrf = document.querySelector('meta[name="csrf-token"]').content;

            FilePond.create(document.querySelector('input[type="file"]'), {
                chunkUploads: true,
                chunkSize: 5 * 1024 * 1024,

                allowMultiple: false,

                server: {
                    process: {
                        url: '/upload',
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf
                        }
                    },

                    patch: {
                        url: '/upload/',
                        method: 'PATCH',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        }
                    },

                    revert: {
                        url: '/revert',
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrf
                        }
                    }
                }
            });
            </script>
    </body>
</html>
