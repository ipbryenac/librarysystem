<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_id',
        'firstname',
        'lastname',
        'middlename',
        'email',
        'course',
        'year_level',
    ];

    //relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //relationship with Transaction
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}