<x-layouts.app title="Edit Student">
    <div class="mx-auto w-full md:max-w-2xl">
        <h1 class="mb-6 text-2xl font-bold text-gray-900 md:text-3xl">Edit Student</h1>

        <form action="{{ route('students.update', $student) }}" method="POST"
              class="space-y-5 rounded-lg border border-gray-200 bg-white p-4 shadow-sm md:p-6">
            @csrf
            @method('PUT')
            @include('student._form')
            <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                <x-button type="submit">Update Student</x-button>
                <x-button variant="secondary" :href="route('students.show', $student)">Cancel</x-button>
            </div>
        </form>
    </div>
</x-layouts.app>
