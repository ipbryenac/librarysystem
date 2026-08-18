<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    //
    use HasFactory;

    protected $table = 'transaction';
    protected $fillable = [
        'txn_no',
        'student_id',
        'book_id',
        'date_borrowed',
        'by',
        'date_added',
        'due_date'
    ];

    //relationship with student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    //with book
    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
