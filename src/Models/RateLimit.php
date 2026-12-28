<?php 

namespace App\Models;
use App\Models\Model;

final class RateLimit  extends Model
{

    protected array $hidden = [

    ];

      protected array $fillable = [

    ];


    protected array $casts = [];

    
    protected array $globalScopes = [];

    public array $relations = [];


    protected string $table = 'rate_limits';

   
    
}
