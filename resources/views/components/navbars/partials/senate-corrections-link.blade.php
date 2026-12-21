@if(auth()->user()?->hasCapability('senate_grade_correction'))
    <li class="mt-0.5 w-full">
        <a class="ease-soft-in-out py-2.7 text-size-sm my-0 mx-4 flex items-center whitespace-nowrap rounded-lg px-4 {{ Route::currentRouteName() === 'senate-corrections' ? 'bg-white font-semibold text-slate-700 shadow-soft-xl' : 'font-medium text-slate-500 shadow-none hover:bg-slate-100' }} transition-colors dark:text-white dark:opacity-80" href="{{ route('senate-corrections') }}">
            <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white text-fuchsia-700 shadow-soft-2xl"><i class="fas fa-file-signature text-xs" aria-hidden="true"></i></div>
            <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft">Senate Corrections</span>
        </a>
    </li>
@endif
@if(auth()->user()?->hasCapability('senate_bulk_grade_correction'))
    <li class="mt-0.5 w-full">
        <a class="ease-soft-in-out py-2.7 text-size-sm my-0 mx-4 flex items-center whitespace-nowrap rounded-lg px-4 {{ Route::currentRouteName() === 'senate-corrections.bulk' ? 'bg-white font-semibold text-slate-700 shadow-soft-xl' : 'font-medium text-slate-500 shadow-none hover:bg-slate-100' }} transition-colors dark:text-white dark:opacity-80" href="{{ route('senate-corrections.bulk') }}">
            <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white text-fuchsia-700 shadow-soft-2xl"><i class="fas fa-users text-xs" aria-hidden="true"></i></div>
            <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft">Bulk Corrections</span>
        </a>
    </li>
@endif
@if(auth()->user()?->hasCapability('historical_course_registration.approve'))
    <li class="mt-0.5 w-full">
        <a class="ease-soft-in-out py-2.7 text-size-sm my-0 mx-4 flex items-center whitespace-nowrap rounded-lg px-4 {{ Route::currentRouteName() === 'historical-course-registration-approval' ? 'bg-white font-semibold text-slate-700 shadow-soft-xl' : 'font-medium text-slate-500 shadow-none hover:bg-slate-100' }} transition-colors dark:text-white dark:opacity-80" href="{{ route('historical-course-registration-approval') }}">
            <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white text-violet-700 shadow-soft-2xl"><i class="fas fa-history text-xs" aria-hidden="true"></i></div>
            <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft">Historical Course Approval</span>
        </a>
    </li>
@endif
