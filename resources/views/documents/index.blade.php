<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Dokumen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .container {
            margin-top: 50px;
        }

        .folder-list {
            list-style-type: none;
            padding-left: 20px;
        }

        .folder-item {
            margin-bottom: 10px;
        }

        .folder-title {
            font-weight: bold;
            cursor: pointer;
        }

        .document-item {
            padding-left: 20px;
            margin-bottom: 5px;
        }

        .folder-content {
            display: block; /* Tampilkan secara default */
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Daftar Dokumen</h2>

        <a href="{{ route('documents.create') }}" class="btn btn-success mb-3">Upload File</a>
        {{-- <a href="{{ route('documents.createFolderForm') }}" class="btn btn-info mb-3">Buat Folder</a> --}}

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="document-structure">
            @include('documents.folder-tree', ['folders' => $foldersWithDocuments])
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const folderTitles = document.querySelectorAll('.folder-title');
            folderTitles.forEach(title => {
                title.addEventListener('click', function() {
                    const content = this.nextElementSibling;
                    if (content) {
                        content.style.display = content.style.display === 'none' ? 'block' : 'none';
                    }
                });
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
