<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Request;
use App\Core\Response;
use App\Models\School;
use App\Models\SchoolClass;

/**
 * Data sekolah untuk guru. Akses sekolah dibatasi oleh middleware 'school'.
 */
final class SchoolController
{
    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $schoolId = (int) ($params['school'] ?? 0);
        $school = School::find($schoolId);
        if ($school === null) {
            abort(404, 'Sekolah tidak ditemukan.');
        }

        return view('guru/school', [
            'title' => 'Data Sekolah',
            'school' => $school,
            'classes' => SchoolClass::bySchool($schoolId),
            'studentCount' => School::countStudents($schoolId),
        ]);
    }
}
