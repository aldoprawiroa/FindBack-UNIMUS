<?php

namespace App\Http\Controllers;

use App\Models\FoundItem;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FoundItemPhotoController extends Controller
{
    public function __invoke(Request $request, FoundItem $foundItem): Response|StreamedResponse
    {
        abort_unless($foundItem->canViewPhoto($request->user()), 403);

        if (filled($foundItem->photo_path) && Storage::disk('local')->exists($foundItem->photo_path)) {
            return Storage::disk('local')->response($foundItem->photo_path, null, [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response($this->placeholderSvg(), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function placeholderSvg(): string
    {
        return <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400" viewBox="0 0 640 400" role="img" aria-label="Foto barang belum tersedia">
  <rect width="640" height="400" fill="#f1f5f9"/>
  <rect x="24" y="24" width="592" height="352" rx="16" fill="#ffffff" stroke="#cbd5e1" stroke-width="2" stroke-dasharray="8 6"/>
  <g fill="none" stroke="#64748b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
    <rect x="260" y="118" width="120" height="86" rx="10"/>
    <circle cx="296" cy="148" r="10"/>
    <path d="M268 196l34-34 24 22 18-16 28 28"/>
  </g>
  <text x="320" y="244" text-anchor="middle" font-family="sans-serif" font-size="20" font-weight="600" fill="#334155">Foto Barang Belum Tersedia</text>
  <text x="320" y="272" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#64748b">FindBack UNIMUS</text>
</svg>
SVG;
    }
}
