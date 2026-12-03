# Подробнее про сервисы

Сервисы это не встроенный функционал в Laravel, но их используют для того чтобы скрыть корневую логику приложения 
от контроллера и вынести её в отдельный класс (Сервис)

К примеру вместо того чтобы проводить валидацию данных в контроллере, можно создать отдельный сервис и вынести логику валидации в нём.
В контроллере лишь останется вызвать методы нашего класса (сервиса) и передать аргументы если нужно.

Пример сервиса:
```php
    // app/Services/AvatarService.php
    namespace App\Services;

    use App\Models\User;
    use Illuminate\Http\UploadedFile;
    use Illuminate\Support\Facades\Storage;

    class AvatarService
    {
        public function updateAvatar(User $user, UploadedFile $file): void
        {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $path = $file->store('avatars', 'public');
            $status = $user->role === 'sergeant' ? 'approved' : 'pending';

            $user->update([
                'avatar_path' => $path,
                'avatar_status' => $status,
            ]);
        }
    }
```
*Пример сгенерирован ИИ: самое главное чтобы поняли основную логику*

Также вовсе необязательно создавать экземпляр класса, можно вызвать методы напрямую 
```php
AvatarService::updateAvatar(/* $name */, /* $file */);
```
**В чем отличия *service* и *provider*?**
Между ними может возникнуть путаница так как они довольно схожи. Только провайдер настраивает окружение перед запуском
нашего проекта и всё. Туда не выносят дополнительную логику по типу валидацию данных, сохранение медиа в хранилище и т.д.