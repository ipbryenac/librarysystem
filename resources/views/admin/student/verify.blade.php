@extends('admin.layouts.master')
@section('title')
Students | Verification
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('student.index') }}">Students</a>
                <span aria-hidden="true">/</span>
                <span>Verification</span>
            </div>
            <h1 class="page-title">Registration Review</h1>
            <p class="page-sub">{{ $student->lastname }}, {{ $student->firstname }} &middot; {{ $student->student_id }}</p>
        </div>
        <a href="{{ route('student.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Students
        </a>
    </div>

    <div class="grid gap-5 lg:grid-cols-5">
        <div class="card lg:col-span-3">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Uploaded Document</h2>
                    <p class="card-subtitle">Stored privately; this preview is visible to staff only.</p>
                </div>
                @if($student->isVerified())
                    <span class="badge badge-success">Verified</span>
                @elseif($student->isRejected())
                    <span class="badge badge-danger">Rejected</span>
                @else
                    <span class="badge badge-warning">Pending review</span>
                @endif
            </div>

            <div class="card-body">
                @if($student->hasRegistrationDocument())
                    @if($student->isDocumentImage())
                        <a href="{{ route('student.document', $student) }}" target="_blank" rel="noopener"
                            class="block overflow-hidden rounded-lg border border-parchment-300 bg-parchment-100">
                            <img src="{{ route('student.document', $student) }}" alt="Registration document for {{ $student->firstname }} {{ $student->lastname }}"
                                class="mx-auto max-h-[32rem] w-auto object-contain" />
                        </a>
                    @else
                        <div class="flex items-center gap-3 rounded-lg border border-parchment-300 bg-parchment-100 p-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-burgundy-600/10 text-burgundy-700">
                                <x-icon name="file" class="h-6 w-6" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ $student->document_name ?? 'Registration document' }}</p>
                                <p class="text-xs text-walnut-500">PDF &middot; opens as a download</p>
                            </div>
                            <a href="{{ route('student.document', $student) }}" class="btn btn-secondary btn-sm">
                                Open PDF
                            </a>
                        </div>
                    @endif

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">File</dt>
                            <dd class="mt-0.5 break-all text-ink">{{ $student->document_name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Size</dt>
                            <dd class="mt-0.5 text-ink">
                                {{ $student->document_size ? number_format($student->document_size / 1024, 0) . ' KB' : '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Submitted</dt>
                            <dd class="mt-0.5 text-ink">{{ $student->created_at?->format('M d, Y g:i A') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Last reviewed</dt>
                            <dd class="mt-0.5 text-ink">{{ $student->verified_at?->format('M d, Y g:i A') ?? 'Not yet' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="alert alert-warning">
                        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>This account has no uploaded registration document. It was probably created at the front desk.</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Student Record</h2>
            </div>

            <div class="card-body">
                <dl class="grid gap-3 text-sm">
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Student ID</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $student->student_id }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Name</dt>
                        <dd class="mt-0.5 text-ink">{{ $student->lastname }}, {{ $student->firstname }} {{ $student->middlename }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Email</dt>
                        <dd class="mt-0.5 break-all text-ink">{{ $student->email }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Course</dt>
                            <dd class="mt-0.5 text-ink">{{ $student->course ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-walnut-400">Year</dt>
                            <dd class="mt-0.5 text-ink">{{ $student->year_level ?? '—' }}</dd>
                        </div>
                    </div>
                </dl>

                <div class="divider"></div>

                <form method="POST" action="{{ route('student.verify', $student) }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="note" class="label">Reviewer note</label>
                        <textarea id="note" name="note" rows="3" class="textarea"
                            placeholder="Required when rejecting; e.g. photo is blurry or name does not match.">{{ old('note', $student->verification_note) }}</textarea>
                        @error('note') <span class="error-text">{{ $message }}</span> @enderror
                        @error('decision') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <button type="submit" name="decision" value="rejected" class="btn btn-danger"
                            data-confirm="Reject this registration?" data-confirm-ok="Reject">
                            <x-icon name="close" class="h-4 w-4" />
                            Reject
                        </button>
                        <button type="submit" name="decision" value="verified" class="btn btn-success">
                            <x-icon name="shield-check" class="h-4 w-4" />
                            Approve
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
