<?php

namespace Modules\Customer\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\HasApiTokens;
use Modules\Customer\Emails\ResetPasswordMail;

class Customer extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $table = 'customer';

    protected $guard = 'customer';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'profile_picture',
        'email',
        'password',
        'email_verified_at',
        'contact_number',
        'is_new',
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

    /**
     * Whether this is the customer's password. Accounts made by the old API sign-up stored
     * bcrypt(sha256(md5(password))); a match on that form is upgraded to a plain bcrypt hash, so
     * every account ends up hashed the same way as the web sign-up.
     */
    public function passwordMatches(string $password): bool
    {
        if (Hash::check($password, (string) $this->password)) {
            return true;
        }

        if (! Hash::check(encryptPassword($password), (string) $this->password)) {
            return false;
        }

        $this->forceFill(['password' => Hash::make($password)])->saveQuietly();

        return true;
    }

    /**
     * Passport's password grant checks the password through here, so it accepts the same passwords.
     */
    public function validateForPassportPasswordGrant(string $password): bool
    {
        return $this->passwordMatches($password);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordMail($token));
    }

    // Please Don't remove below Line
    // AppendFunctionHere

    public function address()
    {
        return $this->hasMany('Modules\Customer\Models\CustomerAddress', 'customer_id');
    }
}
