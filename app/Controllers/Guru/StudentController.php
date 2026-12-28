<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\LearningProgress;
use App\Models\QuizAttempt;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\WasteSubmission;

/**
 * Monitoring siswa oleh Guru (baca saja, dibatasi sekolah sendiri).
 * Guru tidak dapat memverifikasi setoran atau mengubah saldo poin.
 */
final class StudentController
{
    public function index(Request $request): Response
    {
        $guru = Auth::user();
        $schoolId = $guru['school_id'] ?? null;

        if ($schoolId === null) {
            return view('guru/students/index', [
                'title' => 'Progres Siswa',
                'school' => null,
                'classes' => [],
                'students' => [],
                'filters' => ['q' => '', 'class_id' => ''],
            ]);
        }

        $school = School::find((int) $schoolId);
        $classes = SchoolClass::bySchool((int) $schoolId);
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'class_id' => trim((string) ($request->query['class_id'] ?? '')),
        ];

        $students = LearningProgress::studentsProgressBySchool((int) $schoolId, $filters);

        return view('guru/students/index', [
            'title' => 'Progres Siswa',
            'school' => $school,
            'classes' => $classes,
            'students' => $students,
            'filters' => $filters,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $studentId = (int) ($params['id'] ?? 0);
        $student = User::findWithRole($studentId);
        if ($student === null || (string) $student['role_name'] !== 'siswa') {
            abort(404, 'Siswa tidak ditemukan.');
        }

        $guru = Auth::user();
        $guruSchoolId = $guru['school_id'] ?? null;
        if ($guruSchoolId === null || (int) ($student['school_id'] ?? 0) !== (int) $guruSchoolId) {
            abort(403, 'Anda hanya dapat melihat progres siswa dari sekolah Anda sendiri.');
        }

        return view('guru/students/show', [
            'title' => 'Progres: ' . $student['name'],
            'student' => $student,
            'summary' => LearningProgress::summaryByUser($studentId),
            'categories' => LearningProgress::breakdownByCategory($studentId),
            'modules' => LearningProgress::modulesByUser($studentId),
            'quizSummary' => QuizAttempt::summaryByUser($studentId),
            'history' => QuizAttempt::historyByUser($studentId, 20),
            'depositSummary' => WasteSubmission::summaryForUser($studentId),
            'deposits' => WasteSubmission::recentByUser($studentId, 15),
        ]);
    }

    /**
     * Daftar pengajuan setoran siswa di sekolah guru sendiri (baca saja).
     */
    public function deposits(Request $request): Response
    {
        $guru = Auth::user();
        $schoolId = $guru['school_id'] ?? null;

        if ($schoolId === null) {
            return view('guru/deposits/index', [
                'title' => 'Setoran Siswa',
                'school' => null,
                'deposits' => [],
                'pagination' => ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 15, 'total_pages' => 1],
                'filters' => ['q' => '', 'status' => ''],
            ]);
        }

        $school = School::find((int) $schoolId);
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], WasteSubmission::STATUSES, true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteSubmission::paginateBySchool((int) $schoolId, $filters, $page, 15);

        return view('guru/deposits/index', [
            'title' => 'Setoran Siswa',
            'school' => $school,
            'deposits' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
        ]);
    }
}
