<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unggah Dokumen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .form-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="form-container">
            <h2>Buat Struktur Folder</h2>
            <a href="{{ route('documents.index') }}" class="btn btn-warning mb-3">List Dokumen</a>
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="{{ route('folders.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="parent_folder" class="form-label">Pilih Folder Induk (Opsional)</label>
                    <select class="form-control" id="parent_folder" name="parent_folder">
                        <option value="">Folder Induk Baru (Root)</option>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder['id'] }}">{{ $folder['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="folder_name" class="form-label">Nama Folder Baru</label>
                    <input type="text" class="form-control" id="folder_name" name="folder_name"
                        placeholder="Contoh: Arsip" required>
                </div>

                <button type="submit" class="btn btn-primary">Buat Folder</button>
            </form>
        </div>
        <hr>
        <div class="form-container">

            <h2 class="text-center mb-4">Unggah Dokumen Baru</h2>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Periksa kembali kesalahan berikut:
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="folderid" class="form-label">Pilih Folder Tujuan</label>
                    <select name="folderid" id="folderid" class="form-control" required>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder['id'] }}">{{ $folder['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="file_name" class="form-label">Nama Dokumen</label>
                    <input type="text" class="form-control @error('file_name') is-invalid @enderror" id="file_name"
                        name="file_name" value="{{ old('file_name') }}" placeholder="Contoh: Laporan Keuangan 2024">
                    @error('file_name')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="file" class="form-label">Pilih Dokumen</label>
                    <input class="form-control @error('file') is-invalid @enderror" type="file" id="file"
                        name="file">
                    <div class="form-text">Format yang diperbolehkan: PDF, DOC, DOCX, XLSX, dsb.</div>
                    @error('file')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">Unggah Dokumen</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
