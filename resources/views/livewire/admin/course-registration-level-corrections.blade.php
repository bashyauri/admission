<div class="flex flex-wrap gap-6 -mx-3">
    <div class="w-full px-3">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft-xl dark:border-slate-800 dark:bg-gray-950">
            <div class="border-b border-slate-200 px-6 py-5 dark:border-slate-800">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-fuchsia-600">Admin data correction</p>
                        <h1 class="mt-1 text-xl font-black text-slate-900 dark:text-white">Registration Level Corrections</h1>
                        <p class="mt-1 max-w-3xl text-sm text-slate-500 dark:text-slate-400">
                            Correct registration and result level snapshots when the live course catalog is authoritative and the historical level was captured incorrectly.
                        </p>
                    </div>
                    <span class="inline-flex w-fit rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800">
                        Preview required
                    </span>
                </div>
            </div>

            <div class="grid gap-6 p-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="note">
                        <h2 class="font-black">Correction guidelines</h2>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-5">
                            <li>Verify the course code and level in the live course catalog first.</li>
                            <li>Use only for a confirmed data-entry error. Do not change a valid historical offering.</li>
                            <li>The tool never changes scores, grades, or result statuses.</li>
                            <li>Approved or released results are blocked; correct those through the authorised academic workflow.</li>
                            <li>Submitted results are rerouted only when an exact level/cohort coordinator exists.</li>
                            <li>Every successful batch is recorded with the administrator, reason, before/after values, and affected record IDs.</li>
                        </ul>
                    </div>

                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="course-code" class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200">Exact course code</label>
                            <input
                                id="course-code"
                                type="text"
                                wire:model.live="courseCode"
                                placeholder="e.g. FUBK_ARC216"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm uppercase text-slate-800 outline-none focus:border-fuchsia-500 focus:ring-2 focus:ring-fuchsia-500 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                            @error('courseCode') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="academic-session" class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200">Academic session (optional)</label>
                            <input
                                id="academic-session"
                                type="text"
                                wire:model.live="academicSession"
                                placeholder="Leave blank to include every session"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none focus:border-fuchsia-500 focus:ring-2 focus:ring-fuchsia-500 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                            @error('academicSession') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            wire:click="previewCorrection"
                            wire:loading.attr="disabled"
                            wire:target="previewCorrection"
                            class="inline-flex items-center rounded-xl border border-fuchsia-300 bg-white px-4 py-2.5 text-sm font-bold text-fuchsia-700 transition hover:bg-fuchsia-50 disabled:opacity-50 dark:bg-slate-900"
                        >
                            <span wire:loading.remove wire:target="previewCorrection">Preview affected records</span>
                            <span wire:loading wire:target="previewCorrection">Building preview...</span>
                        </button>
                    </div>

                    @if($previewCourse)
                        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Verified live course</p>
                                    <h2 class="mt-1 text-base font-black text-slate-900 dark:text-white">
                                        {{ $previewCourse['code'] }} — {{ $previewCourse['title'] }}
                                    </h2>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        Target level: <strong>{{ $levelLabel($previewCourse['level_id']) }} Level</strong>
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <span class="rounded-lg bg-blue-100 px-3 py-2 text-xs font-bold text-blue-800">{{ $previewRegistrationCount }} registration(s)</span>
                                    <span class="rounded-lg bg-fuchsia-100 px-3 py-2 text-xs font-bold text-fuchsia-800">{{ $previewResultCount }} result(s)</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($previewBlockers !== [])
                        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                            <h3 class="text-sm font-black">Correction blocked</h3>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                                @foreach($previewBlockers as $blocker)
                                    <li>{{ $blocker }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($previewRows !== [])
                        <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            <div class="border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-900">
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Preview</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Showing up to 50 affected registrations.</p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
                                    <thead class="bg-white dark:bg-slate-950">
                                        <tr class="text-left text-[11px] uppercase tracking-wide text-slate-500">
                                            <th class="px-4 py-3">Student</th>
                                            <th class="px-4 py-3">Session</th>
                                            <th class="px-4 py-3">Registration</th>
                                            <th class="px-4 py-3">Result</th>
                                            <th class="px-4 py-3">Coordinator</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach($previewRows as $row)
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <p class="font-bold text-slate-900 dark:text-white">{{ $row['matric_no'] }}</p>
                                                    <p class="text-xs text-slate-500">{{ $row['department'] }}</p>
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">{{ $row['academic_session'] }}</td>
                                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                                    {{ $levelLabel($row['registration_level_id']) }} → {{ $levelLabel($previewCourse['level_id']) }} Level
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                                    @if($row['result_id'])
                                                        {{ $row['result_status'] }} · {{ $levelLabel($row['result_level_id']) }} → {{ $levelLabel($previewCourse['level_id']) }} Level
                                                    @else
                                                        No result
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                                    @if($row['result_id'])
                                                        {{ $row['coordinator_id_before'] ?: 'None' }} → {{ $row['coordinator_id_after'] ?: 'Unavailable' }}
                                                    @else
                                                        Not affected
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>

                <aside class="h-fit rounded-2xl border border-amber-200 bg-amber-50 p-5">
                    <h2 class="text-sm font-black text-amber-950">Confirm correction</h2>
                    <p class="mt-1 text-xs leading-5 text-amber-900">
                        Review the preview before applying. This updates historical registration snapshots and result routing, but does not alter marks or result statuses.
                    </p>

                    <div class="mt-4">
                        <label for="correction-reason" class="mb-1.5 block text-xs font-bold text-amber-950">Reason / verified evidence</label>
                        <textarea
                            id="correction-reason"
                            wire:model="reason"
                            rows="5"
                            maxlength="1000"
                            placeholder="Explain the approved source that confirms the correct course level."
                            class="w-full resize-none rounded-xl border border-amber-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500"
                        ></textarea>
                        @error('reason') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-4">
                        <label for="confirmation-text" class="mb-1.5 block text-xs font-bold text-amber-950">Type CORRECT LEVEL</label>
                        <input
                            id="confirmation-text"
                            type="text"
                            wire:model="confirmationText"
                            class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500"
                            autocomplete="off"
                        >
                        @error('confirmationText') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        @error('previewToken') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <button
                        type="button"
                        wire:click="correctLevels"
                        wire:loading.attr="disabled"
                        wire:target="correctLevels"
                        @disabled($previewRegistrationCount === 0 || $previewBlockers !== [] || $previewToken === '')
                        class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-amber-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-amber-800 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="correctLevels">Apply level correction</span>
                        <span wire:loading wire:target="correctLevels">Applying correction...</span>
                    </button>
                </aside>
            </div>
        </div>
    </div>

    <div class="w-full px-3">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft-xl dark:border-slate-800 dark:bg-gray-950">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 class="text-sm font-black text-slate-900 dark:text-white">Recent correction audits</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
                    <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-900">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Course</th>
                            <th class="px-4 py-3">Level</th>
                            <th class="px-4 py-3">Affected</th>
                            <th class="px-4 py-3">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($audits as $audit)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $audit->corrected_at?->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">{{ trim(($audit->corrector?->firstname ?? '') . ' ' . ($audit->corrector?->surname ?? '')) }}</td>
                                <td class="px-4 py-3 font-bold">{{ $audit->course_code }} <span class="block text-xs font-normal text-slate-500">{{ $audit->academic_session ?? 'All sessions' }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $levelLabel($audit->from_level_id) }} → {{ $levelLabel($audit->to_level_id) }} Level</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $audit->registration_count }} registrations / {{ $audit->result_count }} results</td>
                                <td class="max-w-md px-4 py-3 text-xs text-slate-600">{{ $audit->reason }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No registration level corrections have been recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
