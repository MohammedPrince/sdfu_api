{{-- Row actions for one student (rendered into the Students DataTable) --}}
@php
    $studentKey = base64_encode($student->id);
@endphp

<div class="student-actions">

    <a href="{{ route('admin.students.show', $studentKey) }}" class="btn btn-sm btn-primary">
        View
    </a>

    <form action="{{ route('admin.students.reset-password', $studentKey) }}" method="POST"
        onsubmit="return confirm('Are you sure you want to reset the password for this student?');">
        @csrf
        <button type="submit" class="btn btn-sm btn-light">Reset PWD</button>
    </form>

    @if ($student->tokens_count > 0)
        <form method="POST" action="{{ route('admin.students.logout', $studentKey) }}"
            onsubmit="return confirm('Are you sure you want to force logout this student from all devices?');">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-sm btn-light">Logout</button>
        </form>
    @endif

    @if ($student->is_active)
        @if ($student->suspended_at)
            <form method="POST" action="{{ route('admin.students.suspend', $studentKey) }}"
                onsubmit="return confirm('Unsuspend this student? They will be able to log in to the app again.');">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="unsuspend">
                <button type="submit" class="btn btn-sm btn-success">Unsuspend</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.students.suspend', $studentKey) }}" data-suspend-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="suspend">
                <input type="hidden" name="reason" value="">
                <button type="submit" class="btn btn-sm btn-warning">Suspend</button>
            </form>
        @endif
    @endif

    <form method="POST" action="{{ route('admin.students.status', $studentKey) }}"
        onsubmit="return confirm('{{ $student->is_active ? 'Are you sure you want to DELETE this account?' : 'Are you sure you want to RESTORE this account?' }}');">
        @csrf
        @method('PATCH')

        @if ($student->is_active)
            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
        @else
            <button type="submit" class="btn btn-sm btn-success">Restore</button>
        @endif
    </form>

</div>
