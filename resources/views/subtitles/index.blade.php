<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konversi Subtitle - MDMC DIY</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji";
        }
    </style>
</head>
<body class="bg-gray-100 text-slate-900 antialiased min-h-screen">
    <div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="text-center mb-10">
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                    Konversi Subtitle Otomatis
                </h1>
                <p class="mt-2 text-slate-600">
                    Upload file video/audio untuk membuat subtitle otomatis melalui AssemblyAI
                </p>
            </div>

            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
                <form method="POST" action="{{ route('subtitles.convert') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-3">
                            File Video/Audio
                        </label>
                        <div class="border-2 border-dashed border-slate-300 rounded-xl p-8 text-center hover:border-blue-500 transition-colors cursor-pointer" id="dropzone">
                            <svg class="w-12 h-12 mx-auto text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <p class="mt-4 text-sm text-slate-600">
                                <span class="font-semibold">Klik untuk upload</span> atau drag and drop
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Format: MP4, MP3, M4A, WAV, WEBM, MOV (max 100MB)
                            </p>
                            <input type="file" name="media" id="fileInput" accept=".mp4,.mp3,.m4a,.wav,.webm,.mov" class="hidden" required>
                        </div>
                        <div id="fileName" class="mt-3 text-sm text-slate-600"></div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-3">
                            Format Subtitle
                        </label>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="subtitle_format" value="srt" checked class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-semibold text-slate-700">SRT</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="subtitle_format" value="vtt" class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-semibold text-slate-700">VTT (rekomendasi)</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-extrabold py-3 px-6 rounded-xl shadow-lg transition-all">
                            Upload & Konversi Subtitle
                        </button>
                    </div>
                </form>

                <div class="mt-8 pt-6 border-t border-slate-100">
                    <p class="text-sm text-slate-600 text-center">
                        <span class="font-semibold">Catatan:</span> File upload diproses melalui AssemblyAI di background. Hasil subtitle dapat diunduh setelah status completed.
                    </p>
                </div>
            </div>

            <div class="mt-8 text-center">
                <a href="{{ url('/') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 transition-colors">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

    <script>
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('fileInput');
        const fileName = document.getElementById('fileName');

        dropzone.addEventListener('click', () => fileInput.click());
        
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('border-blue-500', 'bg-blue-50');
        });

        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('border-blue-500', 'bg-blue-50');
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-blue-500', 'bg-blue-50');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updateFileName();
            }
        });

        fileInput.addEventListener('change', updateFileName);

        function updateFileName() {
            if (fileInput.files.length) {
                fileName.textContent = 'File terpilih: ' + fileInput.files[0].name;
            } else {
                fileName.textContent = '';
            }
        }
    </script>
</body>
</html>
