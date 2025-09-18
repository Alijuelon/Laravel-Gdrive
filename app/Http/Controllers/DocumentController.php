<?php

namespace App\Http\Controllers;

use App\Models\Document; // Menggunakan model Document
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function token()
    {
        $client_id = config('services.google.client_id');
        $client_secret = config('services.google.client_secret');
        $refresh_token = config('services.google.refresh_token');

        try {
            $response = Http::post('https://oauth2.googleapis.com/token', [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token',
            ]);

            $response->throw();

            return $response->json('access_token');
        } catch (\Exception $e) {
            Log::error('Gagal mendapatkan token akses Google: ' . $e->getMessage());
            return null;
        }
    }

    //--------------------

    /**
     * Menampilkan daftar semua file yang diunggah dari database.
     */
    public function index()
    {
        $documents = Document::all();

        // Mengirim data documents ke view
        return view('documents.index', compact('documents'));
    }

    /**
     * Menampilkan form untuk mengunggah file.
     */
    public function create()
    {
        return view('documents.create');
    }

    /**
     * Menyimpan file yang baru diunggah.
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'file_name' => 'required|string|max:255',
        ]);

        $accessToken = $this->token();
        $folderId = config('services.google.folder_id');

        if (!$accessToken) {
            return back()->with('error', 'Gagal mendapatkan token akses. Mohon coba lagi nanti.');
        }

        $file = $request->file('file');
        $originalFileName = $file->getClientOriginalName();
        $filePath = $file->getRealPath();

        $fileMetadata = [
            'name' => $originalFileName,
            'parents' => [$folderId]
        ];

        try {
            $response = Http::withToken($accessToken)
                ->attach(
                    'metadata',
                    json_encode($fileMetadata),
                    'metadata.json',
                    ['Content-Type' => 'application/json; charset=UTF-8']
                )
                ->attach(
                    'data',
                    file_get_contents($filePath),
                    $originalFileName,
                    ['Content-Type' => $file->getMimeType()]
                )
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');

            $response->throw();

            $file_id = $response->json('id');

            $document = new Document;
            $document->file_name = $request->input('file_name');
            $document->name = $originalFileName;
            $document->fileid = $file_id;
            $document->save();

            return back()->with('success', 'File berhasil diunggah ke Google Drive!');
        } catch (\Exception $e) {
            Log::error('Gagal mengunggah file ke Google Drive: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengunggah file. Detail: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan pratinjau file yang diunggah dari Google Drive.
     */
    public function show($id)
    {
        try {
            $document = Document::findOrFail($id);
            $accessToken = $this->token();

            if (!$accessToken) {
                return back()->with('error', 'Gagal mendapatkan token akses.');
            }

            // URL untuk pratinjau file di Google Drive
            $previewUrl = "https://drive.google.com/file/d/{$document->fileid}/view";

            // Redirect pengguna ke URL pratinjau
            return redirect()->away($previewUrl);
        } catch (\Exception $e) {
            Log::error('Gagal menampilkan pratinjau file: ' . $e->getMessage());
            return back()->with('error', 'File tidak ditemukan atau terjadi kesalahan.');
        }
    }

    /**
     * Mengunduh file dari Google Drive.
     */
    public function download($id)
    {
        try {
            $document = Document::findOrFail($id);
            $accessToken = $this->token();

            if (!$accessToken) {
                return back()->with('error', 'Gagal mendapatkan token akses.');
            }

            // Mengambil konten file dari Google Drive
            $response = Http::withToken($accessToken)
                ->get("https://www.googleapis.com/drive/v3/files/{$document->fileid}?alt=media");

            $response->throw();

            // Mendapatkan ekstensi file dari nama aslinya
            $extension = pathinfo($document->name, PATHINFO_EXTENSION);

            // Nama file untuk unduhan
            $fileName = $document->name;

            // Mengembalikan file sebagai unduhan
            return response()->streamDownload(function () use ($response) {
                echo $response->body();
            }, $fileName, [
                'Content-Type' => $response->header('Content-Type'),
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);

        } catch (\Exception $e) {
            Log::error('Gagal mengunduh file: ' . $e->getMessage());
            return back()->with('error', 'File tidak ditemukan atau terjadi kesalahan saat mengunduh.');
        }
    }

    /**
     * Menghapus file dari Google Drive dan database.
     */
    public function destroy($id)
    {
        try {
            $document = Document::findOrFail($id);
            $accessToken = $this->token();

            if (!$accessToken) {
                return back()->with('error', 'Gagal mendapatkan token akses.');
            }

            // Hapus file dari Google Drive
            $response = Http::withToken($accessToken)
                ->delete("https://www.googleapis.com/drive/v3/files/{$document->fileid}");

            $response->throw();

            // Hapus record dari database
            $document->delete();

            return back()->with('success', 'File berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Gagal menghapus file: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menghapus file. Detail: ' . $e->getMessage());
        }
    }
}
