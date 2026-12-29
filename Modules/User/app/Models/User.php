<?php

namespace Modules\User\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\HasApiTokens;
use Modules\Role\Models\Role;
use Modules\User\Emails\CustomResetPasswordMail;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $table = 'admin';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'role_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // Please Don't remove below Line
    //AppendFunctionHere

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * {@inheritdoc}
     */
    public function hasRoleSlug($slug)
    {
        return $this->role()->whereSlug($slug)->count() >= 1;
    }

    public function getPermissions()
    {
        if (empty($this->role)) {
            Auth::guard()->logout();
            redirect()->route(config('user.redirect_route_not_logged_in'), updateUrlParams());
        }
        if (isset($this->role->permissions) && ! empty($this->role->permissions)) {
            $permissions = $this->role->permissions;
            if ($permissions) {
                return json_decode($permissions, true);
            }
        }

        return [];
    }

    public function hasPermission($permission)
    {
        $permissions = $this->getPermissions();
        if (in_array($permission, $permissions)) {
            return true;
        }

        return false;
    }

    /**
     * Whether this admin may open the Filament panel (Modules/CmsPanel).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status == config('core.enabled')
            && $this->hasPermission(config('cmspanel.access_permission'));
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordMail($token));
    }
}
