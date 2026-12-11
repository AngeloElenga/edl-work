<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Report;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Traitement des signalements (permission reports.handle). */
class ReportAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'subject_type' => ['nullable', Rule::in(array_keys(Report::SUBJECTS))],
        ]);

        $reports = Report::query()
            ->where('status', $request->input('status', ReportStatus::Open->value))
            ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', (new (Report::SUBJECTS[$request->string('subject_type')->toString()]))->getMorphClass()))
            ->with(['subject', 'reporter', 'handler'])
            ->oldest('id')
            ->paginate(25);

        // Nombre de signalements ouverts par élément : aide à repérer les cas répétés.
        return response()->json([
            'data' => collect($reports->items())->map(fn (Report $report) => $this->present($report))->values(),
            'meta' => ['current_page' => $reports->currentPage(), 'last_page' => $reports->lastPage(), 'total' => $reports->total()],
        ]);
    }

    public function handle(Request $request, Report $report, AuditLogger $audit): JsonResponse
    {
        $request->validate([
            'decision' => ['required', Rule::in([ReportStatus::Resolved->value, ReportStatus::Dismissed->value])],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ], [], ['note' => 'note']);

        if ($report->status !== ReportStatus::Open) {
            throw new ApiException('Ce signalement a déjà été traité.', 'invalid_status', 422);
        }

        $report->forceFill([
            'status' => ReportStatus::from($request->string('decision')->toString()),
            'handled_by' => $request->user()->id,
            'resolution_note' => $request->string('note')->toString(),
            'handled_at' => now(),
        ])->save();

        $audit->log('report.'.$report->status->value, $report, $request->user(), reason: $report->resolution_note);

        return ApiResponse::success($this->present($report->load(['subject', 'reporter', 'handler'])), 'Signalement traité.');
    }

    private function present(Report $report): array
    {
        $subject = $report->subject;

        return [
            'id' => $report->id,
            'reason' => $report->reason->value,
            'reason_label' => $report->reason->label(),
            'description' => $report->description,
            'status' => $report->status->value,
            'status_label' => $report->status->label(),
            'subject' => match (true) {
                $subject instanceof User => ['type' => 'user', 'id' => $subject->public_id, 'label' => $subject->full_name.' ('.$subject->edl_id.')'],
                $subject instanceof Organization => ['type' => 'organization', 'id' => $subject->public_id, 'label' => $subject->name],
                $subject instanceof JobOffer => ['type' => 'job', 'id' => $subject->public_id, 'label' => $subject->title],
                $subject instanceof \App\Models\Course => ['type' => 'course', 'id' => $subject->public_id, 'label' => $subject->title, 'slug' => $subject->slug],
                $subject instanceof \App\Models\Mission => ['type' => 'mission', 'id' => $subject->public_id, 'label' => $subject->title.' ('.$subject->reference.')', 'slug' => $subject->slug],
                default => null,
            },
            'open_reports_on_subject' => Report::where('subject_type', $report->subject_type)->where('subject_id', $report->subject_id)->where('status', 'open')->count(),
            'reporter' => $report->reporter ? ['edl_id' => $report->reporter->edl_id, 'full_name' => $report->reporter->full_name] : null,
            'handled_by' => $report->handler?->full_name,
            'resolution_note' => $report->resolution_note,
            'created_at' => $report->created_at?->toIso8601String(),
            'handled_at' => $report->handled_at?->toIso8601String(),
        ];
    }
}
