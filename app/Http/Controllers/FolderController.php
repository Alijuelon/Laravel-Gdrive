<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FolderController extends Controller
{
    protected function token()
    {
        $client_id = config('services.google.client_id');
        $client_secret = config('services.google.client_secret');
        $refresh_token = config('services.google.refresh_token');

        //         dd([
        //     'client_id'     => config('services.google.client_id'),
        //     'client_secret' => config('services.google.client_secret'),
        //     'refresh_token' => config('services.google.refresh_token'),
        // ]);

        try {
            $response = Http::post('https://oauth2.googleapis.com/token', [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token',
            ]);

            Log::info('Google token response: ' . $response->body());
            $response->throw();
            $accessToken = $response->json('access_token');
            $expiresIn = $response->json('expires_in');
            cache()->put('google_drive_access_token', $accessToken, now()->addSeconds($expiresIn - 300));
            return $accessToken;
        } catch (\Exception $e) {
            Log::error('Gagal mendapatkan token akses Google: ' . $e->getMessage());
            return null;
        }
    }

    public function createFolderForm()
    {
        $folders = $this->listFoldersRecursive();
        return view('documents.create-folder', compact('folders'));
    }

    public function listFoldersRecursive($parentId = null, $prefix = '')
    {
        $folders = Folder::where('parent_id', $parentId)->get();
        $result = [];

        foreach ($folders as $folder) {
            $result[] = [
                'id' => $folder->folder_id,
                'name' => $prefix . $folder->name,
            ];

            $children = $this->listFoldersRecursive($folder->folder_id, $prefix . $folder->name . '/');
            $result = array_merge($result, $children);
        }

        return $result;
    }

    public function createFolderStructure(Request $request)
    {
        $request->validate([
            'folder_name' => 'required|string',
            'parent_folder' => 'nullable|string',
        ]);

        $folderName = trim($request->input('folder_name'));
        $parentFolderId = $request->input('parent_folder');

        $existingFolder = Folder::where('name', $folderName)->where('parent_id', $parentFolderId)->first();

        if ($existingFolder) {
            return back()->with('error', 'Gagal membuat folder. Nama folder sudah ada di dalam folder induk yang dipilih.');
        }

        $newFolderId = $this->createFolder($folderName, $parentFolderId);

        if (!$newFolderId) {
            return back()->with('error', 'Gagal membuat folder baru.');
        }

        $folder = new Folder;
        $folder->name = $folderName;
        $folder->folder_id = $newFolderId;
        $folder->parent_id = $parentFolderId;
        $folder->save();

        return back()->with('success', 'Folder "' . $folderName . '" berhasil dibuat dan disimpan!');
    }

    protected function createFolder($folderName, $parentId = null)

    {

        $accessToken = $this->token();

        if (!$accessToken) {

            return null;
        }



        $folderMetadata = [

            'name' => $folderName,

            'mimeType' => 'application/vnd.google-apps.folder'

        ];



        if ($parentId) {

            $folderMetadata['parents'] = [$parentId];
        }



        try {

            $response = Http::withToken($accessToken)

                ->post('https://www.googleapis.com/drive/v3/files', $folderMetadata);



            $response->throw();

            return $response->json('id');
        } catch (\Exception $e) {

            Log::error('Gagal membuat folder di Google Drive: ' . $e->getMessage());

            return null;
        }
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'folder_name' => 'required|string',
        ]);

        try {
            $folder = Folder::findOrFail($id);
            $accessToken = $this->token();
            if (!$accessToken) {
                return back()->with('error', 'Gagal mendapatkan token akses.');
            }

            // Update folder di Google Drive
            $response = Http::withToken($accessToken)
                ->patch("https://www.googleapis.com/drive/v3/files/{$folder->folder_id}", [
                    'name' => $request->input('folder_name')
                ]);

            $response->throw();

            // Update nama folder di database
            $folder->name = $request->input('folder_name');
            $folder->save();

            return back()->with('success', 'Nama folder berhasil diperbarui.');
        } catch (\Exception $e) {
        //  Log::error('Gagal memperbarui folder: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat memperbarui folder. Detail: ' . $e->getMessage());
        }
    }
    public function destroy($id)
    {
        try {
            $folder = Folder::findOrFail($id);
            $accessToken = $this->token();
            if (!$accessToken) {
                return back()->with('error', 'Gagal mendapatkan token akses.');
            }

            // Hapus folder dari Google Drive
            Http::withToken($accessToken)
                ->delete("https://www.googleapis.com/drive/v3/files/{$folder->folder_id}")
                ->throw();

            // Hapus record dari database
            $folder->delete();

            return back()->with('success', 'Folder berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Gagal menghapus folder: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menghapus folder. Detail: ' . $e->getMessage());
        }
    }
}
