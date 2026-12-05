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
        $request->validate(['status' => ['nullable', Rule::in(array_keys(RepairReport::STATUSES))]]);
        $reports = RepairReport::with(['computer', 'user', 'handler'])->latest('id');
        if (!$request->user()->isStaff()) { $reports->where('user_id', $request->user()->id); }
        if ($request->filled('status')) { $reports->where('status', $request->input('status')); }
        return view('repairs.index', ['reports' => $reports->paginate(12)->withQueryString()]);
    }

    public function create(Request $request, RepairEligibility $eligibility)
    {
        return view('repairs.create', $eligibility->options($request->user()) + [
            'selected' => $request->integer('computer'),
        ]);
    }

    public function store(Request $request, RepairEligibility $eligibility)
    {
        $data = $request->validate([
            'computer_id' => ['required', 'integer', 'exists:computers,id'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        ClubWrite::run(function () use ($request, $data, $eligibility) {
            // Проверяем аренду повторно под блокировкой: форма могла устареть.
            $options = $eligibility->options($request->user());
            if (!$options['hasRental']) {
                throw ValidationException::withMessages(['computer_id' => RepairEligibility::NO_RENTAL]);
            }
            if (!$options['computers']->contains('id', (int) $data['computer_id'])) {
                throw ValidationException::withMessages(['computer_id' => 'Этот компьютер не входит в вашу аренду.']);
            }
            $report = new RepairReport($data);
            $report->user()->associate($request->user());
            $report->save();
        });

        return redirect()->route('repairs.index')->with('success', 'Сообщение о неисправности отправлено.');
    }

    public function update(Request $request, RepairReport $repair)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_values(RepairReport::NEXT))], 'manager_note' => ['nullable', 'string', 'max:2000']]);
        ClubWrite::run(function () use ($request, $repair, $data) {
            $repair->refresh();
            if ((RepairReport::NEXT[$repair->status] ?? null) !== $data['status']) {
                throw ValidationException::withMessages(['status' => 'Недопустимый переход статуса. Обновите страницу.']);
            }
            $repair->forceFill(['status' => $data['status'], 'manager_note' => $data['manager_note'] ?? $repair->manager_note,
                'handled_by' => $request->user()->id])->save();
        });
        return back()->with('success', 'Статус заявки обновлён.');
    }
}
