<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PivotViewController;
use App\Http\Controllers\ReflectionController;
use Illuminate\Support\Facades\Route;

// Core Views
Route::get('/', [PivotViewController::class, 'overview'])->name('overview');
Route::get('/pivot', [PivotViewController::class, 'create'])->name('pivot.create');
Route::get('/reflections', [PivotViewController::class, 'index'])->name('reflections.index');

// Dynamic XML Sitemap for Search Engines
Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => route('overview'), 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => route('pivot.create'), 'changefreq' => 'weekly', 'priority' => '0.9'],
        ['loc' => route('reflections.index'), 'changefreq' => 'weekly', 'priority' => '0.7'],
    ];

    $lastmod = now()->toAtomString();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

    foreach ($urls as $item) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e($item['loc'])."</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$item['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$item['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= "</urlset>\n";

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// Authenticated Pivot Actions & Reflection Views
Route::middleware('auth')->group(function (): void {
    Route::post('/pivot', [ReflectionController::class, 'store'])->name('pivot.store');
    Route::get('/reflections/{reflection}/result', [PivotViewController::class, 'result'])->name('pivot.result');
    Route::get('/reflections/{reflection}', [PivotViewController::class, 'show'])->name('reflections.show');
    Route::patch('/reflections/{reflection}/toggle', [ReflectionController::class, 'toggleComplete'])->name('reflections.toggle');
    Route::delete('/reflections', [ReflectionController::class, 'clearAll'])->name('reflections.clear');
});

// Seamless Google Sign-In & Sign-Out
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/pending-pivot', [GoogleAuthController::class, 'savePendingPivot'])->name('pending-pivot');
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::post('/logout', [GoogleAuthController::class, 'logout'])->middleware('auth')->name('logout');
    Route::get('/status', [GoogleAuthController::class, 'status'])->name('status');
});
