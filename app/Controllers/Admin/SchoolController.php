<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\School;
use App\Models\SchoolClass;

/**
 * Halaman baca saja: daftar sekolah dan kelas untuk admin.
 */
final class SchoolController
{
    public function index(Request $request): Response
    {
        $schools = School::all();
        $classesBySchool = [];
        foreach (SchoolClass::all() as $class) {
            $classesBySchool[(int) $class['school_id']][] = $class;
        }
        foreach ($schools as &$school) {
            $schoolId = (int) $school['id'];
            $school['classes'] = $classesBySchool[$schoolId] ?? [];
            $school['student_count'] = School::countStudents($schoolId);
        }
        unset($school);

        return view('admin/schools/index', [
            'title' => 'Sekolah & Kelas',
            'schools' => $schools,
        ]);
    }
}
