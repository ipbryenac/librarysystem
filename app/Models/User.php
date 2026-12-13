<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'firstname',
        'middlename',
        'lastname',
        'course',
        'year_level',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    //relationship with student
    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function getNameAttribute(): string
    {
        $name = trim(collect([$this->firstname, $this->lastname])->filter()->implode(' '));

        return $name !== '' ? $name : (string) $this->email;
    }

    public function getFullNameAttribute(): string
    {
        $name = trim(collect([$this->firstname, $this->middlename, $this->lastname])->filter()->implode(' '));

        return $name !== '' ? $name : (string) $this->email;
    }

    //user role
    //admin
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
    //student
    public function isStudent()
    {
        return $this->role === 'student';
    }

}
