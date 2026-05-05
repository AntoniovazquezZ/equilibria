<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BodyMeasurementController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CalorieController;
use App\Http\Controllers\ChoreController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnglishTutorController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TranscriptionController;
use App\Http\Controllers\TtsController;
use App\Http\Controllers\VideoComposerController;
use App\Http\Controllers\VideoImportController;
use App\Http\Controllers\WhatsAppAudioController;
use App\Http\Controllers\YouTubeDownloadController;
use App\Http\Controllers\YouTubeResearchController;
use App\Http\Controllers\NicheSearchController;
use App\Http\Controllers\ScriptController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

// WhatsApp Audio Webhook (no auth required - Twilio calls this)
Route::post('/webhook/whatsapp/audio', [WhatsAppAudioController::class, 'webhook'])->name('whatsapp.audio.webhook');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Accounts
    Route::resource('accounts', AccountController::class)->except(['create', 'show', 'edit']);

    // Expenses (gastos)
    Route::resource('expenses', ExpenseController::class)->except(['create', 'show', 'edit']);

    // All Transactions (combined income and expenses)
    Route::get('/transactions', [TransactionController::class, 'allTransactions'])->name('transactions.all');

    // Income (ingresos) - usando TransactionController
    Route::resource('income', TransactionController::class)->except(['create', 'show', 'edit']);

    // Recurring Rules (delete)
    Route::delete('/api/recurring-rules/{id}', function($id) {
        $rule = \App\Models\RecurringRule::findOrFail($id);

        // Check ownership
        if ($rule->user_id !== auth()->id()) {
            abort(403);
        }

        $rule->delete();

        return redirect()->route('income.index');
    });

    // Budgets
    Route::resource('budgets', BudgetController::class)->except(['create', 'show', 'edit']);

    // Goals
    Route::resource('goals', GoalController::class)->except(['create', 'show', 'edit']);

    // Transcriptions
    Route::get('/transcriptions', [TranscriptionController::class, 'index'])->name('transcriptions.index');
    Route::post('/transcriptions', [TranscriptionController::class, 'store'])->name('transcriptions.store');
    Route::delete('/transcriptions/{id}', [TranscriptionController::class, 'destroy'])->name('transcriptions.destroy');

    // Journal
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
    Route::put('/journal/{id}', [JournalController::class, 'update'])->name('journal.update');
    Route::post('/journal/{id}/favorite', [JournalController::class, 'toggleFavorite'])->name('journal.favorite');
    Route::delete('/journal/{id}', [JournalController::class, 'destroy'])->name('journal.destroy');

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{id}', [TaskController::class, 'update'])->name('tasks.update');
    Route::post('/tasks/{id}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Chores (Quehaceres)
    Route::get('/chores', [ChoreController::class, 'index'])->name('chores.index');
    Route::post('/chores', [ChoreController::class, 'store'])->name('chores.store');
    Route::post('/chores/{id}/toggle', [ChoreController::class, 'toggle'])->name('chores.toggle');
    Route::delete('/chores/{id}', [ChoreController::class, 'destroy'])->name('chores.destroy');
    Route::post('/chores/template/delete', [ChoreController::class, 'destroyTemplate'])->name('chores.destroyTemplate');
    Route::post('/chores/create-today', [ChoreController::class, 'createToday'])->name('chores.createToday');

    // Exercises (Ejercicios)
    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::post('/exercises', [ExerciseController::class, 'store'])->name('exercises.store');
    Route::put('/exercises/{id}', [ExerciseController::class, 'update'])->name('exercises.update');
    Route::delete('/exercises/{id}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');
    Route::post('/exercises/{id}/log', [ExerciseController::class, 'logExercise'])->name('exercises.log');
    Route::get('/exercises/{id}/logs', [ExerciseController::class, 'getLogs'])->name('exercises.getLogs');
    Route::put('/exercises/{exerciseId}/logs/{logId}', [ExerciseController::class, 'updateLog'])->name('exercises.updateLog');
    Route::delete('/exercises/{exerciseId}/logs/{logId}', [ExerciseController::class, 'deleteLog'])->name('exercises.deleteLog');

    // TTS (Text-to-Speech)
    Route::get('/tts', [TtsController::class, 'index'])->name('tts.index');
    Route::post('/tts/generate', [TtsController::class, 'generate'])->name('tts.generate');
    Route::post('/tts/generate-script', [TtsController::class, 'generateScript'])->name('tts.generateScript');
    Route::delete('/tts/{id}', [TtsController::class, 'destroy'])->name('tts.destroy');

    // Video Composer
    Route::get('/video-composer', [VideoComposerController::class, 'index'])->name('video-composer.index');
    Route::post('/video-composer/store', [VideoComposerController::class, 'store'])->name('video-composer.store');
    Route::get('/video-composer/{id}/status', [VideoComposerController::class, 'status'])->name('video-composer.status');
    Route::delete('/video-composer/{id}', [VideoComposerController::class, 'destroy'])->name('video-composer.destroy');

    // Calories
    Route::get('/calories', [CalorieController::class, 'index'])->name('calories.index');
    // Foods
    Route::post('/calories/foods', [CalorieController::class, 'storeFood'])->name('calories.storeFood');
    Route::put('/calories/foods/{id}', [CalorieController::class, 'updateFood'])->name('calories.updateFood');
    Route::delete('/calories/foods/{id}', [CalorieController::class, 'destroyFood'])->name('calories.destroyFood');
    Route::post('/calories/foods/{id}/favorite', [CalorieController::class, 'toggleFavoriteFood'])->name('calories.toggleFavoriteFood');
    // Daily Entries
    Route::post('/calories/entries', [CalorieController::class, 'storeDailyEntry'])->name('calories.storeDailyEntry');
    Route::put('/calories/entries/{id}', [CalorieController::class, 'updateDailyEntry'])->name('calories.updateDailyEntry');
    Route::delete('/calories/entries/{id}', [CalorieController::class, 'destroyDailyEntry'])->name('calories.destroyDailyEntry');
    // Goals
    Route::post('/calories/goals', [CalorieController::class, 'storeGoal'])->name('calories.storeGoal');
    Route::put('/calories/goals/{id}', [CalorieController::class, 'updateGoal'])->name('calories.updateGoal');
    // Meal Plans (AI)
    Route::post('/calories/meal-plans/generate', [CalorieController::class, 'generateMealPlan'])->name('calories.generateMealPlan');
    Route::get('/calories/meal-plans', [CalorieController::class, 'getMealPlans'])->name('calories.getMealPlans');
    Route::delete('/calories/meal-plans/{id}', [CalorieController::class, 'deleteMealPlan'])->name('calories.deleteMealPlan');
    // Diet Optimizer (AI)
    Route::post('/calories/optimize-diet', [CalorieController::class, 'optimizeDiet'])->name('calories.optimizeDiet');
    // Diet Plans
    Route::get('/calories/diet-plans', [CalorieController::class, 'getDietPlans'])->name('calories.getDietPlans');
    Route::post('/calories/diet-plans', [CalorieController::class, 'storeDietPlan'])->name('calories.storeDietPlan');
    Route::post('/calories/diet-plans/{id}/activate', [CalorieController::class, 'setActiveDietPlan'])->name('calories.setActiveDietPlan');
    Route::delete('/calories/diet-plans/{id}', [CalorieController::class, 'deleteDietPlan'])->name('calories.deleteDietPlan');

    // Body Measurements
    Route::get('/body-measurements', [BodyMeasurementController::class, 'index'])->name('body-measurements.index');
    Route::post('/body-measurements', [BodyMeasurementController::class, 'store'])->name('body-measurements.store');
    Route::put('/body-measurements/{bodyMeasurement}', [BodyMeasurementController::class, 'update'])->name('body-measurements.update');
    Route::delete('/body-measurements/{bodyMeasurement}', [BodyMeasurementController::class, 'destroy'])->name('body-measurements.destroy');

    // English Tutor
    Route::get('/english-tutor', [EnglishTutorController::class, 'index'])->name('english-tutor.index');
    Route::post('/english-tutor/token', [EnglishTutorController::class, 'generateToken'])->name('english-tutor.token');
    Route::post('/english-tutor/tts', [EnglishTutorController::class, 'generateTTS'])->name('english-tutor.tts');
    Route::post('/english-tutor/cleanup-sessions', [EnglishTutorController::class, 'cleanupSessions'])->name('english-tutor.cleanup-sessions');
    Route::post('/english-tutor/{sessionId}/end', [EnglishTutorController::class, 'endSession'])->name('english-tutor.end');
    Route::post('/english-tutor/{sessionId}/save-turn', [EnglishTutorController::class, 'saveTurn'])->name('english-tutor.saveTurn');
    Route::post('/english-tutor/{sessionId}/turn', [EnglishTutorController::class, 'getTutorResponse'])->name('english-tutor.turn');
    Route::post('/english-tutor/{sessionId}/turn/{turnId}/feedback', [EnglishTutorController::class, 'saveFeedback'])->name('english-tutor.saveFeedback');
    Route::post('/english-tutor/{sessionId}/analytic', [EnglishTutorController::class, 'saveAnalytic'])->name('english-tutor.saveAnalytic');
    Route::get('/english-tutor/{sessionId}', [EnglishTutorController::class, 'getSession'])->name('english-tutor.getSession');
    Route::put('/english-tutor/{sessionId}/mode', [EnglishTutorController::class, 'updateMode'])->name('english-tutor.updateMode');

    // YouTube Downloads
    Route::get('/youtube-downloads', [YouTubeDownloadController::class, 'index'])->name('youtube-downloads.index');
    Route::post('/youtube-downloads', [YouTubeDownloadController::class, 'store'])->name('youtube-downloads.store');
    Route::delete('/youtube-downloads/{youtubeDownload}', [YouTubeDownloadController::class, 'destroy'])->name('youtube-downloads.destroy');

    // Video Imports
    Route::get('/video-imports', [VideoImportController::class, 'index'])->name('video-imports.index');
    Route::post('/video-imports/import', [VideoImportController::class, 'import'])->name('video-imports.import');
    Route::post('/video-imports/{videoImport}/download', [VideoImportController::class, 'download'])->name('video-imports.download');
    Route::post('/video-imports/bulk-delete', [VideoImportController::class, 'bulkDelete'])->name('video-imports.bulk-delete');
    Route::delete('/video-imports/{videoImport}', [VideoImportController::class, 'destroy'])->name('video-imports.destroy');

    // YouTube Research
    Route::get('/youtube-research', [YouTubeResearchController::class, 'index'])->name('youtube-research.index');
    Route::post('/youtube-research/search', [YouTubeResearchController::class, 'search'])->name('youtube-research.search');
    Route::get('/youtube-research/{research}', [YouTubeResearchController::class, 'show'])->name('youtube-research.show');
    Route::delete('/youtube-research/{research}', [YouTubeResearchController::class, 'destroy'])->name('youtube-research.destroy');

    // Niche Search (Viralyt-style)
    Route::get('/niche-search', [NicheSearchController::class, 'index'])->name('niche-search.index');
    Route::post('/api/niche-search/keywords', [NicheSearchController::class, 'generateKeywords'])->name('niche-search.keywords');
    Route::post('/api/niche-search/search', [NicheSearchController::class, 'search'])->name('niche-search.search');
    Route::get('/api/niche-search/video/{id}', [NicheSearchController::class, 'videoDetails'])->name('niche-search.video');
    Route::get('/api/niche-search/channel/{id}', [NicheSearchController::class, 'channelAnalytics'])->name('niche-search.channel');
    Route::post('/api/niche-search/panels', [NicheSearchController::class, 'storePanel'])->name('niche-search.panels.store');
    Route::get('/api/niche-search/panels', [NicheSearchController::class, 'listPanels'])->name('niche-search.panels.index');
    Route::delete('/api/niche-search/panels/{id}', [NicheSearchController::class, 'deletePanel'])->name('niche-search.panels.destroy');
    Route::post('/api/niche-search/save-video', [NicheSearchController::class, 'saveVideo'])->name('niche-search.save-video');
    Route::get('/api/niche-search/saved-videos', [NicheSearchController::class, 'savedVideos'])->name('niche-search.saved-videos');
    Route::post('/api/niche-search/analyze', [NicheSearchController::class, 'analyze'])->name('niche-search.analyze');

    // Scripts
    Route::get('/scripts', [ScriptController::class, 'index'])->name('scripts.index');
    Route::post('/scripts/generate', [ScriptController::class, 'generate'])->name('scripts.generate');
    Route::post('/scripts', [ScriptController::class, 'store'])->name('scripts.store');
    Route::put('/scripts/{id}', [ScriptController::class, 'update'])->name('scripts.update');
    Route::post('/scripts/{id}/toggle-used', [ScriptController::class, 'toggleUsed'])->name('scripts.toggleUsed');
    Route::delete('/scripts/{id}', [ScriptController::class, 'destroy'])->name('scripts.destroy');
});
