<?php

namespace App\Http\Controllers\Performance;

use App\Domains\Performance\Models\EvaluationAnswer;
use App\Domains\Performance\Models\SelfEvaluation;
use App\Domains\Program\Models\Program;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SelfEvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $myEvaluations = SelfEvaluation::query()
            ->with(['program:id,code,name', 'answers'])
            ->where('user_id', $user->id)
            ->latest('submitted_at')
            ->get()
            ->map(fn (SelfEvaluation $ev) => [
                'id' => $ev->id,
                'period_label' => $ev->period_label,
                'program_name' => $ev->program?->name ?? 'General',
                'scale_max' => $ev->scale_max,
                'dimension_scores' => $ev->dimension_scores,
                'average_score' => round(
                    collect($ev->dimension_scores)->avg() ?? 0,
                    2
                ),
                'submitted_at' => $ev->submitted_at?->toIso8601String(),
                'answers' => $ev->answers->map(fn ($a) => [
                    'question_key' => $a->question_key,
                    'question_text' => $a->question_text,
                    'answer' => $a->answer,
                ]),
            ]);

        return Inertia::render('Evaluations/SelfEvaluation', [
            'evaluations' => $myEvaluations,
            'dimensions' => SelfEvaluation::DIMENSIONS,
            'questions' => SelfEvaluation::REFLECTION_QUESTIONS,
            'programs' => Program::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:32'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'scale_max' => ['nullable', 'integer', 'in:5,10'],
            'dimension_scores' => ['required', 'array'],
            'dimension_scores.*' => ['required', 'integer', 'min:1', 'max:10'],
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'string', 'min:3'],
        ]);

        $scaleMax = (int) ($validated['scale_max'] ?? 5);
        $program = isset($validated['program_id']) ? Program::find($validated['program_id']) : null;

        DB::transaction(function () use ($request, $validated, $scaleMax, $program) {
            $evaluation = SelfEvaluation::updateOrCreate(
                [
                    'user_id' => $request->user()->id,
                    'program_id' => $program?->id,
                    'period_label' => $validated['period_label'],
                ],
                [
                    'project_id' => $program?->project_id,
                    'scale_max' => $scaleMax,
                    'dimension_scores' => $validated['dimension_scores'],
                    'status' => 'submitted',
                    'submitted_at' => now(),
                ]
            );

            $evaluation->answers()->delete();

            foreach (SelfEvaluation::REFLECTION_QUESTIONS as $key => $questionText) {
                if (isset($validated['answers'][$key])) {
                    EvaluationAnswer::create([
                        'self_evaluation_id' => $evaluation->id,
                        'question_key' => $key,
                        'question_text' => $questionText,
                        'answer' => $validated['answers'][$key],
                    ]);
                }
            }
        });

        return back()->with('success', 'Self-evaluation submitted. Note: Self-evaluations are recorded independently from objective leader assessments.');
    }
}
