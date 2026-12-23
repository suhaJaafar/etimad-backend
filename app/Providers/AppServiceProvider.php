<?php

namespace App\Providers;

use App\Enums\Guard;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentAnalysis\DocumentAnalyzer;
use App\Services\DocumentAnalysis\FakeDocumentAnalyzer;
use App\Services\DocumentAnalysis\OllamaDocumentAnalyzer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Who checks the uploaded documents: the Ollama model when DOCUMENT_ANALYZER=ollama, otherwise the fake (local, tests).
        $this->app->bind(DocumentAnalyzer::class, fn () => config('services.document_analyzer.driver') === 'ollama' ? $this->app->make(OllamaDocumentAnalyzer::class) : new FakeDocumentAnalyzer);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Polymorphic columns, such as activity_log.causer_type, store these aliases instead of class names.
        Relation::enforceMorphMap([
            'admin' => Admin::class,
            'application' => Application::class,
            'application_document' => ApplicationDocument::class,
            'application_document_file' => ApplicationDocumentFile::class,
            'document_type' => DocumentType::class,
            'governorate' => Governorate::class,
            'inspection' => Inspection::class,
            'inspection_photo' => InspectionPhoto::class,
            'role' => Role::class,
            'user' => User::class,
        ]);

        // Locked roles (Super Admin) pass every permission check.
        Gate::after(function (Authorizable $account): ?bool {
            if ($account instanceof Admin || $account instanceof User) {
                return $account->roles->contains('is_locked', true) ?: null;
            }

            return null;
        });

        // A deactivated account can't use any token, so it can't sign in until it is activated again.
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid && ($token->tokenable?->is_active ?? true),
        );

        // The API renders no pages: reset links point at the frontend's reset-password page of the account's guard.
        ResetPassword::createUrlUsing(function (Admin|User $account, string $token): string {
            $query = http_build_query(['token' => $token, 'email' => $account->getEmailForPasswordReset()]);

            return rtrim(config('app.frontend_url'), '/').Guard::of($account)->resetPasswordPath().'?'.$query;
        });

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // A non-numeric id is a 404, not a PostgreSQL type error.
        Route::pattern('id', '[0-9]+');
        Route::pattern('documentId', '[0-9]+');
        Route::pattern('fileId', '[0-9]+');
        Route::pattern('photoId', '[0-9]+');

        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
