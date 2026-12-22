@component('layouts.app')
    <div class="flex flex-wrap -mx-3 mb-5">
        <div class="w-full max-w-full px-3 mx-auto">
            <section class="relative flex flex-col min-w-0 break-words bg-white border-0 shadow-soft-xl rounded-2xl bg-clip-border">
                <header class="p-6 border-b border-slate-100">
                    <a href="{{ route('exam-officer.dashboard') }}" class="text-xs font-bold uppercase tracking-wide text-slate-500 hover:text-slate-800">&larr; Exam Officer Dashboard</a>
                    <h1 class="mt-3 text-lg font-bold text-slate-800">SR4 Broadsheet</h1>
                    <p class="mt-1 text-sm text-slate-500">Choose the cohort and report status, then open the print-ready report.</p>
                </header>

                <div class="mx-6 mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-slate-700">
                    <p><strong>Provisional staff review:</strong> may include results still moving through the approval workflow.</p>
                    <p class="mt-1"><strong>Official final:</strong> contains released results only and is the Senate copy.</p>
                </div>

                <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2 xl:grid-cols-3">
                    <div>
                        <label for="department" class="mb-1 block text-xs font-bold uppercase text-slate-500">Department</label>
                        <select id="department" name="department" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Select department</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="session" class="mb-1 block text-xs font-bold uppercase text-slate-500">Academic session</label>
                        <select id="session" name="session" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Select session</option>
                            @foreach($sessions as $academicSession)
                                <option value="{{ $academicSession }}" @selected($session === $academicSession)>{{ $academicSession }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="semester" class="mb-1 block text-xs font-bold uppercase text-slate-500">Semester</label>
                        <select id="semester" name="semester" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Both semesters</option>
                            <option value="1" @selected($semester === '1')>First semester</option>
                            <option value="2" @selected($semester === '2')>Second semester</option>
                        </select>
                    </div>
                    <div>
                        <label for="level" class="mb-1 block text-xs font-bold uppercase text-slate-500">Level</label>
                        <select id="level" name="level" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">All levels</option>
                            @foreach($levelOptions as $option)
                                <option value="{{ $option['value'] }}" @selected((string) $level === (string) $option['value'])>{{ $option['name'] }} Level</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="official" class="mb-1 block text-xs font-bold uppercase text-slate-500">Report copy</label>
                        <select id="official" name="official" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="0" @selected(!$releasedOnly)>Provisional staff review</option>
                            <option value="1" @selected($releasedOnly)>Official final (released only)</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" name="print" value="1" class="w-full rounded-lg bg-gradient-to-r from-slate-900 to-slate-700 px-5 py-3 text-xs font-bold uppercase tracking-wide text-white shadow-soft-md transition hover:shadow-soft-xl focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">Open SR4 for printing</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endcomponent
