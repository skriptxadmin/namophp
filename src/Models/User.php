<?php

namespace App\Models;


final class User extends Model
{

    protected array $hidden = [
        'id',
        'role_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'password'
    ];

     protected array $fillable = [

    ];


    protected array $casts = [];

    
    protected array $globalScopes = [];

    public array $relations = [];
    

    protected string $table = 'users';

    public function password_valid(string $password, string $hashed){
        return password_verify($password, $hashed);
    }
}
