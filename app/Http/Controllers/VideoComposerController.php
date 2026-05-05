<?php

namespace App\Http\Controllers;

use App\Models\VideoComposition;
use App\Jobs\ProcessVideoComposition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class VideoComposerController extends Controller
{
    public function index(Request $request)
    {
        $compositions = VideoComposition::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return Inertia::render('VideoComposer/Index', [
            'compositions' => $compositions,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'template' => 'required|json',
            'audio' => 'required|file|mimes:mp3,wav,ogg,aac|max:51200',
            'image' => 'required|file|mimes:jpg,jpeg,png|max:10240',
            'srt' => 'nullable|file|max:1024',
        ]);

        // Validate SRT file extension manually
        if ($request->hasFile('srt')) {
            $srtExtension = $request->file('srt')->getClientOriginalExtension();
            if (strtolower($srtExtension) !== 'srt') {
                return response()->json([
                    'message' => 'El archivo de subtítulos debe tener extensión .srt',
                    'errors' => ['srt' => ['El archivo de subtítulos debe tener extensión .srt']]
                ], 422);
            }
        }

        $user = $request->user();
        $template = json_decode($request->template, true);

        // Upload assets
        $uploadedAssets = [];

        if ($request->hasFile('audio')) {
            $audioPath = $request->file('audio')->store('video-assets', 'public');
            $uploadedAssets['audio'] = $audioPath;
        }

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('video-assets', 'public');
            $uploadedAssets['image'] = $imagePath;
        }

        if ($request->hasFile('srt')) {
            $srtPath = $request->file('srt')->store('video-assets', 'public');
            $uploadedAssets['srt'] = $srtPath;
        }

        // Create composition
        $composition = VideoComposition::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'template' => $template,
            'assets' => $uploadedAssets,
            'status' => 'pending',
        ]);

        // Dispatch job
        ProcessVideoComposition::dispatch($composition);

        return response()->json([
            'success' => true,
            'composition' => $composition,
        ]);
    }

    public function status(Request $request, $id)
    {
        $composition = VideoComposition::where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'composition' => $composition,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $composition = VideoComposition::where('user_id', $request->user()->id)
            ->findOrFail($id);

        // Delete associated files
        if ($composition->output_path) {
            Storage::disk('public')->delete($composition->output_path);
        }

        if ($composition->assets) {
            foreach ($composition->assets as $assetPath) {
                Storage::disk('public')->delete($assetPath);
            }
        }

        $composition->delete();

        return redirect()->back();
    }
}
