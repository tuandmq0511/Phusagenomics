<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\QueryScopes;

class Review extends Model
{
    use HasFactory, QueryScopes;

    protected $fillable = [
        'reviewable_type',
        'reviewable_id',
        'email',
        'gender',
        'fullname',
        'phone',
        'description',
        'score',
        'publish',
        'parent_id',
    ];

    protected $table = 'reviews';

    public function reviewable(){
        return $this->morphTo();
    }
}
