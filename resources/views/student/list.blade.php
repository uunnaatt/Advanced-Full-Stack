<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Students</h1>
            <p class="mt-1 text-sm text-gray-500">View, search and manage student records.</p>
        </div>
        <x-button :href="route('students.create')">Add Student</x-button>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="p-4 md:p-6">
            <label for="student-search" class="mb-1 block text-sm font-medium text-gray-700">Search Students</label>
            <input
                type="search"
                id="student-search"
                placeholder="Search students..."
                autocomplete="off"
                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none md:max-w-sm md:text-sm"
            >
            <p id="student-status" class="mt-2 min-h-5 text-sm text-gray-500" role="status"></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="border-y border-gray-200 bg-gray-100 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">ID</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Name</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Email</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Phone</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody id="student-table-body">
                    {{-- Students will be loaded using Fetch API --}}
                </tbody>
            </table>
        </div>

        <div id="student-pagination" class="flex items-center justify-between gap-3 p-4 md:justify-end md:px-6">
            <button type="button" id="student-previous" disabled class="cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white">Previous</button>
            <span id="student-page" class="text-sm text-gray-600">Page 1</span>
            <button type="button" id="student-next" class="cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white">Next</button>
        </div>
    </div>

    <script>
        const STUDENT_DATA_URL = @json(route('students.data'));
        const DEBOUNCE_MS = 400;

        // Pagination state
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null; // AbortController for the request in flight
        let studentSearchTimeout;      // debounce timer

        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentStatus = document.querySelector('#student-status');

        async function loadStudents(page = 1) {
            // Get the current search value.
            const search = studentSearch.value.trim();

            // Build the URL containing search and page.
            const params = new URLSearchParams({ page });
            if (search !== '') {
                params.set('search', search);
            }
            const url = `${STUDENT_DATA_URL}?${params}`;

            // Abort the previous request and create a new AbortController.
            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            setStudentStatus('Loading...');

            try {
                // Send the Fetch request.
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: studentController.signal,
                });

                // Check whether the response was successful.
                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                // Convert the response to JSON.
                const data = await response.json();

                // Render the students.
                studentTableBody.innerHTML = renderStudents(data);

                // Update the pagination state and controls.
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);

                setStudentStatus(`${data.total} student(s)` + (search ? ` matching "${search}"` : '') + '.');
            } catch (error) {
                // A cancelled request is expected, not an error.
                if (error.name === 'AbortError') {
                    return;
                }
                // Handle a genuine request error.
                console.error('Loading students failed:', error);
                studentTableBody.innerHTML =
                    '<tr class="border-b border-gray-200 hover:bg-gray-50"><td class="px-4 py-8 text-center text-gray-500" colspan="5">Students could not be loaded.</td></tr>';
                setStudentStatus('Could not load students. Please check your connection and try again.', true);
            }
        }

        // Escape values before putting them into HTML (prevents XSS from student data).
        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function renderStudents(data) {
            if (data.students.length === 0) {
                return `
                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                        <td class="px-4 py-8 text-center text-gray-500" colspan="5">No students found.</td>
                    </tr>
                `;
            }

            let studentTableRows = '';

            data.students.forEach(student => {
                const id = encodeURIComponent(student.id);
                studentTableRows += `
                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(student.id)}</td>
                        <td class="min-w-48 px-4 py-3 font-medium text-gray-900 wrap-anywhere">${escapeHtml(student.name)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(student.email)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(student.phone)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <a href="/students/${id}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">View</a>
                                <a href="/students/${id}/edit" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">Edit</a>
                            </div>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            // Disable Previous on the first page.
            previousButton.disabled = currentStudentPage === 1;

            // Disable Next on the last page.
            nextButton.disabled = currentStudentPage === lastStudentPage;

            // Display the current page.
            pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        function setStudentStatus(message, isError = false) {
            studentStatus.textContent = message;
            studentStatus.classList.toggle('text-red-600', isError);
            studentStatus.classList.toggle('text-gray-500', !isError);
        }

        // Load the first page when the page opens.
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        document.querySelector('#student-next').addEventListener('click', function () {
            // Don't go past the last page.
            if (currentStudentPage >= lastStudentPage) {
                return;
            }
            loadStudents(currentStudentPage + 1);
        });

        document.querySelector('#student-previous').addEventListener('click', function () {
            // Don't go before page 1.
            if (currentStudentPage <= 1) {
                return;
            }
            loadStudents(currentStudentPage - 1);
        });

        // Debounced search: always restart from page 1.
        studentSearch.addEventListener('input', function () {
            // Cancel the previous timeout.
            clearTimeout(studentSearchTimeout);

            // Start a new timeout and load page 1 after it.
            studentSearchTimeout = setTimeout(() => loadStudents(1), DEBOUNCE_MS);
        });
    </script>
</x-layouts.app>
