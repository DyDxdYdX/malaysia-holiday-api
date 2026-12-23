<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\HolidayImportBatchController;
use App\Http\Controllers\Admin\HolidayImportController;
use App\Http\Controllers\Admin\HolidayOverrideController;
use App\Http\Controllers\Admin\HolidaySourceController;
use App\Http\Controllers\Admin\SchoolHolidayController;
use App\Http\Controllers\HolidayCalendarController;
use App\Http\Controllers\SitemapController;
use App\Livewire\Admin\AnalyticsDashboard;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayImportBatch;
use App\Models\HolidayOverride;
use App\Models\HolidaySource;
use App\Services\Analytics\AnalyticsDashboardMetrics;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/api/docs', 'api.docs')->name('api.docs');
Route::get('/api/docs.md', function () {
    return response()
        ->view('api.docs-markdown')
        ->header('Content-Type', 'text/markdown; charset=UTF-8');
})->name('api.docs.markdown');
Route::view('/api/playground', 'api.playground')->name('api.playground');
Route::get('/holidays/calendar', HolidayCalendarController::class)
    ->name('holidays.calendar');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('dashboard', function (AnalyticsDashboardMetrics $metrics) {
    $period = request()->query('period') === '30' ? 30 : 7;
    $end = now('UTC')->endOfDay();
    $statuses = Holiday::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

    return view('dashboard', [
        'period' => $period,
        'traffic' => $metrics->snapshot($end->copy()->subDays($period - 1)->startOfDay(), $end, 'day'),
        'statuses' => $statuses,
        'holidayCount' => $statuses->sum(),
        'recentActivity' => AuditLog::query()->with('actor:id,name')->latest()->latest('id')->limit(5)
            ->get(['actor_id', 'action', 'entity_type', 'entity_id', 'created_at']),
        'pendingBatchCount' => HolidayImportBatch::query()->whereIn('status', ['draft', 'parsed', 'review_required', 'approved'])->count(),
        'sourceCount' => HolidaySource::query()->count(),
        'overrideCount' => HolidayOverride::query()->count(),
        'recentBatches' => HolidayImportBatch::query()->with('source')->latest()->limit(6)->get(),
    ]);
})->middleware(['auth', 'verified', 'role:admin'])->name('dashboard');

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('sources', HolidaySourceController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy']);

        Route::get('sources/{source}/import', [HolidayImportController::class, 'create'])
            ->name('sources.import.create');
        Route::get('sources/{source}/import/template', [HolidayImportController::class, 'template'])
            ->name('sources.import.template');
        Route::post('sources/{source}/import', [HolidayImportController::class, 'store'])
            ->name('sources.import.store');
        Route::post('sources/{source}/import/pdf', [HolidayImportController::class, 'extractPdf'])
            ->name('sources.import.pdf');

        Route::get('batches', [HolidayImportBatchController::class, 'index'])
            ->name('batches.index');
        Route::get('batches/{batch}', [HolidayImportBatchController::class, 'show'])
            ->name('batches.show');
        Route::get('batches/{batch}/export-pdf', [HolidayImportBatchController::class, 'exportPdf'])
            ->name('batches.export-pdf');
        Route::post('batches/{batch}/approve-selected', [HolidayImportBatchController::class, 'approveSelected'])
            ->name('batches.approve-selected');
        Route::post('batches/{batch}/publish', [HolidayImportBatchController::class, 'publish'])
            ->name('batches.publish');

        Route::get('holidays/{holiday}/edit', [HolidayController::class, 'edit'])
            ->name('holidays.edit');
        Route::get('holidays/calendar', [HolidayController::class, 'calendar'])
            ->name('holidays.calendar');
        Route::view('holidays', 'admin.holidays.index')
            ->name('holidays.index');
        Route::get('holidays/create', [HolidayController::class, 'create'])
            ->name('holidays.create');
        Route::post('holidays', [HolidayController::class, 'store'])
            ->name('holidays.store');
        Route::put('holidays/{holiday}', [HolidayController::class, 'update'])
            ->name('holidays.update');
        Route::post('holidays/{holiday}/reject', [HolidayController::class, 'reject'])
            ->name('holidays.reject');

        Route::post('school-holidays/publish', [SchoolHolidayController::class, 'publish'])
            ->name('school-holidays.publish');
        Route::resource('school-holidays', SchoolHolidayController::class)
            ->except('show');

        Route::get('overrides', [HolidayOverrideController::class, 'index'])
            ->name('overrides.index');
        Route::get('overrides/create', [HolidayOverrideController::class, 'create'])
            ->name('overrides.create');
        Route::post('overrides', [HolidayOverrideController::class, 'store'])
            ->name('overrides.store');
        Route::get('overrides/{override}/edit', [HolidayOverrideController::class, 'edit'])
            ->name('overrides.edit');
        Route::put('overrides/{override}', [HolidayOverrideController::class, 'update'])
            ->name('overrides.update');
        Route::delete('overrides/{override}', [HolidayOverrideController::class, 'destroy'])
            ->name('overrides.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        Route::get('analytics', AnalyticsDashboard::class)
            ->name('analytics');

    });

require __DIR__.'/settings.php';
