@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    @php($isAdmin = auth()->user()->isAdmin())

    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group" style="margin-top: 16px;">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            autocomplete="off"
        >
        <p id="course-search-status" class="search-status" role="status"></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if($isAdmin)
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if($isAdmin)
                        <td>{{ $course->user?->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isAdmin ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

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
                        `<tr><td colspan="${COLUMN_COUNT}">No courses found.</td></tr>`;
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
            searchStatus.classList.toggle('error', isError);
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
                <tr>
                    <td>${escapeHtml(course.id)}</td>
                    <td>${escapeHtml(course.name)}</td>
                    ${IS_ADMIN ? `<td>${escapeHtml(course.owner)}</td>` : ''}
                    <td>${escapeHtml(course.duration)} weeks</td>
                    <td>${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${id}">View</a>
                        <a href="/courses/${id}/edit">Edit</a>
                        <form action="/courses/${id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>
@endsection
