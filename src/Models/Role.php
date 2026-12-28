<?php 

namespace App\Models;


final class Role extends Model
{

    protected array $hidden = [

    ];

     protected array $fillable = [

    ];


    protected array $casts = [];

    
    protected array $globalScopes = [];

    public array $relations = [];


    protected string $table = 'roles';
    
}
