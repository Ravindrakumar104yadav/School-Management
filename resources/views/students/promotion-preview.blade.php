<x-admin-layout :title="'Review promotion for '.$student->first_name">
    <div class="mx-auto max-w-3xl">
        <p class="text-sm text-slate-500">Student promotion</p>
        <h1 class="mt-1 text-2xl font-semibold">Review promotion for {{ trim($student->first_name.' '.$student->last_name) }}</h1>
        <p class="mt-2 text-sm text-slate-600">Confirming this creates a destination enrollment and a promotion history record. The source enrollment remains available.</p>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Current enrollment</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-slate-500">Session</dt><dd>{{ $source->academicSession?->name }}</dd></div>
                    <div><dt class="text-slate-500">Class and section</dt><dd>{{ $source->schoolClass?->name }} · {{ $source->section?->name }}</dd></div>
                    <div><dt class="text-slate-500">Roll number</dt><dd>{{ $source->roll_number }}</dd></div>
                </dl>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Destination enrollment</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-slate-500">Session</dt><dd>{{ $destinationSession->name }}</dd></div>
                    <div><dt class="text-slate-500">Class and section</dt><dd>{{ $destinationClass->name }} · {{ $destinationSection->name }}</dd></div>
                    <div><dt class="text-slate-500">Roll number</dt><dd>{{ $data['roll_number'] }}</dd></div>
                </dl>
            </section>
        </div>

        <form method="POST" action="{{ route('students.promotions.store', $student) }}" class="mt-5 flex flex-wrap gap-3">
            @csrf
            @foreach($data as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <button class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white">Confirm promotion</button>
            <a href="{{ route('students.show', $student) }}" class="rounded-lg border border-slate-300 px-5 py-3 font-semibold">Cancel</a>
        </form>
    </div>
</x-admin-layout>
