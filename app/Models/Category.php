<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    // 1. Specify custom timestamp column names
    const CREATED_AT = 'date_added';
    const UPDATED_AT = 'updated_at'; // Assuming this column exists

    // 2. Remove fillable entries for timestamps, Laravel handles them
    protected $fillable = [
        'name',
    ];

    public function books()
    {
        // Assuming a one-to-many relationship where Category has many Books
        return $this->hasMany(Book::class, 'category_id');
    }
}
