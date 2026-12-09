<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\HasLocalizedContent;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'telefon', 'bio', 'obavijesti_status', 'newsletter'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasMedia, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasLocalizedContent, HasRoles, InteractsWithMedia, Notifiable, SoftDeletes;

    public array $translatable = ['bio'];

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\KorisnikVerifikacijaEmaila);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\KorisnikLozinkaLink($token));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile();
        $this->addMediaCollection('avatar_pending')->useDisk('local')->singleFile();
    }

    public function profilNaCekanju(): bool
    {
        return $this->profil_pending_status === 'poslano' && ! $this->profil_pending_reason;
    }

    public function primijeniProfil(): void
    {
        if ($this->profil_pending) {
            $this->name = $this->profil_pending['name'] ?? $this->name;
            $this->bio = $this->profil_pending['bio'] ?? null;
        }

        $this->profil_pending = null;
        $this->profil_pending_status = null;
        $this->profil_pending_reason = null;
        $this->save();

        if ($avatar = $this->getFirstMedia('avatar_pending')) {
            $this->clearMediaCollection('avatar');
            $avatar->move($this, 'avatar', 'public');
        }
    }

    public function vratiProfil(string $razlog): void
    {
        $this->profil_pending_reason = $razlog;
        $this->save();
    }

    public function odbaciProfil(): void
    {
        $this->profil_pending = null;
        $this->profil_pending_status = null;
        $this->profil_pending_reason = null;
        $this->save();
        $this->clearMediaCollection('avatar_pending');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'obavijesti_status' => 'boolean',
            'newsletter' => 'boolean',
            'profil_pending' => 'array',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
