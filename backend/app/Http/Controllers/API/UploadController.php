<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class UploadController extends Controller
{
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120', // 5MB max
            'folder' => 'string|nullable',
        ]);

        try {
            $image = $request->file('image');
            $folder = $request->input('folder', 'general');
            
            // Generate unique filename
            $filename = Str::uuid() . '.' . $image->getClientOriginalExtension();
            $path = "uploads/{$folder}/" . date('Y/m/d');
            
            // Create directory if it doesn't exist
            if (!Storage::disk('public')->exists($path)) {
                Storage::disk('public')->makeDirectory($path);
            }
            
            $fullPath = $path . '/' . $filename;
            
            // Resize and optimize image
            $img = Image::make($image->getRealPath());
            
            // Resize if too large
            if ($img->width() > 1920 || $img->height() > 1080) {
                $img->resize(1920, 1080, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }
            
            // Save optimized image
            $img->save(storage_path('app/public/' . $fullPath), 85);
            
            $url = Storage::disk('public')->url($fullPath);
            
            return response()->json([
                'success' => true,
                'message' => 'Image uploaded successfully',
                'data' => [
                    'id' => Str::uuid(),
                    'filename' => $filename,
                    'path' => $fullPath,
                    'url' => $url,
                    'size' => Storage::disk('public')->size($fullPath),
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function uploadMultipleImages(Request $request)
    {
        $request->validate([
            'images' => 'required|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
            'folder' => 'string|nullable',
        ]);

        try {
            $uploadedImages = [];
            $folder = $request->input('folder', 'general');
            
            foreach ($request->file('images') as $image) {
                $filename = Str::uuid() . '.' . $image->getClientOriginalExtension();
                $path = "uploads/{$folder}/" . date('Y/m/d');
                
                if (!Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->makeDirectory($path);
                }
                
                $fullPath = $path . '/' . $filename;
                
                $img = Image::make($image->getRealPath());
                
                if ($img->width() > 1920 || $img->height() > 1080) {
                    $img->resize(1920, 1080, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
                
                $img->save(storage_path('app/public/' . $fullPath), 85);
                
                $uploadedImages[] = [
                    'id' => Str::uuid(),
                    'filename' => $filename,
                    'path' => $fullPath,
                    'url' => Storage::disk('public')->url($fullPath),
                    'size' => Storage::disk('public')->size($fullPath),
                ];
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Images uploaded successfully',
                'data' => $uploadedImages
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload images',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteImage(Request $request)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        try {
            $path = $request->input('path');
            
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Image deleted successfully'
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Image not found'
            ], 404);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete image',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
