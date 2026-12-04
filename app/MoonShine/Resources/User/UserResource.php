<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\User;

use App\Mail\ExpertAccountCreated;
use App\Models\Role;
use App\Models\User;
use App\MoonShine\Resources\User\Pages\UserDetailPage;
use App\MoonShine\Resources\User\Pages\UserFormPage;
use App\MoonShine\Resources\User\Pages\UserIndexPage;
use Illuminate\Database\ConfigurationUrlParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\DependencyInjection\FieldsContract;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\PageType;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * @extends ModelResource<User, UserIndexPage, UserFormPage, UserDetailPage>
 */
class UserResource extends ModelResource
{
    protected string $model = User::class;

    protected bool $withPolicy = true;

    protected string $title = 'Пользователи';

    protected ?PageType $redirectAfterSave = PageType::INDEX;

    /**
     * @param  DataWrapperContract<User>  $item
     * @return DataWrapperContract<User>
     */
    public function save(DataWrapperContract $item, ?FieldsContract $fields = null): DataWrapperContract
    {
        $user = $item->getOriginal();
        abort_if($user->exists, 403);
        Gate::authorize('create', User::class);

        $mailer = config('mail.default');
        $settings = config('mail.mailers.'.$mailer, []);
        $transport = isset($settings['url'])
            ? (new ConfigurationUrlParser)->parseConfiguration($settings)['driver'] ?? null
            : ($settings['transport'] ?? null);
        if (! in_array($transport, ['smtp', 'sendmail', 'mailgun', 'ses', 'ses-v2', 'postmark', 'resend'], true)
            && ! ($transport === 'array' && app()->runningUnitTests())) {
            throw ValidationException::withMessages([
                'email' => 'Для отправки пароля настройте почтовый транспорт, например SMTP.',
            ]);
        }

        $roleId = Role::query()->where('name', 'expert')->value('id');
        if ($roleId === null) {
            throw ValidationException::withMessages(['email' => 'Роль эксперта не настроена.']);
        }

        $password = Str::random(32);

        return DB::transaction(function () use ($item, $user, $roleId, $password, $mailer): DataWrapperContract {
            $user->role_id = $roleId;
            $user->password = $password;
            $saved = parent::save($item);

            try {
                Mail::mailer($mailer)->to($user->email)->send(new ExpertAccountCreated($password));
            } catch (TransportExceptionInterface) {
                throw ValidationException::withMessages([
                    'email' => 'Не удалось отправить пароль. Эксперт не создан. Проверьте настройки почты и повторите попытку.',
                ]);
            }

            return $saved;
        });
    }

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            UserIndexPage::class,
            UserFormPage::class,
            UserDetailPage::class,
        ];
    }
}
