<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    const CREATED_AT = 'date_added';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'name',
        'isbn',
        'author',
        'category_id',
        'is_active',
        'updated_at',
    ];
    // Relationship with Category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    //with Transaction
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'book_id');
    }
}
