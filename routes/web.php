<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\ScheduleController;
use App\Models\DocumentType; 
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Роуты авторизации от Breeze (логин, регистрация, сброс пароля)
require __DIR__.'/auth.php';
require __DIR__.'/survey-and-suggestions.php';

Route::middleware(['auth'])->group(function () {

    // Главная страница
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Профиль (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Загрузка аватарки
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    
    // Таблица расписаний экзаменов
    Route::get('/schedules/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    // ПАНЕЛЬ КУРАТОРА
    Route::middleware('role:curator')->prefix('curator')->group(function () {
        Route::get('/students', [StudentProfileController::class, 'index'])->name('curator.students.index');
        Route::get('/students/{user}/edit', [StudentProfileController::class, 'edit'])->name('curator.students.edit');
        Route::put('/students/{user}', [StudentProfileController::class, 'update'])->name('curator.students.update');
    });

    // ПАНЕЛЬ СТАРШИНЫ
    Route::middleware('role:sergeant')->prefix('sergeant')->group(function () {
        Route::get('/avatars', [AvatarModerationController::class, 'index'])->name('sergeant.avatars.index');
        Route::post('/avatars/{user}/approve', [AvatarModerationController::class, 'approve'])->name('sergeant.avatars.approve');
        Route::post('/avatars/{user}/reject', [AvatarModerationController::class, 'reject'])->name('sergeant.avatars.reject');
    });

    // =========================================================
    // ЗАЯВКИ НА СПРАВКИ (ТВОЯ ЗОНА ОТВЕТСТВЕННОСТИ)
    // =========================================================
    
    // Временные роуты, чтобы ты могла проверить верстку. 
    // Когда напарница напишет StudentRequestController, она заменит их на:
    // Route::get('/student/requests', [StudentRequestController::class, 'index'])->name('student.requests.index');
    
    Route::prefix('student/requests')->name('student.requests.')->group(function () {
        
        // Список заявок
        Route::get('/', function () {
            // Пока передаем пустую коллекцию, чтобы вьюшка не падала
            return view('student.requests.index', ['requests' => collect([])]); 
        })->name('index');
        
        // Форма создания
        Route::get('/create', function () {
            $documentTypes = collect([
                (object)['id' => 1, 'name' => 'Справка об обучении (общая)', 'processing_time' => 3],
                (object)['id' => 2, 'name' => 'Справка для военкомата', 'processing_time' => 5],
            ]);
            return view('student.requests.create', compact('documentTypes'));
        })->name('create');
        
                // ВРЕМЕННЫЙ POST-роут для проверки кнопки "Отправить"
        // Напарница потом заменит его на [StudentRequestController::class, 'store']
        Route::post('/', function (\Illuminate\Http\Request $request) {
            // Валидация (как в ТЗ)
            $validated = $request->validate([
                'doc_type_id' => 'required',
                'quantity' => 'required|integer|between:1,5',
                'format' => 'required|in:pdf,paper',
                'comment' => 'required_if:is_urgent,1|nullable|string',
            ], [
                'quantity.between' => 'Количество должно быть от 1 до 5.',
                'comment.required_if' => 'Комментарий обязателен, если заявка срочная.',
            ]);

            // Просто выводим результат, чтобы ты увидела, что данные дошли
            return back()->with('success', 'Ура! Форма работает. Данные: ' . json_encode($validated, JSON_UNESCAPED_UNICODE));
        })->name('store');
        // Здесь потом напарница добавит POST-роут для сохранения (store)
    });

});