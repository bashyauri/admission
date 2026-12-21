<div class="mx-auto w-full max-w-6xl px-3 py-4 sm:px-6">
    <header class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Approve Historical Course Registration</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-600 dark:text-slate-300">
            Record an evidence-backed undergraduate course registration correction for the session in which the student took the course. The registration will appear in course history and become available to result entry for the matching course and session.
        </p>
    </header>

    <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100" role="note">
        This action adds a historical registration and does not remove or overwrite existing records. Verify the session and course details against approved institutional records before approval. Result approval still follows Lecturer → Coordinator → Exam Officer → Released. A matching lecturer course allocation must exist for result entry.
    </section>

    <section class="rounded-2xl bg-white p-5 shadow-soft-xl dark:bg-gray-950 dark:shadow-soft-dark-xl">
        <h2 class="mb-4 text-lg font-semibold text-slate-800 dark:text-white">1. Find the undergraduate student</h2>
        <form wire:submit="findStudent" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="matricSearch" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Matriculation number</label>
                <input id="matricSearch" type="text" wire:model="matricSearch" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                @error('matricSearch') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="findStudent" class="rounded-lg bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">Find student</button>
        </form>

        @if($student)
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-gray-900">
                <p class="font-semibold text-slate-800 dark:text-white">{{ $student->user->surname }} {{ $student->user->firstname }} {{ $student->user->m_name }}</p>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ $student->matric_no }} · {{ $student->department->name ?? 'Department' }}</p>
            </div>

            <h2 class="mb-4 mt-7 text-lg font-semibold text-slate-800 dark:text-white">2. Verify and approve the historical registration</h2>
            <form wire:submit="approve" class="space-y-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="academicSession" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Original academic session</label>
                        <select id="academicSession" wire:model="academicSession" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                            <option value="">Select the session when the exam was written</option>
                            @foreach($sessions as $session)
                                <option value="{{ $session }}">{{ $session }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Sessions are drawn from recorded registrations, results, lecturer allocations, and the current session setting.</p>
                        @error('academicSession') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="courseSearch" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Find the matching course offering</label>
                        <input id="courseSearch" type="search" wire:model.live.debounce.300ms="courseSearch" placeholder="Search course code or title" class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white">
                        <p class="mb-2 text-xs text-slate-500">Search across department offerings, including shared courses. Confirm the exact offering against the historical evidence.</p>
                        <select id="departmentCourseId" wire:model.live="departmentCourseId" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                            <option value="">Select the matching offering</option>
                            @foreach($offerings as $offering)
                                <option value="{{ $offering->id }}">
                                    {{ $offering->studentCourse->code ?? 'Course' }} — {{ $offering->studentCourse->title ?? 'Untitled' }}
                                    · {{ $offering->department->name ?? 'Department unavailable' }}
                                    · {{ $offering->units }} units
                                    · {{ $offering->is_registration_active ? 'Open for registration' : 'Inactive / historical offering' }}
                                    · Offering #{{ $offering->id }}
                                </option>
                            @endforeach
                        </select>
                        @if(mb_strlen(trim($courseSearch)) < 2)<p class="mt-1 text-xs text-slate-500">Enter at least two characters to search.</p>@endif
                        @error('departmentCourseId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="courseCode" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Verified historical course code</label>
                        <input id="courseCode" type="text" wire:model="courseCode" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                        @error('courseCode') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="courseTitle" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Verified historical course title</label>
                        <input id="courseTitle" type="text" wire:model="courseTitle" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                        @error('courseTitle') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="units" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Verified credit units</label>
                        <input id="units" type="number" min="1" max="100" wire:model="units" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                        @error('units') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="semester" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Verified semester</label>
                        <input id="semester" type="text" wire:model="semester" placeholder="first or second" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                        @error('semester') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="level" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Historical student level</label>
                        <select id="level" wire:model="level" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" required>
                            <option value="">Select the level for that session</option>
                            @foreach($levels as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Select the level the student was registered at in the selected session.</p>
                        @error('level') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="reason" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Approval reason and evidence reference</label>
                    <textarea id="reason" wire:model="reason" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-gray-900 dark:text-white" placeholder="Record the approval basis and reference to the supporting document or decision." required></textarea>
                    @error('reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-start gap-3 text-sm text-slate-700 dark:text-slate-200">
                    <input type="checkbox" wire:model="verified" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>I verified this student, session, course offering, and historical course details against the approved institutional record.</span>
                </label>
                @error('verified') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center dark:border-slate-800">
                    <button type="submit" wire:loading.attr="disabled" wire:target="approve" class="rounded-lg bg-gradient-to-r from-emerald-600 to-teal-500 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60">Approve historical registration</button>
                    <span wire:loading wire:target="approve" class="text-sm text-slate-500" role="status">Saving the registration and audit record…</span>
                </div>
            </form>
        @endif
    </section>
</div>
