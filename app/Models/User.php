<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use SoftDeletes;

    const ADMIN_USER = 'admin';

    const PARTNER_USER = 'partner';

    const UNVERIFIED_USER = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'email_verified_at',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function isAdmin()
    {
        return $this->role == User::ADMIN_USER;
    }

    public function isPartner()
    {
        return $this->role == User::PARTNER_USER;
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    /**
     * The welcome link stays usable while the partner is pending activation and
     * the window opened by the last (re)send has not closed yet.
     */
    public function hasValidWelcomeLink(): bool
    {
        return $this->role === self::PARTNER_USER
            && ! $this->isActivated()
            && $this->welcome_expires_at !== null
            && $this->welcome_expires_at->isFuture();
    }

    public static function generateVerificationToken()
    {
        return Str::random(40);
    }

    /**
     * Relación uno a muchos: Un usuario puede tener varios envíos de formularios.
     */
    public function formSubmissions()
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function formResponses()
    {
        return $this->hasMany(FormResponse::class);
    }

    /**
     * Relación uno a muchos: Un usuario puede tener varias localidades
     */
    public function localities()
    {
        return $this->hasMany(Locality::class, 'user_id'); // Especificar la clave foránea correcta
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'welcome_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getFormattedModifiedDateAttribute()
    {
        return Carbon::parse($this->attributes['updated_at'])->format('d/m/y');
    }

    public function getFormattedDeletedDateAttribute()
    {
        return Carbon::parse($this->attributes['deleted_at'])->format('d/m/y');
    }

    public function unreadNotificationsCount()
    {
        return FormSubmissionNotification::whereHas('formSubmission', fn ($q) => $q->where('user_id', $this->id))
            ->where('is_read', false)
            ->count();
    }

    public function unreadCommentsCount()
    {
        return FormResponse::whereHas('formSubmission', fn ($q) => $q->where('user_id', $this->id))
            ->where('is_read', false)
            ->where('is_system', false)
            ->count();
    }

    public function unreadCommentsList(int $limit = 15)
    {
        return FormResponse::whereHas('formSubmission', fn ($q) => $q->where('user_id', $this->id))
            ->where('is_read', false)
            ->where('is_system', false)
            ->latest()
            ->limit($limit)
            ->get(['id', 'form_submission_id', 'message', 'created_at']);
    }

    public function unreadNotificationsList(int $limit = 15)
    {
        return FormSubmissionNotification::whereHas('formSubmission', fn ($q) => $q->where('user_id', $this->id))
            ->where('is_read', false)
            ->with('newStatus:id,name')
            ->latest()
            ->limit($limit)
            ->get(['id', 'form_submission_id', 'notification_details', 'new_status_id', 'created_at']);
    }
}
