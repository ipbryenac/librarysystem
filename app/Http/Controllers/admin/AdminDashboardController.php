<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;

class AdminDashboardController extends Controller
{
    //
    public function index()
    {
        $totalStudents = Student::count();
        $totalBooks = Book::count();

        return view('admin.dashboard', compact('totalStudents', 'totalBooks'));
    }
}
