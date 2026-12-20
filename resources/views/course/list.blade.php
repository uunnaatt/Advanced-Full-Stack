@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    @php($isAdmin = auth()->user()->isAdmin())

    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">View, search and manage training courses.</p>
        </div>
        <x-button :href="route('courses.create')">Add Course</x-button>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="p-4 md:p-6">
            <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
                autocomplete="off"
                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none md:max-w-sm md:text-sm"
            >
            <p id="course-search-status" class="mt-2 min-h-5 text-sm text-gray-500" role="status"></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead class="border-y border-gray-200 bg-gray-100 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">ID</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Name</th>
                        @if($isAdmin)
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Owner</th>
                        @endif
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Duration</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Fee</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Difficulty</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Active</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody id="course-results">
                    @forelse($courses as $course)
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $course->id }}</td>
                            <td class="min-w-48 px-4 py-3 font-medium text-gray-900 wrap-anywhere">{{ $course->name }}</td>
                            @if($isAdmin)
                                <td class="px-4 py-3 whitespace-nowrap">{{ $course->user?->name }}</td>
                            @endif
                            <td class="px-4 py-3 whitespace-nowrap">{{ $course->duration }} weeks</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ number_format($course->fee, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $course->difficulty }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('courses.show', $course) }}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">View</a>
                                    <a href="{{ route('courses.edit', $course) }}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">Edit</a>
                                    <x-delete-form :action="route('courses.destroy', $course)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="px-4 py-8 text-center text-gray-500" colspan="{{ $isAdmin ? 8 : 7 }}">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchStatus = document.querySelector('#course-search-status');

        const SEARCH_URL = @json(route('courses.search'));
        const IS_ADMIN = @json($isAdmin);
        const COLUMN_COUNT = IS_ADMIN ? 8 : 7;
        const DEBOUNCE_MS = 400;

        let searchTimeout;          // debounce timer
        let searchController = null; // AbortController for the request in flight

        async function searchCourses(search) {
            // Cancel the previous request so an older response can't overwrite newer results.
            if (searchController) {
                searchController.abort();
            }
            searchController = new AbortController();

            // Build URLSearchParams with the search term.
            const params = new URLSearchParams({ search: search.trim() });

            setStatus('Searching...');

            try {
                // Send a fetch request to the /courses/search route.
                const response = await fetch(`${SEARCH_URL}?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: searchController.signal,
                });

                // Handle server error responses (e.g. 401, 419, 500).
                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                const data = await response.json();

                // Update the table with the returned data.
                if (data.courses.length === 0) {
                    courseResults.innerHTML =
                        `<tr class="border-b border-gray-200 hover:bg-gray-50"><td class="px-4 py-8 text-center text-gray-500" colspan="${COLUMN_COUNT}">No courses found.</td></tr>`;
                } else {
                    courseResults.innerHTML = data.courses.map(buildTableRow).join('');
                }

                setStatus(search.trim() === ''
                    ? ''
                    : `${data.courses.length} course(s) found for "${search.trim()}".`);
            } catch (error) {
                // A cancelled request is expected, not an error.
                if (error.name === 'AbortError') {
                    return;
                }
                console.error('Course search failed:', error);
                setStatus('Could not load courses. Please check your connection and try again.', true);
            }
        }

        // Debounced search: wait until the user stops typing before sending a request.
        searchInput.addEventListener('input', function () {
            // Clear a previous timeout.
            clearTimeout(searchTimeout);

            // Create a new timeout and keep it so the next keystroke can clear it.
            const value = this.value;
            searchTimeout = setTimeout(() => searchCourses(value), DEBOUNCE_MS);
        });

        function setStatus(message, isError = false) {
            searchStatus.textContent = message;
            searchStatus.classList.toggle('text-red-600', isError);
            searchStatus.classList.toggle('text-gray-500', !isError);
        }

        // Escape values before putting them into HTML (prevents XSS from course names).
        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const id = encodeURIComponent(course.id);

            return `
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.id)}</td>
                    <td class="min-w-48 px-4 py-3 font-medium text-gray-900 wrap-anywhere">${escapeHtml(course.name)}</td>
                    ${IS_ADMIN ? `<td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.owner)}</td>` : ''}
                    <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.duration)} weeks</td>
                    <td class="px-4 py-3 whitespace-nowrap">${Number(course.fee).toFixed(2)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.difficulty)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">${course.is_active ? 'Yes' : 'No'}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <a href="/courses/${id}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">View</a>
                            <a href="/courses/${id}/edit" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">Edit</a>
                            <form action="/courses/${id}" method="POST" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="cursor-pointer rounded-md border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        }
    </script>
@endsection
