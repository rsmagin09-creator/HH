<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Организатор (арендатор / тенант). Вход в админку по email + пароль.
 * Пароль хранится в столбце password_hash (bcrypt).
 */
class Organizer extends Authenticatable
{
    protected $table = 'organizers';
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'email', 'password_hash'];
    protected $hidden = ['password_hash'];

    // В таблице нет столбца remember_token
    protected $rememberTokenName = false;

    // Laravel берёт пароль из этого столбца (и при необходимости перехэширует его туда же)
    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
