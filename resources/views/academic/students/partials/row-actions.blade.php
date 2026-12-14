<div class="row-actions student-actions">
    @if($student->trashed())
        @can('admin')
            <form class="inline-form" method="POST" action="{{ route('academic.students.restore', $student->id) }}">
                @csrf
                <button class="btn btn-small" type="submit">Pulihkan</button>
            </form>
        @endcan
    @else
        <a class="btn btn-secondary btn-small" href="{{ route('academic.students.show', $student->id) }}">Detail</a>
        @can('admin')
            <a class="btn btn-secondary btn-small" href="{{ route('academic.students.edit', $student) }}">Edit</a>
            <form class="inline-form" method="POST" action="{{ route('academic.students.destroy', $student) }}"
                  onsubmit="return confirm('Hapus siswa {{ $student->nama }}? Data dapat dipulihkan.')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger btn-small" type="submit">Hapus</button>
            </form>
        @endcan
    @endif
</div>
