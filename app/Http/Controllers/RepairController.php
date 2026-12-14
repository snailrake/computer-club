<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RepairReport;
use App\Services\ClubWrite;
use App\Services\RepairEligibility;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RepairController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(RepairReport::STATUSES))],
        ]);

        $user = $request->user();
        $reports = RepairReport::with(['computer', 'user', 'handler'])->latest('id');

        if (!$user->isStaff()) {
            $reports->where('user_id', $user->id);
        }

        if (isset($filters['status'])) {
            $reports->where('status', $filters['status']);
        }

        return view('repairs.index', [
            'reports' => $reports->paginate(12)->withQueryString(),
        ]);
    }

    public function create(Request $request, RepairEligibility $eligibility)
    {
        $options = $eligibility->options($request->user());
        $options['selected'] = $request->integer('computer');

        return view('repairs.create', $options);
    }

    public function store(Request $request, RepairEligibility $eligibility)
    {
        $data = $request->validate([
            'computer_id' => ['required', 'integer', 'exists:computers,id'],
            'description' => ['required', 'string', 'max:2000'],
        ]);
        $user = $request->user();

        ClubWrite::run(function () use ($user, $data, $eligibility) {
            $options = $eligibility->options($user);

            if (!$options['hasRental']) {
                throw ValidationException::withMessages(['computer_id' => RepairEligibility::NO_RENTAL]);
            }

            if (!$options['computers']->contains('id', (int) $data['computer_id'])) {
                throw ValidationException::withMessages(['computer_id' => 'Этот компьютер не входит в вашу аренду.']);
            }

            $report = new RepairReport($data);
            $report->user()->associate($user);
            $report->save();
        });

        return redirect()->route('repairs.index')->with('success', 'Сообщение о неисправности отправлено.');
    }

    public function update(Request $request, RepairReport $repair)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_values(RepairReport::NEXT))],
            'manager_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $handler = $request->user();

        ClubWrite::run(function () use ($repair, $data, $handler) {
            $repair->refresh();
            $nextStatus = RepairReport::NEXT[$repair->status] ?? null;

            if ($nextStatus !== $data['status']) {
                throw ValidationException::withMessages([
                    'status' => 'Недопустимый переход статуса. Обновите страницу.',
                ]);
            }

            $repair->status = $nextStatus;
            $repair->manager_note = $data['manager_note'] ?? $repair->manager_note;
            $repair->handled_by = $handler->id;
            $repair->save();
        });

        return back()->with('success', 'Статус заявки обновлён.');
    }
}
