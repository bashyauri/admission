<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="text-xl font-semibold text-slate-800 dark:text-white">Institution-wide Course Replacements</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-600 dark:text-slate-300">Record centrally approved replacement offerings for changed courses, including replacements offered by another department. The decision applies to students carrying the original offering across departments; historical registration and result snapshots remain unchanged.</p>
    </div>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <h2 class="font-semibold text-gray-900 dark:text-white">Add an approved replacement</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                Course being replaced
                <select wire:model="sourceDepartmentCourseId" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">Select the old offering</option>
                    @foreach($offerings as $offering)
                        <option value="{{ $offering->id }}">{{ $offering->studentCourse?->code }} · {{ $offering->studentCourse?->title }} — {{ $offering->department?->name }}</option>
                    @endforeach
                </select>
                @error('sourceDepartmentCourseId') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                Approved replacement offering
                <select wire:model="successorDepartmentCourseId" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">Select the replacement offering</option>
                    @foreach($offerings as $offering)
                        <option value="{{ $offering->id }}">{{ $offering->studentCourse?->code }} · {{ $offering->studentCourse?->title }} — {{ $offering->department?->name }}</option>
                    @endforeach
                </select>
                @error('successorDepartmentCourseId') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                Effective session
                <input type="text" wire:model="effectiveSession" placeholder="2026/2027" pattern="\d{4}/\d{4}" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                @error('effectiveSession') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                Approval reference or note
                <textarea wire:model="remarks" rows="2" maxlength="2000" placeholder="Record the institutionally approved equivalency or replacement decision." class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                @error('remarks') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" wire:click="saveMapping" wire:confirm="Save this institution-wide replacement for the selected effective session? Eligible retakes tied to the original offering will use the replacement, including for students in other departments." wire:loading.attr="disabled" class="inline-flex items-center rounded-lg bg-fuchsia-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-fuchsia-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="saveMapping">Save approved replacement</span>
                <span wire:loading wire:target="saveMapping">Saving…</span>
            </button>
        </div>
    </section>

    <section class="mt-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
            <h2 class="font-semibold text-gray-900 dark:text-white">Course offerings and registration availability</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Retiring an offering hides it from new standard registration and blocks direct registration attempts. It keeps old registrations and carry-over links intact.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300">
                    <tr><th class="px-4 py-3">Department</th><th class="px-4 py-3">Course offering</th><th class="px-4 py-3">Registration</th><th class="px-4 py-3">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($offerings as $offering)
                        <tr>
                            <td class="px-4 py-3">{{ $offering->department?->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $offering->studentCourse?->code }} · {{ $offering->studentCourse?->title }}</td>
                            <td class="px-4 py-3">{{ $offering->is_registration_active ? 'Open' : 'Retired' }}</td>
                            <td class="px-4 py-3">
                                @if($offering->is_registration_active)
                                    <button type="button" wire:click="toggleRegistrationAvailability({{ $offering->id }})" wire:confirm="Retire {{ $offering->studentCourse?->code }} from new registrations? Existing registrations, results, and carry-over records will remain available." class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">Retire offering</button>
                                @else
                                    <button type="button" wire:click="toggleRegistrationAvailability({{ $offering->id }})" wire:confirm="Reopen {{ $offering->studentCourse?->code }} for new registrations?" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800">Reopen</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-gray-500">No department course offerings were found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
            <h2 class="font-semibold text-gray-900 dark:text-white">Replacement history</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">A new decision for the same source and effective session deactivates the previous decision while retaining its record.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300">
                    <tr><th class="px-4 py-3">Original department</th><th class="px-4 py-3">Replaced course</th><th class="px-4 py-3">Replacement</th><th class="px-4 py-3">Effective</th><th class="px-4 py-3">Approval note</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($mappings as $mapping)
                        <tr>
                            <td class="px-4 py-3">{{ $mapping->sourceDepartmentCourse?->department?->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $mapping->sourceDepartmentCourse?->studentCourse?->code }} · {{ $mapping->sourceDepartmentCourse?->studentCourse?->title }}</td>
                            <td class="px-4 py-3 font-medium">{{ $mapping->successorDepartmentCourse?->studentCourse?->code }} · {{ $mapping->successorDepartmentCourse?->studentCourse?->title }} <span class="block text-xs font-normal text-gray-500">{{ $mapping->successorDepartmentCourse?->department?->name }}</span></td>
                            <td class="px-4 py-3">{{ $mapping->effective_session }}</td>
                            <td class="max-w-xs px-4 py-3 whitespace-pre-line">{{ $mapping->remarks }}</td>
                            <td class="px-4 py-3">{{ $mapping->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="px-4 py-3">
                                @if($mapping->is_active)
                                    <button type="button" wire:click="deactivateMapping({{ $mapping->id }})" wire:confirm="Deactivate this institution-wide replacement? Future retakes will need another approved match or department review." class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">Deactivate</button>
                                @else
                                    <span class="text-xs text-gray-500">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">No institution-wide replacement decisions have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($mappings->hasPages()) <div class="border-t border-gray-200 px-4 py-3">{{ $mappings->links() }}</div> @endif
    </section>
</div>
