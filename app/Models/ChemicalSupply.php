<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ChemicalSupply extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'price', 'description', 'status'];

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'chemical_supply_language', 'chemical_supply_id', 'language_id')
            ->withPivot(
                'chemical_supply_id',
                'language_id',
                'url',
                'name',
                'canonical',
                'meta_title',
                'meta_keyword',
                'meta_description',
                'description',
                'content'
            )
            ->withTimestamps();
    }
}
